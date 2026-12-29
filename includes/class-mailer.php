<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Mailer {
	private static $error = '';

	public static function boot() {
		add_action( 'clv_appointment_created', array( __CLASS__, 'created' ) );
		add_action( 'clv_appointment_status_changed', array( __CLASS__, 'status' ), 10, 2 );
		add_action( 'clv_appointment_scheduled', function ( $id ) { self::status( $id, 'confirmed' ); } );
		add_action( 'clv_appointment_rescheduled', array( __CLASS__, 'rescheduled' ) );
		add_action( 'wp_mail_failed', function ( $error ) { self::$error = $error->get_error_message(); } );
	}

	public static function recipients() {
		$list = CLV_Settings::get()['notify_email'];
		return $list ? array_map( 'trim', explode( ',', $list ) ) : array( get_option( 'admin_email' ) );
	}

	public static function store() {
		$address = '';
		$maps = '';
		if ( function_exists( 'lubarbe_business' ) ) {
			$b = lubarbe_business();
			$address = trim( ( $b['street'] ?? '' ) . ( empty( $b['district'] ) ? '' : ' - ' . $b['district'] ) . ', ' . ( $b['city'] ?? '' ) . ( empty( $b['region'] ) ? '' : ' - ' . $b['region'] ), ' ,-' );
			$maps = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( 'LuBarbe Noivas, ' . $address );
		}
		return apply_filters( 'clv_email_store', array(
			'name' => get_bloginfo( 'name' ),
			'address' => $address,
			'maps' => $maps,
			'site' => home_url( '/' ),
			'whatsapp' => function_exists( 'lubarbe_whatsapp_url' ) ? lubarbe_whatsapp_url() : '',
			'catalog' => CLV_Workspace::catalog_url() ?: home_url( '/' ),
		) );
	}

	public static function date( $visit ) {
		$start = CLV_Booking::local( $visit->starts_at );
		$end = CLV_Booking::local( $visit->ends_at );
		return array( ucfirst( CLV_Appointments::weekday( $start ) ) . ', ' . $start->format( 'd/m/Y' ), 'das ' . $start->format( 'H:i' ) . ' às ' . $end->format( 'H:i' ) );
	}

	public static function box( $label, $visit, $struck = false ) {
		$date = self::date( $visit );
		$style = $struck ? 'text-decoration:line-through;color:#85777e' : 'color:#2b2126';
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0"><tr><td style="padding:18px 20px;background:#f8f1f4;border-left:4px solid #66314a;border-radius:8px"><div style="color:#85777e;font:700 11px/1.4 Arial,Helvetica,sans-serif;letter-spacing:1px;text-transform:uppercase">' . esc_html( $label ) . '</div><div style="margin-top:6px;font:400 22px/1.3 Georgia,\'Times New Roman\',serif;' . $style . '">' . esc_html( $date[0] ) . '</div><div style="margin-top:2px;font:16px/1.4 Arial,Helvetica,sans-serif;' . $style . '">' . esc_html( $date[1] ) . '</div></td></tr></table>';
	}

	public static function rows( $rows ) {
		$html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;font:15px/1.5 Arial,Helvetica,sans-serif">';
		foreach ( $rows as $label => $value ) {
			$html .= '<tr><td style="width:120px;padding:10px 12px 10px 0;border-bottom:1px solid #eee5e9;color:#85777e;vertical-align:top">' . esc_html( $label ) . '</td><td style="padding:10px 0;border-bottom:1px solid #eee5e9;color:#2b2126;vertical-align:top">' . $value . '</td></tr>';
		}
		return $html . '</table>';
	}

	public static function pieces( $visit, $label ) {
		if ( ! $visit->products ) { return ''; }
		$html = '<div style="margin:26px 0 10px;color:#85777e;font:700 11px/1.4 Arial,Helvetica,sans-serif;letter-spacing:1px;text-transform:uppercase">' . esc_html( $label ) . '</div><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font:15px/1.5 Arial,Helvetica,sans-serif">';
		foreach ( $visit->products as $product ) {
			$image = get_the_post_thumbnail_url( (int) $product->product_id, 'thumbnail' );
			$html .= '<tr><td style="width:56px;padding:8px 14px 8px 0;border-bottom:1px solid #eee5e9;vertical-align:middle">' . ( $image ? '<img src="' . esc_url( $image ) . '" width="48" height="64" alt="" style="display:block;width:48px;height:64px;border-radius:6px;object-fit:cover">' : '<div style="width:48px;height:64px;border-radius:6px;background:#f8f1f4"></div>' ) . '</td><td style="padding:8px 0;border-bottom:1px solid #eee5e9;color:#2b2126;vertical-align:middle">' . esc_html( $product->product_name ) . ( $product->product_code ? '<div style="color:#85777e;font-size:13px">Cód. ' . esc_html( $product->product_code ) . '</div>' : '' ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	public static function button( $label, $url, $outline = false ) {
		$style = $outline ? 'border:1px solid #66314a;background:#ffffff;color:#66314a' : 'border:1px solid #66314a;background:#66314a;color:#ffffff';
		return '<a href="' . esc_url( $url ) . '" style="display:inline-block;margin:0 8px 10px 0;padding:13px 24px;border-radius:8px;' . $style . ';font:700 15px/1.2 Arial,Helvetica,sans-serif;text-decoration:none">' . esc_html( $label ) . '</a>';
	}

	public static function text( $html, $muted = false ) {
		return '<p style="margin:0 0 14px;color:' . ( $muted ? '#85777e;font:14px/1.6' : '#4a3f44;font:16px/1.6' ) . ' Arial,Helvetica,sans-serif">' . $html . '</p>';
	}

	public static function render( $template, $vars ) {
		extract( $vars, EXTR_SKIP );
		$store = self::store();
		$badge = array();
		$footnote = '';
		ob_start();
		include CLV_PATH . 'templates/' . $template;
		$content = ob_get_clean();
		ob_start();
		include CLV_PATH . 'templates/email-layout.php';
		return ob_get_clean();
	}

	private static function send( $to, $subject, $body, $reply_to = '' ) {
		self::$error = '';
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $reply_to ) { $headers[] = 'Reply-To: ' . $reply_to; }
		return wp_mail( $to, $subject, $body, $headers );
	}

	private static function client( $visit, $template, $subject ) {
		if ( ! CLV_Settings::get()['notify_client'] || ! $visit->customer_email ) { return; }
		if ( ! self::send( $visit->customer_email, $subject, self::render( $template, compact( 'visit' ) ), self::recipients()[0] ) ) {
			error_log( 'Catálogo de Locação: falha ao enviar ' . $template . ' da visita ' . (int) $visit->id . ': ' . self::$error );
		}
	}

	public static function created( $id ) {
		$settings = CLV_Settings::get();
		if ( ! $settings['notify'] && ! $settings['notify_client'] ) { return; }
		$visit = CLV_Appointments::find( $id );
		if ( ! $visit ) { return; }
		$start = CLV_Booking::local( $visit->starts_at );
		if ( $settings['notify'] ) {
			$subject = sprintf( 'Nova visita: %s, %s', $visit->customer_name, $start->format( 'd/m \à\s H:i' ) );
			if ( ! self::send( self::recipients(), $subject, self::render( 'email-visit.php', compact( 'visit' ) ), $visit->customer_email ) ) {
				error_log( 'Catálogo de Locação: falha ao enviar o aviso da visita ' . (int) $id . ': ' . self::$error );
			}
		}
		self::client( $visit, 'email-client.php', sprintf( 'Recebemos seu pedido de visita, %s', $start->format( 'd/m \à\s H:i' ) ) );
	}

	public static function rescheduled( $id ) {
		$visit = CLV_Appointments::find( $id );
		if ( ! $visit || $visit->starts_at < current_time( 'mysql', true ) ) { return; }
		self::client( $visit, 'email-client-rescheduled.php', sprintf( 'Visita remarcada: %s', CLV_Booking::local( $visit->starts_at )->format( 'd/m \à\s H:i' ) ) );
	}

	public static function status( $id, $status ) {
		if ( ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) ) { return; }
		$visit = CLV_Appointments::find( $id );
		if ( ! $visit || $visit->starts_at < current_time( 'mysql', true ) ) { return; }
		$start = CLV_Booking::local( $visit->starts_at );
		if ( 'confirmed' === $status ) {
			self::client( $visit, 'email-client-confirmed.php', sprintf( 'Visita confirmada: %s', $start->format( 'd/m \à\s H:i' ) ) );
		} else {
			self::client( $visit, 'email-client-cancelled.php', sprintf( 'Sua visita de %s foi cancelada', $start->format( 'd/m' ) ) );
		}
	}
}
