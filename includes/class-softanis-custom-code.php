<?php

defined( 'ABSPATH' ) || exit;

if ( defined( 'SOFTANIS_CUSTOM_CODE_PLUGIN_DIR' ) ) {
	require_once SOFTANIS_CUSTOM_CODE_PLUGIN_DIR . 'includes/class-softanis-custom-code-runtime.php';
}

if ( ! class_exists( 'Softanis_Custom_Code' ) ) {
	final class Softanis_Custom_Code {
		private static ?Softanis_Custom_Code $instance = null;

		public static function instance(): Softanis_Custom_Code {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		private const DB_VERSION_OPTION = 'softanis_custom_code_db_version';

		public function register(): void {
			self::maybe_create_table();

			if ( is_admin() ) {
				require_once SOFTANIS_CUSTOM_CODE_PLUGIN_DIR . 'includes/admin/class-softanis-custom-code-admin.php';
				Softanis_Custom_Code_Admin::instance()->register();
				return;
			}

			require_once SOFTANIS_CUSTOM_CODE_PLUGIN_DIR . 'includes/class-softanis-custom-code-runtime.php';
			Softanis_Custom_Code_Runtime::instance()->register();
		}

		public static function table_name(): string {
			global $wpdb;
			return $wpdb->prefix . 'softanis_custom_code';
		}

		public static function activate(): void {
			self::create_table();
		}

		/**
		 * Create the table when the plugin was already active before activate() could run for it
		 * (for example after an update or rebrand that changed the table name).
		 */
		private static function maybe_create_table(): void {
			if ( get_option( self::DB_VERSION_OPTION ) === SOFTANIS_CUSTOM_CODE_VERSION ) {
				return;
			}
			self::create_table();
		}

		private static function create_table(): void {
			global $wpdb;

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';

			$table_name      = self::table_name();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table_name} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name varchar(191) NOT NULL,
				placement varchar(20) NOT NULL DEFAULT 'header',
				location varchar(191) NOT NULL DEFAULT '',
				location_type varchar(50) NOT NULL DEFAULT 'everywhere',
				location_value longtext NULL,
				conditions text NULL,
				php_code longtext NULL,
				css_code longtext NULL,
				js_code longtext NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY name (name),
				KEY location (location),
				KEY created_at (created_at)
			) {$charset_collate};";

			dbDelta( $sql );

			update_option( self::DB_VERSION_OPTION, SOFTANIS_CUSTOM_CODE_VERSION );
		}
	}
}

