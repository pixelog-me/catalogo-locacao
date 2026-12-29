<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Access {
	const CAP = 'clv_manage';
	const ROLE = 'clv_staff';

	public static function boot() {
		add_filter( 'user_has_cap', array( __CLASS__, 'grant' ) );
		add_action( 'admin_init', array( __CLASS__, 'guard' ), 1 );
		add_action( 'admin_page_access_denied', array( __CLASS__, 'guard' ) );
		add_filter( 'show_admin_bar', function ( $show ) { return self::is_staff() ? false : $show; } );
	}

	public static function install() {
		remove_role( self::ROLE );
		add_role( self::ROLE, 'Equipe da loja', array( 'read' => true, 'upload_files' => true, self::CAP => true ) );
	}

	public static function grant( $caps ) {
		if ( ! empty( $caps['manage_options'] ) ) { $caps[ self::CAP ] = true; }
		return $caps;
	}

	public static function is_staff() {
		return current_user_can( self::CAP ) && ! current_user_can( 'manage_options' );
	}

	public static function allows( $screen, $page ) {
		return in_array( $screen, array( 'admin-post.php', 'async-upload.php', 'admin-ajax.php' ), true ) || ( 'admin.php' === $screen && CLV_Workspace::is_page( $page ) );
	}

	public static function guard() {
		global $pagenow;
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( wp_doing_ajax() || ! self::is_staff() || self::allows( $pagenow, $page ) ) { return; }
		wp_safe_redirect( CLV_Workspace::url( 'clv' ) );
		exit;
	}
}
