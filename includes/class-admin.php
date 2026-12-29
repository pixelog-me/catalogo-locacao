<?php
defined( 'ABSPATH' ) || exit;

final class CLV_Admin {
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	public static function menu() {
		add_menu_page( 'Catálogo e visitas', 'Catálogo e visitas', CLV_Access::CAP, 'clv', array( __CLASS__, 'overview' ), 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'clv', 'Início', 'Início', CLV_Access::CAP, 'clv', array( __CLASS__, 'overview' ) );
		add_submenu_page( 'clv', 'Peças', 'Peças', CLV_Access::CAP, 'clv-products', array( 'CLV_Workspace', 'products' ) );
		add_submenu_page( 'clv', 'Categorias', 'Categorias', CLV_Access::CAP, 'clv-categories', array( 'CLV_Workspace', 'categories' ) );
		add_submenu_page( 'clv', 'Agendamentos', 'Agendamentos', CLV_Access::CAP, 'clv-appointments', array( 'CLV_Workspace', 'appointments' ) );
		add_submenu_page( 'clv', 'Reservas', 'Reservas', CLV_Access::CAP, 'clv-rentals', array( 'CLV_Workspace', 'rentals' ) );
		add_submenu_page( 'clv', 'Estatísticas', 'Estatísticas', CLV_Access::CAP, 'clv-stats', array( 'CLV_Workspace', 'stats' ) );
		add_submenu_page( 'clv', 'Configurações', 'Configurações', CLV_Access::CAP, 'clv-settings', array( 'CLV_Workspace', 'settings' ) );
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
		if ( ! $screen || CLV_Products::TYPE !== $screen->post_type || ! current_user_can( CLV_Access::CAP ) ) {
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
