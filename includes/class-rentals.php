<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Rentals {
	const PER_PAGE = 20;
	const MAX_DAYS = 180;

	public static function statuses() {
		return array( 'reserved' => 'Reservada', 'out' => 'Com a cliente', 'returned' => 'Devolvida', 'cancelled' => 'Cancelada' );
	}

	public static function tabs() {
		return array( 'active' => 'Em aberto', 'reserved' => 'Reservadas', 'out' => 'Com a cliente', 'late' => 'Atrasadas', 'returned' => 'Devolvidas', 'cancelled' => 'Canceladas' );
	}

	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'clv_rentals';
	}

	private static function error( $message, $status = 400 ) {
		return new WP_Error( 'clv_rental', $message, array( 'status' => $status ) );
	}

	public static function is_date( $date ) {
		$parsed = is_string( $date ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date ) : false;
		return $parsed && $parsed->format( 'Y-m-d' ) === $date;
	}

	public static function shift( $date, $days ) {
		return ( new DateTimeImmutable( $date . ' 00:00:00', new DateTimeZone( 'UTC' ) ) )->modify( sprintf( '%+d days', $days ) )->format( 'Y-m-d' );
	}

	public static function day( $date ) {
		return substr( $date, 8, 2 ) . '/' . substr( $date, 5, 2 ) . '/' . substr( $date, 0, 4 );
	}

	public static function period( $rental ) {
		return $rental->starts_on === $rental->ends_on ? self::day( $rental->starts_on ) : substr( self::day( $rental->starts_on ), 0, 5 ) . ' a ' . self::day( $rental->ends_on );
	}

	public static function window( $event ) {
		$settings = CLV_Settings::get();
		return array( self::shift( $event, -(int) $settings['rental_before'] ), self::shift( $event, (int) $settings['rental_after'] ) );
	}

	public static function is_late( $rental ) {
		return 'out' === $rental->status && $rental->ends_on < current_time( 'Y-m-d' );
	}

	public static function badge( $rental ) {
		if ( self::is_late( $rental ) ) { return array( 'Devolução atrasada', 'cancelled' ); }
		return array( self::statuses()[ $rental->status ] ?? $rental->status, array( 'reserved' => 'confirmed', 'out' => 'pending', 'returned' => 'completed', 'cancelled' => 'cancelled' )[ $rental->status ] ?? '' );
	}

	public static function next_statuses( $rental ) {
		return array( 'reserved' => array( 'out', 'cancelled' ), 'out' => array( 'returned', 'reserved' ), 'returned' => array( 'out' ), 'cancelled' => array( 'reserved' ) )[ $rental->status ] ?? array();
	}

	public static function locked( $callback ) {
		global $wpdb;
		$name = substr( 'clv_rentals_' . md5( DB_NAME . $wpdb->prefix ), 0, 60 );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $name ) ) ) { return self::error( 'Outra reserva está sendo salva agora. Tente novamente.', 503 ); }
		try {
			return $callback();
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
		}
	}

	public static function busy( $from, $until, $except = 0, $products = array() ) {
		global $wpdb;
		$table = self::table();
		$only = $products ? ' AND product_id IN (' . implode( ',', array_map( 'absint', $products ) ) . ')' : '';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE status IN ('reserved', 'out', 'returned') AND starts_on <= %s AND IF(status = 'out', GREATEST(ends_on, %s), ends_on) >= %s AND id <> %d$only ORDER BY starts_on ASC, id ASC", $until, current_time( 'Y-m-d' ), $from, $except ) );
		$busy = array();
		foreach ( $rows as $row ) { if ( ! isset( $busy[ (int) $row->product_id ] ) ) { $busy[ (int) $row->product_id ] = $row; } }
		return $busy;
	}

	public static function describe( $rental ) {
		return self::is_late( $rental ) ? 'com ' . $rental->customer_name . ', devolução atrasada' : 'reservada para ' . $rental->customer_name . ', ' . self::period( $rental );
	}

	private static function conflict( $rental ) {
		return self::error( '“' . $rental->product_name . '” já está ' . self::describe( $rental ) . '.', 409 );
	}

	public static function find( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	public static function of( $appointment ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE appointment_id = %d AND status <> 'cancelled' ORDER BY id ASC", $appointment ) );
	}

	public static function of_product( $product ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE product_id = %d AND (status = 'out' OR (status IN ('reserved', 'returned') AND ends_on >= %s)) ORDER BY starts_on ASC, id ASC LIMIT 20", $product, current_time( 'Y-m-d' ) ) );
	}

	public static function availability( $products ) {
		global $wpdb;
		$free = array( 'Livre', 'clva-status-active', '' );
		$out = array_fill_keys( $products, $free );
		if ( ! $products ) { return $out; }
		$today = current_time( 'Y-m-d' );
		$rank = array( 'out' => 3, 'reserved' => 2, 'returned' => 1 );
		$best = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE product_id IN (' . implode( ',', array_map( 'absint', $products ) ) . ") AND (status = 'out' OR (status IN ('reserved', 'returned') AND ends_on >= %s)) ORDER BY starts_on ASC, id ASC", $today ) ) as $rental ) {
			$id = (int) $rental->product_id;
			$now = 'out' === $rental->status || $rental->starts_on <= $today;
			if ( ! $now ) {
				if ( 'reserved' === $rental->status && ! isset( $best[ $id ] ) && '' === $out[ $id ][2] ) { $out[ $id ][2] = 'Reservada: ' . self::period( $rental ); }
				continue;
			}
			if ( isset( $best[ $id ] ) && $best[ $id ] >= $rank[ $rental->status ] ) { continue; }
			$best[ $id ] = $rank[ $rental->status ];
			$until = 'até ' . self::day( $rental->ends_on );
			if ( 'returned' === $rental->status ) { $out[ $id ] = array( 'Em preparo', 'clva-visit-completed', $until ); }
			elseif ( self::is_late( $rental ) ) { $out[ $id ] = array( 'Devolução atrasada', 'clva-visit-cancelled', 'Era ' . $until ); }
			else { $badge = self::badge( $rental ); $out[ $id ] = array( $badge[0], 'clva-visit-' . $badge[1], $until ); }
		}
		return $out;
	}

	public static function late_count() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status = 'out' AND ends_on < %s", current_time( 'Y-m-d' ) ) );
	}

	private static function details( $input ) {
		$name = trim( sanitize_text_field( $input['name'] ) );
		$typed = trim( sanitize_text_field( $input['phone'] ) );
		$phone = '' === $typed ? '' : CLV_Booking::phone( $typed );
		if ( mb_strlen( $name ) < 2 ) { return self::error( 'Informe o nome da cliente.' ); }
		if ( '' !== $typed && '' === $phone ) { return self::error( 'Confira o telefone da cliente, com DDD.' ); }
		foreach ( array( 'event_date' => 'a data do evento', 'starts_on' => 'a data de retirada', 'ends_on' => 'a data de devolução' ) as $key => $label ) {
			if ( ! self::is_date( $input[ $key ] ) ) { return self::error( 'Confira ' . $label . '.' ); }
		}
		if ( $input['starts_on'] > $input['event_date'] || $input['ends_on'] < $input['event_date'] ) { return self::error( 'O evento precisa ficar entre a retirada e a devolução.' ); }
		if ( self::shift( $input['starts_on'], self::MAX_DAYS ) < $input['ends_on'] ) { return self::error( 'O período da reserva está longo demais. Confira as datas.' ); }
		return array( 'customer_name' => mb_substr( $name, 0, 190 ), 'customer_phone' => mb_substr( $phone, 0, 32 ), 'event_date' => $input['event_date'], 'starts_on' => $input['starts_on'], 'ends_on' => $input['ends_on'], 'notes' => mb_substr( sanitize_textarea_field( $input['notes'] ), 0, 500 ) );
	}

	private static function insert( $product, $data ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		return $wpdb->insert( self::table(), array_merge( $data, array( 'product_id' => $product, 'product_name' => mb_substr( get_post( $product )->post_title, 0, 190 ), 'product_code' => mb_substr( (string) get_post_meta( $product, '_clv_code', true ), 0, 100 ), 'status' => 'reserved', 'created_by' => get_current_user_id(), 'created_at' => $now, 'updated_at' => $now ) ) );
	}

	public static function create( $input ) {
		$data = self::details( $input );
		if ( is_wp_error( $data ) ) { return $data; }
		if ( $data['ends_on'] < current_time( 'Y-m-d' ) ) { return self::error( 'Esse período já passou. Confira as datas.' ); }
		$products = array_values( array_unique( array_map( 'absint', $input['products'] ) ) );
		if ( ! $products ) { return self::error( 'Escolha pelo menos uma peça.' ); }
		foreach ( $products as $product ) {
			if ( CLV_Products::TYPE !== get_post_type( $product ) || 'trash' === get_post_status( $product ) ) { return self::error( 'Uma das peças não existe mais. Atualize a página.', 409 ); }
		}
		$visit = $input['visit'] ? CLV_Appointments::find( $input['visit'] ) : null;
		if ( $input['visit'] && ! $visit ) { return self::error( 'A visita desta reserva não existe mais.', 409 ); }
		$data['appointment_id'] = $visit ? (int) $visit->id : 0;
		return self::locked( function () use ( $data, $products, $visit ) {
			global $wpdb;
			$busy = self::busy( $data['starts_on'], $data['ends_on'], 0, $products );
			if ( $busy ) { return self::conflict( reset( $busy ) ); }
			$wpdb->query( 'START TRANSACTION' );
			$stored = true;
			$ids = array();
			foreach ( $products as $product ) {
				$stored = $stored && self::insert( $product, $data );
				$ids[] = (int) $wpdb->insert_id;
			}
			if ( $visit && ! $visit->event_date ) { $stored = $stored && false !== $wpdb->update( $wpdb->prefix . 'clv_appointments', array( 'event_date' => $data['event_date'] ), array( 'id' => $visit->id ) ); }
			if ( ! $stored || false === $wpdb->query( 'COMMIT' ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'Não foi possível salvar a reserva. Tente novamente.', 500 );
			}
			do_action( 'clv_rentals_created', $ids );
			return $ids;
		} );
	}

	public static function update( $id, $input ) {
		$data = self::details( $input );
		if ( is_wp_error( $data ) ) { return $data; }
		return self::locked( function () use ( $id, $data ) {
			global $wpdb;
			$rental = self::find( $id );
			if ( ! $rental ) { return self::error( 'Reserva não encontrada.', 404 ); }
			if ( 'cancelled' !== $rental->status ) {
				$busy = self::busy( $data['starts_on'], $data['ends_on'], $id, array( $rental->product_id ) );
				if ( $busy ) { return self::conflict( reset( $busy ) ); }
			}
			$data['updated_at'] = current_time( 'mysql', true );
			return false === $wpdb->update( self::table(), $data, array( 'id' => $id ) ) ? self::error( 'Não foi possível salvar a reserva. Tente novamente.', 500 ) : true;
		} );
	}

	public static function set_status( $id, $status ) {
		return self::locked( function () use ( $id, $status ) {
			global $wpdb;
			$rental = self::find( $id );
			if ( ! $rental ) { return self::error( 'Reserva não encontrada.', 404 ); }
			if ( ! in_array( $status, self::next_statuses( $rental ), true ) ) { return self::error( 'A situação da reserva mudou. Atualize a página.', 409 ); }
			if ( 'cancelled' === $rental->status ) {
				$busy = self::busy( $rental->starts_on, $rental->ends_on, $id, array( $rental->product_id ) );
				if ( $busy ) { return self::conflict( reset( $busy ) ); }
			}
			if ( false === $wpdb->update( self::table(), array( 'status' => $status, 'updated_at' => current_time( 'mysql', true ) ), array( 'id' => $id ) ) ) { return self::error( 'Não foi possível salvar a reserva. Tente novamente.', 500 ); }
			do_action( 'clv_rental_status_changed', $id, $status, $rental->status );
			return true;
		} );
	}

	public static function sync( $visit, $products, $event ) {
		global $wpdb;
		$table = self::table();
		$now = current_time( 'mysql', true );
		$kept = array();
		foreach ( self::of( $visit->id ) as $rental ) {
			$product = (int) $rental->product_id;
			if ( ! in_array( $product, $products, true ) ) {
				if ( 'reserved' === $rental->status && false === $wpdb->update( $table, array( 'status' => 'cancelled', 'updated_at' => $now ), array( 'id' => $rental->id ) ) ) { return self::error( 'Não foi possível atualizar as reservas. Tente novamente.', 500 ); }
				continue;
			}
			$kept[] = $product;
			if ( 'reserved' !== $rental->status || ! $event || $event === $rental->event_date ) { continue; }
			$days = (int) round( ( strtotime( $event . ' UTC' ) - strtotime( $rental->event_date . ' UTC' ) ) / DAY_IN_SECONDS );
			$changes = array( 'event_date' => $event, 'starts_on' => self::shift( $rental->starts_on, $days ), 'ends_on' => self::shift( $rental->ends_on, $days ), 'updated_at' => $now );
			$busy = self::busy( $changes['starts_on'], $changes['ends_on'], $rental->id, array( $product ) );
			if ( $busy ) { return self::conflict( reset( $busy ) ); }
			if ( false === $wpdb->update( $table, $changes, array( 'id' => $rental->id ) ) ) { return self::error( 'Não foi possível atualizar as reservas. Tente novamente.', 500 ); }
		}
		$new = array_values( array_diff( $products, $kept ) );
		if ( ! $event || ! $new ) { return true; }
		list( $from, $until ) = self::window( $event );
		$busy = self::busy( $from, $until, 0, $new );
		if ( $busy ) {
			$rental = reset( $busy );
			return self::error( '“' . $rental->product_name . '” já está ' . self::describe( $rental ) . '. Escolha outra peça. Se der para encurtar as datas, volte, use “Reservar peça” nesta visita e depois registre o resultado.', 409 );
		}
		foreach ( $new as $product ) {
			if ( ! self::insert( $product, array( 'appointment_id' => (int) $visit->id, 'customer_name' => $visit->customer_name, 'customer_phone' => $visit->customer_phone, 'event_date' => $event, 'starts_on' => $from, 'ends_on' => $until, 'notes' => '' ) ) ) { return self::error( 'Não foi possível criar a reserva. Tente novamente.', 500 ); }
		}
		return true;
	}

	public static function release( $appointment ) {
		global $wpdb;
		return false !== $wpdb->update( self::table(), array( 'status' => 'cancelled', 'updated_at' => current_time( 'mysql', true ) ), array( 'appointment_id' => $appointment, 'status' => 'reserved' ) );
	}

	public static function search( $tab, $search, $page ) {
		global $wpdb;
		$table = self::table();
		$today = current_time( 'Y-m-d' );
		$match = '1 = 1';
		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			$match = $wpdb->prepare( '(customer_name LIKE %s OR customer_phone LIKE %s OR product_name LIKE %s OR product_code LIKE %s)', $like, $like, $like, $like );
		}
		$where = array( 'active' => "status IN ('reserved', 'out')", 'reserved' => "status = 'reserved'", 'out' => "status = 'out'", 'late' => $wpdb->prepare( "status = 'out' AND ends_on < %s", $today ), 'returned' => "status = 'returned'", 'cancelled' => "status = 'cancelled'" );
		$counts = array();
		foreach ( $where as $key => $condition ) { $counts[ $key ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $condition AND $match" ); }
		$pages = max( 1, (int) ceil( $counts[ $tab ] / self::PER_PAGE ) );
		$page = min( $pages, max( 1, $page ) );
		$order = in_array( $tab, array( 'returned', 'cancelled' ), true ) ? 'DESC' : 'ASC';
		$rentals = $wpdb->get_results( "SELECT * FROM $table WHERE {$where[ $tab ]} AND $match ORDER BY event_date $order, id $order LIMIT " . self::PER_PAGE . ' OFFSET ' . ( $page - 1 ) * self::PER_PAGE );
		return compact( 'rentals', 'counts', 'page', 'pages' );
	}
}
