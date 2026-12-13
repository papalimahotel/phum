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
    private string $settings_slug = 'phum-settings';

    /** @var string Query parameter used for the recovery bypass. */
    private const BYPASS_PARAM_NAME = 'phum_bypass';

    /** @var string Action name for the admin-post handler that regenerates the key. */
    private const REGENERATE_ACTION = 'phum_regenerate_key';

    // =========================================================================
    // Admin Menus
    // =========================================================================

    /**
     * Register the settings page under the Settings menu.
     *
     * @return void
     */
    public function add_admin_menu(): void {
        $hook = add_options_page(
            __( 'PHUM', 'phum' ),
            __( 'PHUM', 'phum' ),
            'manage_options',
            $this->settings_slug,
            [ $this, 'render_settings_page' ]
        );

        add_action( "admin_footer-{$hook}", [ $this, 'print_copy_script' ] );
    }

    // =========================================================================
    // Settings API
    // =========================================================================

    /**
     * Register settings, sections, and fields via the WordPress Settings API.
     *
     * The Recovery panel is not registered here. It sits outside the settings
     * form, so it is rendered directly by render_settings_page().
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

        // ── Custom Pages section ──────────────────────────────────────────
        add_settings_section(
            'phum_custom_pages',
            __( 'Custom Pages', 'phum' ),
            [ $this, 'render_custom_pages_section_desc' ],
            $this->settings_slug
        );

        add_settings_field(
            'login_redirect_page_id',
            __( 'Login Page', 'phum' ),
            [ $this, 'render_page_select_field' ],
            $this->settings_slug,
            'phum_custom_pages',
            [
                'label_for'   => 'login_redirect_page_id',
                'option_key'  => 'login_redirect_page_id',
                'description' => __( 'Visitors who open /wp-login.php are sent to this page. Logged-out visitors see a login icon that also links here.', 'phum' ),
            ]
        );

        add_settings_field(
            'account_link_account_page_id',
            __( 'My Account Page', 'phum' ),
            [ $this, 'render_page_select_field' ],
            $this->settings_slug,
            'phum_custom_pages',
            [
                'label_for'   => 'account_link_account_page_id',
                'option_key'  => 'account_link_account_page_id',
                'description' => __( 'Logged-in users see their name linked to this page.', 'phum' ),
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
            <?php $this->render_regenerated_notice(); ?>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'phum_options_group' );
                do_settings_sections( $this->settings_slug );
                submit_button( __( 'Save Settings', 'phum' ) );
                ?>
            </form>

            <h2><?php esc_html_e( 'Recovery', 'phum' ); ?></h2>
            <?php
            $this->render_recovery_section_desc();
            $this->render_recovery_key_field();
            ?>
        </div>
        <?php
    }

    /**
     * Success notice shown after the recovery key has been regenerated.
     *
     * @return void
     */
    private function render_regenerated_notice(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! isset( $_GET['phum_regenerated'] ) ) {
            return;
        }

        echo '<div class="notice notice-success is-dismissible"><p>'
            . esc_html__( 'Recovery key regenerated. Previous recovery links and bypass sessions no longer work.', 'phum' )
            . '</p></div>';
    }

    // =========================================================================
    // Section & Field Renderers
    // =========================================================================

    /**
     * Description for the Custom Pages section.
     *
     * @return void
     */
    public function render_custom_pages_section_desc(): void {
        echo '<p>'
            . esc_html__(
                'The Login Page is used for the login redirect and the login icon. Place the '
                . '[phum_account_link] shortcode where you want the account link to appear.',
                'phum'
            )
            . '</p>';
    }

    /**
     * Description for the Recovery section.
     *
     * @return void
     */
    public function render_recovery_section_desc(): void {
        echo '<p>'
            . esc_html__(
                'If the Login Page is wrong or broken, use this key to reach the standard '
                . 'WordPress login. Open wp-login.php with ?phum_bypass= followed by the key. '
                . 'Treat the key like a password: anyone with it can open the standard login form.',
                'phum'
            )
            . '</p>';
    }

    /**
     * Read-only recovery key, with Copy and Regenerate buttons.
     *
     * The input has no name attribute, so the key is never posted back with
     * the settings form. Regenerate submits its own form to admin-post.php.
     *
     * @return void
     */
    public function render_recovery_key_field(): void {
        $key         = (string) get_option( PHUM_BYPASS_KEY_OPTION, '' );
        $example_url = wp_login_url() . '?' . self::BYPASS_PARAM_NAME . '=[key]';

        $confirm = esc_attr( sprintf(
            'return confirm(%s);',
            wp_json_encode( __( 'Regenerate the recovery key? The current key and any open bypass sessions will stop working.', 'phum' ) )
        ) );
        ?>
        <input
            type="text"
            id="phum-recovery-key"
            class="regular-text code"
            value="<?php echo esc_attr( $key ); ?>"
            readonly
        />
        <button type="button" class="button" id="phum-copy-recovery-key">
            <?php esc_html_e( 'Copy', 'phum' ); ?>
        </button>
        <button
            type="submit"
            form="phum-regenerate-form"
            class="button"
            style="background:#d63638;border-color:#b32d2e;color:#fff;"
            onclick="<?php echo $confirm; ?>"
        >
            <?php esc_html_e( 'Regenerate', 'phum' ); ?>
        </button>
        <span id="phum-copy-status" aria-live="polite"></span>
        <p class="description">
            <?php
            echo esc_html( sprintf(
                /* translators: %s: example recovery URL. */
                __( 'Example: %s', 'phum' ),
                $example_url
            ) );
            ?>
        </p>

        <form id="phum-regenerate-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr( self::REGENERATE_ACTION ); ?>" />
            <?php wp_nonce_field( self::REGENERATE_ACTION ); ?>
        </form>
        <?php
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
            <option value="0"><?php esc_html_e( '— Select a page —', 'phum' ); ?></option>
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

    /**
     * Print the clipboard script on this plugin's settings page only.
     *
     * Hooked to admin_footer-{hook}. Uses the Clipboard API where available
     * and falls back to selecting the field and using execCommand('copy').
     *
     * @return void
     */
    public function print_copy_script(): void {
        ?>
        <script>
        ( function () {
            var btn    = document.getElementById( 'phum-copy-recovery-key' );
            var input  = document.getElementById( 'phum-recovery-key' );
            var status = document.getElementById( 'phum-copy-status' );

            if ( ! btn || ! input ) {
                return;
            }

            function done() {
                status.textContent = '<?php echo esc_js( __( 'Copied', 'phum' ) ); ?>';
            }

            function failed() {
                status.textContent = '<?php echo esc_js( __( 'Copy failed', 'phum' ) ); ?>';
            }

            function fallback() {
                input.select();
                try {
                    if ( document.execCommand( 'copy' ) ) {
                        done();
                    } else {
                        failed();
                    }
                } catch ( e ) {
                    failed();
                }
            }

            btn.addEventListener( 'click', function () {
                if ( navigator.clipboard && window.isSecureContext ) {
                    navigator.clipboard.writeText( input.value ).then( done, fallback );
                } else {
                    fallback();
                }
            } );
        } )();
        </script>
        <?php
    }

    // =========================================================================
    // Actions
    // =========================================================================

    /**
     * Handle the Regenerate button. Replaces the recovery key and redirects
     * back to the settings page.
     *
     * Hooked to admin_post_phum_regenerate_key.
     *
     * @return void
     */
    public function handle_regenerate_key(): void {
        $this->require_capability();
        check_admin_referer( self::REGENERATE_ACTION );

        update_option( PHUM_BYPASS_KEY_OPTION, wp_generate_password( 32, false ) );

        wp_safe_redirect( add_query_arg( 'phum_regenerated', '1', $this->settings_url() ) );
        exit;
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
            esc_html__( 'Settings', 'phum' )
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
            wp_die( esc_html__( 'You do not have permission to access this page.', 'phum' ) );
        }
    }
}
