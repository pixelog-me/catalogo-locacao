<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Tracking {
	const TYPES = array( 'visit', 'catalog', 'viewer', 'picker', 'product', 'select', 'booking_start', 'click_whatsapp', 'click_instagram', 'click_tiktok', 'click_pinterest', 'click_youtube', 'click_facebook', 'click_maps' );
	const DAILY_ROWS = 3000;

	public static function boot() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets() {
		if ( current_user_can( 'edit_posts' ) || current_user_can( CLV_Access::CAP ) || is_preview() || is_customize_preview() ) { return; }
		wp_enqueue_script( 'clv-track', CLV_URL . 'assets/js/track.js', array(), CLV_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'clv-track', 'window.clvTrack=' . wp_json_encode( array( 'url' => esc_url_raw( rest_url( CLV_Catalog::API . '/events' ) ) ) ) . ';', 'before' );
	}

	public static function routes() {
		register_rest_route( CLV_Catalog::API, '/events', array( 'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'receive' ) ) );
	}

	public static function sources() {
		return array( 'direto' => 'Acesso direto', 'google' => 'Google', 'google-ads' => 'Google Ads', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'meta-ads' => 'Anúncio no Instagram/Facebook', 'whatsapp' => 'WhatsApp', 'tiktok' => 'TikTok', 'pinterest' => 'Pinterest', 'youtube' => 'YouTube', 'bing' => 'Bing', 'telefone' => 'Telefone', 'loja' => 'Na loja', 'indicacao' => 'Indicação', 'outros' => 'Outros' );
	}

	public static function manual_sources() {
		return array_intersect_key( self::sources(), array_flip( array( 'whatsapp', 'telefone', 'instagram', 'loja', 'indicacao', 'google', 'outros' ) ) );
	}

	public static function label( $source ) {
		return self::sources()[ $source ] ?? $source;
	}

	public static function source( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return preg_match( '/^[a-z0-9][a-z0-9._-]{0,39}$/D', $value ) ? $value : '';
	}

	public static function campaign( $value ) {
		return is_string( $value ) ? trim( mb_substr( preg_replace( '/[^\p{L}\p{N} ._+|-]/u', '', sanitize_text_field( $value ) ), 0, 80 ) ) : '';
	}

	private static function limited() {
		$key = 'clv_track_' . substr( wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . gmdate( 'YmdH' ) ), 0, 24 );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return $count >= (int) apply_filters( 'clv_track_requests_per_hour', 240 );
	}

	public static function receive( $request ) {
		$response = new WP_REST_Response( null, 204 );
		$input = $request->get_json_params();
		$agent = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
		if ( ! is_array( $input ) || ! is_array( $input['events'] ?? null ) || '' === $agent || preg_match( '/bot|crawl|spider|slurp|lighthouse|headless|preview|facebookexternalhit/i', $agent ) || self::limited() ) { return $response; }
		$source = self::source( $input['source'] ?? '' ) ?: 'direto';
		$campaign = self::campaign( $input['campaign'] ?? '' );
		$seen = array();
		foreach ( array_slice( $input['events'], 0, 30 ) as $event ) {
			$type = is_array( $event ) && is_string( $event['type'] ?? null ) ? $event['type'] : '';
			if ( ! in_array( $type, self::TYPES, true ) ) { continue; }
			$product = 0;
			if ( in_array( $type, array( 'product', 'select' ), true ) ) {
				$product = is_int( $event['product'] ?? null ) ? $event['product'] : 0;
				if ( $product < 1 || ! CLV_Catalog::is_public( get_post( $product ) ) ) { continue; }
			}
			if ( isset( $seen[ $type . $product ] ) ) { continue; }
			$seen[ $type . $product ] = true;
			self::count( $type, $product, $source, $campaign );
		}
		return $response;
	}

	public static function count( $type, $product = 0, $source = 'direto', $campaign = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'clv_events';
		$day = current_time( 'Y-m-d' );
		$source = $source ?: 'direto';
		if ( ! isset( self::sources()[ $source ] ) || '' !== $campaign ) {
			if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE day = %s", $day ) ) >= self::DAILY_ROWS ) {
				$source = isset( self::sources()[ $source ] ) ? $source : 'outros';
				$campaign = '';
			}
		}
		return $wpdb->query( $wpdb->prepare( "INSERT INTO $table (day, type, product_id, source, campaign, total) VALUES (%s, %s, %d, %s, %s, 1) ON DUPLICATE KEY UPDATE total = total + 1", $day, $type, $product, $source, $campaign ) );
	}
}
