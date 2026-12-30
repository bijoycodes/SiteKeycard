import { changeKey, config, createKey, deleteKey, mask, revealKey, stripe, t } from './api';
import { Button, CopyButton, Fold, Heading, IconButton, Notice, Panel, Switch } from './parts';

/** The card leans to the pointer, and the light follows it. */
const lean = ( { currentTarget: card, clientX, clientY, pointerType } ) => {
    if ( pointerType !== 'mouse' ) {
        return;
    }
    const box = card.getBoundingClientRect();
    const x = ( clientX - box.left ) / box.width;
    const y = ( clientY - box.top ) / box.height;
    Object.entries( { '--lean-x': `${ ( 0.5 - y ) * 9 }deg`, '--lean-y': `${ ( x - 0.5 ) * 11 }deg`, '--light-x': `${ x * 100 }%`, '--light-y': `${ y * 100 }%` } ).forEach( ( [ name, value ] ) => card.style.setProperty( name, value ) );
};
const rest = ( { currentTarget: card } ) => [ '--lean-x', '--lean-y' ].forEach( ( name ) => card.style.removeProperty( name ) );

function Card( { item, chosen, fresh, leaving, onClick } ) {
    const works = item.on && item.valid;
    return (
        <button type="button" onClick={ onClick } onPointerMove={ lean } onPointerLeave={ rest } aria-pressed={ chosen } className={ `skc-card ${ works ? '' : 'skc-card-off' } ${ fresh ? 'skc-card-fresh' : '' } ${ leaving ? 'skc-card-leaving' : '' }` } style={ { '--stripe': stripe( item ) } }>
            <span className="skc-card-hole" aria-hidden="true" />
            <span className="skc-card-stripe" aria-hidden="true" />
            <span className="skc-card-name">{ item.name }</span>
            <span className="z-1 row-start-3 flex items-center justify-between gap-3 text-[13px]">
                <span className="opacity-90">{ item.used }</span>
                { ! works && <span className="font-semibold">{ t.off }</span> }
            </span>
        </button>
    );
}

/** A blank card, to give the new key a name. */
function Blank( { create, cancel, busy } ) {
    const [ name, setName ] = useState( '' );
    const field = useRef();
    useEffect( () => field.current.focus(), [] );
    return (
        <form className="skc-blank skc-appear" onSubmit={ ( event ) => {
            event.preventDefault();
            create( name );
        } } onKeyDown={ ( event ) => event.key === 'Escape' && cancel && cancel() }>
            <label htmlFor="skc-name" className="font-semibold text-ink">{ t.name }</label>
            <input id="skc-name" ref={ field } className="skc-field" maxLength="40" required placeholder={ t.nameExample } autoComplete="off" value={ name } onChange={ ( event ) => setName( event.target.value ) } />
            <div className="flex gap-2">
                <Button type="submit" look="primary" disabled={ busy || ! name.trim() }>{ busy ? t.creating : t.create }</Button>
                { cancel && <Button look="quiet" onClick={ cancel } disabled={ busy }>{ t.cancel }</Button> }
            </div>
        </form>
    );
}

function Name( { item, change } ) {
    const [ name, setName ] = useState( null );
    if ( name === null ) {
        return (
            <div className="flex min-w-0 items-center gap-1">
                <h3 className="min-w-0 text-lg font-bold wrap-anywhere text-ink">{ item.name }</h3>
                <IconButton icon="pen" label={ t.rename } onClick={ () => setName( item.name ) } />
            </div>
        );
    }
    return (
        <form className="flex min-w-0 grow flex-wrap gap-2" onKeyDown={ ( event ) => event.key === 'Escape' && setName( null ) } onSubmit={ async ( event ) => {
            event.preventDefault();
            if ( await change( { name } ) ) {
                setName( null );
            }
        } }>
            <input aria-label={ t.name } ref={ ( field ) => field && field.ownerDocument.activeElement === field.ownerDocument.body && field.focus() } className="skc-field max-w-72" maxLength="40" required value={ name } onChange={ ( event ) => setName( event.target.value ) } />
            <Button type="submit" look="primary" disabled={ ! name.trim() }>{ t.save }</Button>
            <Button look="quiet" onClick={ () => setName( null ) }>{ t.cancel }</Button>
        </form>
    );
}

function Secret( { item, open } ) {
    const [ secret, setSecret ] = useState( '' );
    const [ failed, setFailed ] = useState( false );
    const show = () => revealKey( item.id ).then( setSecret, () => setFailed( true ) );
    useEffect( () => {
        if ( open ) {
            show();
        }
    }, [] );
    if ( ! item.shows ) {
        return (
            <div className="grid gap-2">
                <code className="skc-secret">{ mask( item.end ) }</code>
                <p className="max-w-[110ch] text-soft">{ t.cannotShow }</p>
            </div>
        );
    }
    return (
        <div className="grid gap-2">
            <div className="skc-secret flex items-center gap-1">
                <code key={ secret ? 'open' : 'closed' } className="skc-fade min-w-0 grow wrap-anywhere select-all">{ secret || mask( item.end ) }</code>
                <IconButton icon={ secret ? 'hide' : 'eye' } label={ secret ? t.hideKey : t.showKey } onClick={ () => secret ? setSecret( '' ) : show() } />
                <CopyButton small value={ () => revealKey( item.id ) } label={ t.key } />
            </div>
            { failed && <Notice bad>{ t.failed }</Notice> }
        </div>
    );
}

