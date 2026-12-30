<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Stats {
	const MONTHS = array( 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez' );
	const DAYS = array( 'dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb' );
	const FULL = array( 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' );
	const IDLE_DAYS = 60;

	public static function boot() {
		add_action( 'admin_post_clv_export', array( __CLASS__, 'export' ) );
	}

	public static function periods() {
		return array( 'mes' => 'Este mês', 'passado' => 'Mês passado', '7' => 'Últimos 7 dias', '30' => 'Últimos 30 dias', '90' => 'Últimos 90 dias', '365' => 'Últimos 12 meses' );
	}

	public static function views() {
		return array( 'resumo' => 'Resumo', 'clientes' => 'Clientes', 'pecas' => 'Peças' );
	}

	public static function period( $value ) {
		$month = is_string( $value ) && preg_match( '/^20\d\d-(?:0[1-9]|1[0-2])$/D', $value ) && $value <= current_time( 'Y-m' );
		return is_string( $value ) && ( $month || isset( self::periods()[ $value ] ) ) ? $value : '30';
	}

	public static function months() {
		global $wpdb;
		$p = $wpdb->prefix;
		$dates = array_filter( array( $wpdb->get_var( "SELECT MIN(LEAST(created_at, starts_at)) FROM {$p}clv_appointments" ), $wpdb->get_var( "SELECT MIN(day) FROM {$p}clv_events" ), $wpdb->get_var( "SELECT MIN(starts_on) FROM {$p}clv_rentals" ) ) );
		$month = self::today()->modify( 'first day of this month' )->modify( '-2 months' );
		$first = $dates ? substr( min( $dates ), 0, 7 ) : '';
		$out = array();
		while ( $first && $month->format( 'Y-m' ) >= $first && count( $out ) < 60 ) {
			$out[ $month->format( 'Y-m' ) ] = ucfirst( self::FULL[ (int) $month->format( 'n' ) - 1 ] ) . ' de ' . $month->format( 'Y' );
			$month = $month->modify( '-1 month' );
		}
		return $out;
	}

	private static function utc( DateTimeImmutable $date ) {
		return $date->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	private static function today() {
		return new DateTimeImmutable( 'today', wp_timezone() );
	}

	private static function month_name( DateTimeImmutable $date ) {
		return self::FULL[ (int) $date->format( 'n' ) - 1 ] . ( $date->format( 'Y' ) === current_time( 'Y' ) ? '' : ' de ' . $date->format( 'Y' ) );
	}

	private static function range( $period ) {
		$tomorrow = self::today()->modify( '+1 day' );
		$month = self::today()->modify( 'first day of this month' );
		if ( 'mes' === $period || $month->format( 'Y-m' ) === $period ) {
			$before = $month->modify( '-1 month' );
			return array( 'from' => $month, 'to' => $tomorrow, 'before' => $before, 'until' => min( $before->modify( '+' . (int) self::today()->format( 'j' ) . ' days' ), $month ), 'unit' => 'dia', 'name' => self::month_name( $month ), 'in' => 'até agora em ' . self::month_name( $month ), 'than' => 'que no mesmo período de ' . self::month_name( $before ) );
		}
		if ( 'passado' === $period || false !== strpos( $period, '-' ) ) {
			$from = 'passado' === $period ? $month->modify( '-1 month' ) : new DateTimeImmutable( $period . '-01', wp_timezone() );
			$before = $from->modify( '-1 month' );
			return array( 'from' => $from, 'to' => $from->modify( '+1 month' ), 'before' => $before, 'until' => $from, 'unit' => 'dia', 'name' => self::month_name( $from ), 'in' => 'em ' . self::month_name( $from ), 'than' => 'que em ' . self::month_name( $before ) );
		}
		if ( '365' === $period ) {
			$from = $month->modify( '-11 months' );
			return array( 'from' => $from, 'to' => $tomorrow, 'before' => $from->modify( '-12 months' ), 'until' => $tomorrow->modify( '-12 months' ), 'unit' => 'mês', 'name' => 'últimos 12 meses', 'in' => 'nos últimos 12 meses', 'than' => 'que um ano antes' );
		}
		$days = '90' === $period ? 91 : (int) $period;
		$from = $tomorrow->modify( "-$days days" );
		return array( 'from' => $from, 'to' => $tomorrow, 'before' => $from->modify( "-$days days" ), 'until' => $from, 'unit' => '90' === $period ? 'semana' : 'dia', 'name' => "últimos $period dias", 'in' => "nos últimos $period dias", 'than' => "que nos $period dias anteriores" );
	}

	private static function rules() {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$rules = array(
			'marcadas' => array( '1 = 1', 'created_at', 'Pediram ou marcaram visita' ),
			'pedidos' => array( 'created_by = 0', 'created_at', 'Pediram visita pelo site' ),
			'pedidos-vieram' => array( "created_by = 0 AND status = 'completed'", 'created_at', 'Pediram pelo site e vieram' ),
			'pedidos-fecharam' => array( "created_by = 0 AND status = 'completed' AND outcome = 'won'", 'created_at', 'Pediram pelo site e fecharam' ),
			'pedidos-esperando' => array( $wpdb->prepare( "created_by = 0 AND status IN ('pending', 'confirmed') AND ends_at >= %s", $now ), 'created_at', 'Pediram pelo site e ainda vão vir' ),
			'fechamentos' => array( "outcome = 'won'", 'outcome_at', 'Fechamentos' ),
			'sem-valor' => array( "outcome = 'won' AND EXISTS (SELECT 1 FROM {$wpdb->prefix}clv_deals d WHERE d.appointment_id = {$wpdb->prefix}clv_appointments.id AND d.amount IS NULL)", 'outcome_at', 'Fechamentos sem valor' ),
			'realizadas' => array( "status = 'completed'", 'starts_at', 'Visitas realizadas' ),
			'fecharam' => array( "status = 'completed' AND outcome = 'won'", 'starts_at', 'Vieram e fecharam' ),
			'decidindo' => array( "status = 'completed' AND outcome = 'deciding'", 'starts_at', 'Ainda decidindo' ),
			'perdidas' => array( "status = 'completed' AND outcome = 'lost'", 'starts_at', 'Vieram e não fecharam' ),
			'faltas' => array( "status = 'missed'", 'starts_at', 'Não vieram' ),
			'canceladas' => array( "status = 'cancelled'", 'starts_at', 'Cancelaram' ),
			'sem-resultado' => array( $wpdb->prepare( "((status = 'completed' AND outcome = '') OR (status IN ('pending', 'confirmed') AND ends_at < %s))", $now ), 'starts_at', 'Falta dizer como foi' ),
		);
		foreach ( CLV_Deals::reasons() as $key => $label ) { $rules[ 'motivo-' . $key ] = array( $wpdb->prepare( "status = 'completed' AND outcome = 'lost' AND outcome_reason = %s", $key ), 'starts_at', 'Não fecharam: ' . $label ); }
		return $rules;
	}

	public static function group( $key, $period, $source = null, $campaign = null ) {
		global $wpdb;
		$rule = is_string( $key ) ? ( self::rules()[ $key ] ?? null ) : null;
		if ( ! $rule ) { return null; }
		$range = self::range( $period );
		$where = $wpdb->prepare( "({$rule[0]}) AND {$rule[1]} >= %s AND {$rule[1]} < %s", self::utc( $range['from'] ), self::utc( $range['to'] ) );
		$title = $rule[2];
		if ( is_string( $source ) && '' !== $source ) { $where .= $wpdb->prepare( ' AND source = %s', '-' === $source ? '' : $source ); $title .= ' · ' . ( '-' === $source ? 'Sem registro' : CLV_Tracking::label( $source ) ); }
		if ( is_string( $campaign ) && '' !== $campaign ) { $where .= $wpdb->prepare( ' AND campaign = %s', $campaign ); $title .= ' · ' . $campaign; }
		return array( 'where' => $where, 'title' => $title, 'name' => $range['name'] );
	}

	private static function total( $key, $from, $to ) {
		$rule = self::rules()[ $key ];
		return self::count( $rule[0], $from, $to, $rule[1] );
	}

	private static function count( $where, $from, $to, $column ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}clv_appointments WHERE $where AND $column >= %s AND $column < %s", self::utc( $from ), self::utc( $to ) ) );
	}

	private static function won( $from, $to ) { return self::total( 'fechamentos', $from, $to ); }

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
		return $came ? (int) round( $won / $came * 100 ) : 0;
	}

	public static function plural( $n, $one, $many ) {
		return number_format_i18n( $n ) . ' ' . ( 1 === (int) $n ? $one : $many );
	}

	public static function pieces( $from, $to ) {
		global $wpdb;
		$p = $wpdb->prefix;
		$rows = array();
		$blank = array( 'views' => 0, 'picks' => 0, 'tried' => 0, 'won' => 0, 'value' => 0.0, 'rented' => 0, 'days' => 0 );
		$add = function ( $id, $key, $value ) use ( &$rows, $blank ) {
			$id = (int) $id;
			if ( ! isset( $rows[ $id ] ) ) { $rows[ $id ] = $blank; }
			$rows[ $id ][ $key ] += $value;
		};
		foreach ( get_posts( array( 'post_type' => CLV_Products::TYPE, 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids' ) ) as $id ) { $rows[ $id ] = $blank; }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT product_id, type, SUM(total) AS n FROM {$p}clv_events WHERE product_id > 0 AND day >= %s AND day < %s GROUP BY product_id, type", $from->format( 'Y-m-d' ), $to->format( 'Y-m-d' ) ) ) as $row ) { $add( $row->product_id, 'product' === $row->type ? 'views' : 'picks', (int) $row->n ); }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT i.product_id, COUNT(*) AS n FROM {$p}clv_appointment_products i INNER JOIN {$p}clv_appointments a ON a.id = i.appointment_id WHERE a.status = 'completed' AND a.starts_at >= %s AND a.starts_at < %s GROUP BY i.product_id", self::utc( $from ), self::utc( $to ) ) ) as $row ) { $add( $row->product_id, 'tried', (int) $row->n ); }
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT product_id, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total FROM {$p}clv_deals WHERE product_id > 0 AND closed_at >= %s AND closed_at < %s GROUP BY product_id", self::utc( $from ), self::utc( $to ) ) ) as $row ) { $add( $row->product_id, 'won', (int) $row->n ); $add( $row->product_id, 'value', (float) $row->total ); }
		$first = $from->format( 'Y-m-d' );
		$last = CLV_Rentals::shift( $to->format( 'Y-m-d' ), -1 );
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT product_id, starts_on, COALESCE(picked_on, starts_on) AS leaves, IF(status = 'out', GREATEST(return_on, %s), COALESCE(returned_on, return_on)) AS back FROM {$p}clv_rentals WHERE status IN ('reserved', 'out', 'returned') HAVING (starts_on >= %s AND starts_on <= %s) OR (leaves <= %s AND back >= %s)", current_time( 'Y-m-d' ), $first, $last, $last, $first ) ) as $row ) {
			if ( $row->starts_on >= $first && $row->starts_on <= $last ) { $add( $row->product_id, 'rented', 1 ); }
			$add( $row->product_id, 'days', max( 0, (int) round( ( strtotime( min( $row->back, $last ) . ' UTC' ) - strtotime( max( $row->leaves, $first ) . ' UTC' ) ) / DAY_IN_SECONDS ) + 1 ) );
		}
		_prime_post_caches( array_keys( $rows ) );
		$out = array();
		foreach ( $rows as $id => $row ) {
			$post = get_post( $id );
			if ( ! $post || CLV_Products::TYPE !== $post->post_type ) { continue; }
			$terms = get_the_terms( $post, CLV_Products::CATEGORY );
			$terms = $terms && ! is_wp_error( $terms ) ? $terms : array();
			$out[] = array_merge( $row, array( 'id' => $id, 'name' => $post->post_title, 'editable' => 'trash' !== $post->post_status, 'live' => 'publish' === $post->post_status, 'terms' => array_map( 'intval', wp_list_pluck( $terms, 'term_id' ) ), 'category' => implode( ', ', array_map( array( 'CLV_Categories', 'name' ), $terms ) ), 'image' => (string) get_the_post_thumbnail_url( $post, 'thumbnail' ) ) );
		}
		usort( $out, function ( $a, $b ) { return array( $b['won'], $b['rented'], $b['picks'], $b['views'], $a['name'] ) <=> array( $a['won'], $a['rented'], $a['picks'], $a['views'], $b['name'] ); } );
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

	private static function buckets( $unit, $from, $to ) {
		$buckets = array();
		$last = self::today()->format( 'Y-m-d' );
		$count = (int) $from->diff( $to )->days;
		for ( $date = $from; $date < $to; $date = $date->modify( array( 'mês' => '+1 month', 'semana' => '+7 days' )[ $unit ] ?? '+1 day' ) ) {
			$i = count( $buckets );
			$start = $date->format( 'Y-m-d' );
			$month = self::MONTHS[ (int) $date->format( 'n' ) - 1 ];
			$day = self::DAYS[ (int) $date->format( 'w' ) ];
			if ( 'mês' === $unit ) { $buckets[] = array( 'short' => $month, 'long' => $month . ' de ' . $date->format( 'Y' ), 'start' => $start ); }
			elseif ( 'semana' === $unit ) { $buckets[] = array( 'short' => $i % 2 ? '' : $date->format( 'd/m' ), 'long' => $date->format( 'd/m' ) . ' a ' . $date->modify( '+6 days' )->format( 'd/m' ), 'start' => $start ); }
			else { $buckets[] = array( 'short' => $count <= 7 ? ( $start === $last ? 'hoje' : $day ) : ( ( $count - 1 - $i ) % 5 ? '' : $date->format( 'd/m' ) ), 'long' => $day . ', ' . $date->format( 'd/m' ), 'start' => $start ); }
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

	private static function sources( $field, $range, $events ) {
		global $wpdb;
		$p = $wpdb->prefix;
		$only = 'campaign' === $field ? " AND campaign <> ''" : '';
		$out = array();
		foreach ( array( 'asked' => 'marcadas', 'came' => 'realizadas', 'won' => 'fechamentos' ) as $key => $group ) {
			$rule = self::rules()[ $group ];
			foreach ( self::by( $field, $rule[0] . $only, $rule[1], $range['from'], $range['to'] ) as $name => $n ) { $out[ $name ][ $key ] = $n; }
		}
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT a.$field AS name, SUM(d.amount) AS total FROM {$p}clv_deals d INNER JOIN {$p}clv_appointments a ON a.id = d.appointment_id WHERE d.closed_at >= %s AND d.closed_at < %s$only GROUP BY a.$field", self::utc( $range['from'] ), self::utc( $range['to'] ) ) ) as $row ) { $out[ $row->name ]['value'] = (float) $row->total; }
		if ( $events ) { foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT $field AS name, SUM(total) AS n FROM {$p}clv_events WHERE type = 'visit' AND day >= %s AND day < %s$only GROUP BY $field", $range['from']->format( 'Y-m-d' ), $range['to']->format( 'Y-m-d' ) ) ) as $row ) { $out[ $row->name ]['visits'] = (int) $row->n; } }
		$rows = array();
		foreach ( $out as $name => $row ) { $rows[] = $row + array( 'key' => (string) $name, 'name' => 'campaign' === $field ? (string) $name : ( '' === $name ? 'Sem registro' : CLV_Tracking::label( $name ) ), 'visits' => 0, 'asked' => 0, 'came' => 0, 'won' => 0, 'value' => 0.0 ); }
		usort( $rows, function ( $a, $b ) { return array( $b['won'], $b['came'], $b['asked'], $b['visits'] ) <=> array( $a['won'], $a['came'], $a['asked'], $a['visits'] ); } );
		return $rows;
	}

	public static function cuts( $pieces ) {
		$sum = function ( &$rows, $key, $name, $piece ) {
			if ( ! isset( $rows[ $key ] ) ) { $rows[ $key ] = array( 'key' => (string) $key, 'name' => $name, 'child' => false, 'total' => 0, 'picks' => 0, 'tried' => 0, 'won' => 0, 'rented' => 0, 'value' => 0.0 ); }
			$rows[ $key ]['total'] += $piece['live'] ? 1 : 0;
			foreach ( array( 'picks', 'tried', 'won', 'rented', 'value' ) as $field ) { $rows[ $key ][ $field ] += $piece[ $field ]; }
		};
		$tree = CLV_Categories::tree();
		$out = array( 'category' => array(), 'color' => array(), 'size' => array() );
		foreach ( $pieces as $piece ) {
			$ids = array();
			foreach ( $piece['terms'] as $id ) { if ( isset( $tree[ $id ] ) ) { $ids[ $id ] = true; if ( $tree[ $id ]['parent'] ) { $ids[ $tree[ $id ]['parent'] ] = true; } } }
			foreach ( array_keys( $ids ) as $id ) { $sum( $out['category'], $id, $tree[ $id ]['name'], $piece ); }
			if ( ! $ids ) { $sum( $out['category'], 'sem', 'Sem categoria', $piece ); }
			foreach ( array( 'color', 'size' ) as $field ) { foreach ( CLV_Products::listed( $piece['id'], $field ) as $value ) { $sum( $out[ $field ], CLV_Products::plain( $value ) ?: $value, $value, $piece ); } }
		}
		foreach ( $out as &$rows ) { uasort( $rows, function ( $a, $b ) { return array( $b['won'], $b['rented'], $b['value'], $b['tried'], $b['picks'], $b['total'] ) <=> array( $a['won'], $a['rented'], $a['value'], $a['tried'], $a['picks'], $a['total'] ); } ); }
		unset( $rows );
		$nested = array();
		foreach ( $out['category'] as $id => $row ) {
			if ( ! empty( $tree[ $id ]['parent'] ) ) { continue; }
			$nested[] = $row;
			foreach ( $out['category'] as $child => $item ) { if ( isset( $tree[ $child ] ) && (int) $tree[ $child ]['parent'] === (int) $id ) { $nested[] = array( 'child' => true ) + $item; } }
		}
		$out['category'] = $nested;
		return array_map( 'array_values', $out );
	}

	public static function idle() {
		global $wpdb;
		$p = $wpdb->prefix;
		$today = current_time( 'Y-m-d' );
		$ids = get_posts( array( 'post_type' => CLV_Products::TYPE, 'post_status' => 'publish', 'posts_per_page' => 1000, 'fields' => 'ids', 'meta_key' => '_clv_active', 'meta_value' => '1' ) );
		$last = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT product_id, MAX(IF(status = 'out', %s, COALESCE(returned_on, return_on))) AS last FROM {$p}clv_rentals WHERE status IN ('reserved', 'out', 'returned') GROUP BY product_id", $today ) ) as $row ) { $last[ $row->product_id ] = $row->last; }
		foreach ( $wpdb->get_results( "SELECT product_id, MAX(closed_at) AS last FROM {$p}clv_deals WHERE product_id > 0 GROUP BY product_id" ) as $row ) { $last[ $row->product_id ] = max( $last[ $row->product_id ] ?? '', CLV_Booking::local( $row->last )->format( 'Y-m-d' ) ); }
		_prime_post_caches( $ids );
		$out = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			$date = $last[ $id ] ?? substr( $post->post_date, 0, 10 );
			$days = (int) round( ( strtotime( $today . ' UTC' ) - strtotime( $date . ' UTC' ) ) / DAY_IN_SECONDS );
			if ( $days < self::IDLE_DAYS ) { continue; }
			$time = self::plural( (int) floor( $days / 30 ), 'mês', 'meses' );
			$out[] = array( 'id' => $id, 'name' => $post->post_title, 'image' => (string) get_the_post_thumbnail_url( $id, 'thumbnail' ), 'days' => $days, 'text' => isset( $last[ $id ] ) ? "Último aluguel há $time" : "Sem aluguel desde o cadastro, há $time" );
		}
		usort( $out, function ( $a, $b ) { return $b['days'] <=> $a['days']; } );
		return $out;
	}

	public static function season() {
		global $wpdb;
		$month = self::today()->modify( 'first day of this month' );
		$from = $month->modify( '-5 months' );
		$found = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT DATE_FORMAT(event_date, '%%Y-%%m') AS month, COUNT(*) AS n FROM {$wpdb->prefix}clv_rentals WHERE status IN ('reserved', 'out', 'returned') AND event_date >= %s AND event_date < %s GROUP BY month", $from->format( 'Y-m-d' ), $from->modify( '+12 months' )->format( 'Y-m-d' ) ) ) as $row ) { $found[ $row->month ] = (int) $row->n; }
		$out = array();
		for ( $i = 0; $i < 12; $i++ ) {
			$date = $from->modify( "+$i months" );
			$key = $date->format( 'Y-m' );
			$out[] = array( 'key' => $key, 'short' => self::MONTHS[ (int) $date->format( 'n' ) - 1 ], 'long' => self::month_name( $date ), 'total' => $found[ $key ] ?? 0, 'now' => $key === $month->format( 'Y-m' ) );
		}
		return $out;
	}

	public static function report( $period ) {
		global $wpdb;
		$range = self::range( $period );
		list( 'from' => $from, 'to' => $to, 'before' => $before, 'until' => $until ) = $range;
		$table = $wpdb->prefix . 'clv_events';
		$days = array( $from->format( 'Y-m-d' ), $to->format( 'Y-m-d' ) );
		$events = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT type, SUM(total) AS n FROM $table WHERE day >= %s AND day < %s GROUP BY type", $days ) ) as $row ) { $events[ $row->type ] = (int) $row->n; }
		$visits = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(total) AS n FROM $table WHERE type = 'visit' AND day >= %s AND day < %s GROUP BY day", $days ) ) as $row ) { $visits[ $row->day ] = (int) $row->n; }
		$n = array();
		$labels = array();
		foreach ( self::rules() as $key => $rule ) { $n[ $key ] = self::count( $rule[0], $from, $to, $rule[1] ); $labels[ $key ] = $rule[2]; }
		$won = $n['fechamentos'];
		$came = $n['realizadas'];
		$value = self::value( $from, $to );
		$rate = self::rate( $n['fecharam'], $came );
		$old_came = self::total( 'realizadas', $before, $until );
		$old_won = self::won( $before, $until );
		$old_rate = self::rate( self::total( 'fecharam', $before, $until ), $old_came );
		$buckets = self::buckets( $range['unit'], $from, $to );
		$endings = array();
		foreach ( array( 'fecharam', 'decidindo', 'perdidas', 'sem-resultado', 'faltas', 'canceladas' ) as $key ) { $endings[] = array( $labels[ $key ], $n[ $key ], $key ); }
		$reasons = array();
		foreach ( CLV_Deals::reasons() as $key => $label ) { if ( $n[ 'motivo-' . $key ] ) { $reasons[] = array( $label, $n[ 'motivo-' . $key ], 'motivo-' . $key ); } }
		$clicks = array();
		foreach ( array( 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'pinterest' => 'Pinterest', 'youtube' => 'YouTube', 'maps' => 'Mapa' ) as $key => $label ) { if ( ! empty( $events[ 'click_' . $key ] ) ) { $clicks[] = array( $label, $events[ 'click_' . $key ] ); } }
		$order = function ( $a, $b ) { return $b[1] <=> $a[1]; };
		usort( $reasons, $order );
		usort( $clicks, $order );
		$pieces = self::pieces( $from, $to );
		return array(
			'period' => $period, 'name' => $range['name'], 'in' => $range['in'], 'than' => $range['than'], 'unit' => $range['unit'],
			'n' => $n, 'asked' => $n['pedidos'], 'came' => $came, 'won' => $won, 'value' => $value, 'rate' => $rate, 'old_won' => $old_won,
			'trends' => array( self::trend( $value, self::value( $before, $until ), true ), self::trend( $won, $old_won ), self::trend( $came, $old_came ), $came && $old_came ? self::trend( $rate, $old_rate ) : null ),
			'buckets' => $buckets,
			'series' => array( 'visits' => self::spread( $buckets, $visits ), 'asked' => self::spread( $buckets, self::local_dates( 'created_at', 'created_by = 0', $from, $to ) ), 'won' => self::spread( $buckets, self::local_dates( 'outcome_at', "outcome = 'won'", $from, $to ) ) ),
			'funnel' => array( array( 'Entraram no site', $events['visit'] ?? 0, '' ), array( 'Abriram o catálogo', $events['catalog'] ?? 0, '' ), array( 'Viram uma peça', $events['viewer'] ?? 0, '' ), array( 'Escolheram peças', $events['picker'] ?? 0, '' ), array( 'Pediram visita', $n['pedidos'], 'pedidos' ), array( 'Vieram à loja', $n['pedidos-vieram'], 'pedidos-vieram' ), array( 'Fecharam', $n['pedidos-fecharam'], 'pedidos-fecharam' ) ),
			'endings' => $endings, 'origins' => self::sources( 'source', $range, false ), 'campaigns' => self::sources( 'campaign', $range, true ),
			'reasons' => $reasons, 'clicks' => $clicks, 'pieces' => $pieces, 'cuts' => self::cuts( $pieces ), 'idle' => self::idle(), 'season' => self::season(),
			'since' => $wpdb->get_var( "SELECT MIN(day) FROM $table" ),
		);
	}

	public static function story( $report ) {
		$b = function ( $text ) { return '<b>' . esc_html( $text ) . '</b>'; };
		$n = $report['n'];
		$in = mb_strtoupper( mb_substr( $report['in'], 0, 1 ) ) . mb_substr( $report['in'], 1 );
		$out = array();
		if ( ! $report['won'] && ! $report['came'] && ! $n['marcadas'] && ! array_sum( array_column( $report['endings'], 1 ) ) ) { return array( esc_html( "Nenhuma visita ou fechamento registrado {$report['in']}." ) ); }
		if ( $report['won'] ) {
			$diff = $report['won'] - $report['old_won'];
			$out[] = esc_html( $in ) . ( 1 === $report['won'] ? ' houve ' : ' foram ' ) . $b( self::plural( $report['won'], 'fechamento', 'fechamentos' ) ) . ', ' . esc_html( $diff ? number_format_i18n( abs( $diff ) ) . ( $diff > 0 ? ' a mais ' : ' a menos ' ) . $report['than'] : 'o mesmo número ' . $report['than'] ) . '.';
			$known = array_values( array_filter( $report['origins'], function ( $row ) { return '' !== $row['key'] && $row['won']; } ) );
			if ( $report['won'] > 1 && $known && ( ! isset( $known[1] ) || $known[0]['won'] > $known[1]['won'] ) ) { $out[] = 'Principal origem: ' . $b( $known[0]['name'] ) . ', com ' . (int) $known[0]['won'] . ' de ' . (int) $report['won'] . '.'; }
		} else {
			$out[] = esc_html( $in ) . ' não houve fechamentos. ' . esc_html( $report['came'] ? self::plural( $report['came'], 'cliente veio à loja', 'clientes vieram à loja' ) . '.' : '' );
		}
		if ( $n['decidindo'] ) { $out[] = $b( self::plural( $n['decidindo'], 'cliente', 'clientes' ) ) . ( 1 === $n['decidindo'] ? ' ainda está decidindo.' : ' ainda estão decidindo.' ); }
		$best = $report['pieces'][0] ?? null;
		if ( $best && $best['won'] > 1 && $best['won'] > ( $report['pieces'][1]['won'] ?? 0 ) ) { $out[] = 'A peça que mais fechou foi ' . $b( $best['name'] ) . ', com ' . (int) $best['won'] . '.'; }
		return array_map( 'trim', $out );
	}

	public static function tips( $report ) {
		$tips = array();
		$n = $report['n'];
		$list = function ( $key ) use ( $report ) { return CLV_Workspace::url( 'clv-appointments', array( 'numeros' => $key, 'periodo' => $report['period'] ) ); };
		$edit = function ( $id ) { return CLV_Workspace::url( 'clv-products', array( 'edit' => $id ) ); };
		$pick = function ( $signal, $compare ) use ( $report ) {
			$rows = array_values( array_filter( $report['pieces'], function ( $row ) use ( $signal ) { return $signal === $row['signal'] && $row['editable']; } ) );
			usort( $rows, $compare );
			return $rows[0] ?? null;
		};
		$expected = $report['came'] + $n['faltas'];
		$promote = $pick( 'promote', function ( $a, $b ) { return array( $b['won'], $a['views'] ) <=> array( $a['won'], $b['views'] ); } );
		$review = $pick( 'review', function ( $a, $b ) { return $b['views'] <=> $a['views']; } );
		if ( $n['sem-resultado'] ) { $tips[] = array( 'clipboard-list', 'Falta dizer como foi', self::plural( $n['sem-resultado'], 'visita sem resultado', 'visitas sem resultado' ), 'Sem isso, os números daqui ficam incompletos.', $list( 'sem-resultado' ), 'Ver visitas' ); }
		if ( $n['faltas'] >= 3 && $n['faltas'] * 5 >= $expected ) { $tips[] = array( 'user-x', 'Muitas faltas', sprintf( '%d de %d clientes não vieram', $n['faltas'], $expected ), 'Mandar o lembrete no WhatsApp um dia antes costuma ajudar.', $list( 'faltas' ), 'Ver quem faltou' ); }
		if ( $promote ) { $tips[] = array( 'trending-up', 'Vale divulgar', $promote['name'], sprintf( 'Foi pouco vista, mas fechou %d vezes.', $promote['won'] ), $edit( $promote['id'] ), 'Ver peça' ); }
		if ( $review ) { $tips[] = array( 'eye', 'Vale rever', $review['name'], sprintf( '%s viram e só %s. Confira a foto e o preço.', self::plural( $review['views'], 'pessoa', 'pessoas' ), self::plural( $review['picks'], 'escolheu', 'escolheram' ) ), $edit( $review['id'] ), 'Ver peça' ); }
		if ( $report['idle'] ) { $tips[] = array( 'clock', 'Peças paradas', self::plural( count( $report['idle'] ), 'peça sem aluguel', 'peças sem aluguel' ) . ' há 2 meses ou mais', 'Vale divulgar, rever o preço ou tirar do acervo.', CLV_Workspace::url( 'clv-stats', array( 'ver' => 'pecas', 'periodo' => $report['period'] ) ) . '#paradas', 'Ver peças' ); }
		return array_slice( $tips, 0, 3 );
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
		$buckets = self::buckets( 'dia', $week_from, $tomorrow );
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
		$period = self::period( $_GET['periodo'] ?? '' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="estatisticas-' . sanitize_title( self::range( $period )['name'] ) . '-' . current_time( 'Y-m-d' ) . '.csv"' );
		echo self::csv( self::report( $period ) );
		exit;
	}

	public static function csv( $report ) {
		$safe = function ( $value ) { return is_string( $value ) && preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value; };
		$money = function ( $value ) { return number_format( $value, 2, ',', '' ); };
		$pairs = function ( $items ) { return array_map( function ( $item ) { return array( $item[0], $item[1] ); }, $items ); };
		$source = function ( $row ) use ( $money ) { return array( $row['name'], $row['asked'], $row['came'], $row['won'], $money( $row['value'] ) ); };
		$rows = array( array( 'Período', $report['name'] ), array( 'Valor fechado', $money( $report['value'] ) ), array( 'Fechamentos', $report['won'] ), array( 'Fechamentos sem valor', $report['n']['sem-valor'] ), array( 'Visitas realizadas', $report['came'] ), array( 'Pedidos de visita pelo site', $report['asked'] ) );
		$rows = array_merge( $rows, array( array(), array( 'Do site até o fechamento', 'Pessoas' ) ), $pairs( $report['funnel'] ), array( array(), array( 'Como terminaram as visitas', 'Visitas' ) ), $pairs( $report['endings'] ), array( array(), array( 'Origem', 'Pediram ou marcaram', 'Vieram', 'Fecharam', 'Valor' ) ), array_map( $source, $report['origins'] ), array( array(), array( 'Campanha', 'Pediram ou marcaram', 'Vieram', 'Fecharam', 'Valor', 'Acessos' ) ), array_map( function ( $row ) use ( $source ) { return array_merge( $source( $row ), array( $row['visits'] ) ); }, $report['campaigns'] ), array( array(), array( 'Motivo de não fechar', 'Visitas' ) ), $pairs( $report['reasons'] ), array( array(), array( 'Contato', 'Cliques' ) ), $report['clicks'] );
		foreach ( array( 'category' => 'Categoria', 'color' => 'Cor', 'size' => 'Tamanho' ) as $key => $label ) {
			$rows[] = array();
			$rows[] = array( $label, 'Peças', 'Escolhidas', 'Provadas', 'Fechou', 'Reservas', 'Valor' );
			foreach ( $report['cuts'][ $key ] as $row ) { $rows[] = array( ( $row['child'] ? '  ' : '' ) . $row['name'], $row['total'], $row['picks'], $row['tried'], $row['won'], $row['rented'], $money( $row['value'] ) ); }
		}
		$rows[] = array();
		$rows[] = array( 'Peça', 'Categoria', 'Vistas', 'Escolhidas', 'Provadas', 'Fechou', 'Valor', 'Reservas', 'Dias com clientes' );
		foreach ( $report['pieces'] as $row ) { $rows[] = array( $row['name'], $row['category'], $row['views'], $row['picks'], $row['tried'], $row['won'], $money( $row['value'] ), $row['rented'], $row['days'] ); }
		$file = fopen( 'php://temp', 'r+' );
		foreach ( $rows as $row ) { fputcsv( $file, array_map( $safe, $row ), ';', '"', '\\' ); }
		rewind( $file );
		$csv = stream_get_contents( $file );
		fclose( $file );
		return "\xEF\xBB\xBF" . $csv;
	}
}
