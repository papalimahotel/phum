<?php
/**
 * Core plugin class.
 *
 * Loads all dependencies and wires every action/filter hook in one place,
 * keeping hook registration separate from business logic.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Core plugin class. Loads dependencies and registers hooks.
 */
class PHUM_User_Management {

    /**
     * Admin-area handler.
     *
     * @var PHUM_Admin
     */
    private PHUM_Admin $admin;

    /**
     * Login redirect feature handler.
     *
     * @var PHUM_Login_Redirect
     */
    private PHUM_Login_Redirect $login_redirect;

    /**
     * Account link shortcode handler.
     *
     * @var PHUM_User_Menu
     */
    private PHUM_User_Menu $user_menu;

    // ── Boot ─────────────────────────────────────────────────────────────────

    /**
     * Constructor: load class files and instantiate handlers.
     */
    public function __construct() {
        $this->load_dependencies();
    }

    /**
     * Include class files and create handler objects.
     *
     * @return void
     */
    private function load_dependencies(): void {

        // Admin handler.
        require_once PHUM_DIR . 'includes/class-phum-admin.php';

        // Feature classes.
        require_once PHUM_DIR . 'includes/class-phum-login-redirect.php';
        require_once PHUM_DIR . 'includes/class-phum-user-menu.php';

        $this->admin          = new PHUM_Admin();
        $this->login_redirect = new PHUM_Login_Redirect();
        $this->user_menu      = new PHUM_User_Menu();
    }

    // ── Hook registration ────────────────────────────────────────────────────

    /**
     * Register hooks that fire on every request (admin and public alike).
     *
     * @return void
     */
    private function define_global_hooks(): void {

        // ── Login Redirect ─────────────────────────────────────────────────
        // Priority 1 fires early, before most other plugins can interfere.
        add_action( 'init', array( $this->login_redirect, 'redirect_login_page' ), 1 );
    }

    /**
     * Register all admin-area hooks.
     *
     * @return void
     */
    private function define_admin_hooks(): void {

        // ── Settings page ─────────────────────────────────────────────────
        add_action( 'admin_menu', array( $this->admin, 'add_admin_menu' ) );

        // ── Settings API ──────────────────────────────────────────────────
        add_action( 'admin_init', array( $this->admin, 'register_settings' ) );

        // ── Recovery key regeneration ─────────────────────────────────────
        add_action( 'admin_post_phum_regenerate_key', array( $this->admin, 'handle_regenerate_key' ) );

        // ── Plugin list "Settings" quick-link ─────────────────────────────
        add_filter(
            'plugin_action_links_' . PHUM_BASE,
            array( $this->admin, 'add_action_links' )
        );
    }

    /**
     * Register all public-facing hooks.
     *
     * @return void
     */
    private function define_public_hooks(): void {

        // ── Account Link shortcode ─────────────────────────────────────────
        // Shortcodes must be registered on init, not directly in the constructor.
        add_action( 'init', array( $this->user_menu, 'register' ) );
    }

    // ── i18n ─────────────────────────────────────────────────────────────────

    /**
     * Load the plugin text domain for translations.
     *
     * @return void
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            'phum',
            false,
            dirname( PHUM_BASE ) . '/languages/'
        );
    }

    // ── Entry point ──────────────────────────────────────────────────────────

    /**
     * Wire up all hooks and start the plugin.
     *
     * Called once from the phum_user_management() bootstrap function.
     *
     * @return void
     */
    public function run(): void {
        add_action( 'plugins_loaded', array( 'PHUM_Activator', 'maybe_upgrade' ) );
        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
        $this->define_global_hooks();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }
}
