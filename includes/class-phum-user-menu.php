<?php
/**
 * Account link shortcode: login icon when logged out, name when logged in.
 *
 * Usage: [phum_user_menu]
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Account link shortcode: login icon when logged out, name when logged in.
 */
class PHUM_User_Menu {

    /**
     * WordPress page ID the login icon links to. 0 = not configured.
     *
     * @var int
     */
    private int $login_page_id;

    /**
     * WordPress page ID the user's name links to. 0 = not configured.
     *
     * @var int
     */
    private int $account_page_id;

    /**
     * Read the Custom Pages settings.
     */
    public function __construct() {
        $options = (array) get_option( PHUM_OPTIONS_KEY, array() );

        $this->login_page_id   = (int) ( $options['login_redirect_page_id'] ?? 0 );
        $this->account_page_id = (int) ( $options['user_menu_account_page_id'] ?? 0 );
    }

    /**
     * Register the shortcode.
     *
     * @return void
     */
    public function register(): void {
        add_shortcode( 'phum_user_menu', array( $this, 'render' ) );
    }

    /**
     * Shortcode callback.
     *
     * @return string
     */
    public function render(): string {
        if ( is_user_logged_in() ) {
            return sprintf(
                '<a class="phum-user-menu phum-user-menu--user" href="%s">%s</a>',
                esc_url( $this->account_url() ),
                esc_html( $this->full_name() )
            );
        }

        return sprintf(
            '<a class="phum-user-menu phum-user-menu--login" href="%s" aria-label="%s">%s</a>',
            esc_url( $this->login_url() ),
            esc_attr__( 'Log in', 'phum' ),
            $this->login_icon()
        );
    }

    /**
     * Inline SVG "log in" icon: a solid arrow entering a bracket.
     *
     * Path from Material Design Icons ("login"), Apache License 2.0,
     * https://github.com/google/material-design-icons. Filled shapes with
     * currentColor, so it renders through theme SVG resets and takes the
     * link's text colour.
     *
     * @return string
     */
    private function login_icon(): string {
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">'
            . '<path d="M11 7 9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5-5-5zm9 12h-8v2h8c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-8v2h8v14z"/>'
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

        if ( '' !== $first && '' !== $last ) {
            return $first . ' ' . $last;
        }

        if ( '' !== $first ) {
            return $first;
        }

        if ( '' !== $last ) {
            return $last;
        }

        return '' !== $user->display_name ? $user->display_name : $user->user_login;
    }
}
