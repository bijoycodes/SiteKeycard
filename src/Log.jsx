import { clearActions, config, findActions, getAction, stripe, t } from './api';
import { Button, Choice, Fold, Heading, Icon, Notice, Panel } from './parts';

const label = ( tool ) => tool === 'connect' ? t.connected : config.tools[ tool ] || tool;

const icon = ( tool ) => {
    const kinds = [ [ /^connect$|abilit/, 'plug' ], [ /php|command/, 'code' ], [ /media/, 'image' ], [ /search|routes|overview|widgets/, 'search' ], [ /file|put-back/, 'file' ] ];
    return ( kinds.find( ( [ words ] ) => words.test( tool ) ) || [ null, 'page' ] )[ 1 ];
};

function Part( { title, children } ) {
    return (
        <div className="min-w-0 skc-night overflow-hidden rounded-xl">
            <h4 className="border-b border-white/10 px-4 py-2.5 font-semibold text-white">{ title }</h4>
            <pre className="max-h-80 overflow-auto px-4 py-3 font-mono text-[12.5px] leading-relaxed whitespace-pre-wrap wrap-anywhere text-[#DDE3FF]">{ children || t.empty }</pre>
        </div>
    );
}

function Line( { action, keys } ) {
    const [ open, setOpen ] = useState( false );
    const [ details, setDetails ] = useState( null );
    const connect = action.tool === 'connect';
    const key = keys.find( ( { name } ) => name === action.key );
    const toggle = () => {
        setOpen( ! open );
        if ( ! details || details.failed ) {
            getAction( action.id ).then( setDetails, () => setDetails( { failed: true } ) );
        }
    };
    const inside = (
        <>
            <span className={ `grid size-9 flex-none place-items-center rounded-lg ${ action.ok ? action.changes ? 'bg-key text-white' : 'bg-key-soft text-key' : 'bg-bad-soft text-bad' }` }><Icon name={ icon( action.tool ) } className="size-[18px]" /></span>
            <span className="grid min-w-0 grow grid-cols-1 gap-0.5 text-left">
                <span className="font-semibold wrap-anywhere text-ink">{ action.request || label( action.tool ) }</span>
                <span className="truncate text-soft">
                    { action.request && <span>{ label( action.tool ) } </span> }
                    { ! action.ok && <span className="font-semibold text-bad">{ t.error } </span> }
                    { connect ? action.app : action.about && <span className="font-mono text-[12.5px]">{ action.about }</span> }
                </span>
            </span>
            <span className="hidden flex-none justify-items-end gap-0.5 text-soft sm:grid">
                <span className="tabular-nums">{ action.time }</span>
                { action.key && <span className="flex max-w-44 items-center gap-1.5"><span className="h-3 w-1.5 flex-none rounded-xs" style={ { background: key ? stripe( key ) : 'var(--color-edge)' } } /><span className="truncate">{ action.key }</span></span> }
            </span>
            <Icon name="chevron" className={ `size-4 text-edge transition-transform duration-200 ${ open ? 'rotate-90' : '' } ${ connect ? 'invisible' : '' }` } />
        </>
    );
    return (
        <li className="border-t border-line first:border-t-0">
            { connect ? <div className="flex items-center gap-4 px-3 py-3.5">{ inside }</div> : (
                <button type="button" aria-expanded={ open } onClick={ toggle } className="flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 transition-colors hover:bg-key-soft/50">{ inside }</button>
            ) }
            <Fold open={ open && !! details }>
                <div className="grid grid-cols-1 gap-3 px-3 pt-1 pb-5">
                    { details?.failed && <Notice bad>{ t.failed }</Notice> }
                    { details && ! details.failed && (
                        <>
                            <div className="grid grid-cols-1 items-start gap-3 lg:grid-cols-2">
                                <Part title={ t.input }>{ details.input }</Part>
                                <Part title={ t.result }>{ details.result }</Part>
                            </div>
                            <p className="text-soft">{ [ action.app && `${ action.app }.`, `${ t.took.replace( '%s', action.seconds ) }.` ].filter( Boolean ).join( ' ' ) }</p>
                        </>
                    ) }
                </div>
            </Fold>
        </li>
    );
}

