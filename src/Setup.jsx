import { config, mask, revealKey, stripe, t, testKey } from './api';
import { apps } from './apps';
import { Button, Choice, CopyBox, Field, Heading, Icon, Notice, Panel, Slider } from './parts';

function KeyTest( { value } ) {
    const [ test, setTest ] = useState( null );
    useEffect( () => setTest( null ), [ value ] );
    const run = async () => {
        setTest( 'busy' );
        setTest( await testKey( value ).catch( () => ( { ok: false, status: 0 } ) ) );
    };
    if ( test?.ok ) {
        return <p role="status" className="skc-fade flex min-h-10 items-center gap-2 font-semibold text-key"><Icon name="check" />{ t.testGood }</p>;
    }
    return (
        <div className="grid grid-cols-1 gap-3">
            <Button onClick={ run } disabled={ test === 'busy' }>{ test === 'busy' ? t.testing : t.test }</Button>
            { test && test !== 'busy' && <Notice bad>{ t.testBad.replace( '%s', test.status ) }</Notice> }
        </div>
    );
}

function Step( { number, last, children } ) {
    return (
        <li className="grid grid-cols-[32px_minmax(0,1fr)] gap-4">
            <span className="flex flex-col items-center" aria-hidden="true">
                <span className="skc-main grid size-8 place-items-center rounded-full font-bold text-white">{ number }</span>
                { ! last && <span className="w-px grow bg-line" /> }
            </span>
            <div className={ `grid grid-cols-1 gap-4 pt-1.5 text-ink ${ last ? '' : 'pb-7' }` }>{ children }</div>
        </li>
    );
}

/** The steps, with the text to copy after the last step before it. */
function Steps( { app, children } ) {
    const count = app.before.length + app.after.length;
    return (
        <>
            <ol className="skc-steps grid grid-cols-1 list-none">
                { app.before.map( ( step, index ) => (
                    <Step key={ index } number={ index + 1 }>
                        <p className="max-w-[110ch]">{ step }</p>
                        { index === app.before.length - 1 && children }
                    </Step>
                ) ) }
                { app.after.map( ( step, index ) => <Step key={ `after ${ index }` } number={ app.before.length + index + 1 }><p className="max-w-[110ch]">{ step }</p></Step> ) }
                <Step last number={ count + 1 }><p>{ t.tryIt } <strong className="font-semibold">“{ t.tryText }”</strong></p></Step>
            </ol>
            { app.again && <p className="max-w-[110ch] border-t border-line pt-5 wrap-anywhere text-soft">{ app.again }</p> }
        </>
    );
}

/** An AI in the browser: it gets the address (in a link or message where that works), and the user signs in on our own page. */
function Browser( { app } ) {
    return (
        <Panel className="gap-7">
            <Heading title={ app.name } text={ t.signInText } />
            { config.browser && <Notice bad>{ t[ config.browser ] }</Notice> }
            <div key={ app.id } className="skc-fade grid grid-cols-1 gap-4">
                <Steps app={ app }>
                    { app.link && <Button look="primary" className="justify-self-start" disabled={ !! config.browser } onClick={ () => window.open( app.link, '_blank', 'noopener' ) }>{ t.addTo }</Button> }
                    <CopyBox title={ app.title } text={ app.text() } />
                </Steps>
            </div>
        </Panel>
    );
}

const PASTE = 'paste';
const places = [ [ t.inBrowser, apps.filter( ( app ) => app.place === 'browser' ) ], [ t.onComputer, apps.filter( ( app ) => app.place !== 'browser' ) ] ];

