<?php
/**
 * Handles everything that must happen when the plugin is activated.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PHUM_Activator {

    /**
     * Activation callback.
     *
     * @return void
     */
    public static function activate(): void {

        if ( ! current_user_can( 'activate_plugins' ) ) {
            return;
        }

        add_option( PHUM_OPTIONS_KEY, self::default_options() );
        update_option( 'phum_version', PHUM_VERSION );
        flush_rewrite_rules();
    }

    /**
     * Default plugin options.
     *
     * Every option the plugin manages must have an entry here.
     * The sanitize_options() method in PHUM_Admin uses this array as the
     * authoritative schema — unknown keys are discarded, known keys are
     * sanitized to match the type of their default value.
     *
     * Sanitization rules applied by sanitize_options():
     *   int default          → absint()
     *   key ends in '_url'   → esc_url_raw()
     *   string default       → sanitize_text_field()
     *
     * @return array<string, mixed>
     */
    public static function default_options(): array {
        return [

            // ── Login Redirect ────────────────────────────────────────────
            // WordPress page ID of the custom login page that wp-login.php
            // requests are redirected to. 0 = not configured.
            'login_redirect_page_id' => 0,

            // ── Account Link ──────────────────────────────────────────────
            // WordPress page ID the login icon links to when logged out.
            // 0 = not configured.
            'account_link_login_page_id' => 0,

            // WordPress page ID the user's name links to when logged in.
            // 0 = not configured.
            'account_link_account_page_id' => 0,

        ];
    }
}
