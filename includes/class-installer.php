<?php
defined( 'ABSPATH' ) || exit;

/** Versioned, non-destructive schema installation for a single WordPress site. */
final class CLV_Installer {
	const SCHEMA_VERSION = '6';

	public static function activate( $network_wide = false ) {
		if ( $network_wide ) {
			wp_die( 'Ative o Catálogo de Locação individualmente em cada site da rede.' );
		}
		self::install();
		add_option( 'clv_settings', CLV_Settings::defaults(), '', false );
	}

	public static function maybe_upgrade() {
		if ( self::SCHEMA_VERSION !== get_option( 'clv_schema_version' ) ) {
			self::install();
		}
	}

	private static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		// Visits use UTC. clv_slots keeps one row per store day (local date), locked while booking.
		$tables = array(
			'clv_appointments' => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				customer_name varchar(190) NOT NULL,
				customer_phone varchar(32) NOT NULL,
				customer_email varchar(190) NOT NULL,
				starts_at datetime NOT NULL,
				ends_at datetime NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'pending',
				event_type varchar(40) NOT NULL DEFAULT '',
				event_date date DEFAULT NULL,
				event_place varchar(190) NOT NULL DEFAULT '',
				notes text DEFAULT NULL,
				request_key varchar(36) DEFAULT NULL,
				source varchar(40) NOT NULL DEFAULT '',
				campaign varchar(80) NOT NULL DEFAULT '',
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				outcome varchar(20) NOT NULL DEFAULT '',
				outcome_reason varchar(40) NOT NULL DEFAULT '',
				outcome_notes text DEFAULT NULL,
				outcome_at datetime DEFAULT NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY request_key (request_key),
				KEY starts_status (starts_at,status)",
			'clv_appointment_products' => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				appointment_id bigint(20) unsigned NOT NULL,
				product_id bigint(20) unsigned NOT NULL,
				product_name varchar(190) NOT NULL,
				product_code varchar(100) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				UNIQUE KEY appointment_product (appointment_id,product_id),
				KEY product_id (product_id)",
			'clv_slots' => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				starts_at datetime NOT NULL,
				ends_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY starts_at (starts_at)",
			'clv_deals' => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				appointment_id bigint(20) unsigned NOT NULL,
				product_id bigint(20) unsigned NOT NULL DEFAULT 0,
				product_name varchar(190) NOT NULL,
				product_code varchar(100) NOT NULL DEFAULT '',
				kind varchar(20) NOT NULL,
				amount decimal(10,2) DEFAULT NULL,
				closed_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY appointment_id (appointment_id),
				KEY product_closed (product_id,closed_at),
				KEY closed_at (closed_at)",
			'clv_rentals' => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				appointment_id bigint(20) unsigned NOT NULL DEFAULT 0,
				product_id bigint(20) unsigned NOT NULL,
				product_name varchar(190) NOT NULL,
				product_code varchar(100) NOT NULL DEFAULT '',
				customer_name varchar(190) NOT NULL,
				customer_phone varchar(32) NOT NULL DEFAULT '',
				event_date date NOT NULL,
				starts_on date NOT NULL,
				return_on date DEFAULT NULL,
				prep_days smallint(5) unsigned NOT NULL DEFAULT 0,
				ends_on date NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'reserved',
				group_key varchar(40) NOT NULL DEFAULT '',
				picked_on date DEFAULT NULL,
				returned_on date DEFAULT NULL,
				return_state varchar(20) NOT NULL DEFAULT '',
				return_notes text DEFAULT NULL,
				notes text DEFAULT NULL,
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY product_period (product_id,starts_on,ends_on),
				KEY status_event (status,event_date),
				KEY group_key (group_key),
				KEY appointment_id (appointment_id)",
			'clv_events' => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				day date NOT NULL,
				type varchar(20) NOT NULL,
				product_id bigint(20) unsigned NOT NULL DEFAULT 0,
				source varchar(40) NOT NULL DEFAULT 'direto',
				campaign varchar(80) NOT NULL DEFAULT '',
				total int(10) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY day_event (day,type,product_id,source,campaign),
				KEY product_day (product_id,day)",
		);
		foreach ( $tables as $suffix => $columns ) {
			$table = $wpdb->prefix . $suffix;
			dbDelta( "CREATE TABLE $table ($columns\n) ENGINE=InnoDB $charset;" );
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
				wp_die( 'Não foi possível criar as tabelas do catálogo. Verifique as permissões do banco de dados e tente ativar novamente.' );
			}
		}
		$wpdb->query( "UPDATE {$wpdb->prefix}clv_rentals SET return_on = ends_on WHERE return_on IS NULL" );
		$wpdb->query( "UPDATE {$wpdb->prefix}clv_rentals SET group_key = IF(appointment_id > 0, CONCAT('v', appointment_id), CONCAT('r', id)) WHERE group_key = ''" );
		CLV_Access::install();
		update_option( 'clv_schema_version', self::SCHEMA_VERSION, false );
	}
}
