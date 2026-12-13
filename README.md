# PHUM

A WordPress plugin for controlling the login experience and showing a
logged-in account link on your site.

It does three things:

- **Login redirect:** sends visitors who open `wp-login.php` to a custom login page you design.
- **Account link:** a `[phum_account_link]` shortcode that shows a login icon to logged-out visitors and the user's name to logged-in visitors.
- **Settings:** a settings page under **Settings → PHUM** for choosing the pages these features use.

Only WordPress's native login is supported. The plugin does not integrate with SSO or SAML providers.

## Requirements

- WordPress 6.3 or later
- PHP 8.1 or later

## Installation

1. Download the plugin folder or a release `.zip`.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, or copy the `phum` folder into `wp-content/plugins/`.
3. Activate **PHUM**.
4. Go to **Settings → PHUM** and configure the pages described below.

Deactivating the plugin keeps your settings. Deleting the plugin from the Plugins screen removes its settings (see [Uninstalling](#uninstalling)).

## Configuration

All settings are on **Settings → PHUM**.

### Login Redirect

**Custom Login Page:** the page visitors are sent to when they open `/wp-login.php` directly. Select the page that contains your custom login form.

Logout is always allowed through to `wp-login.php`, so users can sign out. Other `wp-login.php` actions, such as password reset, are redirected like any other request unless you allow them. See [Allowing other login actions](#allowing-other-login-actions).

If no page is selected, or the selected page no longer exists, visitors are sent to `/login` on your site.

### Account Link

**Login Page:** the page the login icon links to when a visitor is logged out.

**My Account Page:** the page the user's name links to when they are logged in.

Both settings fall back to `/login` and `/my-account` if they are not set or the page cannot be found. The two settings are independent, so they can point to the same page or to different ones.

## Usage

Place the shortcode wherever you want the account link to appear:

```
[phum_account_link]
```

What visitors see:

| Visitor state | Output |
|---|---|
| Logged out | A user icon linking to the Login Page. The link has the accessible label "Log in". |
| Logged in | The user's first and last name, linking to the My Account Page. If the name is incomplete, the first name, last name, or display name is used, in that order. |

Common places to add the shortcode:

- **Block themes:** add a Shortcode block to the header template part.
- **Classic themes:** add a Shortcode widget to a header widget area, or call `do_shortcode( '[phum_account_link]' )` in `header.php`.

The plugin outputs no CSS. Style the link with your theme. The classes are:

- `.phum-account-link` on every link
- `.phum-account-link--login` when logged out
- `.phum-account-link--user` when logged in

The icon is inline SVG, so logged-out visitors don't load any extra stylesheet.

## Allowing other login actions

By default, only `wp-login.php?action=logout` bypasses the redirect. If your custom login page doesn't handle password reset itself, allow those actions through with the `phum_allowed_login_actions` filter. Add this to your theme's `functions.php` or a small site-specific plugin:

```php
add_filter( 'phum_allowed_login_actions', function ( array $actions ): array {
    return array_merge( $actions, [ 'lostpassword', 'rp', 'resetpass' ] );
} );
```

Test password reset after making this change. Reset links point to `wp-login.php?action=rp`, so the redirect would break them if the action is not allowed.

## Recovery

If the Login Redirect page is wrong or the custom login page is broken, you can still reach the standard WordPress login form.

**Option 1: recovery key.** The key is shown in the Recovery section of **Settings → PHUM**. Use the Copy button, then open this URL in a browser while logged out:

```
https://yoursite.example/wp-login.php?phum_bypass=KEY
```

Replace `KEY` with the value from the options page. The plugin sets a cookie that lets the standard login form work for 30 minutes, then redirects you to the normal `wp-login.php` page. Fix the Login Redirect page in **Settings → PHUM** and log in.

Treat the key like a password. Anyone who has it can open the standard login form. If it leaks, delete the `phum_bypass_key` option, then deactivate and reactivate the plugin to generate a new key.

**Option 2: turn the redirect off.** If the key can't be reached, add this line to `wp-config.php` using your host's file manager or SFTP:

```php
define( 'PHUM_DISABLE_LOGIN_REDIRECT', true );
```

This disables the redirect for every visitor until you remove the line. Remove it once the login page is fixed.

## Uninstalling

Deleting the plugin from **Plugins** removes the `phum_options`, `phum_version`, and `phum_bypass_key` options and the `phum_cache` transient. It does not change any user accounts, pages, or menus.

## Development

### Project structure

```
phum/
├── phum.php                     Plugin header, constants, bootstrap
├── uninstall.php                Runs on plugin deletion
├── includes/
│   ├── class-activator.php      Activation and default options
│   ├── class-deactivator.php    Deactivation
│   ├── class-phum.php           Loads classes and registers hooks
│   ├── class-admin.php          Settings page and sanitization
│   ├── class-login-redirect.php Redirects wp-login.php, recovery key
│   └── class-account-link.php   [phum_account_link] shortcode
└── languages/
```

### Options

Settings are stored in one array under the `phum_options` key.

| Key | Default | Purpose |
|---|---|---|
| `login_redirect_page_id` | `0` | Page that `wp-login.php` requests are redirected to |
| `account_link_login_page_id` | `0` | Page the logged-out icon links to |
| `account_link_account_page_id` | `0` | Page the logged-in name links to |

The defaults in `PHUM_Activator::default_options()` define the schema. Any option not listed there is discarded when settings are saved.

The recovery key is stored separately, in `phum_bypass_key`, so saving the settings form cannot change it.

### Constants

| Constant | Where | Purpose |
|---|---|---|
| `PHUM_DISABLE_LOGIN_REDIRECT` | `wp-config.php` | Set to `true` to turn off the login redirect |

### Hooks

| Hook | Type | Purpose |
|---|---|---|
| `phum_allowed_login_actions` | Filter | Adds `wp-login.php` actions that bypass the redirect. Receives and returns an array of action slugs. |

## License

GPL v2 or later. See [LICENSE](LICENSE).

## Author

Paul Hiles, [paul.hiles.ca](https://paul.hiles.ca)
