<?php
/**
 * Plugin Name: Catálogo de Locação — Visitas
 * Description: Catálogo de produtos, lista de interesse e agendamento de visitas.
 * Version: 0.18.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Lucas Waters
 * Author URI: https://lucaswaters.com.br
 * Text Domain: catalogo-locacao
 * Update URI: https://github.com/pixelog-me/catalogo-locacao
 */

defined( 'ABSPATH' ) || exit;

define( 'CLV_VERSION', '0.18.0' );
define( 'CLV_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLV_URL', plugin_dir_url( __FILE__ ) );

require_once CLV_PATH . 'includes/class-access.php';
require_once CLV_PATH . 'includes/class-settings.php';
require_once CLV_PATH . 'includes/class-installer.php';
require_once CLV_PATH . 'includes/class-products.php';
require_once CLV_PATH . 'includes/class-categories.php';
require_once CLV_PATH . 'includes/class-appointments.php';
require_once CLV_PATH . 'includes/class-booking.php';
require_once CLV_PATH . 'includes/class-tracking.php';
require_once CLV_PATH . 'includes/class-deals.php';
require_once CLV_PATH . 'includes/class-rentals.php';
require_once CLV_PATH . 'includes/class-stats.php';
require_once CLV_PATH . 'includes/class-mailer.php';
require_once CLV_PATH . 'includes/class-admin.php';
require_once CLV_PATH . 'includes/class-catalog.php';
require_once CLV_PATH . 'includes/class-workspace.php';
require_once CLV_PATH . 'includes/class-updater.php';

register_activation_hook( __FILE__, array( 'CLV_Installer', 'activate' ) );
add_action( 'plugins_loaded', function () {
	CLV_Access::boot();
	CLV_Installer::maybe_upgrade();
	CLV_Products::boot();
	CLV_Admin::boot();
	CLV_Settings::boot();
	CLV_Catalog::boot();
	CLV_Booking::boot();
	CLV_Tracking::boot();
	CLV_Stats::boot();
	CLV_Mailer::boot();
	CLV_Workspace::boot();
	CLV_Updater::boot();
} );
