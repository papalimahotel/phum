# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-13

### Changed
- Shortcode renamed from `[phum_account_link]` to `[phum_user_menu]`. The old name still works as an alias. CSS classes renamed from `.phum-account-link` to `.phum-user-menu`.


## [0.12.0] - 2026-12-12

### Added

- Regenerate button for the recovery key. It creates a new key and invalidates the previous key and any open bypass sessions.

### Changed

- Login Redirect and Account Link settings merged into a single Custom Pages section. The Login Page setting now controls both the login redirect and the logged-out icon link.
- Logged-out login icon replaced with an arrow-into-bracket "log in" icon, drawn as an inline SVG using a Material Design glyph (Apache License 2.0).

### Removed

- `account_link_login_page_id` option. Its value is no longer read, so the Login Page setting must be selected again if the icon and redirect pages differed.

## [0.11.0] - 2026-12-12

### Added

- Recovery key. A secret key in `phum_bypass_key`, generated on activation, lets an administrator open the native WordPress login at `wp-login.php?phum_bypass=KEY`. The bypass is stored in a browser cookie for 30 minutes.
- Recovery key shown read-only on **Settings → PHUM**, with a Copy button.
- `PHUM_DISABLE_LOGIN_REDIRECT` constant for `wp-config.php`, which turns the login redirect off as a last resort.
- Upgrade check that creates the recovery key on in-place updates, when the activation hook does not run.

### Changed

- Uninstall now also removes the `phum_bypass_key` option.

## [0.10.1] - 2026-12-11

### Changed

- Plugin renamed from "User Management" to "PHUM". The text domain is now `phum`.
- Settings submenu label and page title changed from "User Management" to "PHUM".
- Main file renamed to `phum.php`, and the main class file renamed to `includes/class-phum.php`.
- Settings page slug changed to `phum-settings`. The settings page URL is now `options-general.php?page=phum-settings`. This replaces the `phum-user-management-settings` slug introduced in 0.10.0.

## [0.10.0] - 2026-12-11

### Added

- `[phum_account_link]` shortcode. Shows a login icon to logged-out visitors and the user's name to logged-in visitors.
- Account Link settings section with separate Login Page and My Account Page selectors.
- `Update URI` plugin header, so WordPress does not match this plugin against a plugin of the same slug on WordPress.org.
- `phum_allowed_login_actions` filter for allowing other `wp-login.php` actions through the login redirect.

### Changed

- The User Management settings page moved from a top-level admin menu to **Settings → User Management**.
- The settings page URL became `options-general.php?page=phum-user-management-settings`.
- The `user_menu_id` option was removed. Account Link uses the shortcode, not a menu item swap.
- Options are now prefixed `phum_`.

### Removed

- Dashboard Menu feature, including its settings and the Dashboard link injected into navigation menus.
- Login Method feature, including SSO detection, the SSO fallback role setting, the All Users column, and the related badge styles.
- User Menu feature, which replaced the Login item in a nav menu with the user's name. Replaced by the shortcode.
- Admin overview page and the admin stylesheet and scripts.
- The `qse_um` prefix, `QSE_` classes, and `qse-` class names.

### Fixed

- The plugin showed a false update notice from another WordPress.org plugin that used the same slug.

## [0.9.0] - 2026-12-11

### Added

- Initial release as a standalone plugin, derived from the QSE User Management plugin.
- Login redirect from `wp-login.php` to a configured custom login page.
- Navigation menu feature that replaced the Login item with the logged-in user's name, linked to the My Account page.
- Settings page for the login redirect and user menu.

[0.12.0]: https://github.com/papalimahotel/phum/compare/v0.11.0...v0.12.0
[0.11.0]: https://github.com/papalimahotel/phum/compare/v0.10.1...v0.11.0
[0.10.1]: https://github.com/papalimahotel/phum/compare/v0.10.0...v0.10.1
[0.10.0]: https://github.com/papalimahotel/phum/compare/v0.9.0...v0.10.0
[0.9.0]: https://github.com/papalimahotel/phum/releases/tag/v0.9.0
