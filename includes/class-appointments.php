<?php
defined( 'ABSPATH' ) || exit;

/** Reads visits for the administration and notifications. Writes live in CLV_Booking. */
final class CLV_Appointments {
	const PER_PAGE = 20;

	public static function statuses() {
		return array( 'pending' => 'Pendente', 'confirmed' => 'Confirmado', 'cancelled' => 'Cancelado', 'completed' => 'Concluído', 'missed' => 'Não compareceu' );
	}

	public static function badge( $visit ) {
		if ( 'completed' === $visit->status && isset( CLV_Deals::outcomes()[ $visit->outcome ] ) ) { return array( CLV_Deals::outcomes()[ $visit->outcome ], $visit->outcome ); }
		return array( self::statuses()[ $visit->status ] ?? $visit->status, $visit->status );
	}

	public static function periods() {
		return array( 'upcoming' => 'Próximas', 'today' => 'Hoje', 'past' => 'Anteriores', 'all' => 'Todas as datas' );
	}

	public static function pending_count() {
		global $wpdb;
		$today = ( new DateTimeImmutable( 'today', wp_timezone() ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}clv_appointments WHERE status = 'pending' AND starts_at >= %s", $today ) );
	}

	private static function overdue_sql() {
		global $wpdb;
		return $wpdb->prepare( "((status IN ('pending', 'confirmed') AND ends_at < %s) OR (status = 'completed' AND outcome = ''))", current_time( 'mysql', true ) );
	}

	public static function overdue_count() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}clv_appointments WHERE " . self::overdue_sql() );
	}

	public static function when( $mysql_utc ) {
		$date = CLV_Booking::local( $mysql_utc );
		return $date->format( 'd/m/Y' ) . ' (' . self::weekday( $date ) . '), ' . $date->format( 'H:i' );
	}

	public static function weekday( DateTimeImmutable $date ) {
		return array( 'domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado' )[ (int) $date->format( 'w' ) ];
	}

	public static function event( $visit ) {
		return implode( ' · ', array_filter( array( $visit->event_type, $visit->event_date ? mysql2date( 'd/m/Y', $visit->event_date ) : '', $visit->event_place ) ) );
	}

	/** wa.me link; Brazilian numbers are stored without the country code. */
	public static function whatsapp( $phone ) {
		$digits = preg_replace( '/\D/', '', $phone );
		return 'https://wa.me/' . ( 0 === strpos( $phone, '+' ) ? '' : '55' ) . $digits;
	}

	public static function first_name( $name ) {
		$first = (string) strtok( trim( $name ), ' ' );
		return mb_strtoupper( $first ) === $first || mb_strtolower( $first ) === $first ? mb_convert_case( $first, MB_CASE_TITLE, 'UTF-8' ) : $first;
	}

	private static function near( $mysql_utc ) {
		$start = CLV_Booking::local( $mysql_utc );
		$date = $start->format( 'Y-m-d' );
		$today = current_time( 'Y-m-d' );
		return array( $today => 'hoje', CLV_Rentals::shift( $today, 1 ) => 'amanhã' )[ $date ] ?? CLV_Rentals::when( $date );
	}

	public static function soon( $mysql_utc ) {
		$text = self::near( $mysql_utc );
		return mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 ) . ', às ' . CLV_Booking::local( $mysql_utc )->format( 'H:i' );
	}

	public static function message( $visit ) {
		$url = self::whatsapp( $visit->customer_phone );
		$when = self::near( $visit->starts_at );
		$time = CLV_Booking::local( $visit->starts_at )->format( 'H:i' );
		$future = $visit->starts_at > current_time( 'mysql', true );
		$label = '';
		if ( $future && 'pending' === $visit->status ) { $label = 'Responder no WhatsApp'; $text = "Recebemos seu pedido de visita para $when, às $time. Posso confirmar?"; }
		elseif ( $future && 'confirmed' === $visit->status ) { $label = 'Lembrar da visita'; $text = "Passando para lembrar que sua visita está marcada para $when, às $time. Te esperamos!"; }
		elseif ( 'missed' === $visit->status ) { $label = 'Convidar para remarcar'; $text = 'Sentimos sua falta na visita. Quer que eu veja outro horário para você?'; }
		elseif ( 'completed' === $visit->status && 'deciding' === $visit->outcome ) { $label = 'Retomar o contato'; $text = 'Foi muito bom receber você na loja! Ficou alguma dúvida sobre as peças que você provou? Se quiser, vejo um horário para você voltar.'; }
		if ( ! $label ) { return array( 'Abrir WhatsApp', $url ); }
		return array( $label, $url . '?text=' . rawurlencode( 'Oi, ' . self::first_name( $visit->customer_name ) . '! Aqui é da ' . html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . '. ' . $text ) );
	}

	public static function history( $visit ) {
		global $wpdb;
		return $visit->customer_phone ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}clv_appointments WHERE customer_phone = %s AND id <> %d ORDER BY starts_at DESC LIMIT 5", $visit->customer_phone, $visit->id ) ) : array();
	}

	public static function desk() {
		$now = current_time( 'mysql', true );
		$pick = function ( $result, $keep ) {
			$result['visits'] = array_values( array_filter( $result['visits'], $keep ) );
			return $result + array( 'total' => count( $result['visits'] ) );
		};
		$overdue = self::search( 'overdue', 'all', '', 1 );
		return array(
			'pending' => $pick( self::search( 'pending', 'upcoming', '', 1 ), function ( $visit ) use ( $now ) { return $visit->starts_at > $now; } ),
			'today' => $pick( self::search( 'confirmed', 'today', '', 1 ), function ( $visit ) use ( $now ) { return $visit->ends_at >= $now; } ),
			'overdue' => $overdue + array( 'total' => $overdue['counts']['overdue'] ),
		);
	}

	public static function find( $id ) {
		global $wpdb;
		$visit = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}clv_appointments WHERE id = %d", $id ) );
		if ( $visit ) {
			$visit->products = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}clv_appointment_products WHERE appointment_id = %d ORDER BY id ASC", $id ) );
		}
		return $visit;
	}

	/** Filtered page of visits, plus totals per status for the same period and search. */
	public static function search( $status, $period, $search, $page, $only = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'clv_appointments';
		$where = array( '1 = 1' );
		$utc = new DateTimeZone( 'UTC' );
		$today = new DateTimeImmutable( 'today', wp_timezone() );
		$start = $today->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		$end = $today->modify( '+1 day' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		if ( 'upcoming' === $period ) { $where[] = $wpdb->prepare( 'starts_at >= %s', $start ); }
		if ( 'past' === $period ) { $where[] = $wpdb->prepare( 'starts_at < %s', $start ); }
		if ( 'today' === $period ) { $where[] = $wpdb->prepare( 'starts_at >= %s AND starts_at < %s', $start, $end ); }
		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			$matches = $wpdb->prepare( '(customer_name LIKE %s OR customer_phone LIKE %s OR customer_email LIKE %s)', $like, $like, $like );
			$where[] = $matches;
		}
		if ( '' !== $only ) { $where[] = $only; }
		$conditions = implode( ' AND ', $where ); // Every part above is prepared.
		$counts = array_fill_keys( array_keys( self::statuses() ), 0 );
		foreach ( $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM $table WHERE $conditions GROUP BY status" ) as $row ) { $counts[ $row->status ] = (int) $row->total; }
		$counts['all'] = array_sum( $counts );
		$overdue = self::overdue_sql() . ( '' !== $search ? ' AND ' . $matches : '' );
		$counts['overdue'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $overdue" );
		$deciding = "status = 'completed' AND outcome = 'deciding'" . ( '' !== $search ? ' AND ' . $matches : '' );
		$counts['deciding'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $deciding" );
		$total = $counts[ $status ];
		if ( in_array( $status, array( 'overdue', 'deciding' ), true ) ) {
			$conditions = 'overdue' === $status ? $overdue : $deciding;
		} elseif ( 'all' !== $status ) { $conditions .= $wpdb->prepare( ' AND status = %s', $status ); }
		$pages = max( 1, (int) ceil( $total / self::PER_PAGE ) );
		$page = min( $pages, max( 1, $page ) );
		$order = in_array( $status, array( 'overdue', 'deciding' ), true ) || in_array( $period, array( 'past', 'all' ), true ) ? 'DESC' : 'ASC';
		$visits = $wpdb->get_results( "SELECT * FROM $table WHERE $conditions ORDER BY starts_at $order, id $order LIMIT " . self::PER_PAGE . ' OFFSET ' . ( $page - 1 ) * self::PER_PAGE );
		$products = array();
		$pieces = array();
		if ( $visits ) {
			$ids = implode( ',', array_map( 'absint', wp_list_pluck( $visits, 'id' ) ) );
			foreach ( $wpdb->get_results( "SELECT appointment_id, product_id, product_name FROM {$wpdb->prefix}clv_appointment_products WHERE appointment_id IN ($ids) ORDER BY id ASC" ) as $row ) { $products[ $row->appointment_id ][] = $row->product_name; $pieces[ $row->appointment_id ][] = (int) $row->product_id; }
		}
		return compact( 'visits', 'products', 'pieces', 'counts', 'page', 'pages' );
	}
}
