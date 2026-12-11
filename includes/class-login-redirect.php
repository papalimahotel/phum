<?php
/**
 * Login Redirect Feature.
 *
 * Intercepts any direct request to wp-login.php and redirects the visitor
 * to the site's custom login page, which supports both SSO and local login.
 *
 * Actions listed in $allowed_actions (or extended via the
 * phum_allowed_login_actions filter) are permitted to reach wp-login.php
 * unimpeded so that logout and password-reset flows continue to work.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PHUM_Login_Redirect {

    /**
     * WordPress page ID of the custom login page.
     * 0 means not configured — fallback URL will be used.
     *
     * @var int
     */
    private int $redirect_page_id;

    /**
     * wp-login.php ?action= values that bypass the redirect.
     *
     * Filterable via phum_allowed_login_actions.
     *
     * @var string[]
     */
    private array $allowed_actions;

    // ── Boot ─────────────────────────────────────────────────────────────────

    public function __construct() {
        $options = (array) get_option( PHUM_OPTIONS_KEY, [] );

        $this->redirect_page_id = ! empty( $options['login_redirect_page_id'] )
            ? (int) $options['login_redirect_page_id']
            : 0;

        /**
         * Filters which wp-login.php action values bypass the redirect.
         *
         * Only 'logout' is allowed through by default so users can always
         * sign out. Add 'lostpassword', 'rp', and 'resetpass' here if your
         * custom login page does not handle password resets itself.
         *
         * Example:
         *   add_filter( 'phum_allowed_login_actions', function( $actions ) {
         *       return array_merge( $actions, [ 'lostpassword', 'rp', 'resetpass' ] );
         *   } );
         *
         * @param string[] $actions Action slugs allowed to reach wp-login.php.
         */
        $this->allowed_actions = (array) apply_filters(
            'phum_allowed_login_actions',
            [ 'logout' ]
        );
    }

    // ── Hook callback ────────────────────────────────────────────────────────

    /**
     * Redirect wp-login.php to the custom login page.
     *
     * Runs on 'init' at priority 1 — fires before most other plugins.
     *
     * @return void
     */
    public function redirect_login_page(): void {
        global $pagenow;

        // Only intercept requests that WordPress is routing to wp-login.php.
        if ( 'wp-login.php' !== $pagenow ) {
            return;
        }

        // Allow specific actions (e.g. logout) to reach wp-login.php normally.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = sanitize_key( wp_unslash( $_GET['action'] ?? '' ) );

        if ( $action && in_array( $action, $this->allowed_actions, true ) ) {
            return;
        }

        wp_safe_redirect( $this->build_redirect_url(), 302 );
        exit;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Return a fully-qualified redirect URL.
     *
     * Resolves the saved page ID to a permalink via WordPress.
     * Falls back to home_url( '/login' ) if no page is configured
     * or the page cannot be found.
     *
     * @return string
     */
    private function build_redirect_url(): string {
        if ( $this->redirect_page_id > 0 ) {
            $url = get_permalink( $this->redirect_page_id );
            if ( false !== $url ) {
                return esc_url_raw( $url );
            }
        }

        // Fallback if no page is configured or the page no longer exists.
        return esc_url_raw( home_url( '/login' ) );
    }
}