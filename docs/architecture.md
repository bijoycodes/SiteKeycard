# Architecture

```
sitekeycard/
├── sitekeycard.php        header, autoloader, bootstrap class, constants
├── includes/              PHP, namespace Bijoy\SiteKeycard\
│   ├── Plugin.php         main class, daily cleanup
│   ├── Admin/             Page (loads React), Guides (steps per AI app)
│   ├── Auth/Key.php       makes, stores, shows and checks the keys
│   ├── Auth/SignIn.php    sign-in for AI apps in the browser (OAuth)
│   ├── Auth/ConnectPage.php  the page with the button Connect
│   ├── Mcp/Server.php     the address for AI apps
│   ├── Rest/Connection.php  what our own screen asks
│   ├── Activity/Log.php   the log
│   ├── Files/             Disk (safe changes), Backup (old versions)
│   ├── Support/           Guard, SiteCheck, Shell, Guide
│   ├── Tools/             Toolbox, and a class per group of tools
│   └── Traits/            Singleton, Log
├── src/                   React and Tailwind source
├── assets/build/          built script and styles, made by npm run build
├── assets/logo.svg        the logo
├── assets/menu-icon.svg   the logo in one colour, for the menu of wp-admin
├── bin/export.php         makes the zip
├── vendor/                autoloader and the MCP package
├── uninstall.php          removes our data when the plugin is deleted
└── docs/                  this documentation
```

## How it starts

`plugins_loaded` → `SiteKeycard::instance()` → constants → `Plugin::instance()` → `Mcp\Server`, `Auth\SignIn`, `Rest\Screen`, and `Admin\Page` (only in wp-admin).

Constants, available after `plugins_loaded`: `SITEKEYCARD_PLUGIN_FILE`, `SITEKEYCARD_PLUGIN_DIR`, `SITEKEYCARD_PLUGIN_URL`, `SITEKEYCARD_PLUGIN_VERSION` (the time when `WP_DEBUG` is on, so the browser does not keep old files).

## The keys

`Auth\Key` keeps the keys in the option `sitekeycard_keys`, by id: name, SHA-256 hash, the key encrypted (sodium, with `wp_salt( 'auth' )`), the last four characters, colour, the user who made it, date, and on or off.

- Requests are checked against the hash. The encrypted key is only for showing it again to an administrator. The database alone does not give a key away, but the database together with `wp-config.php` does.
- `Key::all()` moves the single key of the first version (option `sitekeycard_key`) to the list. Only its hash was kept, so it works but cannot be shown.
- The page never has a full key in it. The screen asks for one with `GET keys/<id>/secret`.

- A request with `Authorization: Bearer <key>` continues as the user who made the key. That user must still have `manage_options`, checked on each request.
- The key works only at our MCP address, not on the rest of the REST API.
- A key that is off or deleted is refused at once.

## Sign-in for the browser

AI apps in the browser have no field for a key. `Auth\SignIn` is a small OAuth 2.1 server for them. The result is a normal key (field `from` has the site of the app), so everything about keys also counts for them.

| Address | For |
| ------- | --- |
| `/wp-json/sitekeycard/oauth/resource` | Tells where to sign in. The header `WWW-Authenticate` of a 401 points to it |
| `/wp-json/sitekeycard/oauth/.well-known/openid-configuration` | The addresses below. Also at `/.well-known/…` of the domain, when WordPress gets that request |
| `POST /wp-json/sitekeycard/oauth/register` | An app introduces itself. This gives no access |
| `/sitekeycard-connect` | The page where an administrator clicks Connect |
| `POST /wp-json/sitekeycard/oauth/token` | Changes the code for a key |

- Registering saves nothing: the id of an app holds its name and addresses, signed with `wp_salt( 'auth' )`. So nobody can fill the database.
- A code works once, for five minutes, for the same app, address and proof (PKCE S256 is required).
- Answers go only to an address that the app registered: https, or http on localhost.
- The name on the page comes from the address (`ConnectPage::APPS`), not from what the app says. For other addresses there is a warning.
- The page needs an administrator and a nonce, and cannot be put in a frame.
- There is no refresh token, because keys do not expire.

## The address for AI apps

`Mcp\Server` makes `/wp-json/sitekeycard/mcp` with the official package `wordpress/mcp-adapter`. It is the only class that knows this package. Without a good key the answer is 401, which also says where an app can sign in. 

Other plugins, such as Elementor, can bring the same package. `vendor/autoload_packages.php` (Jetpack Autoloader) loads the newest copy for all of them, and `Mcp\Server` starts it only when nobody else did.

## Tools

`Tools\Toolbox` makes a WordPress ability of every tool, and adds the required field `request` to tools that change something. Each class in its list `CLASSES` has `tools()`. All abilities have `Key::is_signed_in` as permission, so they do not run in another way, also not for an administrator. The tools are listed in [tools.md](tools.md).

Every tool runs through `Support\Guard`, which:

- gives errors back as text, also a fatal error or `exit` (then the answer is written when PHP stops);
- keeps what other plugins print out of the answer;
- looks whether the active plugins or theme changed, and undoes that when the site crashes;
- adds a line to the log: tool, request, app, key name, input, result, time. `Activity\Log` hides secrets and cuts long texts before it saves.

`Support\SiteCheck` opens the home page and `admin-ajax.php` with the crash check of the file editor of WordPress. When the site cannot open itself, a change is kept and the AI is told that it was not checked.

`Files\Disk` checks the syntax, makes a backup, changes the file, runs `SiteCheck` when the file is part of what runs on every page, and undoes the change when the site crashes. When the site was already broken, the change stays, because it can be part of the repair.

`Support\Guide` has the instructions for the AI. A short text goes along when an app connects, the rest is in the overview.

## What is stored

| Where | What |
| ----- | ---- |
| Option `sitekeycard_keys` | The keys, see above |
| Option `sitekeycard_used` | Last use per key |
| Option `sitekeycard_instructions` | Your instructions |
| Option `sitekeycard_db` | Version of the table |
| Table `<prefix>sitekeycard_log` | The log, 30 days and at most 5,000 lines |
| Folder `wp-content/sitekeycard-backups` | Old versions of files, 7 days, one `.php` file each that stops at once when opened |

The daily task `sitekeycard_daily` removes what is too old. Deleting the plugin removes all of this.

## The admin page

`Admin\Page` adds the menu item, for users with `manage_options`. It loads the script and styles only on its own page, and gives the script its data and texts in `window.siteKeycard`. React then draws the screen in `#skc`. The screen uses `POST sitekeycard/v1/keys` (make a key), `POST` and `DELETE sitekeycard/v1/keys/<id>` (name, on or off, delete), `GET sitekeycard/v1/keys/<id>/secret` (show it), `POST sitekeycard/v1/instructions`, `GET` and `DELETE sitekeycard/v1/actions` and `GET sitekeycard/v1/actions/<id>` (the log), only for users with `manage_options`.

WordPress 6.9 or newer is needed, because the Abilities API is part of WordPress since that version.
