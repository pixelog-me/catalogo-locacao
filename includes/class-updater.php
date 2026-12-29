<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Updater {
	const SLUG = 'catalogo-locacao';

	public static function boot() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'details' ), 10, 3 );
	}

	private static function file() {
		return plugin_basename( CLV_PATH . 'catalogo-locacao.php' );
	}

	private static function repository() {
		$headers = get_file_data( CLV_PATH . 'catalogo-locacao.php', array( 'uri' => 'Update URI' ) );
		return preg_match( '#^https://github\.com/[\w.-]+/[\w.-]+$#', $headers['uri'] ) ? $headers['uri'] : '';
	}

	private static function release() {
		$repository = self::repository();
		if ( ! $repository ) { return null; }
		$response = wp_safe_remote_get( $repository . '/releases/latest/download/update.json', array( 'timeout' => 8 ) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) { return null; }
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || ! is_string( $data['version'] ?? null ) || ! preg_match( '/^\d+\.\d+\.\d+$/', $data['version'] ) ) { return null; }
		$text = function ( $key ) use ( $data ) { return is_string( $data[ $key ] ?? null ) ? $data[ $key ] : ''; };
		return array(
			'version' => $data['version'],
			'package' => $repository . '/releases/download/v' . $data['version'] . '/' . self::SLUG . '.zip',
			'url' => $repository,
			'requires' => $text( 'requires' ),
			'requires_php' => $text( 'requires_php' ),
			'notes' => $text( 'notes' ),
			'date' => $text( 'date' ),
		);
	}

	public static function check( $update, $plugin, $file ) {
		if ( self::file() !== $file || is_dir( CLV_PATH . '.git' ) ) { return $update; }
		$release = self::release();
		if ( ! $release ) { return $update; }
		return array(
			'id' => $release['url'],
			'slug' => self::SLUG,
			'version' => $release['version'],
			'url' => $release['url'],
			'package' => $release['package'],
			'requires' => $release['requires'],
			'requires_php' => $release['requires_php'],
		);
	}

	public static function details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || self::SLUG !== ( $args->slug ?? '' ) ) { return $result; }
		$release = self::release();
		if ( ! $release ) { return new WP_Error( 'clv_update', 'Não foi possível consultar as novidades agora. Tente de novo em alguns minutos.' ); }
		$plugin = get_plugin_data( CLV_PATH . 'catalogo-locacao.php', false, false );
		return (object) array(
			'name' => $plugin['Name'],
			'slug' => self::SLUG,
			'version' => $release['version'],
			'author' => esc_html( $plugin['Author'] ),
			'homepage' => $release['url'],
			'requires' => $release['requires'],
			'requires_php' => $release['requires_php'],
			'last_updated' => $release['date'],
			'download_link' => $release['package'],
			'sections' => array( 'changelog' => wpautop( esc_html( $release['notes'] ) ) ),
		);
	}
}
