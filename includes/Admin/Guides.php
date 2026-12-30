<?php
namespace Bijoy\SiteKeycard\Admin;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/** How to add SiteKeycard to each AI app. The text to copy is made in src/apps.js, by id. */
class Guides {
    /** before: steps until the text to copy, after: steps after it. "{name}" is the name of this site in the app.
     *  place: "browser" for apps that sign in on our own page and need no key, otherwise the computer. */
    public static function all() {
        $keep  = __( 'Paste the text and save the file. Is there already something in it? Then only add the part of this site and keep the rest, or let your AI do it.', 'sitekeycard' );
        $again = __( 'Did you make a new key? Change the old key in this file and start the app again.', 'sitekeycard' );
        $page  = __( 'A page of your own site opens. Log in if it asks for it, and click Connect.', 'sitekeycard' );
        return [
            [
                'id'     => 'chatgpt',
                'name'   => 'ChatGPT',
                'place'  => 'browser',
                'before' => [ __( 'Open chatgpt.com/plugins. Click the plus button and choose "Add custom MCP server".', 'sitekeycard' ), __( 'Give it a name. Paste this address in the field "Server URL".', 'sitekeycard' ) ],
                'after'  => [ __( 'Choose OAuth for the authentication. Accept the warning and click "Create as a plugin".', 'sitekeycard' ), $page, __( 'In a new chat, type @ and choose your site.', 'sitekeycard' ) ],
                'again'  => __( 'Do you not see this button? Then your ChatGPT plan or workspace does not allow it. ChatGPT asks you before it changes something.', 'sitekeycard' ),
            ],
            [
                'id'     => 'claude-web',
                'name'   => __( 'Claude (web and phone)', 'sitekeycard' ),
                'place'  => 'browser',
                'before' => [ __( 'Click this button. Claude opens a form that already has the name and the address of your site.', 'sitekeycard' ) ],
                'after'  => [ __( 'Check the address, click Add, and then Connect.', 'sitekeycard' ), $page, __( 'Turn the connector on in a chat.', 'sitekeycard' ) ],
                'again'  => __( 'Does the form not open? In the settings of Claude, go to Connectors, choose "Add custom connector" and paste the address yourself. It then also works in the Claude apps on your phone and computer. With a free plan you can have one custom connector.', 'sitekeycard' ),
            ],
            [
                'id'     => 'gemini-web',
                'name'   => __( 'Gemini (web)', 'sitekeycard' ),
                'place'  => 'browser',
                'before' => [ __( 'Open gemini.google.com on a computer. Go to Settings, then Connected Apps. You may have to click Personal Intelligence first.', 'sitekeycard' ), __( 'Under "Custom apps", paste this address and click Next.', 'sitekeycard' ) ],
                'after'  => [ $page, __( 'In a chat, type @ and choose your site.', 'sitekeycard' ) ],
                'again'  => __( 'Google gives this only to people of 18 and older in the US, in English, with a personal Google account and History on.', 'sitekeycard' ),
            ],
            [
                'id'     => 'grok',
                'name'   => 'Grok',
                'place'  => 'browser',
                'before' => [ __( 'Open grok.com/connectors. Click "New Connector" and choose Custom.', 'sitekeycard' ), __( 'Paste this address as the MCP server URL.', 'sitekeycard' ) ],
                'after'  => [ $page ],
                'again'  => '',
            ],
            [
                'id'     => 'grok-bot',
                'name'   => 'Grok Bot',
                'place'  => 'browser',
                'before' => [ __( 'Paste this message in the chat with your Grok Bot.', 'sitekeycard' ) ],
                'after'  => [ __( 'Grok Bot asks if the details are right. Say yes.', 'sitekeycard' ), $page ],
                'again'  => __( 'Grok Bot is another app than the normal Grok chat, and needs a paid plan. Does the sign-in not work? Then create a separate key on the tab Keys, and tell Grok Bot to use it in the header "Authorization: Bearer", followed by your key. That key is then in your chat, so delete it when you no longer use Grok Bot.', 'sitekeycard' ),
            ],
            [
                'id'     => 'perplexity',
                'name'   => 'Perplexity',
                'place'  => 'browser',
                'before' => [ __( 'Open perplexity.ai/computer/plugins. Choose "Add custom", then "Add MCP connector", then Remote.', 'sitekeycard' ), __( 'Give it a name. Paste this address in the field "MCP server URL".', 'sitekeycard' ) ],
                'after'  => [ __( 'Under Advanced, choose OAuth and Streamable HTTP. Then click "Add as plugin" and Connect.', 'sitekeycard' ), $page ],
                'again'  => '',
            ],
            [
                'id'     => 'mistral',
                'name'   => __( 'Mistral (Le Chat, Vibe)', 'sitekeycard' ),
                'place'  => 'browser',
                'before' => [ __( 'Open the chat of Mistral and go to Connectors. Add a connector and choose the custom MCP connector.', 'sitekeycard' ), __( 'Give it a name, and paste this address as the server URL.', 'sitekeycard' ) ],
                'after'  => [ __( 'Choose OAuth 2.1 if it asks for the authentication, and connect.', 'sitekeycard' ), $page ],
                'again'  => '',
            ],
            [
                'id'     => 'manus',
                'name'   => 'Manus',
                'place'  => 'browser',
                'before' => [ __( 'In Manus, open Settings and then Connectors. Add a connector, go to "Custom MCP" and choose "Direct configuration".', 'sitekeycard' ), __( 'Give it a name and choose HTTP. Paste this address as the server URL and save.', 'sitekeycard' ) ],
                'after'  => [ $page ],
                'again'  => '',
            ],
            [
                'id'     => 'copilot-studio',
                'name'   => 'Microsoft Copilot Studio',
                'place'  => 'browser',
                'before' => [ __( 'Open your agent in Copilot Studio and go to Tools. Choose "Add a tool", "New tool" and then "Model Context Protocol".', 'sitekeycard' ), __( 'Fill in a name and a description. Paste this address as the server URL.', 'sitekeycard' ) ],
                'after'  => [ __( 'Choose "OAuth 2.0", then "Dynamic discovery", and click Create. Make a new connection.', 'sitekeycard' ), $page ],
                'again'  => '',
            ],
            [
                'id'     => 'claude-code',
                'name'   => 'Claude Code',
                'before' => [ __( 'Open a terminal on your computer.', 'sitekeycard' ), __( 'Copy this command, paste it in the terminal and press Enter. You do this once, and it works in every folder.', 'sitekeycard' ) ],
                'after'  => [ __( 'Start Claude Code again and type /mcp. The site {name} should be "connected".', 'sitekeycard' ) ],
                'again'  => __( 'Did you make a new key? First remove the old one, then run the new command: claude mcp remove {name} --scope user', 'sitekeycard' ),
                'self'   => true,
            ],
            [
                'id'     => 'claude-desktop',
                'name'   => 'Claude Desktop',
                'before' => [ __( 'Install Node.js from nodejs.org, if you do not have it yet.', 'sitekeycard' ), __( 'In Claude Desktop, open Settings, then Developer, then Edit Config. Open the file claude_desktop_config.json.', 'sitekeycard' ), $keep ],
                'after'  => [ __( 'Quit Claude Desktop completely and open it again.', 'sitekeycard' ), __( 'Open Settings, then Developer. The site {name} should be "running".', 'sitekeycard' ) ],
                'again'  => $again,
                'self'   => false,
            ],
            [
                'id'     => 'cursor',
                'name'   => 'Cursor',
                'before' => [ __( 'In Cursor, open the settings, go to the part about MCP and add a new server. This opens the file mcp.json. It is in the folder .cursor in your home folder.', 'sitekeycard' ), $keep ],
                'after'  => [ __( 'Go back to the MCP settings. The site {name} should be on, with a list of tools.', 'sitekeycard' ) ],
                'again'  => $again,
                'self'   => true,
            ],
            [
                'id'     => 'vscode',
                'name'   => 'VS Code (Copilot)',
                'before' => [ __( 'In VS Code, press Ctrl+Shift+P (on a Mac: Cmd+Shift+P) and choose "MCP: Open User Configuration". This opens the file mcp.json.', 'sitekeycard' ), $keep ],
                'after'  => [ __( 'Click Start above the name {name} in the file.', 'sitekeycard' ), __( 'Open the chat of Copilot and choose Agent. Now it can use the site.', 'sitekeycard' ) ],
                'again'  => $again,
                'self'   => true,
            ],
            [
                'id'     => 'codex',
                'name'   => 'Codex',
                'before' => [ __( 'Open the file config.toml in the folder .codex in your home folder. Make the file if it is not there.', 'sitekeycard' ), __( 'Paste this at the end of the file and save it.', 'sitekeycard' ) ],
                'after'  => [ __( 'Start Codex again and type /mcp. The site {name} should be in the list.', 'sitekeycard' ) ],
                'again'  => $again,
                'self'   => true,
            ],
            [
                'id'     => 'gemini',
                'name'   => 'Gemini CLI',
                'before' => [ __( 'Open a terminal on your computer.', 'sitekeycard' ), __( 'Copy this command, paste it in the terminal and press Enter. You do this once, and it works in every folder.', 'sitekeycard' ) ],
                'after'  => [ __( 'Start Gemini CLI again and type /mcp. The site {name} should be ready.', 'sitekeycard' ) ],
                'again'  => __( 'Did you make a new key? First remove the old one, then run the new command: gemini mcp remove --scope user {name}', 'sitekeycard' ),
                'self'   => true,
            ],
            [
                'id'     => 'windsurf',
                'name'   => 'Windsurf',
                'before' => [ __( 'In Windsurf, open the settings of Cascade, go to MCP servers and open the raw config. This opens the file mcp_config.json.', 'sitekeycard' ), $keep ],
                'after'  => [ __( 'Click Refresh in the MCP settings. The site {name} should be in the list.', 'sitekeycard' ) ],
                'again'  => $again,
                'self'   => true,
            ],
            [
                'id'     => 'other',
                'name'   => __( 'Another app', 'sitekeycard' ),
                'before' => [ __( 'Look in the settings of your app for MCP servers, or custom connectors. Choose the type HTTP and add a header.', 'sitekeycard' ), __( 'Use this text. The names can differ a little per app.', 'sitekeycard' ) ],
                'after'  => [ __( 'Start the app again. Does your app have no field for a header? Then give it only the address, and sign in on the page that opens.', 'sitekeycard' ) ],
                'again'  => '',
                'self'   => true,
            ],
        ];
    }
}
