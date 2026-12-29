<?php
defined( 'ABSPATH' ) || exit;

/**
 * Availability and visit creation.
 *
 * Every write that can occupy time first locks one row per store day in
 * clv_slots, so requests for the same day run one at a time. That covers
 * partial overlaps (duration or interval changed later), not just equal starts.
 */
final class CLV_Booking {
	const EVENTS = array( 'Casamento', '15 anos', 'Formatura', 'Noivado', 'Outro evento' );

	public static function boot() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_shortcode( 'agendamento_visita', array( __CLASS__, 'shortcode' ) );
	}

	public static function routes() {
		register_rest_route( CLV_Catalog::API, '/availability', array( 'methods' => WP_REST_Server::READABLE, 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'availability' ) ) );
		register_rest_route( CLV_Catalog::API, '/visits', array( 'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'create' ) ) );
	}

	public static function shortcode() {
		CLV_Catalog::enqueue();
		$id = wp_unique_id( 'clv-' );
		ob_start();
		echo '<div class="clv-catalog clv-booking-page">';
		include CLV_PATH . 'templates/booking.php';
		echo '</div>';
		return ob_get_clean();
	}

	/* Time */

	private static function utc( DateTimeImmutable $date ) {
		return $date->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	public static function local( $mysql_utc ) {
		return ( new DateTimeImmutable( $mysql_utc, new DateTimeZone( 'UTC' ) ) )->setTimezone( wp_timezone() );
	}

	/** First and last moments a customer may choose. */
	private static function window() {
		$now = new DateTimeImmutable( 'now', wp_timezone() );
		$hours = max( 0, (int) apply_filters( 'clv_booking_min_notice_hours', 24 ) );
		$days = max( 1, (int) apply_filters( 'clv_booking_window_days', 60 ) );
		return array( $now->modify( "+$hours hours" ), $now->setTime( 0, 0 )->modify( "+$days days" )->setTime( 23, 59 ) );
	}

	/** Slots of one store day, before considering existing visits. */
	private static function day_slots( DateTimeImmutable $day, $settings ) {
		$slots = array();
		foreach ( self::open_ranges( $day, $settings ) as $range ) {
			$start = $range[0];
			while ( ( $end = $start->modify( '+' . (int) $settings['duration'] . ' minutes' ) ) <= $range[1] ) {
				$slots[] = array( $start, $end );
				$start = $end->modify( '+' . (int) $settings['interval'] . ' minutes' );
			}
		}
		return $slots;
	}

	private static function open_ranges( DateTimeImmutable $day, $settings ) {
		if ( in_array( $day->format( 'Y-m-d' ), $settings['blocked_dates'], true ) ) { return array(); }
		return array_map( function ( $range ) use ( $day ) {
			return array( self::at( $day, $range[0] ), self::at( $day, $range[1] ) );
		}, CLV_Settings::hours( $settings )[ (int) $day->format( 'w' ) ] );
	}

	private static function at( DateTimeImmutable $day, $time ) {
		return $day->setTime( (int) substr( $time, 0, 2 ), (int) substr( $time, 3 ) );
	}

	private static function occupied( DateTimeImmutable $from, DateTimeImmutable $to, $except = 0 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT starts_at, ends_at FROM {$wpdb->prefix}clv_appointments WHERE status <> 'cancelled' AND starts_at < %s AND ends_at > %s AND id <> %d", self::utc( $to ), self::utc( $from ), $except ) );
	}

	private static function is_free( DateTimeImmutable $start, DateTimeImmutable $end, $visits, $settings ) {
		$gap = '+' . (int) $settings['interval'] . ' minutes';
		// UTC strings in MySQL format compare chronologically.
		$from = self::utc( $start->modify( '-' . (int) $settings['interval'] . ' minutes' ) );
		$to = self::utc( $end->modify( $gap ) );
		$count = 0;
		foreach ( $visits as $visit ) {
			if ( $visit->starts_at < $to && $visit->ends_at > $from ) { ++$count; }
		}
		return $count < (int) $settings['capacity'];
	}

	public static function availability() {
		$settings = CLV_Settings::get();
		list( $earliest, $latest ) = self::window();
		$visits = self::occupied( $earliest->modify( '-1 day' ), $latest->modify( '+1 day' ) );
		$days = array();
		for ( $day = $earliest->setTime( 0, 0 ); $day <= $latest; $day = $day->modify( '+1 day' ) ) {
			$times = array();
			foreach ( self::day_slots( $day, $settings ) as $slot ) {
				if ( $slot[0] >= $earliest && self::is_free( $slot[0], $slot[1], $visits, $settings ) ) { $times[] = $slot[0]->format( 'H:i' ); }
			}
			if ( $times ) { $days[ $day->format( 'Y-m-d' ) ] = $times; }
		}
		$response = rest_ensure_response( array( 'days' => (object) $days, 'today' => current_time( 'Y-m-d' ), 'token' => self::token() ) );
		$response->header( 'Cache-Control', 'no-store, private' );
		do_action( 'litespeed_control_set_nocache', 'visit availability' );
		return $response;
	}

	/* Abuse protection. The token proves the form was opened a moment ago. */

	private static function token( $time = null ) {
		$time = $time ?: time();
		return $time . '.' . substr( wp_hash( 'clv-visit|' . $time, 'nonce' ), 0, 20 );
	}

	private static function token_is_valid( $token ) {
		$time = (int) strtok( $token, '.' );
		$age = time() - $time;
		return $time && hash_equals( self::token( $time ), $token ) && $age >= 3 && $age <= DAY_IN_SECONDS;
	}

	private static function too_many_attempts() {
		$key = 'clv_visit_' . substr( wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 24 );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return $count >= (int) apply_filters( 'clv_booking_attempts_per_hour', 10 );
	}

	/* Creation */

	private static function error( $code, $message, $status, $data = array() ) {
		return new WP_Error( $code, $message, array_merge( array( 'status' => $status ), $data ) );
	}

	/** Brazilian numbers are stored formatted; numbers from abroad need the + prefix. */
	public static function phone( $value ) {
		$digits = preg_replace( '/\D/', '', $value );
		$foreign = 0 === strpos( trim( $value ), '+' ) && 0 !== strpos( $digits, '55' );
		if ( $foreign ) { return strlen( $digits ) >= 8 && strlen( $digits ) <= 15 ? '+' . $digits : ''; }
		if ( strlen( $digits ) > 11 && 0 === strpos( $digits, '55' ) ) { $digits = substr( $digits, 2 ); }
		return preg_match( '/^([1-9]\d)(9?\d{4})(\d{4})$/D', $digits, $m ) ? "($m[1]) $m[2]-$m[3]" : '';
	}

	/** Returns clean values, or field => message for everything that needs attention. */
	private static function fields( $input ) {
		$text = function ( $key, $max ) use ( $input ) {
			$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
			return mb_substr( $value, 0, $max );
		};
		$errors = array();
		$clean = array( 'customer_name' => $text( 'name', 190 ), 'customer_phone' => self::phone( $text( 'phone', 40 ) ), 'customer_email' => $text( 'email', 190 ), 'event_type' => $text( 'event_type', 40 ), 'event_place' => $text( 'event_place', 190 ) );
		$notes = isset( $input['notes'] ) && is_string( $input['notes'] ) ? sanitize_textarea_field( $input['notes'] ) : '';
		$clean['notes'] = mb_substr( $notes, 0, 1000 );
		if ( mb_strlen( $clean['customer_name'] ) < 2 ) { $errors['name'] = 'Informe seu nome.'; }
		if ( '' === $clean['customer_phone'] ) { $errors['phone'] = 'Informe um telefone com DDD.'; }
		if ( '' !== $clean['customer_email'] && ! is_email( $clean['customer_email'] ) ) { $errors['email'] = 'Confira o e-mail.'; }
		if ( '' !== $clean['event_type'] && ! in_array( $clean['event_type'], self::EVENTS, true ) ) { $errors['event_type'] = 'Escolha uma opção da lista.'; }
		$date = $text( 'event_date', 10 );
		$parsed = $date ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() ) : null;
		if ( $date && ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date || $date < current_time( 'Y-m-d' ) ) ) { $errors['event_date'] = 'Confira a data do evento.'; }
		$clean['event_date'] = $date ?: null;
		return array( $clean, $errors );
	}

	private static function lock_day( $date ) {
		global $wpdb;
		$table = $wpdb->prefix . 'clv_slots';
		// Outside the transaction: a duplicate insert inside it would hold a shared lock and deadlock.
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (starts_at, ends_at) VALUES (%s, %s)", "$date 00:00:00", "$date 23:59:59" ) );
		$wpdb->query( 'SET SESSION innodb_lock_wait_timeout = 10' );
		$wpdb->query( 'START TRANSACTION' );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE starts_at = %s FOR UPDATE", "$date 00:00:00" ) ) ) { return true; }
		$wpdb->query( 'ROLLBACK' );
		return false;
	}

	public static function create( $request ) {
		global $wpdb;
		$input = $request->get_json_params();
		if ( ! is_array( $input ) ) { return self::error( 'clv_input', 'Dados inválidos.', 400 ); }
		if ( ! empty( $input['website'] ) || ! is_string( $input['token'] ?? null ) || ! self::token_is_valid( $input['token'] ) ) {
			return self::error( 'clv_expired', 'Não foi possível validar o envio. Aguarde alguns segundos e tente de novo.', 403 );
		}
		list( $visit, $errors ) = self::fields( $input );
		if ( $errors ) { return self::error( 'clv_fields', 'Revise os campos destacados.', 400, array( 'fields' => $errors ) ); }
		$key = isset( $input['key'] ) && is_string( $input['key'] ) && preg_match( '/^[a-f0-9-]{16,36}$/D', $input['key'] ) ? $input['key'] : null;

		$date = is_string( $input['date'] ?? null ) ? $input['date'] : '';
		$time = is_string( $input['time'] ?? null ) ? $input['time'] : '';
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $day || $day->format( 'Y-m-d' ) !== $date ) { return self::error( 'clv_slot', 'Escolha uma data e um horário.', 400 ); }

		$ids = is_array( $input['products'] ?? null ) ? array_values( array_unique( array_filter( array_map( 'absint', array_filter( $input['products'], 'is_scalar' ) ) ) ) ) : array();
		if ( count( $ids ) > 50 ) { return self::error( 'clv_input', 'A lista pode ter até 50 peças.', 400 ); }
		$missing = array_values( array_filter( $ids, function ( $id ) { return ! CLV_Catalog::is_public( get_post( $id ) ); } ) );
		if ( $missing ) { return self::error( 'clv_products', 'Algumas peças saíram do catálogo e foram retiradas da sua lista. Confira e envie novamente.', 409, array( 'missing' => $missing ) ); }
		if ( self::too_many_attempts() ) { return self::error( 'clv_limit', 'Muitas tentativas em pouco tempo. Tente novamente mais tarde.', 429 ); }

		if ( ! self::lock_day( $date ) ) { return self::error( 'clv_busy', 'A agenda está ocupada no momento. Tente novamente.', 503 ); }
		$table = $wpdb->prefix . 'clv_appointments';
		// A repeated request (lost connection, double click) returns the visit already stored.
		$existing = $key ? $wpdb->get_row( $wpdb->prepare( "SELECT starts_at FROM $table WHERE request_key = %s", $key ) ) : null;
		if ( $existing ) {
			$wpdb->query( 'ROLLBACK' );
			return self::confirmation( self::local( $existing->starts_at ) );
		}
		$settings = CLV_Settings::get();
		list( $earliest, $latest ) = self::window();
		$slot = null;
		foreach ( self::day_slots( $day, $settings ) as $candidate ) {
			if ( $candidate[0]->format( 'H:i' ) === $time && $candidate[0] >= $earliest && $candidate[0] <= $latest ) { $slot = $candidate; }
		}
		if ( ! $slot || ! self::is_free( $slot[0], $slot[1], self::occupied( $slot[0]->modify( '-1 day' ), $slot[1]->modify( '+1 day' ) ), $settings ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_slot', 'Esse horário acabou de ser ocupado. Escolha outro.', 409 );
		}
		$visit['source'] = CLV_Tracking::source( $input['source'] ?? '' ) ?: 'direto';
		$visit['campaign'] = CLV_Tracking::campaign( $input['campaign'] ?? '' );
		$id = self::store( $visit, $slot, 'pending', $ids, $key );
		if ( ! $id ) { return self::error( 'clv_storage', 'Não foi possível registrar a visita. Tente novamente.', 500 ); }
		do_action( 'clv_appointment_created', $id );
		return self::confirmation( $slot[0] );
	}

	private static function store( $visit, $slot, $status, $ids, $key = null, $user = 0 ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$stored = $wpdb->insert( $wpdb->prefix . 'clv_appointments', array_merge( $visit, array( 'starts_at' => self::utc( $slot[0] ), 'ends_at' => self::utc( $slot[1] ), 'status' => $status, 'request_key' => $key, 'created_by' => $user, 'created_at' => $now, 'updated_at' => $now ) ) );
		$id = (int) $wpdb->insert_id;
		foreach ( $ids as $product ) {
			$stored = $stored && $wpdb->insert( $wpdb->prefix . 'clv_appointment_products', array( 'appointment_id' => $id, 'product_id' => $product, 'product_name' => mb_substr( get_post( $product )->post_title, 0, 190 ), 'product_code' => mb_substr( (string) get_post_meta( $product, '_clv_code', true ), 0, 100 ) ) );
		}
		if ( ! $stored || false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			return 0;
		}
		return $id;
	}

	public static function staff_day( $date, $except = 0 ) {
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $day || $day->format( 'Y-m-d' ) !== $date ) { return self::error( 'clv_slot', 'Escolha uma data válida.', 400 ); }
		$settings = CLV_Settings::get();
		$visits = self::occupied( $day->modify( '-1 day' ), $day->modify( '+2 days' ), $except );
		$now = new DateTimeImmutable( 'now', wp_timezone() );
		$times = array();
		foreach ( self::day_slots( $day, $settings ) as $slot ) {
			if ( $slot[0] >= $now && self::is_free( $slot[0], $slot[1], $visits, $settings ) ) { $times[] = $slot[0]->format( 'H:i' ); }
		}
		return array( 'open' => (bool) self::open_ranges( $day, $settings ), 'times' => $times );
	}

	public static function week( DateTimeImmutable $monday ) {
		global $wpdb;
		$settings = CLV_Settings::get();
		$end = $monday->modify( '+7 days' );
		$busy = self::occupied( $monday->modify( '-1 day' ), $end->modify( '+1 day' ) );
		$visits = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}clv_appointments WHERE status <> 'cancelled' AND starts_at >= %s AND starts_at < %s ORDER BY starts_at ASC, id ASC", self::utc( $monday ), self::utc( $end ) ) );
		$now = new DateTimeImmutable( 'now', wp_timezone() );
		$week = array();
		for ( $day = $monday; $day < $end; $day = $day->modify( '+1 day' ) ) {
			$items = array();
			foreach ( self::day_slots( $day, $settings ) as $slot ) {
				if ( $slot[0] >= $now && self::is_free( $slot[0], $slot[1], $busy, $settings ) ) { $items[] = array( 'time' => $slot[0]->format( 'H:i' ), 'visit' => null ); }
			}
			$week[ $day->format( 'Y-m-d' ) ] = array( 'open' => (bool) self::open_ranges( $day, $settings ), 'items' => $items );
		}
		foreach ( $visits as $visit ) {
			$start = self::local( $visit->starts_at );
			$week[ $start->format( 'Y-m-d' ) ]['items'][] = array( 'time' => $start->format( 'H:i' ), 'visit' => $visit );
		}
		foreach ( $week as &$day ) { usort( $day['items'], function ( $a, $b ) { return array( $a['time'], ! $a['visit'], $a['visit']->id ?? 0 ) <=> array( $b['time'], ! $b['visit'], $b['visit']->id ?? 0 ); } ); }
		return $week;
	}

	public static function edit( $id, $input ) {
		global $wpdb;
		$visit = CLV_Appointments::find( $id );
		if ( ! $visit ) { return self::error( 'clv_visit', 'Agendamento não encontrado.', 404 ); }
		list( $clean, $errors ) = self::fields( $input );
		$same = (string) $clean['event_date'] === (string) $visit->event_date;
		if ( $same ) { unset( $errors['event_date'] ); }
		if ( $errors ) { return self::error( 'clv_fields', implode( ' ', str_replace( 'Informe seu nome.', 'Informe o nome da cliente.', $errors ) ), 400, array( 'fields' => $errors ) ); }
		if ( ! $same && CLV_Rentals::of( $id ) ) { return self::error( 'clv_event', 'Já existe peça reservada para a data do evento. Mude a data na reserva ou no resultado da visita.', 409 ); }
		$old = array_map( 'intval', wp_list_pluck( $visit->products, 'product_id' ) );
		$ids = array_values( array_unique( array_map( 'absint', $input['products'] ) ) );
		foreach ( array_diff( $ids, $old ) as $product ) {
			if ( CLV_Products::TYPE !== get_post_type( $product ) || 'publish' !== get_post_status( $product ) ) { return self::error( 'clv_products', 'Uma das peças não está mais publicada. Atualize a página.', 409 ); }
		}
		$table = $wpdb->prefix . 'clv_appointment_products';
		$wpdb->query( 'START TRANSACTION' );
		$stored = false !== $wpdb->update( $wpdb->prefix . 'clv_appointments', $clean + array( 'updated_at' => current_time( 'mysql', true ) ), array( 'id' => $id ) );
		foreach ( array_diff( $old, $ids ) as $product ) { $stored = $stored && false !== $wpdb->delete( $table, array( 'appointment_id' => $id, 'product_id' => $product ) ); }
		foreach ( array_diff( $ids, $old ) as $product ) { $stored = $stored && $wpdb->insert( $table, array( 'appointment_id' => $id, 'product_id' => $product, 'product_name' => mb_substr( get_post( $product )->post_title, 0, 190 ), 'product_code' => mb_substr( (string) get_post_meta( $product, '_clv_code', true ), 0, 100 ) ) ); }
		if ( ! $stored || false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_storage', 'Não foi possível salvar a visita. Tente novamente.', 500 );
		}
		return $id;
	}

	private static function staff_slot( $date, $time ) {
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $day || $day->format( 'Y-m-d' ) !== $date || ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time ) ) { return self::error( 'clv_slot', 'Escolha uma data e um horário.', 400 ); }
		if ( $date < current_time( 'Y-m-d' ) ) { return self::error( 'clv_slot', 'Escolha uma data a partir de hoje.', 400 ); }
		$start = self::at( $day, $time );
		return array( $start, $start->modify( '+' . (int) CLV_Settings::get()['duration'] . ' minutes' ) );
	}

	private static function conflict( $slot, $except = 0 ) {
		$settings = CLV_Settings::get();
		if ( ! self::is_free( $slot[0], $slot[1], self::occupied( $slot[0]->modify( '-1 day' ), $slot[1]->modify( '+1 day' ), $except ), $settings ) ) { return 'Já existe visita nesse horário ou muito perto dele.'; }
		foreach ( self::open_ranges( $slot[0]->setTime( 0, 0 ), $settings ) as $range ) {
			if ( $slot[0] >= $range[0] && $slot[1] <= $range[1] ) { return ''; }
		}
		return 'A loja está fechada em parte desse horário.';
	}

	public static function schedule( $input ) {
		global $wpdb;
		list( $visit, $errors ) = self::fields( $input );
		if ( $errors ) { return self::error( 'clv_fields', implode( ' ', str_replace( 'Informe seu nome.', 'Informe o nome da cliente.', $errors ) ), 400, array( 'fields' => $errors ) ); }
		$slot = self::staff_slot( $input['date'], $input['time'] );
		if ( is_wp_error( $slot ) ) { return $slot; }
		$ids = array_values( array_unique( array_map( 'absint', $input['products'] ) ) );
		foreach ( $ids as $id ) {
			if ( CLV_Products::TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) { return self::error( 'clv_products', 'Uma das peças não está mais publicada. Atualize a página.', 409 ); }
		}
		$visit['source'] = isset( CLV_Tracking::manual_sources()[ $input['source'] ] ) ? $input['source'] : 'outros';
		if ( ! self::lock_day( $input['date'] ) ) { return self::error( 'clv_busy', 'A agenda está ocupada no momento. Tente novamente.', 503 ); }
		$conflict = $input['force'] ? '' : self::conflict( $slot );
		if ( $conflict ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_conflict', $conflict, 409 );
		}
		$id = self::store( $visit, $slot, 'confirmed', $ids, null, get_current_user_id() );
		if ( ! $id ) { return self::error( 'clv_storage', 'Não foi possível registrar a visita. Tente novamente.', 500 ); }
		do_action( 'clv_appointment_scheduled', $id );
		return $id;
	}

	public static function reschedule( $id, $date, $time, $force = false ) {
		global $wpdb;
		$table = $wpdb->prefix . 'clv_appointments';
		$slot = self::staff_slot( $date, $time );
		if ( is_wp_error( $slot ) ) { return $slot; }
		if ( ! self::lock_day( $date ) ) { return self::error( 'clv_busy', 'A agenda está ocupada no momento. Tente novamente.', 503 ); }
		$visit = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d FOR UPDATE", $id ) );
		if ( ! $visit || ! in_array( $visit->status, array( 'pending', 'confirmed', 'missed' ), true ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_state', 'Esta visita não pode ser remarcada. Atualize a página.', 409 );
		}
		if ( self::utc( $slot[0] ) === $visit->starts_at ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_slot', 'A visita já está nesse horário. Escolha outro.', 400 );
		}
		$conflict = $force ? '' : self::conflict( $slot, $id );
		if ( $conflict ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_conflict', $conflict, 409 );
		}
		$updated = $wpdb->update( $table, array( 'starts_at' => self::utc( $slot[0] ), 'ends_at' => self::utc( $slot[1] ), 'status' => 'confirmed', 'updated_at' => current_time( 'mysql', true ) ), array( 'id' => $id ) );
		if ( false === $updated || false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_storage', 'Não foi possível remarcar a visita.', 500 );
		}
		do_action( 'clv_appointment_rescheduled', $id, $visit->starts_at );
		return true;
	}

	private static function confirmation( DateTimeImmutable $start ) {
		$response = rest_ensure_response( array( 'date' => $start->format( 'Y-m-d' ), 'time' => $start->format( 'H:i' ) ) );
		$response->set_status( 201 );
		return $response;
	}

	/* Status changes from the administration */

	public static function transitions() {
		return array( 'pending' => array( 'confirmed', 'cancelled' ), 'confirmed' => array( 'completed', 'cancelled' ), 'cancelled' => array( 'pending' ), 'completed' => array( 'confirmed' ), 'missed' => array( 'confirmed' ) );
	}

	public static function next_statuses( $visit ) {
		if ( in_array( $visit->status, array( 'pending', 'confirmed' ), true ) && $visit->starts_at <= current_time( 'mysql', true ) ) { return array( 'completed', 'missed', 'cancelled' ); }
		return self::transitions()[ $visit->status ] ?? array();
	}

	public static function set_status( $id, $status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'clv_appointments';
		$query = $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id );
		$visit = $wpdb->get_row( $query );
		if ( ! $visit ) { return self::error( 'clv_visit', 'Agendamento não encontrado.', 404 ); }
		if ( ! self::lock_day( self::local( $visit->starts_at )->format( 'Y-m-d' ) ) ) { return self::error( 'clv_busy', 'A agenda está ocupada no momento. Tente novamente.', 503 ); }
		$visit = $wpdb->get_row( $query . ' FOR UPDATE' );
		if ( ! $visit || ! in_array( $status, self::next_statuses( $visit ), true ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_state', 'O status deste agendamento mudou. Atualize a página.', 409 );
		}
		if ( 'cancelled' === $visit->status ) {
			$start = self::local( $visit->starts_at );
			$end = self::local( $visit->ends_at );
			if ( ! self::is_free( $start, $end, self::occupied( $start->modify( '-1 day' ), $end->modify( '+1 day' ), $id ), CLV_Settings::get() ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'clv_slot', 'Esse horário já foi ocupado por outra visita.', 409 );
			}
		}
		$changes = array( 'status' => $status, 'updated_at' => current_time( 'mysql', true ) );
		$cleared = true;
		if ( 'completed' === $visit->status ) {
			$changes = array_merge( $changes, array( 'outcome' => '', 'outcome_reason' => '', 'outcome_notes' => null, 'outcome_at' => null ) );
			$cleared = CLV_Deals::clear( $id );
		}
		$updated = $cleared ? $wpdb->update( $table, $changes, array( 'id' => $id ) ) : false;
		if ( false === $updated || false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'clv_storage', 'Não foi possível alterar o agendamento.', 500 );
		}
		do_action( 'clv_appointment_status_changed', $id, $status, $visit->status );
		return true;
	}
}
