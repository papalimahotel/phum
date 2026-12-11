<?php
/**
 * User Menu Feature.
 *
 * Targets the configured WordPress nav menu and handles login/logout switching:
 *
 * - Logged OUT: leaves the menu unchanged (the "Login" item shows normally).
 * - Logged IN:  transforms the "Login" item into a link to the My Account
 *               page labelled with the user's full name.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PHUM_User_Menu {

    /**
     * Term ID of the WordPress nav menu to manage.
     * 0 means not configured — the filter will do nothing.
     *
     * @var int
     */
    private int $menu_id;

    /**
     * WordPress page ID of the My Account page.
     * 0 means not configured — fallback URL will be used.
     *
     * @var int
     */
    private int $account_page_id;

    // ── Boot ─────────────────────────────────────────────────────────────────

    public function __construct() {
        $options = (array) get_option( PHUM_OPTIONS_KEY, [] );

        $this->menu_id = ! empty( $options['user_menu_id'] )
            ? (int) $options['user_menu_id']
            : 0;

        $this->account_page_id = ! empty( $options['user_menu_account_page_id'] )
            ? (int) $options['user_menu_account_page_id']
            : 0;
    }

    // ── Hook callback ────────────────────────────────────────────────────────

    /**
     * Process nav menu items — only acts on the configured UserMenu.
     *
     * Hooked to wp_nav_menu_objects (priority 10).
     *
     * @param  WP_Post[] $menu_items  Sorted nav menu item objects.
     * @param  stdClass  $args        Arguments passed to wp_nav_menu().
     * @return WP_Post[]
     */
    public function filter_menu_items( array $menu_items, stdClass $args ): array {

        if ( ! $this->is_user_menu( $args ) ) {
            return $menu_items;
        }

        return $this->apply_user_menu_logic( $menu_items );
    }

    // ── Core logic ───────────────────────────────────────────────────────────

    /**
     * Apply login/logout switching logic to the UserMenu.
     *
     * Logged IN:  finds the configured "Login" item, replaces its title with
     *             the user's full name, and points its URL at the My Account page.
     * Logged OUT: returns the menu items unmodified.
     *
     * @param  WP_Post[] $menu_items
     * @return WP_Post[]
     */
    private function apply_user_menu_logic( array $menu_items ): array {

        if ( ! is_user_logged_in() ) {
            return $menu_items;
        }

        /**
         * Filters the menu item title that triggers the login → full name swap.
         *
         * Change this if your Login menu item has a different label, e.g.:
         *   add_filter( 'phum_login_menu_item_title', fn() => 'Sign In' );
         *
         * @param string $title  Default 'Login'.
         */
        $login_title = (string) apply_filters( 'phum_login_menu_item_title', 'Login' );

        foreach ( $menu_items as $item ) {
            if ( $item->title === $login_title ) {
                $item->title = $this->get_full_name();
                $item->url   = $this->build_account_url();
            }
        }

        return $menu_items;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Determine whether the menu currently being filtered is the configured menu.
     *
     * Resolves the menu term ID from either the 'menu' argument (name, slug,
     * ID, or WP_Term) or the 'theme_location' argument, then compares it
     * directly against the stored term ID.
     *
     * @param  stdClass $args  Arguments passed to wp_nav_menu().
     * @return bool
     */
    private function is_user_menu( stdClass $args ): bool {

        if ( $this->menu_id <= 0 ) {
            return false;
        }

        $menu = null;

        // Resolve by the 'menu' argument — accepts name, slug, ID, or WP_Term.
        if ( ! empty( $args->menu ) ) {
            $menu = wp_get_nav_menu_object( $args->menu );
        }

        // Fall back to resolving by theme location.
        if ( ! $menu instanceof WP_Term && ! empty( $args->theme_location ) ) {
            $locations = get_nav_menu_locations();
            if ( ! empty( $locations[ $args->theme_location ] ) ) {
                $menu = wp_get_nav_menu_object( $locations[ $args->theme_location ] );
            }
        }

        if ( ! $menu instanceof WP_Term ) {
            return false;
        }

        return (int) $menu->term_id === $this->menu_id;
    }

    /**
     * Return the current user's full name.
     *
     * Resolution order:
     *   1. First name + Last name (if both are set).
     *   2. First name only.
     *   3. Last name only.
     *   4. Display name.
     *   5. User login (always set, used as last resort).
     *
     * @return string
     */
    private function get_full_name(): string {
        $user = wp_get_current_user();

        if ( ! $user->exists() ) {
            return '';
        }

        $first = trim( $user->first_name );
        $last  = trim( $user->last_name );

        if ( $first && $last ) {
            return $first . ' ' . $last;
        }

        if ( $first ) {
            return $first;
        }

        if ( $last ) {
            return $last;
        }

        return ! empty( $user->display_name )
            ? $user->display_name
            : $user->user_login;
    }

    /**
     * Return a fully-qualified My Account URL.
     *
     * Resolves the saved page ID to a permalink via WordPress.
     * Falls back to home_url( '/my-account' ) if no page is configured
     * or the page cannot be found.
     *
     * @return string
     */
    private function build_account_url(): string {
        if ( $this->account_page_id > 0 ) {
            $url = get_permalink( $this->account_page_id );
            if ( false !== $url ) {
                return esc_url_raw( $url );
            }
        }

        // Fallback if no page is configured or the page no longer exists.
        return esc_url_raw( home_url( '/my-account' ) );
    }
}