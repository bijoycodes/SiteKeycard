# Connect an AI app

There are two ways. On the tab **Set up your AI**, first choose **Browser** or **Computer**, and then your app. The small text under each name says how it connects. Its steps are next to the list, or below it on a phone.

| Where the AI is | How | Apps |
| --------------- | --- | ---- |
| In the browser | You sign in on your own site, no key to copy | ChatGPT, Claude (web and phone), Gemini, Grok, Grok Bot, Perplexity, Mistral, Manus, Microsoft Copilot Studio |
| On your computer | You give the app a key | Claude Code, Claude Desktop, Cursor, VS Code, Codex, Gemini CLI, Windsurf |

## In the browser

1. Copy the address from **Set up your AI** and add it in the AI app as a custom MCP server or connector.
2. The app opens a page of your own site. Log in as an administrator and click **Connect**.
3. SiteKeycard makes a key with the name of the app. It is a card on the tab **Keys**: turn it off or delete it to stop the app.

Two apps have a shorter first step:

- **Claude:** the button **Add to Claude** opens the form of Claude with the name and address already filled in. You still confirm there. The button is off when an AI in the browser cannot reach the site.
- **Grok Bot:** copy the message and paste it in the chat with your bot. This is another app than the normal Grok chat, and needs a paid plan. If its sign-in does not work, give it a separate key.

The other apps have no such way in their documentation, so they keep the steps.

What you need:

- A live site with HTTPS. An AI in the browser cannot reach a site on your own computer.
- Any permalink setting other than Plain.
- An account that may add its own connectors. This differs per app and plan. Gemini has it only for people of 18 and older in the US, in English, with a personal Google account.

The page shows which site the answer goes to. Click Connect only when you started it yourself. SiteKeycard warns when it does not know the app.

Tested with the official MCP library, which signs in like these apps do. Not tried yet in the real ChatGPT, Claude, Gemini, Grok, Grok Bot, Perplexity, Mistral, Manus or Copilot Studio, because that needs a live site. Their steps come from the documentation of each company, and for Grok Bot from answers on the [Cursor forum](https://forum.cursor.com/t/grok-bot-remote-mcp-support/177375).

## On your computer

1. In wp-admin, open **SiteKeycard** and choose **Create key**. Give it a name, for example the app or computer that will use it.
2. Choose **Set up an AI app with this key** and pick your app. The key is already filled in. On the screen it is hidden, but **Copy** copies the real key.
3. Use one of these two ways.

**Let your AI do it.** Copy the message and send it to your AI app. It adds the site to its own settings and tells you what to do next. This works for AI apps that can change files or run commands on your computer.

**Do it yourself.** Follow the numbered steps for your app.

| App | How |
| --- | --- |
| Claude Code | One command |
| Gemini CLI | One command |
| VS Code (Copilot) | Settings file, or one command on Mac and Linux |
| Codex, Cursor, Windsurf | Settings file |
| Claude Desktop | Settings file. Needs Node.js |
| Another app | Text for its MCP settings |

Tested with the real app: the command for Claude Code (it connects), the format for Codex (it reads it) and the command for VS Code (it saves it). The others are not tried in the real app yet.

Then ask: "Give me an overview of my WordPress site."

**Later, on another computer or app:** open the tab **Set up your AI** and choose the key in the list. **Test the key** checks it. **Paste another key** is for a key that cannot be shown; it is not saved.

## Your keys

Every key is a card on the tab **Keys**. Choose a card to:

- **see** and copy the key with the eye and the copy button,
- **turn it off** and on again with the switch,
- change its name,
- **delete** it. Apps that use it stop working at once, and this cannot be undone.

Give each AI app its own key. Then you can stop one without the others, and the log shows which key was used. There can be 50 keys.

A key from before keys could be shown is called "My first key". It works, but only its last four characters are known. To see your key, create a new one and delete the old one.

## Your instructions

Rules that the AI reads before it starts, such as brand colours or a language. They are on their own tab. What the AI did is in the [log](log.md).

## Good to know

- The key is as strong as your administrator password. The message for your AI contains it, so send that only to an AI app on your own computer that you trust. Do not put it in an online chat, an email or Git.
- The AI works as the user who made the key, and changes are live at once.
- Keys do not expire. Every administrator of the site can see and delete all keys.
- On a live site, use HTTPS. SiteKeycard warns when it is missing.

## Problems

| What you see | Reason |
| ------------ | ------ |
| 401 | The key is wrong, deleted or off, or its user is no longer an administrator |
| 401 with the right key | The server removes the `Authorization` header. Ask the host to let it through |
| A key can no longer be shown | The secret keys in `wp-config.php` were changed. The key still works. Create a new one to see it |
| "Session not found", or no connection when several apps start in the same second | Connect again |
| The AI says that "request" is missing | It still has the old list of tools. Start the app again |
| An AI in the browser cannot reach the site | The site is on your computer, has no HTTPS, or a firewall or security plugin blocks the AI company |
| The page to connect gives "not found" | Permalinks are set to Plain, or the server does not give the address `/sitekeycard-connect` to WordPress |
| An app in the browser asks to sign in again | Its key is off or deleted. Connect it again |
