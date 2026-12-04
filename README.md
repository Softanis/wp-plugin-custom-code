# Softanis :: Custom Code

WordPress plugin to manage custom PHP, CSS, and JavaScript snippets from wp-admin with placement, location targeting, and condition rules.

## Features

- Admin UI to create, edit, search, and delete snippets.
- Supports PHP, CSS, and JavaScript snippet content.
- Placement options:
  - `header` (`wp_head`)
  - `footer` (`wp_footer`)
- Location targeting:
  - Everywhere
  - Every page / specific page
  - Every post / specific post / specific post category
- Condition builder support for:
  - User logged in status
  - User role checks
  - User registration date
  - Post date
- Restricts plugin access to users with `manage_options`.

## Requirements

- WordPress
- PHP compatible with your WordPress version

## Installation

1. Copy the `softanis-custom-code` folder into `wp-content/plugins/`.
2. Go to **Plugins** in WordPress admin.
3. Activate **Softanis :: Custom Code**.

On activation, the plugin creates a custom database table: `{wp_prefix}softanis_custom_code`.

## Usage

1. In wp-admin, open **Softanis Custom Code**.
2. Click **Add New**.
3. Set snippet name, placement, location, and optional conditions.
4. Add code in one or more editors (PHP/CSS/JavaScript).
5. Save the snippet.

## Important Safety Notes

- PHP snippets are executed using `eval()`. Invalid code can break site output or cause fatal errors.
- Only trusted administrators should be allowed to manage snippets.
- Test changes in staging first and keep backups before running new PHP snippets.

## Plugin Details

- **Plugin Name:** Softanis :: Custom Code
- **Version:** 1.0.0
- **Author:** Softanis
- **Plugin URI:** https://softanis.com/
- **Text Domain:** `softanis-custom-code`

## License

No license file is currently included in this plugin directory.
