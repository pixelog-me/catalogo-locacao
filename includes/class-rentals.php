<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Rentals {
	const PER_PAGE = 20;
	const MAX_DAYS = 180;

	public static function statuses() {
		return array( 'reserved' => 'Reservada', 'out' => 'Com a cliente', 'returned' => 'Devolvida', 'cancelled' => 'Cancelada' );
	}

	public static function states() {
		return array( 'ok' => 'Tudo certo', 'adjust' => 'Precisa de ajuste', 'damaged' => 'Danificada' );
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

	public static function span( $from, $until ) {
		return $from === $until ? self::day( $from ) : substr( self::day( $from ), 0, 5 ) . ' a ' . self::day( $until );
	}

	public static function period( $rental ) {
		return self::span( $rental->starts_on, $rental->return_on );
	}

	public static function window( $event ) {
		$settings = CLV_Settings::get();
		$return = self::shift( $event, (int) $settings['rental_after'] );
		return array( self::shift( $event, -(int) $settings['rental_before'] ), self::shift( $return, (int) $settings['rental_prep'] ), $return );
	}

	public static function is_late( $rental ) {
		return 'out' === $rental->status && $rental->return_on < current_time( 'Y-m-d' );
	}

	public static function badge( $rental ) {
		if ( self::is_late( $rental ) ) { return array( 'Devolução atrasada', 'cancelled' ); }
		if ( 'reserved' === $rental->status && $rental->return_on < current_time( 'Y-m-d' ) ) { return array( 'Não retirou', 'cancelled' ); }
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
		$skip = implode( ',', array_map( 'absint', (array) $except ) ) ?: '0';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE status IN ('reserved', 'out', 'returned') AND IF(status = 'out' AND picked_on IS NOT NULL, LEAST(starts_on, picked_on), starts_on) <= %s AND IF(status = 'out', GREATEST(ends_on, %s), ends_on) >= %s AND id NOT IN ($skip)$only ORDER BY starts_on ASC, id ASC", $until, current_time( 'Y-m-d' ), $from ) );
		$busy = array();
		foreach ( $rows as $row ) { if ( ! isset( $busy[ (int) $row->product_id ] ) ) { $busy[ (int) $row->product_id ] = $row; } }
		return $busy;
	}

	public static function describe( $rental ) {
		if ( self::is_late( $rental ) ) { return 'com ' . $rental->customer_name . ', devolução atrasada'; }
		$free = ', livre a partir de ' . self::day( self::shift( $rental->ends_on, 1 ) );
		if ( 'returned' === $rental->status ) { return 'em preparo' . $free; }
		return ( 'out' === $rental->status ? 'com ' : 'reservada para ' ) . $rental->customer_name . ', ' . self::period( $rental ) . ( (int) $rental->prep_days ? $free : '' );
	}

	private static function conflict( $rental ) {
		return self::error( '“' . $rental->product_name . '” já está ' . self::describe( $rental ) . '.', 409 );
	}

	public static function find( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	public static function group( $rental ) {
		global $wpdb;
		if ( '' === $rental->group_key ) { return array( $rental ); }
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE group_key = %s ORDER BY id ASC', $rental->group_key ) );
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
			$until = 'até ' . self::day( $rental->return_on );
			if ( 'returned' === $rental->status ) { $out[ $id ] = array( in_array( $rental->return_state, array( 'adjust', 'damaged' ), true ) ? 'Em conserto' : 'Em preparo', 'clva-visit-completed', 'até ' . self::day( $rental->ends_on ) ); }
			elseif ( self::is_late( $rental ) ) { $out[ $id ] = array( 'Devolução atrasada', 'clva-visit-cancelled', 'Era ' . $until ); }
			else { $badge = self::badge( $rental ); $out[ $id ] = array( $badge[0], 'clva-visit-' . $badge[1], $until ); }
		}
		return $out;
	}

	public static function late_count() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status = 'out' AND return_on < %s", current_time( 'Y-m-d' ) ) );
	}

	private static function details( $input ) {
		$name = trim( sanitize_text_field( $input['name'] ) );
		$typed = trim( sanitize_text_field( $input['phone'] ) );
		$phone = '' === $typed ? '' : CLV_Booking::phone( $typed );
		if ( mb_strlen( $name ) < 2 ) { return self::error( 'Informe o nome da cliente.' ); }
		if ( '' !== $typed && '' === $phone ) { return self::error( 'Confira o telefone da cliente, com DDD.' ); }
		foreach ( array( 'event_date' => 'a data do evento', 'starts_on' => 'a data de retirada', 'return_on' => 'a data de devolução' ) as $key => $label ) {
			if ( ! self::is_date( $input[ $key ] ) ) { return self::error( 'Confira ' . $label . '.' ); }
		}
		if ( $input['starts_on'] > $input['event_date'] || $input['return_on'] < $input['event_date'] ) { return self::error( 'O evento precisa ficar entre a retirada e a devolução.' ); }
		$prep = (int) $input['prep_days'];
		if ( $prep < 0 || $prep > 60 ) { return self::error( 'O preparo vai de 0 a 60 dias.' ); }
		if ( self::shift( $input['starts_on'], self::MAX_DAYS ) < $input['return_on'] ) { return self::error( 'O período da reserva está longo demais. Confira as datas.' ); }
		return array( 'customer_name' => mb_substr( $name, 0, 190 ), 'customer_phone' => mb_substr( $phone, 0, 32 ), 'event_date' => $input['event_date'], 'starts_on' => $input['starts_on'], 'return_on' => $input['return_on'], 'prep_days' => $prep, 'ends_on' => self::shift( $input['return_on'], $prep ), 'notes' => mb_substr( sanitize_textarea_field( $input['notes'] ), 0, 500 ) );
	}

	private static function insert( $product, $data ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		return $wpdb->insert( self::table(), array_merge( $data, array( 'product_id' => $product, 'product_name' => mb_substr( get_post( $product )->post_title, 0, 190 ), 'product_code' => mb_substr( (string) get_post_meta( $product, '_clv_code', true ), 0, 100 ), 'status' => 'reserved', 'created_by' => get_current_user_id(), 'created_at' => $now, 'updated_at' => $now ) ) );
	}

	public static function create( $input ) {
		$data = self::details( $input );
		if ( is_wp_error( $data ) ) { return $data; }
		if ( $data['return_on'] < current_time( 'Y-m-d' ) ) { return self::error( 'Esse período já passou. Confira as datas.' ); }
		$products = array_values( array_unique( array_map( 'absint', $input['products'] ) ) );
		if ( ! $products ) { return self::error( 'Escolha pelo menos uma peça.' ); }
		foreach ( $products as $product ) {
			if ( CLV_Products::TYPE !== get_post_type( $product ) || 'trash' === get_post_status( $product ) ) { return self::error( 'Uma das peças não existe mais. Atualize a página.', 409 ); }
		}
		$with = empty( $input['with'] ) ? null : self::find( $input['with'] );
		if ( ! empty( $input['with'] ) && ! $with ) { return self::error( 'A reserva original não existe mais.', 409 ); }
		if ( $with ) { $input['visit'] = (int) $with->appointment_id; }
		$visit = $input['visit'] ? CLV_Appointments::find( $input['visit'] ) : null;
		if ( $input['visit'] && ! $visit ) { return self::error( 'A visita desta reserva não existe mais.', 409 ); }
		$data['appointment_id'] = $visit ? (int) $visit->id : 0;
		$data['group_key'] = $with && $with->group_key ? $with->group_key : ( $visit ? 'v' . (int) $visit->id : wp_generate_uuid4() );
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
			$rows = self::group( $rental );
			$ids = wp_list_pluck( $rows, 'id' );
			$now = current_time( 'mysql', true );
			$person = array_intersect_key( $data, array_flip( array( 'customer_name', 'customer_phone', 'notes' ) ) ) + array( 'updated_at' => $now );
			$wpdb->query( 'START TRANSACTION' );
			foreach ( $rows as $row ) {
				$changes = $person;
				if ( in_array( $row->status, array( 'reserved', 'out' ), true ) ) {
					$changes += array_intersect_key( $data, array_flip( array( 'event_date', 'starts_on', 'return_on', 'prep_days', 'ends_on' ) ) );
					if ( $changes['starts_on'] !== $row->starts_on || $changes['ends_on'] !== $row->ends_on ) {
						$busy = self::busy( $changes['starts_on'], $changes['ends_on'], $ids, array( $row->product_id ) );
						if ( $busy ) {
							$wpdb->query( 'ROLLBACK' );
							return self::conflict( reset( $busy ) );
						}
					}
				}
				if ( false === $wpdb->update( self::table(), $changes, array( 'id' => $row->id ) ) ) {
					$wpdb->query( 'ROLLBACK' );
					return self::error( 'Não foi possível salvar a reserva. Tente novamente.', 500 );
				}
			}
			return false === $wpdb->query( 'COMMIT' ) ? self::error( 'Não foi possível salvar a reserva. Tente novamente.', 500 ) : true;
		} );
	}

	private static function each( $ids, $change ) {
		return self::locked( function () use ( $ids, $change ) {
			global $wpdb;
			$wpdb->query( 'START TRANSACTION' );
			$done = array();
			foreach ( array_unique( array_map( 'absint', (array) $ids ) ) as $id ) {
				$rental = self::find( $id );
				$data = $rental ? $change( $rental ) : self::error( 'Reserva não encontrada.', 404 );
				if ( ! is_wp_error( $data ) && false === $wpdb->update( self::table(), $data + array( 'updated_at' => current_time( 'mysql', true ) ), array( 'id' => $id ) ) ) { $data = self::error( 'Não foi possível salvar a reserva. Tente novamente.', 500 ); }
				if ( is_wp_error( $data ) ) {
					$wpdb->query( 'ROLLBACK' );
					return $data;
				}
				$done[] = array( $id, $data['status'], $rental->status );
			}
			if ( false === $wpdb->query( 'COMMIT' ) ) { return self::error( 'Não foi possível salvar a reserva. Tente novamente.', 500 ); }
			foreach ( $done as $item ) { do_action( 'clv_rental_status_changed', $item[0], $item[1], $item[2] ); }
			return true;
		} );
	}

	public static function set_status( $ids, $status ) {
		$today = current_time( 'Y-m-d' );
		return self::each( $ids, function ( $rental ) use ( $status, $today ) {
			global $wpdb;
			if ( ! in_array( $status, self::next_statuses( $rental ), true ) ) { return self::error( 'A situação da reserva mudou. Atualize a página.', 409 ); }
			$data = array( 'status' => $status );
			if ( 'returned' === $status ) { return $data + array( 'returned_on' => $today, 'return_state' => 'ok', 'return_notes' => '', 'ends_on' => self::shift( $today, (int) $rental->prep_days ) ); }
			if ( 'out' === $status ) {
				$other = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE product_id = %d AND status = 'out' AND id <> %d LIMIT 1", $rental->product_id, $rental->id ) );
				if ( $other ) { return self::error( '“' . $rental->product_name . '” ainda está com ' . $other->customer_name . '. Registre a devolução primeiro.', 409 ); }
			}
			if ( 'out' === $status && 'reserved' === $rental->status ) { return $data + array( 'picked_on' => $today ); }
			if ( 'cancelled' === $status ) { return $data; }
			$until = self::shift( $rental->return_on, (int) $rental->prep_days );
			if ( in_array( $rental->status, array( 'cancelled', 'returned' ), true ) ) {
				$busy = self::busy( $rental->starts_on, $until, $rental->id, array( $rental->product_id ) );
				if ( $busy ) { return self::conflict( reset( $busy ) ); }
			}
			$data += array( 'ends_on' => $until, 'returned_on' => null, 'return_state' => '', 'return_notes' => '' );
			return 'reserved' === $status ? $data + array( 'picked_on' => null ) : $data;
		} );
	}

	public static function give_back( $states, $date, $free, $notes ) {
		$today = current_time( 'Y-m-d' );
		if ( ! $states ) { return self::error( 'Marque pelo menos uma peça.' ); }
		if ( ! self::is_date( $date ) || $date > $today ) { return self::error( 'O dia da devolução não pode ser no futuro.' ); }
		if ( ! self::is_date( $free ) || $free < $date || $free > self::shift( $date, 366 ) ) { return self::error( 'Confira a partir de quando a peça fica livre.' ); }
		return self::each( array_keys( $states ), function ( $rental ) use ( $states, $date, $free, $notes ) {
			if ( ! in_array( $rental->status, array( 'out', 'returned' ), true ) ) { return self::error( 'A situação da reserva mudou. Atualize a página.', 409 ); }
			if ( $rental->picked_on && $date < $rental->picked_on ) { return self::error( 'A devolução não pode ser antes da retirada, em ' . self::day( $rental->picked_on ) . '.' ); }
			return array( 'status' => 'returned', 'returned_on' => $date, 'return_state' => isset( self::states()[ $states[ $rental->id ] ] ) ? $states[ $rental->id ] : 'ok', 'return_notes' => mb_substr( sanitize_textarea_field( $notes ), 0, 500 ), 'ends_on' => self::shift( $free, -1 ) );
		} );
	}

	public static function waiting( $ids ) {
		global $wpdb;
		$list = implode( ',', array_map( 'absint', $ids ) ) ?: '0';
		$table = self::table();
		return $wpdb->get_row( "SELECT n.* FROM $table r INNER JOIN $table n ON n.product_id = r.product_id AND n.status = 'reserved' AND n.starts_on <= r.ends_on AND n.return_on >= r.returned_on AND n.id <> r.id WHERE r.id IN ($list) AND r.status = 'returned' ORDER BY n.starts_on ASC LIMIT 1" );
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
			$changes = array( 'event_date' => $event, 'starts_on' => self::shift( $rental->starts_on, $days ), 'return_on' => self::shift( $rental->return_on, $days ), 'ends_on' => self::shift( $rental->ends_on, $days ), 'updated_at' => $now );
			$busy = self::busy( $changes['starts_on'], $changes['ends_on'], $rental->id, array( $product ) );
			if ( $busy ) { return self::conflict( reset( $busy ) ); }
			if ( false === $wpdb->update( $table, $changes, array( 'id' => $rental->id ) ) ) { return self::error( 'Não foi possível atualizar as reservas. Tente novamente.', 500 ); }
		}
		$new = array_values( array_diff( $products, $kept ) );
		if ( ! $event || ! $new ) { return true; }
		list( $from, $until, $return ) = self::window( $event );
		$busy = self::busy( $from, $until, 0, $new );
		if ( $busy ) {
			$rental = reset( $busy );
			return self::error( '“' . $rental->product_name . '” já está ' . self::describe( $rental ) . '. Escolha outra peça. Se der para encurtar as datas, volte, use “Reservar peça” nesta visita e depois registre o resultado.', 409 );
		}
		foreach ( $new as $product ) {
			if ( ! self::insert( $product, array( 'appointment_id' => (int) $visit->id, 'customer_name' => $visit->customer_name, 'customer_phone' => $visit->customer_phone, 'event_date' => $event, 'starts_on' => $from, 'return_on' => $return, 'prep_days' => (int) CLV_Settings::get()['rental_prep'], 'ends_on' => $until, 'group_key' => 'v' . (int) $visit->id, 'notes' => '' ) ) ) { return self::error( 'Não foi possível criar a reserva. Tente novamente.', 500 ); }
		}
		return true;
	}

	public static function release( $appointment ) {
		global $wpdb;
		return false !== $wpdb->update( self::table(), array( 'status' => 'cancelled', 'updated_at' => current_time( 'mysql', true ) ), array( 'appointment_id' => $appointment, 'status' => 'reserved' ) );
	}

	private static function entries( $where, $order, $limit = 50, $offset = 0 ) {
		global $wpdb;
		$table = self::table();
		$key = "IF(group_key = '', CONCAT('r', id), group_key)";
		$groups = $wpdb->get_results( "SELECT $key AS k, status, event_date, starts_on, return_on, MIN(id) AS first, MAX(returned_on) AS back FROM $table WHERE $where GROUP BY k, status, event_date, starts_on, return_on ORDER BY $order LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset );
		if ( ! $groups ) { return array(); }
		$keys = implode( ',', array_map( function ( $group ) use ( $wpdb ) { return $wpdb->prepare( '%s', $group->k ); }, $groups ) );
		$rows = array();
		foreach ( $wpdb->get_results( "SELECT *, $key AS k FROM $table WHERE $key IN ($keys) ORDER BY id ASC" ) as $row ) { $rows[ implode( '|', array( $row->k, $row->status, $row->event_date, $row->starts_on, $row->return_on ) ) ][] = $row; }
		return array_map( function ( $group ) use ( $rows ) { return $rows[ implode( '|', array( $group->k, $group->status, $group->event_date, $group->starts_on, $group->return_on ) ) ]; }, $groups );
	}

	public static function today() {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		return array(
			'late' => self::entries( $wpdb->prepare( "status = 'out' AND return_on < %s", $today ), 'return_on ASC, first ASC' ),
			'pickups' => self::entries( $wpdb->prepare( "status = 'reserved' AND starts_on <= %s AND return_on >= %s", $today, $today ), 'starts_on ASC, first ASC' ),
			'returns' => self::entries( $wpdb->prepare( "status = 'out' AND return_on = %s", $today ), 'first ASC' ),
		);
	}

	public static function upcoming() {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		$next = self::entries( $wpdb->prepare( "(status = 'reserved' AND starts_on > %s) OR (status = 'out' AND return_on > %s)", $today, $today ), "IF(status = 'out', return_on, starts_on) ASC, first ASC", 1 );
		return $next ? $next[0] : null;
	}

	public static function due_count() {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE (status = 'reserved' AND starts_on <= %s AND return_on >= %s) OR (status = 'out' AND return_on = %s)", $today, $today, $today ) );
	}

	public static function names( $rows ) {
		$names = wp_list_pluck( $rows, 'product_name' );
		$last = array_pop( $names );
		return $names ? implode( ', ', $names ) . ' e ' . $last : $last;
	}

	public static function when( $date ) {
		return array( 'domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado' )[ (int) gmdate( 'w', strtotime( $date . ' UTC' ) ) ] . ', ' . substr( self::day( $date ), 0, 5 );
	}

	public static function short( $date ) {
		return mb_substr( self::when( $date ), 0, 3 ) . ', ' . substr( self::day( $date ), 0, 5 );
	}

	public static function reminder( $rows ) {
		$rental = $rows[0];
		if ( ! $rental->customer_phone || ! in_array( $rental->status, array( 'reserved', 'out' ), true ) ) { return null; }
		$hello = 'Oi, ' . CLV_Appointments::first_name( $rental->customer_name ) . '! Aqui é da ' . html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . '. ';
		$names = self::names( $rows );
		$today = current_time( 'Y-m-d' );
		$date = 'out' === $rental->status ? $rental->return_on : $rental->starts_on;
		$when = array( $today => 'hoje', self::shift( $today, 1 ) => 'amanhã' )[ $date ] ?? self::when( $date );
		if ( self::is_late( $rental ) ) { $label = 'Avisar do atraso'; $text = "A devolução de $names estava marcada para " . $when . '. Consegue me dizer que dia fica bom para trazer?'; }
		elseif ( 'out' === $rental->status ) { $label = 'Lembrar da devolução'; $text = "Passando para lembrar que a devolução de $names está marcada para " . $when . '. Qualquer coisa, é só me chamar por aqui!'; }
		else { $label = 'Lembrar da retirada'; $text = "Passando para lembrar que a retirada de $names está marcada para " . $when . '. Qualquer coisa, é só me chamar por aqui!'; }
		return array( $label, CLV_Appointments::whatsapp( $rental->customer_phone ) . '?text=' . rawurlencode( $hello . $text ) );
	}

	public static function between( $from, $until, $products ) {
		global $wpdb;
		$out = array_fill_keys( $products, array() );
		if ( ! $products ) { return $out; }
		$today = current_time( 'Y-m-d' );
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE product_id IN (' . implode( ',', array_map( 'absint', $products ) ) . ") AND status IN ('reserved', 'out', 'returned') AND LEAST(starts_on, COALESCE(picked_on, starts_on)) <= %s AND IF(status = 'out', GREATEST(ends_on, %s), GREATEST(ends_on, COALESCE(returned_on, ends_on))) >= %s ORDER BY starts_on ASC, id ASC", $until, $today, $from ) ) as $row ) { $out[ (int) $row->product_id ][] = $row; }
		return $out;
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
		$where = array( 'active' => "status IN ('reserved', 'out')", 'reserved' => "status = 'reserved'", 'out' => "status = 'out'", 'late' => $wpdb->prepare( "status = 'out' AND return_on < %s", $today ), 'returned' => "status = 'returned'", 'cancelled' => "status = 'cancelled'" );
		$counts = array();
		foreach ( $where as $key => $condition ) { $counts[ $key ] = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT IF(group_key = '', CONCAT('r', id), group_key), status, event_date, starts_on, return_on) FROM $table WHERE $condition AND $match" ); }
		$pages = max( 1, (int) ceil( $counts[ $tab ] / self::PER_PAGE ) );
		$page = min( $pages, max( 1, $page ) );
		$order = array( 'returned' => 'back DESC, first DESC', 'cancelled' => 'event_date DESC, first DESC' )[ $tab ] ?? "IF(status = 'out', return_on, starts_on) ASC, first ASC";
		$entries = self::entries( "{$where[ $tab ]} AND $match", $order, self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE );
		return compact( 'entries', 'counts', 'page', 'pages' );
	}
}
