<?php
/**
 * Login Redirect Feature.
 *
 * Intercepts requests to wp-login.php and redirects visitors to the site's
 * custom login page.
 *
 * Recovery: a secret key in the URL (?phum_bypass=KEY) sets a short-lived
 * cookie that lets the native WordPress login work. Set
 * define( 'PHUM_DISABLE_LOGIN_REDIRECT', true ); in wp-config.php to turn the
 * redirect off entirely.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Redirects wp-login.php to the Login Page and provides the recovery bypass.
 */
class PHUM_Login_Redirect {

    /** Query parameter that carries the recovery key. */
    private const BYPASS_PARAM = 'phum_bypass';

    /** Cookie set after a valid key is presented. */
    private const COOKIE_NAME = 'phum_native_login';

    /** How long the native login stays open after the key is accepted. */
    private const COOKIE_TTL = 1800; // 30 minutes.

    /**
     * WordPress page ID of the custom login page.
     * 0 means not configured — fallback URL will be used.
     *
     * @var int
     */
    private int $redirect_page_id;

    /**
     * Actions on wp-login.php that bypass the redirect.
     *
     * Filterable via phum_allowed_login_actions.
     *
     * @var string[]
     */
    private array $allowed_actions;

    // ── Boot ─────────────────────────────────────────────────────────────────

    /**
     * Read the Login Page setting and build the list of allowed login actions.
     */
    public function __construct() {
        $options = (array) get_option( PHUM_OPTIONS_KEY, array() );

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
            array( 'logout' )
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

        // Emergency switch: define in wp-config.php to disable the redirect.
        if ( defined( 'PHUM_DISABLE_LOGIN_REDIRECT' ) && PHUM_DISABLE_LOGIN_REDIRECT ) {
            return;
        }

        // A valid recovery key starts a native login session, then reloads
        // wp-login.php without the key in the URL.
        $this->handle_bypass_request();

        // Native login session already open (covers the form POST too).
        if ( $this->has_valid_bypass_cookie() ) {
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

    // ── Recovery bypass ──────────────────────────────────────────────────────

    /**
     * If a valid recovery key is in the URL, set the bypass cookie and
     * redirect to the clean wp-login.php URL.
     *
     * Does nothing if the key is missing or wrong, so the normal redirect
     * still applies.
     *
     * @return void
     */
    private function handle_bypass_request(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! isset( $_GET[ self::BYPASS_PARAM ] ) ) {
            return;
        }

        $key = $this->bypass_key();

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $given = sanitize_text_field( wp_unslash( (string) $_GET[ self::BYPASS_PARAM ] ) );

        if ( '' === $key || ! hash_equals( $key, $given ) ) {
            return;
        }

        setcookie(
            self::COOKIE_NAME,
            $this->cookie_value( $key ),
            array(
                'expires'  => time() + self::COOKIE_TTL,
                'path'     => COOKIEPATH,
                'domain'   => COOKIE_DOMAIN,
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            )
        );

        wp_safe_redirect( wp_login_url(), 302 );
        exit;
    }

    /**
     * Whether the request carries a valid bypass cookie.
     *
     * @return bool
     */
    private function has_valid_bypass_cookie(): bool {
        $key = $this->bypass_key();

        if ( '' === $key || ! isset( $_COOKIE[ self::COOKIE_NAME ] ) ) {
            return false;
        }

        return hash_equals(
            $this->cookie_value( $key ),
            sanitize_text_field( wp_unslash( (string) $_COOKIE[ self::COOKIE_NAME ] ) )
        );
    }

    /**
     * The recovery key, generated on activation and stored separately from
     * the settings array so that saving the settings form cannot change it.
     *
     * @return string Empty string if the key is missing.
     */
    private function bypass_key(): string {
        return (string) get_option( PHUM_BYPASS_KEY_OPTION, '' );
    }

    /**
     * Cookie value derived from the key, so the key itself is never stored
     * in the browser.
     *
     * @param  string $key The recovery key.
     * @return string
     */
    private function cookie_value( string $key ): string {
        return hash_hmac( 'sha256', 'phum-native-login', $key );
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
