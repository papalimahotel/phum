<?php
/**
 * Plugin Name:       PHUM
 * Description:       WordPress plugin for managing user login.
 * Version:           0.12.0
 * Update URI:        https://paul.hiles.ca/phum
 * Requires at least: 6.3
 * Requires PHP:      8.1
 * Author:            Paul Hiles
 * Author URI:        https://paul.hiles.ca
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       phum
 * Domain Path:       /languages
 *
 * @package PHUM_User_Management
 */

// Block direct file access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ── Plugin-wide constants ─────────────────────────────────────────────────────

define( 'PHUM_VERSION',           '0.12.0' );
define( 'PHUM_FILE',              __FILE__ );
define( 'PHUM_DIR',               plugin_dir_path( __FILE__ ) );
define( 'PHUM_URL',               plugin_dir_url( __FILE__ ) );
define( 'PHUM_BASE',              plugin_basename( __FILE__ ) );
define( 'PHUM_OPTIONS_KEY',       'phum_options' );      
define( 'PHUM_BYPASS_KEY_OPTION', 'phum_bypass_key' );

// ── Core dependencies ─────────────────────────────────────────────────────────

require_once PHUM_DIR . 'includes/class-activator.php';
require_once PHUM_DIR . 'includes/class-deactivator.php';
require_once PHUM_DIR . 'includes/class-phum.php';

// ── Activation / deactivation hooks ──────────────────────────────────────────

register_activation_hook(   __FILE__, [ 'PHUM_Activator',   'activate'   ] );
register_deactivation_hook( __FILE__, [ 'PHUM_Deactivator', 'deactivate' ] );

// ── Bootstrap ─────────────────────────────────────────────────────────────────

/**
 * Returns (and on first call, creates + runs) the plugin instance.
 *
 * @return PHUM_User_Management
 */
function phum_user_management(): PHUM_User_Management {
    static $plugin = null;

    if ( null === $plugin ) {
        $plugin = new PHUM_User_Management();
        $plugin->run();
    }

    return $plugin;
}

phum_user_management();
