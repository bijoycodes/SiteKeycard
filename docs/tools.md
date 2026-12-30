# What the AI can do

The AI works as the administrator who made the key. There are 18 tools. Their names for the AI start with `sitekeycard-`.

| Tool | What it does |
| ---- | ------------ |
| `overview` | Your instructions, how to work here, versions, folders, theme, plugins, post types |
| `run-php` | Any PHP code, with WordPress, `$wpdb` and all plugins loaded |
| `run-command` | WP-CLI and other server commands |
| `wordpress-api` | Any REST route: pages, posts, users, menus, settings, all of WooCommerce |
| `api-routes` | Finds routes and what they need |
| `list-files`, `search-files`, `read-file` | Look in files |
| `write-file`, `edit-file`, `delete-file` | Change files, also PHP |
| `put-back` | Brings an old version of a file or folder back |
| `get-elementor-page`, `save-elementor-page` | Read, make and change Elementor pages, templates and the site-wide design |
| `elementor-widgets` | Which widgets there are and what settings they have |
| `upload-media` | Images and files, from an address, the server or the AI app |
| `plugin-abilities`, `run-ability` | What WordPress and other plugins offer through the Abilities API |

Every tool that changes something needs a `request`: what you asked, in one sentence. You read it back in the [log](log.md).

## Things to ask

- "Make a page About us with Elementor, with a photo and a contact button."
- "Add a T-shirt in sizes S, M and L for 19.90, with 10 of each in stock."
- "Make a small plugin that shows a notice above the shop, and turn it on."
- "Which plugins need an update? Update them."

## Protection

These work by themselves and never ask anything.

- PHP with a syntax error is not saved.
- When a changed file of WordPress, an active plugin or the active theme crashes the site, the change is undone. The same when a plugin or theme is switched on that crashes the site.
- Files changed or deleted with the file tools are kept for 7 days in `wp-content/sitekeycard-backups`. Nobody can read them over the internet.
- The file tools do not delete the main folders of WordPress or SiteKeycard itself.

**Not protected:** the database, and files changed with `run-php` or `run-command`. A deleted order or page is gone. Make a backup before you use it on a live site.

The check opens the home page and one address of wp-admin. A mistake that only breaks another page is not seen.

## Commands on your server

`run-command` finds WP-CLI and PHP by itself. When it does not, set the paths in `wp-config.php`:

```php
define( 'SITEKEYCARD_WP_CLI', '/path/to/wp' );
define( 'SITEKEYCARD_PHP', '/path/to/php' );
```

Some hosts do not allow commands. The other tools still work.
