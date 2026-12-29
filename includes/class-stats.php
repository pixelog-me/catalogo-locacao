<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Stats {
	const MONTHS = array( 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez' );
	const DAYS = array( 'dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb' );

	public static function boot() {
		add_action( 'admin_post_clv_export', array( __CLASS__, 'export' ) );
	}

	public static function periods() {
		return array( '7' => '7 dias', '30' => '30 dias', '90' => '90 dias', '365' => '12 meses' );
	}

	private static function utc( DateTimeImmutable $date ) {
		return $date->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	private static function today() {
		return new DateTimeImmutable( 'today', wp_timezone() );
	}

	private static function range( $period ) {
		$to = self::today()->modify( '+1 day' );
		if ( '365' === $period ) {
			$from = self::today()->modify( 'first day of this month' )->modify( '-11 months' );
			return array( $from, $to, $from->modify( '-12 months' ) );
		}
		$days = '90' === $period ? 91 : (int) $period;
		$from = $to->modify( "-$days days" );
		return array( $from, $to, $from->modify( "-$days days" ) );
	}

	private static function count( $where, $from, $to, $column ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}clv_appointments WHERE $where AND $column >= %s AND $column < %s", self::utc( $from ), self::utc( $to ) ) );
	}

	private static function asked( $from, $to ) { return self::count( 'created_by = 0', $from, $to, 'created_at' ); }
	private static function came( $from, $to ) { return self::count( "status = 'completed'", $from, $to, 'starts_at' ); }
	private static function won( $from, $to ) { return self::count( "outcome = 'won'", $from, $to, 'outcome_at' ); }

	private static function value( $from, $to ) {
		global $wpdb;
		return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount), 0) FROM {$wpdb->prefix}clv_deals WHERE closed_at >= %s AND closed_at < %s", self::utc( $from ), self::utc( $to ) ) );
	}

	public static function trend( $now, $before, $percent = false ) {
		if ( $now == $before ) { return array( '', 'igual ao período anterior' ); }
		$up = $now > $before;
		$amount = $percent ? ( $before > 0 ? round( abs( $now - $before ) / $before * 100 ) . '%' : '' ) : number_format_i18n( abs( $now - $before ) );
		return array( $up ? 'up' : 'down', '' === $amount ? 'subiu' : $amount . ( $up ? ' a mais' : ' a menos' ) );
	}

	private static function rate( $won, $came ) {
		return $came ? min( 100, (int) round( $won / $came * 100 ) ) : 0;
	}

	public static function pieces( $from, $to ) {
		global $wpdb;
		$p = $wpdb->prefix;
		$rows = array();
		$blank = array( 'views' => 0, 'picks' => 0, 'tried' => 0, 'won' => 0, 'value' => 0.0 );
		$add = function ( $id, $key, $value ) use ( &$rows, $blank ) {
			$id = (int) $id;
			if ( ! isset( $rows[ $id ] ) ) { $rows[ $id ] = $blank; }
			$rows[ $id ][ $key ] += $value;
		};
		foreach ( get_posts( array( 'post_type' => CLV_Products::TYPE, 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids' ) ) as $id ) { $rows[ $id ] = $blank; }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT product_id, type, SUM(total) AS n FROM {$p}clv_events WHERE product_id > 0 AND day >= %s AND day < %s GROUP BY product_id, type", $from->format( 'Y-m-d' ), $to->format( 'Y-m-d' ) ) ) as $row ) { $add( $row->product_id, 'product' === $row->type ? 'views' : 'picks', (int) $row->n ); }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT i.product_id, COUNT(*) AS n FROM {$p}clv_appointment_products i INNER JOIN {$p}clv_appointments a ON a.id = i.appointment_id WHERE a.status = 'completed' AND a.starts_at >= %s AND a.starts_at < %s GROUP BY i.product_id", self::utc( $from ), self::utc( $to ) ) ) as $row ) { $add( $row->product_id, 'tried', (int) $row->n ); }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT product_id, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total FROM {$p}clv_deals WHERE product_id > 0 AND closed_at >= %s AND closed_at < %s GROUP BY product_id", self::utc( $from ), self::utc( $to ) ) ) as $row ) { $add( $row->product_id, 'won', (int) $row->n ); $add( $row->product_id, 'value', (float) $row->total ); }
		_prime_post_caches( array_keys( $rows ) );
		$out = array();
		foreach ( $rows as $id => $row ) {
			$post = get_post( $id );
			if ( ! $post || CLV_Products::TYPE !== $post->post_type ) { continue; }
			$terms = get_the_terms( $post, CLV_Products::CATEGORY );
			$out[] = array_merge( $row, array( 'id' => $id, 'name' => $post->post_title, 'editable' => 'trash' !== $post->post_status, 'category' => $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '', 'image' => (string) get_the_post_thumbnail_url( $post, 'thumbnail' ) ) );
		}
		usort( $out, function ( $a, $b ) { return array( $b['won'], $b['picks'], $b['views'], $a['name'] ) <=> array( $a['won'], $a['picks'], $a['views'], $b['name'] ); } );
		$views = array_column( $out, 'views' );
		sort( $views );
		$size = count( $views );
		$median = $size ? ( $views[ (int) floor( ( $size - 1 ) / 2 ) ] + $views[ (int) ceil( ( $size - 1 ) / 2 ) ] ) / 2 : 0;
		$enough = $size >= 4 && $median >= 20;
		$best = $out ? max( array_column( $out, 'won' ) ) : 0;
		foreach ( $out as &$row ) {
			if ( $enough && $row['views'] < $median && $row['won'] >= 2 && $row['won'] >= $row['tried'] / 2 ) { $row['signal'] = 'promote'; }
			elseif ( $best >= 2 && $row['won'] === $best ) { $row['signal'] = 'best'; }
			elseif ( $enough && $row['views'] > $median && $row['picks'] < $row['views'] * .05 && $row['won'] * 3 <= $best ) { $row['signal'] = 'review'; }
			else { $row['signal'] = $enough ? 'normal' : 'few'; }
		}
		unset( $row );
		return $out;
	}

	private static function buckets( $period, $from ) {
		$buckets = array();
		$count = array( '7' => 7, '30' => 30, '90' => 13, '365' => 12 )[ $period ];
		for ( $i = 0; $i < $count; $i++ ) {
			if ( '365' === $period ) {
				$date = $from->modify( "+$i months" );
				$month = self::MONTHS[ (int) $date->format( 'n' ) - 1 ];
				$buckets[] = array( 'short' => $month, 'long' => $month . ' de ' . $date->format( 'Y' ), 'start' => $date->format( 'Y-m-d' ) );
			} elseif ( '90' === $period ) {
				$date = $from->modify( '+' . $i * 7 . ' days' );
				$buckets[] = array( 'short' => $i % 2 ? '' : $date->format( 'd/m' ), 'long' => $date->format( 'd/m' ) . ' a ' . $date->modify( '+6 days' )->format( 'd/m' ), 'start' => $date->format( 'Y-m-d' ) );
			} else {
				$date = $from->modify( "+$i days" );
				$day = self::DAYS[ (int) $date->format( 'w' ) ];
				$buckets[] = array( 'short' => '7' === $period ? ( $i === $count - 1 ? 'hoje' : $day ) : ( ( $count - 1 - $i ) % 5 ? '' : $date->format( 'd/m' ) ), 'long' => $day . ', ' . $date->format( 'd/m' ), 'start' => $date->format( 'Y-m-d' ) );
			}
		}
		return $buckets;
	}

	private static function spread( $buckets, $dates ) {
		$starts = array_column( $buckets, 'start' );
		$out = array_fill( 0, count( $starts ), 0 );
		foreach ( $dates as $date => $total ) {
			$i = count( $starts ) - 1;
			while ( $i > 0 && $date < $starts[ $i ] ) { --$i; }
			$out[ $i ] += $total;
		}
		return $out;
	}

	private static function local_dates( $column, $where, $from, $to ) {
		global $wpdb;
		$dates = array();
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT $column FROM {$wpdb->prefix}clv_appointments WHERE $where AND $column >= %s AND $column < %s", self::utc( $from ), self::utc( $to ) ) ) as $value ) {
			$date = CLV_Booking::local( $value )->format( 'Y-m-d' );
			$dates[ $date ] = ( $dates[ $date ] ?? 0 ) + 1;
		}
		return $dates;
	}

	private static function by( $field, $where, $column, $from, $to ) {
		global $wpdb;
		$out = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT $field AS name, COUNT(*) AS n FROM {$wpdb->prefix}clv_appointments WHERE $where AND $column >= %s AND $column < %s GROUP BY $field", self::utc( $from ), self::utc( $to ) ) ) as $row ) { $out[ $row->name ] = (int) $row->n; }
		return $out;
	}

	public static function report( $period ) {
		global $wpdb;
		list( $from, $to, $before ) = self::range( $period );
		$table = $wpdb->prefix . 'clv_events';
		$days = array( $from->format( 'Y-m-d' ), $to->format( 'Y-m-d' ) );
		$events = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT type, SUM(total) AS n FROM $table WHERE day >= %s AND day < %s GROUP BY type", $days ) ) as $row ) { $events[ $row->type ] = (int) $row->n; }
		$visits = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(total) AS n FROM $table WHERE type = 'visit' AND day >= %s AND day < %s GROUP BY day", $days ) ) as $row ) { $visits[ $row->day ] = (int) $row->n; }
		$asked = self::asked( $from, $to );
		$came = self::came( $from, $to );
		$won = self::won( $from, $to );
		$value = self::value( $from, $to );
		$old_came = self::came( $before, $from );
		$old_won = self::won( $before, $from );
		$buckets = self::buckets( $period, $from );
		$origins = array();
		$asked_by = self::by( 'source', '1 = 1', 'created_at', $from, $to );
		$won_by = self::by( 'source', "outcome = 'won'", 'outcome_at', $from, $to );
		foreach ( array_unique( array_merge( array_keys( $asked_by ), array_keys( $won_by ) ) ) as $source ) {
			$label = '' === $source ? 'Sem registro' : CLV_Tracking::label( $source );
			$origins[] = array( $label, $won_by[ $source ] ?? 0, $asked_by[ $source ] ?? 0 );
		}
		usort( $origins, function ( $a, $b ) { return array( $b[1], $b[2] ) <=> array( $a[1], $a[2] ); } );
		$reasons = array();
		foreach ( self::by( 'outcome_reason', "outcome = 'lost'", 'outcome_at', $from, $to ) as $key => $n ) { $reasons[] = array( CLV_Deals::reasons()[ $key ] ?? $key, $n ); }
		$clicks = array();
		foreach ( array( 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'pinterest' => 'Pinterest', 'youtube' => 'YouTube', 'maps' => 'Mapa' ) as $key => $label ) { if ( ! empty( $events[ 'click_' . $key ] ) ) { $clicks[] = array( $label, $events[ 'click_' . $key ] ); } }
		$order = function ( $a, $b ) { return $b[1] <=> $a[1]; };
		usort( $reasons, $order );
		usort( $clicks, $order );
		return array(
			'period' => $period, 'asked' => $asked, 'came' => $came, 'won' => $won, 'value' => $value, 'rate' => self::rate( $won, $came ),
			'trends' => array( self::trend( $value, self::value( $before, $from ), true ), self::trend( $won, $old_won ), self::trend( $came, $old_came ), self::trend( self::rate( $won, $came ), self::rate( $old_won, $old_came ) ) ),
			'buckets' => $buckets,
			'series' => array( 'visits' => self::spread( $buckets, $visits ), 'asked' => self::spread( $buckets, self::local_dates( 'created_at', 'created_by = 0', $from, $to ) ), 'won' => self::spread( $buckets, self::local_dates( 'outcome_at', "outcome = 'won'", $from, $to ) ) ),
			'funnel' => array( array( 'Entraram no site', $events['visit'] ?? 0 ), array( 'Abriram o catálogo', $events['catalog'] ?? 0 ), array( 'Viram uma peça', $events['viewer'] ?? 0 ), array( 'Escolheram peças', $events['picker'] ?? 0 ), array( 'Pediram visita', $asked ), array( 'Compareceram', $came ), array( 'Fecharam', $won ) ),
			'origins' => $origins, 'reasons' => $reasons, 'clicks' => $clicks, 'pieces' => self::pieces( $from, $to ),
			'since' => $wpdb->get_var( "SELECT MIN(day) FROM $table" ),
		);
	}

	public static function tips( $report ) {
		$tips = array();
		$pick = function ( $signal, $compare ) use ( $report ) {
			$rows = array_values( array_filter( $report['pieces'], function ( $row ) use ( $signal ) { return $signal === $row['signal']; } ) );
			usort( $rows, $compare );
			return $rows[0] ?? null;
		};
		$promote = $pick( 'promote', function ( $a, $b ) { return array( $b['won'], $a['views'] ) <=> array( $a['won'], $b['views'] ); } );
		$review = $pick( 'review', function ( $a, $b ) { return $b['views'] <=> $a['views']; } );
		if ( $promote ) { $tips[] = array( 'trending-up', 'Vale divulgar', $promote['name'], sprintf( 'Foi pouco vista, mas fechou %d vezes no período.', $promote['won'] ) ); }
		if ( $review ) { $tips[] = array( 'eye', 'Vale rever', $review['name'], sprintf( '%s pessoas viram e só %s %s. Confira a foto e o preço.', number_format_i18n( $review['views'] ), number_format_i18n( $review['picks'] ), 1 === $review['picks'] ? 'escolheu' : 'escolheram' ) ); }
		$origin = $report['origins'][0] ?? null;
		if ( $origin && $origin[1] && 'Sem registro' !== $origin[0] ) { $tips[] = array( 'map-pin', 'Melhor origem', $origin[0], sprintf( 'Trouxe %d de %d %s no período.', $origin[1], $report['won'], 1 === $report['won'] ? 'fechamento' : 'fechamentos' ) ); }
		return $tips;
	}

	public static function home() {
		global $wpdb;
		$table = $wpdb->prefix . 'clv_appointments';
		$today = self::today();
		$tomorrow = $today->modify( '+1 day' );
		$now = current_time( 'mysql', true );
		$month = $today->modify( 'first day of this month' );
		$last = $month->modify( '-1 month' );
		$until = min( $last->modify( '+' . ( (int) $today->format( 'j' ) ) . ' days' ), $month );
		$asks = CLV_Appointments::search( 'pending', 'upcoming', '', 1 );
		$oldest = $wpdb->get_var( $wpdb->prepare( "SELECT MIN(created_at) FROM $table WHERE status = 'pending' AND starts_at >= %s", self::utc( $today ) ) );
		$won = self::won( $month, $tomorrow );
		$visits = array();
		$first = $month->modify( '-2 months' );
		$end = $month->modify( '+7 months' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE status <> 'cancelled' AND starts_at >= %s AND starts_at < %s ORDER BY starts_at ASC, id ASC LIMIT 2000", self::utc( $first ), self::utc( $end ) ) );
		$pieces = array();
		if ( $rows ) {
			$ids = implode( ',', array_map( 'absint', wp_list_pluck( $rows, 'id' ) ) );
			foreach ( $wpdb->get_results( "SELECT appointment_id, product_id FROM {$wpdb->prefix}clv_appointment_products WHERE appointment_id IN ($ids) ORDER BY id ASC" ) as $item ) { $pieces[ $item->appointment_id ][] = (int) $item->product_id; }
		}
		$next = null;
		foreach ( $rows as $row ) {
			$start = CLV_Booking::local( $row->starts_at );
			$date = $start->format( 'Y-m-d' );
			$items = $pieces[ $row->id ] ?? array();
			$images = array();
			foreach ( array_slice( $items, 0, 3 ) as $id ) { $image = get_the_post_thumbnail_url( $id, 'thumbnail' ); if ( $image ) { $images[] = $image; } }
			$past = $row->ends_at < $now;
			$missing = ( $past && in_array( $row->status, array( 'pending', 'confirmed' ), true ) ) || ( 'completed' === $row->status && '' === $row->outcome );
			$is_next = ! $next && $row->starts_at >= $now && in_array( $row->status, array( 'pending', 'confirmed' ), true );
			$visit = array( 'id' => (int) $row->id, 'time' => $start->format( 'H:i' ), 'name' => $row->customer_name, 'detail' => implode( ' · ', array_filter( array( $row->event_type, $items ? count( $items ) . ( 1 === count( $items ) ? ' peça' : ' peças' ) : '' ) ) ), 'images' => $images, 'past' => $past, 'missing' => $missing, 'next' => $is_next, 'badge' => CLV_Appointments::badge( $row ) );
			if ( $is_next ) { $next = array( 'start' => $start, 'name' => $row->customer_name ); }
			$visits[ $date ][] = $visit;
		}
		$week_from = $today->modify( '-6 days' );
		$buckets = self::buckets( '7', $week_from );
		$products = function ( $args ) { return ( new WP_Query( array_merge( array( 'post_type' => CLV_Products::TYPE, 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' ), $args ) ) )->found_posts; };
		$pieces_month = array_values( array_filter( self::pieces( $today->modify( '-29 days' ), $tomorrow ), function ( $row ) { return $row['won'] || $row['picks'] || $row['views'] || $row['tried']; } ) );
		return array(
			'asks' => array_slice( $asks['visits'], 0, 4 ), 'ask_products' => $asks['products'], 'pending' => $asks['counts']['pending'], 'oldest' => $oldest, 'visits' => $visits, 'today' => $today->format( 'Y-m-d' ), 'next' => $next,
			'deciding' => CLV_Appointments::search( 'deciding', 'all', '', 1 )['counts']['deciding'],
			'won' => $won, 'won_trend' => self::trend( $won, self::won( $last, $until ) ), 'value' => self::value( $month, $tomorrow ),
			'week' => $buckets, 'week_values' => self::spread( $buckets, self::local_dates( 'created_at', 'created_by = 0', $week_from, $tomorrow ) ),
			'pieces' => array_slice( $pieces_month, 0, 4 ), 'overdue' => CLV_Appointments::overdue_count(), 'late' => CLV_Rentals::late_count(), 'due' => CLV_Rentals::due_count(),
			'no_photo' => $products( array( 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ) ) ), 'no_category' => $products( array( 'tax_query' => array( array( 'taxonomy' => CLV_Products::CATEGORY, 'operator' => 'NOT EXISTS' ) ) ) ),
		);
	}

	public static function waiting( $mysql_utc ) {
		$minutes = max( 1, (int) floor( ( time() - strtotime( $mysql_utc . ' UTC' ) ) / 60 ) );
		if ( $minutes < 60 ) { return $minutes . ( 1 === $minutes ? ' minuto' : ' minutos' ); }
		$hours = (int) floor( $minutes / 60 );
		if ( $hours < 24 ) { return $hours . ( 1 === $hours ? ' hora' : ' horas' ); }
		$days = (int) floor( $hours / 24 );
		return $days . ( 1 === $days ? ' dia' : ' dias' );
	}

	public static function export() {
		if ( ! current_user_can( CLV_Access::CAP ) ) { wp_die( 'Acesso não autorizado.', '', array( 'response' => 403 ) ); }
		check_admin_referer( 'clv_export' );
		$period = isset( $_GET['periodo'] ) && is_string( $_GET['periodo'] ) && isset( self::periods()[ $_GET['periodo'] ] ) ? $_GET['periodo'] : '30';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="estatisticas-' . ( '365' === $period ? '12-meses' : $period . '-dias' ) . '-' . current_time( 'Y-m-d' ) . '.csv"' );
		echo self::csv( self::report( $period ) );
		exit;
	}

	public static function csv( $report ) {
		$safe = function ( $value ) { return is_string( $value ) && preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value; };
		$rows = array( array( 'Período', self::periods()[ $report['period'] ] ), array( 'Valor fechado', number_format( $report['value'], 2, ',', '' ) ), array( 'Fechamentos', $report['won'] ), array( 'Visitas realizadas', $report['came'] ), array( 'Pedidos de visita pelo site', $report['asked'] ), array(), array( 'Etapa', 'Pessoas' ) );
		$rows = array_merge( $rows, $report['funnel'], array( array(), array( 'Origem', 'Fechamentos', 'Pedidos' ) ), $report['origins'], array( array(), array( 'Motivo de não fechar', 'Visitas' ) ), $report['reasons'], array( array(), array( 'Contato', 'Cliques' ) ), $report['clicks'], array( array(), array( 'Peça', 'Categoria', 'Vistas', 'Escolhidas', 'Provadas', 'Fechou', 'Valor' ) ) );
		foreach ( $report['pieces'] as $row ) { $rows[] = array( $row['name'], $row['category'], $row['views'], $row['picks'], $row['tried'], $row['won'], number_format( $row['value'], 2, ',', '' ) ); }
		$file = fopen( 'php://temp', 'r+' );
		foreach ( $rows as $row ) { fputcsv( $file, array_map( $safe, $row ), ';', '"', '\\' ); }
		rewind( $file );
		$csv = stream_get_contents( $file );
		fclose( $file );
		return "\xEF\xBB\xBF" . $csv;
	}
}