function Details( { item, fresh, change, remove, use } ) {
    const [ asking, setAsking ] = useState( false );
    const facts = [ [ t.user, item.user ], [ t.made, item.created ], [ t.used, item.used ], ...( item.from ? [ [ t.signedIn, item.from ] ] : [] ) ];
    return (
        <Panel className="skc-fade gap-6" aria-label={ item.name }>
            <div className="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
                <Name item={ item } change={ change } />
                <div className="flex items-center gap-3">
                    <span className="text-soft">{ item.on ? t.onHelp : t.offHelp }</span>
                    <Switch on={ item.on } label={ `${ t.on }: ${ item.name }` } onClick={ () => change( { on: ! item.on } ) } />
                </div>
            </div>
            { ! item.valid && <Notice bad>{ t.invalid }</Notice> }
            <Secret item={ item } open={ fresh } />
            <dl className="grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-flow-col sm:auto-cols-fr">
                { facts.map( ( [ name, value ] ) => <div key={ name }><dt className="text-soft">{ name }</dt><dd className="font-semibold wrap-anywhere text-ink">{ value }</dd></div> ) }
            </dl>
            <div className="border-t border-line pt-6">
                <Fold open={ ! asking }>
                    <div className="flex flex-wrap justify-between gap-3 p-px">
                        { item.from ? <span /> : <Button look="primary" onClick={ use }>{ t.useKey }</Button> }
                        <Button look="danger" onClick={ () => setAsking( true ) }>{ t.delete }</Button>
                    </div>
                </Fold>
                <Fold open={ asking }>
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-bad-soft p-4">
                        <div className="text-bad"><p className="font-semibold">{ t.deleteTitle }</p><p>{ t.deleteText }</p></div>
                        <div className="flex gap-2">
                            <Button onClick={ () => setAsking( false ) }>{ t.cancel }</Button>
                            <Button look="delete" onClick={ remove }>{ t.delete }</Button>
                        </div>
                    </div>
                </Fold>
            </div>
        </Panel>
    );
}

export function Keys( { keys, setKeys, chosen, setChosen, use } ) {
    const [ adding, setAdding ] = useState( false );
    const [ busy, setBusy ] = useState( false );
    const [ failed, setFailed ] = useState( '' );
    const [ fresh, setFresh ] = useState( '' );
    const [ leaving, setLeaving ] = useState( '' );
    const item = keys.find( ( { id } ) => id === chosen ) || keys[ 0 ];

    const run = async ( request ) => {
        setBusy( true );
        setFailed( '' );
        const answer = await request().catch( ( error ) => {
            setFailed( error?.message || t.failed );
        } );
        setBusy( false );
        return answer;
    };
    const create = async ( name ) => {
        const answer = await run( () => createKey( name ) );
        if ( answer ) {
            setFresh( answer.id );
            setChosen( answer.id );
            setAdding( false );
            setKeys( answer.keys );
        }
    };
    const change = async ( data ) => {
        const answer = await run( () => changeKey( item.id, data ) );
        if ( answer ) {
            setKeys( answer.keys );
        }
        return answer;
    };
    const remove = async () => {
        const answer = await run( () => deleteKey( item.id ) );
        if ( answer ) {
            setLeaving( item.id );
            setTimeout( () => {
                setLeaving( '' );
                setChosen( '' );
                setKeys( answer.keys );
            }, 260 );
        }
    };

    const details = useRef();
    const choose = ( id ) => {
        setChosen( id );
        const calm = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
        setTimeout( () => details.current?.scrollIntoView( { block: 'nearest', behavior: calm ? 'auto' : 'smooth' } ) );
    };

    const none = keys.length === 0;
    return (
        <div className="grid grid-cols-1 gap-7">
            <Heading title={ none ? t.noneTitle : t.keysTitle } text={ none ? t.noneText : t.keysText }>
                { ! none && ! adding && <Button look="primary" icon="plus" onClick={ () => setAdding( true ) }>{ t.create }</Button> }
            </Heading>
            { failed && <Notice bad>{ failed }</Notice> }
            <div className="skc-cards">
                { ( none || adding ) && <Blank create={ create } cancel={ none ? null : () => setAdding( false ) } busy={ busy } /> }
                { keys.map( ( key ) => <Card key={ key.id } item={ key } chosen={ key.id === item.id } fresh={ key.id === fresh } leaving={ key.id === leaving } onClick={ () => choose( key.id ) } /> ) }
            </div>
            { item && ! leaving && <div ref={ details } className="scroll-mb-6"><Details key={ item.id } item={ item } fresh={ item.id === fresh } change={ change } remove={ remove } use={ () => use( item.id ) } /></div> }
            <div className="flex flex-wrap items-center gap-x-2 text-soft">
                <span>{ t.address }</span>
                <code className="font-mono text-[13px] wrap-anywhere text-ink">{ config.url }</code>
                <CopyButton small value={ config.url } label={ t.address } />
            </div>
        </div>
    );
}
