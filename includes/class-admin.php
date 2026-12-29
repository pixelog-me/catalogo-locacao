<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Admin {
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	public static function menu() {
		add_menu_page( 'Catálogo e visitas', 'Catálogo e visitas', 'manage_options', 'clv', array( __CLASS__, 'overview' ), 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'clv', 'Início', 'Início', 'manage_options', 'clv', array( __CLASS__, 'overview' ) );
		add_submenu_page( 'clv', 'Peças', 'Peças', 'manage_options', 'clv-products', array( 'CLV_Workspace', 'products' ) );
		add_submenu_page( 'clv', 'Categorias', 'Categorias', 'manage_options', 'clv-categories', array( 'CLV_Workspace', 'categories' ) );
		add_submenu_page( 'clv', 'Agendamentos', 'Agendamentos', 'manage_options', 'clv-appointments', array( 'CLV_Workspace', 'appointments' ) );
		add_submenu_page( 'clv', 'Estatísticas', 'Estatísticas', 'manage_options', 'clv-stats', array( 'CLV_Workspace', 'stats' ) );
		add_submenu_page( 'clv', 'Configurações', 'Configurações', 'manage_options', 'clv-settings', array( 'CLV_Workspace', 'settings' ) );
	}

	public static function assets() {
		$screen = get_current_screen();
		if ( ! $screen || ( CLV_Products::TYPE !== $screen->post_type && false === strpos( $screen->id, 'clv' ) ) ) {
			return;
		}
		wp_enqueue_style( 'clv-admin', CLV_URL . 'assets/css/admin.css', array(), CLV_VERSION );
		if ( CLV_Products::TYPE === $screen->post_type && 'post' === $screen->base ) {
			wp_enqueue_media();
			wp_enqueue_script( 'clv-admin', CLV_URL . 'assets/js/admin.js', array( 'media-views' ), CLV_VERSION, true );
		}
	}

	public static function notices() {
		$screen = get_current_screen();
		if ( ! $screen || CLV_Products::TYPE !== $screen->post_type || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$key = 'clv_product_error_' . get_current_user_id();
		if ( get_transient( $key ) ) {
			delete_transient( $key );
			echo '<div class="notice notice-error"><p>Preço inválido. O preço anterior foi mantido. Use um valor entre 0 e 99999999,99, com até duas casas decimais.</p></div>';
		}
	}

	public static function overview() {
		CLV_Workspace::dashboard();
	}
}
