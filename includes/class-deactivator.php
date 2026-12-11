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

class PHUM_Deactivator {

    /**
     * Deactivation callback.
     *
     * @return void
     */
    public static function deactivate(): void {

        // Cancel any scheduled cron events registered by this plugin.
        // $timestamp = wp_next_scheduled( 'phum_scheduled_task' );
        // if ( $timestamp ) {
        //     wp_unschedule_event( $timestamp, 'phum_scheduled_task' );
        // }

        // Clear cached/transient data.
        delete_transient( 'phum_cache' );

        // Remove custom rewrite rules (if any were registered).
        flush_rewrite_rules();
    }
}
