<p align="center">
  <img src="assets/logo.svg" width="96" alt="SiteKeycard logo">
</p>

<h1 align="center">SiteKeycard</h1>

<p align="center">
  Give your AI app full administrator power over your WordPress site, with a key that you control.
</p>

<p align="center">
  <a href="https://github.com/bijoycodes/SiteKeycard/releases/latest"><strong>Download the latest version</strong></a>
</p>

![The Keys screen: every AI app has its own keycard, with a switch to turn it off](docs/images/keys.jpg)

SiteKeycard is a free WordPress plugin. It connects AI apps such as Claude Code, Cursor and ChatGPT to your site. Then you ask in the chat, and the AI does the work on your site:

> Make a small plugin that shows a welcome banner above the shop, and turn it on.

> Add a T-shirt in sizes S, M and L for 19.90, with 10 of each in stock.

> Make a page "About us" with Elementor, with a photo and a contact button.

> [!WARNING]
> An AI app with a key can do **everything** an administrator can do, also delete things. Changes are live at once. Make a backup first, and try it on a test site before you use it on a site that matters.

## Contents

- [What it can do](#what-it-can-do)
- [What you need](#what-you-need)
- [Install](#install)
- [Connect your AI](#connect-your-ai)
- [Your instructions and the log](#your-instructions-and-the-log)
- [Safety](#safety)
- [Update and remove](#update-and-remove)
- [Questions and problems](#questions-and-problems)
- [For developers](#for-developers)

## What it can do

| Part of your site | What the AI can do |
| --- | --- |
| Content | Pages, posts, menus, media, users and settings |
| WooCommerce | Products, variations, stock, orders, refunds and coupons |
| Elementor | Make pages and change parts of them |
| Plugins and themes | Create, edit, install, update, turn on or off, and delete |
| Code | Files, PHP code and server commands (if your host allows commands) |

WooCommerce and Elementor are optional. All 18 tools are in [What the AI can do](docs/tools.md).

## What you need

- WordPress 6.9 or newer
- PHP 7.4 or newer
- An administrator account
- An AI app that supports MCP, the standard way for AI apps to use other systems
- For an AI in the browser, such as ChatGPT: a live site with HTTPS

## Install

1. Open the [latest release](https://github.com/bijoycodes/SiteKeycard/releases/latest) and download **`sitekeycard-<version>.zip`**. Do not take "Source code".
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Choose the zip, click **Install Now**, and then **Activate Plugin**.
4. Open **SiteKeycard** in the menu.

SiteKeycard is only here on GitHub, not in the WordPress.org plugin directory. The directory does not accept new plugins that run code, and running code is a main part of this one.

## Connect your AI

Open **SiteKeycard → Set up your AI** and choose where your AI runs. The steps for your app are on the screen, with everything ready to copy.

### On your computer

For Claude Code, Claude Desktop, Cursor, VS Code (Copilot), Codex, Gemini CLI, Windsurf and other apps with MCP. This also works with a site on your own computer.

1. On the tab **Keys**, click **Create key** and give it a name.
2. Click **Set up an AI app with this key**, and choose your app.
3. Choose **Let your AI do it**, copy the message and send it to your AI app. Or choose **Do it yourself** and follow the steps.

![Set up Claude Code: copy one message, and the AI connects itself](docs/images/computer.jpg)

For Claude Code it is one command. This is an example. The screen gives you the real one, with your address and key:

```bash
claude mcp add --scope user --transport http my-shop "https://my-shop.example/wp-json/sitekeycard/mcp" --header "Authorization: Bearer YOUR-KEY"
```

### In the browser

For ChatGPT, Claude (web and phone), Gemini, Grok, Grok Bot, Perplexity, Mistral, Manus and Microsoft Copilot Studio. You do not copy a key. You sign in on your own site.

1. Copy the address from the screen and add it in your AI app. The steps show where.
2. A page of your own site opens. Log in and click **Connect**.
3. The app gets its own key. You can see it on the tab **Keys**.

![Set up ChatGPT in six steps](docs/images/browser.jpg)

Some AI apps only allow this on certain plans.

### Try it

Ask your AI:

> Give me an overview of my WordPress site.

More help is in [Connect an AI app](docs/connect.md).

## Your instructions and the log

**Your instructions** are rules that every AI app reads before it starts, such as your brand colour or your language. They guide the AI, but they do not block anything.

![Your instructions](docs/images/rules.jpg)

The **Log** shows what you asked, what the AI did, what came back and when. Open a line to see the details.

![The log, with every action of every AI app](docs/images/log.jpg)

## Safety

**Your key**

- A key is as strong as an administrator password. Never put it in an online chat, an email or Git.
- Give each AI app its own key. Then you can stop one without the others.
- Did someone else see your key? Turn it off or delete it on the tab **Keys**. It stops working at once.
- Keys do not expire. Delete the ones you no longer use.
- Use HTTPS on a live site.

**What is protected**

| | |
| --- | --- |
| PHP with a syntax error | Not saved by the file tools |
| A file change, plugin or theme that crashes the site | Undone, when the home page or wp-admin no longer opens |
| Files changed or deleted with the file tools | Kept for 7 days, and the AI can put them back |
| The database: orders, pages, users, settings | **Not protected.** Make a backup |
| Changes made with PHP code or server commands | **Not protected.** Make a backup |

## Update and remove

**Update:** there are no automatic updates. Download the new zip and upload it the same way as before. WordPress asks if you want to replace the current version. Your keys, instructions and log stay.

To hear about new versions, click **Watch → Custom → Releases** at the top of this page.

**Remove:** deactivate and delete the plugin in WordPress. This removes its keys, instructions, log and saved old files. What the AI made on your site stays.

## Questions and problems

<details>
<summary><strong>Does it cost anything?</strong></summary>

The plugin is free. Your AI app can have its own costs.
</details>

<details>
<summary><strong>Does the plugin send my data somewhere?</strong></summary>

The plugin has no tracking and no server of its own. The AI app you connect does receive what it reads on your site, and the company of that app handles it by its own rules.
</details>

<details>
<summary><strong>My AI gets error 401</strong></summary>

The key is wrong, off or deleted, or its user is no longer an administrator. If the key is right, your server may remove the `Authorization` header. Ask your host to let it through.
</details>

<details>
<summary><strong>ChatGPT or another AI in the browser cannot reach my site</strong></summary>

The site must be live, with HTTPS. A site on your own computer does not work with an AI in the browser. A firewall or security plugin can also block it. In **Settings → Permalinks**, choose anything other than **Plain**.
</details>

<details>
<summary><strong>Server commands do not work</strong></summary>

Some hosts do not allow them. The other tools still work.
</details>

<details>
<summary><strong>Is it tested with every AI app?</strong></summary>

Not yet. The tools are tested on a local site, and the sign-in with the official MCP library. Claude Code connects with its command, but a full chat with it is not tested yet. The apps in the browser are not tried on a live site yet. Did you try one? [Tell me how it went](https://github.com/bijoycodes/SiteKeycard/issues).
</details>

More answers are in [Connect an AI app](docs/connect.md#problems). Is something not working? [Open an issue](https://github.com/bijoycodes/SiteKeycard/issues) with your WordPress version, PHP version and AI app. **Never put your key in an issue.**

## For developers

The admin screens are made with React (from WordPress) and Tailwind CSS. The connection uses the official [MCP Adapter](https://github.com/WordPress/mcp-adapter) of WordPress.

```bash
git clone https://github.com/bijoycodes/SiteKeycard.git sitekeycard
cd sitekeycard
npm install
npm run build
```

Clone it in `wp-content/plugins`. The built files are in Git, so you need `npm` only when you change something in `src/`. To make the zip, run `composer export`.

| Document | About |
| --- | --- |
| [Architecture](docs/architecture.md) | Files, classes and how the plugin starts |
| [Development](docs/development.md) | Setup, screens, rules, adding a tool |
| [Release](docs/release.md) | Making the zip and a new version |
| [Changelog](docs/changelog.md) | What changed in each version |

## Licence

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html). Made by [Bijoy](https://bijoydev.vercel.app).

SiteKeycard is not made or approved by WordPress, WooCommerce, Elementor or the AI companies named here. Their names belong to them.
