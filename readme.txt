=== SiteKeycard ===
Contributors: bijoycodes
Tags: ai, mcp, ai agent, abilities, automation
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Give your AI app full administrator power over your WordPress site, with an auth key.

== Description ==

Make a key, give it to your AI app, and the AI can do everything an administrator can do:

* Pages, posts, menus, users and settings
* WooCommerce: products, variations, stock, orders, refunds, coupons
* Elementor: make pages and change parts of them
* Plugins and themes: install, update, write, change and delete
* Files, PHP code and server commands

It works with Claude Code, Claude Desktop, Cursor, VS Code, Codex, Gemini CLI, Windsurf and other apps that support MCP. In the browser it works with ChatGPT and other AI apps that let you add your own MCP server. For those your site must be live, with HTTPS.

A log shows what you asked, what the AI did, what came back and when.

PHP with a syntax error is not saved, and a file change that crashes the site is undone. Changed files are kept for 7 days. The database has no such protection, so make a backup before you use it on a live site.

The key is as strong as an administrator password. Keep it secret, and use it only on a site with HTTPS or on your own computer.

== Installation ==

1. Install and activate the plugin.
2. Open **SiteKeycard** in the menu of wp-admin and choose **Create key**.
3. Open **Set up your AI**, choose your app and follow the steps, or copy the message and let your AI do it.

== Source code ==

The files in `assets/build` are made from the readable source in the `src` folder, with React (from WordPress), Tailwind CSS and esbuild. To build them: `npm install` and `npm run build`.

The connection uses the official [MCP Adapter](https://github.com/WordPress/mcp-adapter) of WordPress.

== Credits ==

Font: Schibsted Grotesk, Copyright 2023 The Schibsted-Grotesk Project Authors, SIL Open Font License 1.1.

== Changelog ==

= 1.0.0 =
* Connection for AI apps with auth keys that you can see, turn off and delete.
* 18 tools: overview, PHP, commands, WordPress and WooCommerce, files, Elementor, media, abilities of other plugins.
* Your own instructions for the AI.
* Sign-in for AI apps in the browser: ChatGPT, Claude, Gemini, Grok, Grok Bot, Perplexity, Mistral, Manus and Microsoft Copilot Studio.
* Setup steps for 7 AI apps on your computer, and a message that lets the AI add the site itself.
* A log of what was asked, what the AI did and what came back.
