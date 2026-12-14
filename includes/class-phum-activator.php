<?php
/**
 * Handles everything that must happen when the plugin is activated, and
 * keeps stored options in step with the installed version.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Activation, upgrade checks, and default options.
 */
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

        self::install_defaults();
        flush_rewrite_rules();
    }

    /**
     * Create any missing options.
     *
     * Uses add_option(), which never overwrites an existing value, so this is
     * safe to run on every upgrade.
     *
     * @return void
     */
    public static function install_defaults(): void {
        add_option( PHUM_OPTIONS_KEY, self::default_options() );
        add_option( PHUM_BYPASS_KEY_OPTION, wp_generate_password( 32, false ) );
    }

    /**
     * Run install_defaults() when the stored version differs from the code.
     *
     * Hooked to plugins_loaded, so it runs after an in-place update, when
     * the activation hook does not.
     *
     * @return void
     */
    public static function maybe_upgrade(): void {
        if ( get_option( 'phum_version' ) === PHUM_VERSION ) {
            return;
        }

        self::install_defaults();
        update_option( 'phum_version', PHUM_VERSION );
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
        return array(

            // ── Custom Pages ──────────────────────────────────────────────
            // WordPress page ID of the login page. Used by the login redirect
            // and by the logged-out login icon. 0 = not configured.
            'login_redirect_page_id'    => 0,

            // WordPress page ID the logged-in user's name links to.
            // 0 = not configured.
            'user_menu_account_page_id' => 0,

        );
    }
}
