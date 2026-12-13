<?php
/**
 * Runs only when the plugin is deleted through the WordPress admin.
 * Deactivating the plugin does NOT trigger this file.
 *
 * @package PHUM_User_Management
 */

// Safety check — WordPress sets this constant before calling this file.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// ── Remove options ────────────────────────────────────────────────────────────

delete_option( 'phum_options' );
delete_option( 'phum_version' );
delete_option( 'phum_bypass_key' );

// ── Remove transients ─────────────────────────────────────────────────────────

delete_transient( 'phum_cache' );