/** An AI app on the computer: it gets the address and a key. */
function Computer( { app, keys, chosen, setChosen } ) {
    const [ way, setWay ] = useState( 'easy' );
    const [ pasted, setPasted ] = useState( '' );
    const [ secret, setSecret ] = useState( '' );
    const item = chosen === PASTE ? null : keys.find( ( { id } ) => id === chosen ) || keys[ 0 ];
    const paste = ! item || ! item.shows;

    useEffect( () => {
        let here = true;
        setSecret( '' );
        if ( item?.shows ) {
            revealKey( item.id ).then( ( key ) => here && setSecret( key ), () => {} );
        }
        return () => {
            here = false;
        };
    }, [ item?.id ] );

    const key = paste ? pasted.trim() : secret;
    const hidden = key ? mask( key ) : '';
    const box = ( title, make ) => <CopyBox title={ title } text={ make( key ) } screen={ make( hidden ) } />;

    return (
        <Panel className="gap-7">
            <Heading title={ app.name } />
            <div className="grid grid-cols-1 gap-4">
                <div className="flex flex-wrap items-end gap-3">
                    <div className="min-w-0 grow basis-60">
                        <Field id="skc-key" label={ t.chooseKey }>
                            <div className="relative">
                                <span className="absolute top-1/2 left-3.5 h-5 w-2 -translate-y-1/2 rounded-sm transition-colors" style={ { background: item ? stripe( item ) : 'var(--color-edge)' } } aria-hidden="true" />
                                <select id="skc-key" className="skc-field skc-field-key" value={ item ? item.id : PASTE } onChange={ ( event ) => setChosen( event.target.value ) }>
                                    { keys.map( ( { id, name, end, on } ) => <option key={ id } value={ id }>{ `${ name } (…${ end })${ on ? '' : ` ${ t.off }` }` }</option> ) }
                                    <option value={ PASTE }>{ t.pasteKey }</option>
                                </select>
                            </div>
                        </Field>
                    </div>
                    { key && ! paste && <KeyTest value={ key } /> }
                </div>
                { keys.length === 0 && <Notice>{ t.needKey } <a href="#keys" className="font-semibold text-key underline">{ t.create }</a></Notice> }
                { item && ! item.on && <Notice bad>{ t.isOff }</Notice> }
                { paste && keys.length > 0 && (
                    <div className="skc-appear flex flex-wrap items-end gap-3">
                        <div className="min-w-0 grow basis-60">
                            <Field id="skc-paste" label={ t.yourKey } help={ item ? t.needPaste : t.yourKeyHelp }>
                                <input id="skc-paste" type="text" className="skc-field font-mono" autoComplete="off" spellCheck="false" placeholder="skc_…" aria-describedby="skc-paste-help" value={ pasted } onChange={ ( event ) => setPasted( event.target.value ) } />
                            </Field>
                        </div>
                        { key && <KeyTest value={ key } /> }
                    </div>
                ) }
            </div>
            <Choice label={ app.name } value={ way } onChange={ setWay } options={ [ [ 'easy', t.easy ], [ 'steps', t.steps ] ] } />
            <div key={ `${ app.id } ${ way }` } className="skc-fade grid grid-cols-1 gap-4">
                { way === 'easy' ? (
                    <>
                        <p className="max-w-[110ch] text-ink">{ app.self ? t.easyHelp.replace( '%s', app.name ) : t.easyNo }</p>
                        { box( t.message, app.message ) }
                        <p className="max-w-[110ch] text-soft">{ t.easyWarn }</p>
                    </>
                ) : (
                    <Steps app={ app }>
                        { box( t.textToCopy, app.text ) }
                        { app.command( key ) && box( t.orCommand, app.command ) }
                    </Steps>
                ) }
            </div>
        </Panel>
    );
}

/** How to add the site to each AI app. */
export function Setup( { keys, chosen, setChosen } ) {
    // Coming from a key, start with an app that needs one.
    const [ appId, setAppId ] = useState( chosen ? 'claude-code' : apps[ 0 ].id );
    const steps = useRef();
    const app = apps.find( ( { id } ) => id === appId );
    const place = places.findIndex( ( [ , list ] ) => list.includes( app ) );
    const choose = ( id, isSwitch ) => {
        setAppId( id );
        // Show the start of the steps when it is out of view: scrolled past, or below the list on a phone.
        // After the switch, the user still has to choose in the list, so do not leave it.
        const { top } = steps.current.getBoundingClientRect();
        if ( top < 100 || ( ! isSwitch && top > window.innerHeight * 0.6 ) ) {
            steps.current.scrollIntoView( { behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
        }
    };
    return (
        <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-[270px_minmax(0,1fr)] lg:gap-7">
            <div className="skc-glass grid grid-cols-1 gap-2.5 rounded-[22px] p-2.5 lg:sticky lg:top-[126px]">
                <Choice label={ t.chooseApp } value={ place } onChange={ ( index ) => choose( places[ index ][ 1 ][ 0 ].id, true ) } options={ places.map( ( [ name ], index ) => [ index, name ] ) } />
                <Slider key={ place } chosen={ appId } round="rounded-xl" role="group" aria-label={ places[ place ][ 0 ] } className="skc-fade grid grid-cols-2 gap-0.5 lg:grid-cols-1">
                    { places[ place ][ 1 ].map( ( { id, name, kind } ) => (
                        <button key={ id } type="button" aria-pressed={ id === appId } onClick={ () => choose( id ) } className="skc-app">
                            <span className="skc-app-name">{ name }</span>
                            <span className="skc-app-kind">{ kind }</span>
                            <Icon name="chevron" className="size-[18px]" />
                        </button>
                    ) ) }
                </Slider>
            </div>
            <div ref={ steps } className="min-w-0 scroll-mt-14 lg:scroll-mt-[126px]">
                { app.place === 'browser' ? <Browser app={ app } /> : <Computer app={ app } keys={ keys.filter( ( { from } ) => ! from ) } chosen={ chosen } setChosen={ setChosen } /> }
            </div>
        </div>
    );
}
