import { config, t } from './api';

const { name, url, guides } = config;
const json = ( data ) => JSON.stringify( data, null, 2 );
const headers = ( key ) => ( { Authorization: `Bearer ${ key }` } );
const servers = ( server ) => json( { mcpServers: { [ name ]: server } } );

/** Claude Desktop reads no address with a key from its file, so the small program mcp-remote passes it on. */
const bridge = [ '-y', 'mcp-remote', url, '--header', 'Authorization:${SITEKEYCARD}', ...( /^http:/.test( url ) ? [ '--allow-http' ] : [] ) ];

/** Per app: the text to copy, and where it goes (for the message to the AI). */
const setups = {
    'claude-code': { text: ( key ) => `claude mcp add --scope user --transport http ${ name } "${ url }" --header "Authorization: Bearer ${ key }"` },
    'claude-desktop': {
        file: 'claude_desktop_config.json (Mac: ~/Library/Application Support/Claude/, Windows: %APPDATA%\\Claude\\)',
        text: ( key ) => servers( { command: 'npx', args: bridge, env: { SITEKEYCARD: `Bearer ${ key }` } } ),
    },
    cursor: { file: '~/.cursor/mcp.json', text: ( key ) => servers( { url, headers: headers( key ) } ) },
    vscode: {
        file: 'mcp.json of the VS Code user profile (Mac: ~/Library/Application Support/Code/User/, Windows: %APPDATA%\\Code\\User\\, Linux: ~/.config/Code/User/)',
        text: ( key ) => json( { servers: { [ name ]: { type: 'http', url, headers: headers( key ) } } } ),
        command: ( key ) => `code --add-mcp '${ JSON.stringify( { name, type: 'http', url, headers: headers( key ) } ) }'`,
    },
    codex: { file: '~/.codex/config.toml', text: ( key ) => `[mcp_servers.${ name }]\nurl = "${ url }"\nhttp_headers = { "Authorization" = "Bearer ${ key }" }` },
    gemini: { text: ( key ) => `gemini mcp add --scope user --transport http ${ name } "${ url }" --header "Authorization: Bearer ${ key }"` },
    windsurf: { file: '~/.codeium/windsurf/mcp_config.json', text: ( key ) => servers( { serverUrl: url, headers: headers( key ) } ) },
    other: { text: ( key ) => servers( { type: 'http', url, headers: headers( key ) } ) },
};

/** Written for the AI, so not translated. */
const message = ( app, setup, key ) => {
    let how = `Add this to your own MCP settings for this user:\n\n${ setup.text( key ) }`;
    if ( setup.file ) {
        how = `Add this to the file ${ setup.file }. Make the file if it is missing, and keep everything that is already in it:\n\n${ setup.text( key ) }`;
    } else if ( app.id !== 'other' ) {
        how = `Run this command in the terminal:\n\n${ setup.text( key ) }`;
    }
    return `Connect ${ app.id === 'other' ? 'yourself' : app.name } to my WordPress site ${ config.site } with MCP (streamable HTTP).

${ how }

- If "${ name }" is already there, replace it: this key is the new one.
- The key is as strong as an administrator password. Do not show it in your answers, and do not put it in a project folder or in Git.
- Then tell me what I must do to load it, for example start the app again.
- When it is loaded, call the tool sitekeycard-overview and tell me what you see.`;
};

/** Opens the form of Claude with the name and address filled in. The user still has to confirm there. */
const claude = `https://claude.ai/customize/connectors?${ new URLSearchParams( { modal: 'add-custom-connector', connectorName: config.site, connectorUrl: url } ) }`.replaceAll( '+', '%20' );

/** Grok Bot has no form for this, but adds a server when you ask it in the chat. */
const grokBot = `Add this MCP server: ${ url }

- Name: ${ name }
- It is my WordPress site ${ config.site }. It uses streamable HTTP.
- It uses OAuth. Give me the page to sign in, so I can click Connect there.
- When it is added, call the tool sitekeycard-overview and tell me what you see.`;

const fill = ( text ) => text.replaceAll( '{name}', name );

export const apps = guides.map( ( guide ) => guide.place === 'browser' ? {
    ...guide,
    kind: guide.id === 'grok-bot' ? t.inChat : t.signIn,
    link: guide.id === 'claude-web' ? claude : '',
    title: guide.id === 'grok-bot' ? t.message : t.address,
    text: () => guide.id === 'grok-bot' ? grokBot : url,
} : {
    ...guide,
    kind: guide.id === 'other' ? t.other : setups[ guide.id ].file ? t.settingsFile : t.oneCommand,
    before: guide.before.map( fill ),
    after: guide.after.map( fill ),
    again: fill( guide.again ),
    text: ( key ) => setups[ guide.id ].text( key || t.placeholder ),
    command: ( key ) => setups[ guide.id ].command?.( key || t.placeholder ),
    message: ( key ) => message( guide, setups[ guide.id ], key || t.placeholder ),
} );
