# Feature plan and build order

**State: approved by Bijoy on 30 December 2026. All 8 steps are built and tested on a local site. Version 1.0.0 is on GitHub.**

## The idea

You make an **auth key** and give it to your AI app. With that key the AI can do **everything an administrator can do**: content, WooCommerce, Elementor, plugins, themes, users, settings, files, PHP and commands.

What Bijoy decided:

- Full administrator power, with no limits per area and no approval step.
- Simple auth keys. They do not expire.
- A simple connection.
- The AI can write, edit and delete code, also whole plugins.
- WooCommerce and Elementor are fully covered.

## Connection

1. Open **SiteKeycard** in wp-admin and click **Create key**.
2. Choose your AI app and copy the ready-made command or message. The key is already in it.
3. Paste it in the AI app. Done.

For Claude Code it looks like this:

```
claude mcp add --scope user --transport http my-site https://example.com/wp-json/sitekeycard/mcp --header "Authorization: Bearer YOUR-KEY"
```

- The AI works as the administrator who made the key, so new posts and changes carry that name.
- A key works until you turn it off or delete it. You can have more keys, each with a name.
- You can see a key again (asked by Bijoy). It is encrypted in the database, so a leaked database alone does not give it away.
- It works with AI apps that let you set a key or header, such as Claude Code. AI apps in the browser, such as ChatGPT, sign in on a page of the site and get their own key (asked by Bijoy after the first version).

## What the AI can do

A few strong tools instead of a hundred small ones. AI apps work better with a short list, and these tools reach everything.

| Tool | What it does |
| ---- | ------------ |
| **Site overview** | WordPress, PHP, theme, plugins, post types, WooCommerce and Elementor versions. The AI calls this first |
| **Run PHP** | Any PHP code, with all of WordPress, `$wpdb` and all plugins loaded |
| **Run command** | Any WP-CLI command, and other server commands |
| **List files, read file** | Any file of the WordPress site |
| **Write file, edit file, delete file** | Create and change plugins, themes, CSS, JS and any other file |
| **WordPress API** | Any REST route: posts, pages, media, users, menus, comments, settings, and all of WooCommerce |
| **Get Elementor page, save Elementor page** | Read and change the full design of a page |
| **Upload media** | From an address or from the AI app |
| **Plugin abilities** | List and run what other plugins offer through the WordPress Abilities API |

### What that covers

| Area | Examples |
| ---- | -------- |
| Content | Create, edit, publish and delete pages, posts and custom post types, also for good |
| WooCommerce | Products, variations, prices, stock, orders, refunds, customers, coupons, shipping, tax, payment settings, reports |
| Elementor | Create a page, change sections, containers and widgets, templates, global colours and fonts |
| Code | Create a plugin from nothing, activate it, change it, delete it. The same for themes |
| Plugins and themes | Install, update, activate, deactivate, delete |
| Users | Create, change role, delete |
| Database | Read and change any table |
| Settings | All options of WordPress and plugins |

**How WooCommerce works:** through WooCommerce's own API inside the site. So stock, totals, emails and other plugins react as if a person did it. No separate WooCommerce keys are needed.

**How Elementor works:** the page is saved through Elementor itself, not written straight into the database. So its styles are rebuilt and the page still opens in the Elementor editor.

## Helping the AI do good work

- **Built-in instructions** tell the AI which tool to use for which job, and the right way for WooCommerce, Elementor and plugin code.
- **Your own instructions:** a text box for rules of your site, such as brand colours or "write in Bangla". The AI reads it at the start.
- **Clear errors:** the AI gets the real error message, file and line, so it can repair its own mistake.

## Keeping the connection alive

The AI works through the site, so a site that is down also locks the AI out. Two things happen by themselves, without asking you anything:

- **PHP is checked before it is saved.** A file with a syntax error is refused, and the AI gets the reason.
- **A broken change is put back.** After changing PHP of an active plugin or theme, SiteKeycard opens the site once. If the site crashes, the old file returns and the AI gets the error.

A file changed or deleted with the file tools is kept for 7 days, so the AI can bring it back when you ask.

## Screens

One page in React, with tabs:

| Part | What |
| ---- | ---- |
| Keys | Create, see, copy, rename, turn on and off, delete, last used |
| Instructions | Your own rules for the AI |
| Set up your AI | Steps, commands, and a message that lets the AI add the site itself (asked by Bijoy after the first version) |
| Log | What was asked, what the AI ran, what came back and when (asked by Bijoy after the first version) |

## Technical choices

| Part | Choice | Why |
| ---- | ------ | --- |
| MCP | Official package `wordpress/mcp-adapter`, now 0.7.4 | GPL, PHP 7.4+. We do not have to write the protocol |
| Tools | WordPress Abilities API | Part of WordPress since 6.9 |
| WooCommerce and WordPress API | Called inside the site, not over the internet | Fast, and works on localhost |
| Commands | Found automatically, with a clear message if the host blocks them | Some hosts do not allow server commands. PHP still works there |
| Storage | WordPress options for keys and settings, one table for the log | Simple |
| Claude Code test | `claude mcp get` shows Connected | The command line on this Mac is not signed in. The tools were tested by calling them the way an AI app does, so a full chat is still to be tested |

Elementor already includes the same MCP package (0.7.1 inside version 4.4.5). A shared loader takes the newest copy, so they do not conflict. Tested in step 1.

The files are in [architecture.md](architecture.md).

All code is our own.

## Build order

Each step works by itself and is tested before the next one starts.

| Step | Build | Done when |
| ---- | ----- | --------- |
| **1. Connection** (built) | Key, address for AI apps, site overview tool, setup on the screen | Claude Code connects with one command and reads the site; a wrong or old key is refused; it works next to Elementor |
| **2. Full power** (built) | Run PHP, run command, WordPress API | Claude Code creates, edits and deletes a page, a user and a setting |
| **3. Files and code** (built) | File tools, syntax check, put back | Claude Code builds a small plugin, activates, changes and deletes it. A plugin broken on purpose does not take the site down |
| **4. WooCommerce** (built) | Instructions and tests | Claude Code makes a product with variations, changes stock, makes an order and refunds it |
| **5. Elementor** (built) | Get and save page | Claude Code builds a page and changes one part of it. It looks right and opens in the Elementor editor |
| **6. Media and plugin abilities** (built) | Upload, list and run abilities | An image is uploaded and placed on a page |
| **7. Screen and instructions** (built) | Own instructions, log, setup for more AI apps | A new person connects in under two minutes |
| **8. Release** (built) | Uninstall, readme, security check, zip | Installed from the zip on a clean site and working |

WooCommerce and Elementor are installed on the local site.

**Later, if wanted:** sign-in page for online AI apps, WooCommerce and Elementor extensions, chat inside WordPress, multisite.

## What to know before using it

- **The key is as strong as an administrator password.** Anyone who has it controls the whole site. On a live site it needs HTTPS.
- **There is no question before a change.** A wrong instruction can delete orders or pages. Make a backup before using it on a live site. Deleted database content has no automatic way back.
- **Text on the site can mislead an AI**, for example a comment that contains instructions. With full power the damage can be large, so use a good AI model.
- **Not for the WordPress.org directory.** It does not accept new plugins that run any code ([FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)). The zip is on GitHub instead.
