<?php
/**
 * Handles everything that must happen when the plugin is deactivated.
 *
 * NOTE: Options and user data are intentionally preserved on deactivation
 * so they survive a reactivation. Permanent removal lives in uninstall.php.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Deactivation callback and cleanup.
 */
class PHUM_Deactivator {

    /**
     * Deactivation callback.
     *
     * @return void
     */
    public static function deactivate(): void {

        // Clear cached/transient data.
        delete_transient( 'phum_cache' );

        // Remove custom rewrite rules (if any were registered).
        flush_rewrite_rules();
    }
}
