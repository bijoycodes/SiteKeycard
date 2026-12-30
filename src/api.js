// Made in PHP by Admin\Page::config().
export const config = window.siteKeycard;
export const t = config.text;

const ask = ( path, method = 'GET', data = undefined ) => window.wp.apiFetch( { path: `/sitekeycard/v1/${ path }`, method, data } );
const post = ( path, data ) => ask( path, 'POST', data );

/** Keys that were shown in this window, by id. Never stored. */
const shown = {};

export const createKey = async ( name ) => {
    const answer = await post( 'keys', { name } );
    shown[ answer.id ] = answer.key;
    return answer;
};
export const changeKey = ( id, data ) => post( `keys/${ id }`, data );
export const deleteKey = ( id ) => ask( `keys/${ id }`, 'DELETE' );
export const revealKey = async ( id ) => {
    shown[ id ] = shown[ id ] || ( await ask( `keys/${ id }/secret` ) ).key;
    return shown[ id ];
};

export const saveRules = ( text ) => post( 'instructions', { text } );
const actions = ( path = '', method = 'GET' ) => ask( `actions${ path }`, method );
export const findActions = ( filter ) => actions( `?${ new URLSearchParams( filter ) }` );
export const getAction = ( id ) => actions( `/${ id }` );
export const clearActions = () => actions( '', 'DELETE' );

/** A key as text on the screen, without giving it away. */
export const mask = ( key ) => `skc_${ '\u2022'.repeat( 12 ) }${ key.slice( -4 ) }`;

/** The colour of the stripe on a key, the same everywhere. */
const stripes = [ '#FF8A6B', '#7FD6F5', '#FFD166', '#7BE3B5', '#FF9CCB', '#C9B6FF' ];
export const stripe = ( { color } ) => stripes[ color ];

/** Ask the site the same way an AI app does: with the key, and without the login of the browser. */
export async function testKey( key ) {
    const response = await fetch( config.url, {
        method: 'POST',
        credentials: 'omit',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', Authorization: `Bearer ${ key }` },
        body: JSON.stringify( {
            jsonrpc: '2.0', id: 1, method: 'initialize',
            params: { protocolVersion: '2025-11-25', capabilities: {}, clientInfo: { name: 'sitekeycard-test', version: '1' } },
        } ),
    } );
    const answer = await response.json().catch( () => null );
    return { ok: response.ok && !! answer?.result?.serverInfo, status: response.status };
}

export async function copy( text ) {
    if ( window.navigator.clipboard ) {
        return window.navigator.clipboard.writeText( text );
    }
    // Browsers have no clipboard on sites without HTTPS.
    const field = document.createElement( 'textarea' );
    field.value = text;
    document.body.append( field );
    field.select();
    document.execCommand( 'copy' );
    field.remove();
}
