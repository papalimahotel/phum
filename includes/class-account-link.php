<?php
/**
 * Account link shortcode: login icon when logged out, name when logged in.
 *
 * Usage: [phum_account_link]
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PHUM_Account_Link {

    /** @var int WordPress page ID the login icon links to. 0 = not configured. */
    private int $login_page_id;

    /** @var int WordPress page ID the user's name links to. 0 = not configured. */
    private int $account_page_id;

    public function __construct() {
        $options = (array) get_option( PHUM_OPTIONS_KEY, [] );

        $this->login_page_id   = (int) ( $options['account_link_login_page_id'] ?? 0 );
        $this->account_page_id = (int) ( $options['account_link_account_page_id'] ?? 0 );
    }

    /**
     * Register the shortcode.
     *
     * @return void
     */
    public function register(): void {
        add_shortcode( 'phum_account_link', [ $this, 'render' ] );
    }

    /**
     * Shortcode callback.
     *
     * @return string
     */
    public function render(): string {
        if ( is_user_logged_in() ) {
            return sprintf(
                '<a class="phum-account-link phum-account-link--user" href="%s">%s</a>',
                esc_url( $this->account_url() ),
                esc_html( $this->full_name() )
            );
        }

        return sprintf(
            '<a class="phum-account-link phum-account-link--login" href="%s" aria-label="%s">%s</a>',
            esc_url( $this->login_url() ),
            esc_attr__( 'Log in', 'user-management' ),
            $this->login_icon()
        );
    }

    /**
     * Inline SVG user icon. Inline avoids loading the Dashicons stylesheet
     * for logged-out visitors.
     *
     * @return string
     */
    private function login_icon(): string {
        return '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
            . '<path fill="currentColor" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-3.3 0-8 1.7-8 5v1h16v-1c0-3.3-4.7-5-8-5z"/>'
            . '</svg>';
    }

    /**
     * URL of the configured login page, with a fallback if it is not set
     * or no longer exists.
     *
     * @return string
     */
    private function login_url(): string {
        if ( $this->login_page_id > 0 ) {
            $url = get_permalink( $this->login_page_id );
            if ( false !== $url ) {
                return $url;
            }
        }

        return home_url( '/login' );
    }

    /**
     * URL of the configured My Account page, with a fallback if it is not set
     * or no longer exists.
     *
     * @return string
     */
    private function account_url(): string {
        if ( $this->account_page_id > 0 ) {
            $url = get_permalink( $this->account_page_id );
            if ( false !== $url ) {
                return $url;
            }
        }

        return home_url( '/my-account' );
    }

    /**
     * The current user's name, falling back through first, last, and display name.
     *
     * @return string
     */
    private function full_name(): string {
        $user  = wp_get_current_user();
        $first = trim( $user->first_name );
        $last  = trim( $user->last_name );

        if ( $first && $last ) {
            return $first . ' ' . $last;
        }

        return $first ?: ( $last ?: $user->display_name );
    }
}