export function Log( { keys } ) {
    const [ list, setList ] = useState( null );
    const [ search, setSearch ] = useState( '' );
    const [ show, setShow ] = useState( 'all' );
    const [ asking, setAsking ] = useState( false );
    const [ busy, setBusy ] = useState( false );
    const [ failed, setFailed ] = useState( false );
    const latest = useRef( 0 );

    /** Only the answer to the last question counts, also when an earlier one comes in later. */
    const run = async ( request, keep = [] ) => {
        const number = ++latest.current;
        setBusy( true );
        const answer = await request().catch( () => null );
        if ( number !== latest.current ) {
            return;
        }
        setBusy( false );
        setFailed( ! answer );
        if ( answer ) {
            setList( { ...answer, actions: [ ...keep, ...answer.actions ] } );
        }
    };
    const load = () => run( () => findActions( { search, show } ) );
    useEffect( () => {
        const timer = setTimeout( load, list ? 250 : 0 );
        return () => clearTimeout( timer );
    }, [ search, show ] );

    const actions = list ? list.actions : [];
    const filtered = search.trim() !== '' || show !== 'all';
    const days = [];
    actions.forEach( ( action ) => {
        const last = days[ days.length - 1 ];
        if ( last && last.name === action.day ) {
            last.actions.push( action );
        } else {
            days.push( { name: action.day, actions: [ action ] } );
        }
    } );

    return (
        <div className="grid grid-cols-1 gap-7">
            <Heading title={ t.log } text={ t.logText }>
                { actions.length > 0 && ! filtered && <Button look="danger" onClick={ () => setAsking( ! asking ) } aria-expanded={ asking }>{ t.clear }</Button> }
            </Heading>
            { asking && (
                <div className="skc-appear flex flex-wrap items-center justify-between gap-4 rounded-xl bg-bad-soft p-4 text-bad">
                    <p>{ t.clearText }</p>
                    <div className="flex gap-2">
                        <Button onClick={ () => setAsking( false ) }>{ t.cancel }</Button>
                        <Button look="delete" disabled={ busy } onClick={ () => {
                            setAsking( false );
                            run( clearActions );
                        } }>{ t.clear }</Button>
                    </div>
                </div>
            ) }
            <div className="flex flex-wrap items-center gap-3">
                <div className="relative min-w-0 grow basis-60">
                    <Icon name="search" className="absolute top-1/2 left-3 size-[18px] -translate-y-1/2 text-soft" />
                    <input type="search" aria-label={ t.search } placeholder={ t.search } className="skc-field skc-field-search" value={ search } onChange={ ( event ) => setSearch( event.target.value ) } />
                </div>
                <Choice label={ t.show } value={ show } onChange={ setShow } options={ [ [ 'all', t.showAll ], [ 'changes', t.showChanges ], [ 'errors', t.showErrors ] ] } />
                <Button onClick={ load } disabled={ busy }>{ t.refresh }</Button>
            </div>
            { failed && <Notice bad>{ t.failed }</Notice> }
            { ! list && ! failed && <p className="skc-late text-soft" role="status">{ t.loading }</p> }
            { list && actions.length === 0 && (
                <Panel className="skc-fade justify-items-center gap-1 py-14 text-center">
                    { ! filtered && <h3 className="text-lg font-bold text-ink">{ t.logNone }</h3> }
                    <p className="max-w-[52ch] text-soft">{ filtered ? t.logNoneFound : t.logNoneText }</p>
                </Panel>
            ) }
            <div className={ `grid grid-cols-1 gap-7 transition-opacity duration-200 ${ busy && list ? 'opacity-60' : '' }` }>
                { days.map( ( day ) => (
                    <section key={ day.name } className="skc-fade grid grid-cols-1 gap-3">
                        <h3 className="font-semibold text-soft">{ day.name }</h3>
                        <ul className="list-none skc-glass rounded-[22px] p-2">{ day.actions.map( ( action ) => <Line key={ action.id } action={ action } keys={ keys } /> ) }</ul>
                    </section>
                ) ) }
            </div>
            { list?.more && <div className="text-center"><Button disabled={ busy } onClick={ () => run( () => findActions( { search, show, before: actions[ actions.length - 1 ].id } ), actions ) }>{ t.more }</Button></div> }
        </div>
    );
}
