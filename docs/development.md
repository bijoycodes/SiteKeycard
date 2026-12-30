# Development

## Setup

```bash
composer dump-autoload -o --no-dev   # after adding a class
npm install                          # once: Tailwind and esbuild
npm run build                        # after a change in src/
composer export                      # makes the zip
```

While working on the screens, run `npm run watch:js` and `npm run watch:css` in two terminals.

- PHP 7.4 or newer syntax only. WordPress 6.9 or newer.
- Prefixes: `sitekeycard_`, `SITEKEYCARD_`, `sitekeycard-` for handles, CSS `skc-`.
- `vendor/` and `assets/build/` belong in Git, so the plugin works without building. `node_modules/` and `release/` do not.

## The screens (`src/`)

React and Tailwind CSS 4. React is not in our file: WordPress has it (`wp-element`), and `src/element.js` passes it on.

| File | What |
| ---- | ---- |
| `index.jsx` | The app: tabs |
| `Keys.jsx` | The keys: cards, create, show, switch, delete |
| `Setup.jsx` | Set up your AI: choose app, sign-in in the browser or a key, key test, message for the AI, steps |
| `apps.js` | Per AI app: the text to copy and the message for the AI |
| `Rules.jsx` | Your instructions |
| `Log.jsx` | The log |
| `parts.jsx` | Small shared parts: icons, buttons, copy, panel, field, switch, choice, fold, notice, copy box |
| `api.js` | Data and texts from PHP, requests, key test, copy |
| `admin.css` | Colors (`@theme`) and base styles |

- All texts come from `Admin\Page::config()`, so they can be translated in PHP. Do not write texts in `src/`.
- All styles are inside `#skc`, so they change nothing outside our page.

## Adding a class

Make `includes/<Sub>/<ClassName>.php` with namespace `Bijoy\SiteKeycard\<Sub>`, the `ABSPATH` check and the `Singleton` trait. Register its hooks in the constructor and start it in `Plugin::init_classes()`. Then run `composer dump-autoload -o --no-dev`.

`self::log()` from the `Log` trait writes to the PHP error log with `WP_DEBUG` on, never to a file in the plugin: that file would be public.

## Adding a tool

Add it to `tools()` of a class in `includes/Tools/`. A new class also goes in `Toolbox::CLASSES`. The description is for the AI: say what the tool does and when to use it. Return an array, or a `WP_Error` with a text that tells how to do it right. Set `readonly` only when it changes nothing.

## Testing

Test crashes and deleting on a separate copy of WordPress with its own database, never on a site that matters.

## Design

- The idea is a glass access card. A key looks like a real keycard: blue glass, with a hole and a coloured stripe. It leans to the pointer and catches the light. The stripe has the same colour in the key list and the log.
- Panels are frosted glass (`.skc-glass`), code is dark (`.skc-night`). Two soft shapes in blue and coral, from the logo, lie far behind them.
- The logo is `assets/logo.svg`: a coral card behind a blue card with a keyhole. `Logo` in `src/parts.jsx` is the same drawing in parts that can move, and `assets/menu-icon.svg` is the version in one colour for the menu. Change all three together.
- Entrance animations use `backwards`, never `both`: an animation that stays on a parent breaks the glass of what is inside. For people who ask for less motion or less transparency, both are off.
- The connect page has its own small copy of these styles, in `Auth\ConnectPage`.
- The screen uses the full width of wp-admin. Only lines of text have a limit, so they stay easy to read.
- Colours are in `@theme` in `src/admin.css`. The font is Schibsted Grotesk, in `assets/fonts` with its licence (SIL Open Font License 1.1), so nothing is loaded from another site.
- Motion is short and happens once: a tab comes in part by part, the logo comes together when the page opens, a new card slides in, a deleted one falls away, details fold open. Nothing keeps moving by itself. In the tabs and the app list, one blue background (`Slider` in `src/parts.jsx`) slides to what you choose, in 0.42 seconds: fast enough to feel direct, slow enough to follow.

## Adding an AI app

Add the steps to `Admin\Guides::all()` and the text to `setups` in `src/apps.js`, with the same id. Try it in the real app. An app in the browser needs only the steps, with `'place' => 'browser'`. The link for Claude and the message for Grok Bot are in `src/apps.js`. Add the site that gets its answer to `ConnectPage::APPS`.

## Packages

- `wordpress/mcp-adapter` has a fixed version, because it is below 1.0 and can change. Update it on purpose and test the connection after it, also next to Elementor.
- `automattic/jetpack-autoloader` must stay in `require`: only then Composer makes `vendor/autoload_packages.php`.

## The zip

`composer export`, see [release.md](release.md). `bin/export.php` finds the name and version by itself, so the same file works in every plugin.
