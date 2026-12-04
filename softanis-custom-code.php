<?php
/*
 *@package softanis-custom-code
 */
/*
Plugin Name: Softanis :: Custom Code
Plugin URI: https://softanis.com/
Description: Manage custom code snippets with conditions and locations from wp-admin.
Author: Softanis
Version: 1.0.0
Author URI: https://softanis.com/
Text Domain: softanis-custom-code
Domain Path: /languages
*/


defined("ABSPATH") or die("Hey, you can not access this file, you silly human!");

define( 'SOFTANIS_CUSTOM_CODE_VERSION', '1.0.0' );
define( 'SOFTANIS_CUSTOM_CODE_PLUGIN_FILE', __FILE__ );
define( 'SOFTANIS_CUSTOM_CODE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SOFTANIS_CUSTOM_CODE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once SOFTANIS_CUSTOM_CODE_PLUGIN_DIR . 'includes/class-softanis-custom-code.php';
require_once SOFTANIS_CUSTOM_CODE_PLUGIN_DIR . 'includes/class-softanis-custom-code-runtime.php';

register_activation_hook( __FILE__, array( 'Softanis_Custom_Code', 'activate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		Softanis_Custom_Code::instance()->register();
	}
);
