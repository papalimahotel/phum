<?php
/**
 * All admin-facing functionality.
 *
 * @package    PHUM_User_Management
 * @subpackage PHUM_User_Management/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PHUM_Admin {

    /** @var string Settings page slug. */
    private string $settings_slug = 'phum-user-management-settings';

    // =========================================================================
    // Admin Menus
    // =========================================================================

    /**
     * Register the settings page under the Settings menu.
     *
     * @return void
     */
    public function add_admin_menu(): void {
        add_options_page(
            __( 'User Management', 'user-management' ),
            __( 'User Management', 'user-management' ),
            'manage_options',
            $this->settings_slug,
            [ $this, 'render_settings_page' ]
        );
    }

    // =========================================================================
    // Settings API
    // =========================================================================

    /**
     * Register settings, sections, and fields via the WordPress Settings API.
     *
     * @return void
     */
    public function register_settings(): void {

        register_setting(
            'phum_options_group',
            PHUM_OPTIONS_KEY,
            [
                'sanitize_callback' => [ $this, 'sanitize_options' ],
                'default'           => PHUM_Activator::default_options(),
            ]
        );

        // ── Login Redirect section ────────────────────────────────────────
        add_settings_section(
            'phum_login_redirect',
            __( 'Login Redirect', 'user-management' ),
            [ $this, 'render_login_redirect_section_desc' ],
            $this->settings_slug
        );

        add_settings_field(
            'login_redirect_page_id',
            __( 'Custom Login Page', 'user-management' ),
            [ $this, 'render_page_select_field' ],
            $this->settings_slug,
            'phum_login_redirect',
            [
                'label_for'   => 'login_redirect_page_id',
                'option_key'  => 'login_redirect_page_id',
                'description' => __( 'The page visitors are sent to when they navigate directly to /wp-login.php. Select the page that hosts your custom login form.', 'user-management' ),
            ]
        );

        // ── Account Link section ──────────────────────────────────────────
        add_settings_section(
            'phum_account_link',
            __( 'Account Link', 'user-management' ),
            [ $this, 'render_account_link_section_desc' ],
            $this->settings_slug
        );

        add_settings_field(
            'account_link_login_page_id',
            __( 'Login Page', 'user-management' ),
            [ $this, 'render_page_select_field' ],
            $this->settings_slug,
            'phum_account_link',
            [
                'label_for'   => 'account_link_login_page_id',
                'option_key'  => 'account_link_login_page_id',
                'description' => __( 'The login icon shown to logged-out visitors links to this page.', 'user-management' ),
            ]
        );

        add_settings_field(
            'account_link_account_page_id',
            __( 'My Account Page', 'user-management' ),
            [ $this, 'render_page_select_field' ],
            $this->settings_slug,
            'phum_account_link',
            [
                'label_for'   => 'account_link_account_page_id',
                'option_key'  => 'account_link_account_page_id',
                'description' => __( 'The logged-in user\'s name links to this page.', 'user-management' ),
            ]
        );
    }

    /**
     * Sanitize the options array before it is saved.
     *
     * Iterates the defaults schema so only known keys are stored and each
     * value is sanitized to match its expected type.
     *
     * Type-dispatch rules (match expression, PHP 8.0), evaluated in order:
     *   int default          → absint()
     *   key ends in '_url'   → esc_url_raw()
     *   string default       → sanitize_text_field()
     *
     * @param  mixed $raw_input Raw POST data from the settings form.
     * @return array<string, mixed> Clean options array.
     */
    public function sanitize_options( mixed $raw_input ): array {

        $input     = is_array( $raw_input ) ? $raw_input : [];
        $sanitized = [];
        $defaults  = PHUM_Activator::default_options();

        foreach ( $defaults as $key => $default ) {
            $sanitized[ $key ] = match ( true ) {

                is_int( $default ) =>
                    isset( $input[ $key ] ) ? absint( $input[ $key ] ) : $default,

                str_ends_with( $key, '_url' ) =>
                    isset( $input[ $key ] )
                        ? esc_url_raw( wp_unslash( (string) $input[ $key ] ) )
                        : $default,

                default =>
                    isset( $input[ $key ] )
                        ? sanitize_text_field( wp_unslash( (string) $input[ $key ] ) )
                        : $default,
            };
        }

        return $sanitized;
    }

    // =========================================================================
    // Page Renderer
    // =========================================================================

    /**
     * Settings page.
     *
     * @return void
     */
    public function render_settings_page(): void {
        $this->require_capability();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

            <?php settings_errors( PHUM_OPTIONS_KEY ); ?>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'phum_options_group' );
                do_settings_sections( $this->settings_slug );
                submit_button( __( 'Save Settings', 'user-management' ) );
                ?>
            </form>
        </div>
        <?php
    }

    // =========================================================================
    // Section & Field Renderers
    // =========================================================================

    /**
     * Description for the Login Redirect section.
     *
     * @return void
     */
    public function render_login_redirect_section_desc(): void {
        echo '<p>'
            . esc_html__(
                'Controls where users are sent when they attempt to access /wp-login.php directly. '
                . 'The logout action is always allowed through so users can sign out normally.',
                'user-management'
            )
            . '</p>';
    }

    /**
     * Description for the Account Link section.
     *
     * @return void
     */
    public function render_account_link_section_desc(): void {
        echo '<p>'
            . esc_html__(
                'Place the [phum_account_link] shortcode where you want the account link to appear. '
                . 'Logged-out visitors see a login icon linked to the Login Page. Logged-in users see '
                . 'their name linked to the My Account Page.',
                'user-management'
            )
            . '</p>';
    }

    /**
     * Reusable page selector field renderer.
     *
     * @param  array<string, string> $args  Arguments from add_settings_field().
     * @return void
     */
    public function render_page_select_field( array $args ): void {
        $options  = (array) get_option( PHUM_OPTIONS_KEY, [] );
        $key      = $args['option_key'];
        $selected = isset( $options[ $key ] ) ? (int) $options[ $key ] : 0;
        $id       = esc_attr( $args['label_for'] );
        $name     = esc_attr( PHUM_OPTIONS_KEY . '[' . $key . ']' );

        $pages = get_pages( [
            'sort_column' => 'post_title',
            'sort_order'  => 'ASC',
            'post_status' => 'publish',
        ] );
        ?>
        <select id="<?php echo $id; ?>" name="<?php echo $name; ?>">
            <option value="0"><?php esc_html_e( '— Select a page —', 'user-management' ); ?></option>
            <?php foreach ( $pages as $page ) : ?>
                <option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $selected, $page->ID ); ?>>
                    <?php echo esc_html( $page->post_title ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ( ! empty( $args['description'] ) ) : ?>
            <p class="description"><?php echo esc_html( $args['description'] ); ?></p>
        <?php endif; ?>
        <?php
    }

    // =========================================================================
    // Utility
    // =========================================================================

    /**
     * Add a "Settings" quick-link in the Plugins list table row.
     *
     * @param  string[] $links Existing action links.
     * @return string[]
     */
    public function add_action_links( array $links ): array {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            esc_url( $this->settings_url() ),
            esc_html__( 'Settings', 'user-management' )
        );

        array_unshift( $links, $settings_link );

        return $links;
    }

    /**
     * URL of the settings page.
     *
     * @return string
     */
    private function settings_url(): string {
        return admin_url( 'options-general.php?page=' . $this->settings_slug );
    }

    /**
     * Die with a permissions error if the current user lacks manage_options.
     *
     * @return void
     */
    private function require_capability(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'user-management' ) );
        }
    }
}
