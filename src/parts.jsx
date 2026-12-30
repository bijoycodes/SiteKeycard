import { copy, t } from './api';

const icons = {
    copy: 'M9 9h10v10H9zM5 15V5h10',
    check: 'm5 12.5 4.500 4.500L19 7.500',
    eye: 'M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12ZM12 14.500a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5Z',
    hide: 'M4 4l16 16M9.900 5.800A8.600 8.600 0 0 1 12 5.500c6 0 9.500 6.500 9.500 6.500a17 17 0 0 1-2.800 3.600M6.200 7.500A17 17 0 0 0 2.500 12S6 18.500 12 18.500c1.600 0 3-.4 4.300-1.100M10.200 10.300a2.500 2.500 0 0 0 3.500 3.500',
    pen: 'm4 20 .8-4L16 4.800l3.200 3.200L8 19.200 4 20Z',
    plus: 'M12 5v14M5 12h14',
    chevron: 'm9 6 6 6-6 6',
    code: 'm8 7-5 5 5 5M16 7l5 5-5 5',
    file: 'M6 3h8l4 4v14H6zM14 3v4h4',
    page: 'M4 5h16v14H4zM4 9h16',
    image: 'M4 5h16v14H4zM4 16l5-5 4 4 2-2 5 4',
    search: 'M11 17a6 6 0 1 0 0-12 6 6 0 0 0 0 12ZM15.500 15.500 20 20',
    plug: 'M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4',
};

export function Icon( { name, className = 'size-5' } ) {
    return <svg key={ name } viewBox="0 0 24 24" className={ `flex-none ${ name === 'check' ? 'skc-pop' : '' } ${ className }` } fill="none" stroke="currentColor" strokeWidth="1.750" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={ icons[ name ] } /></svg>;
}

/** The same drawing as assets/logo.svg, in parts that can move. */
export function Logo() {
    return (
        <svg viewBox="0 0 48 48" className="size-11 flex-none overflow-visible" aria-hidden="true">
            <defs>
                <linearGradient id="skc-front" x1="8" y1="6" x2="34" y2="46" gradientUnits="userSpaceOnUse"><stop stopColor="#5C6BFF" /><stop offset="1" stopColor="#2530C9" /></linearGradient>
                <linearGradient id="skc-back" x1="22" y1="2" x2="46" y2="38" gradientUnits="userSpaceOnUse"><stop stopColor="#FFA07F" /><stop offset="1" stopColor="#FF6B4A" /></linearGradient>
                <clipPath id="skc-clip"><rect x="5" y="7" width="28" height="38" rx="7" /></clipPath>
            </defs>
            <g className="skc-logo-back"><rect x="16" y="4" width="26" height="36" rx="7" transform="rotate(14 29 22)" fill="url(#skc-back)" /></g>
            <g className="skc-logo-front">
                <rect x="5" y="7" width="28" height="38" rx="7" fill="url(#skc-front)" fillOpacity=".93" />
                <path d="M5 7h19L5 36z" fill="#fff" fillOpacity=".13" clipPath="url(#skc-clip)" />
                <rect x="13.500" y="12" width="11" height="3" rx="1.500" fill="#fff" />
                <path d="M19 21.500a5.200 5.200 0 0 0-2.700 9.650L14.900 37.300a1.200 1.200 0 0 0 1.170 1.470h5.860a1.200 1.200 0 0 0 1.170-1.470l-1.400-6.150A5.200 5.200 0 0 0 19 21.500z" fill="#fff" />
            </g>
        </svg>
    );
}

const looks = {
    primary: 'skc-main text-white',
    plain: 'bg-white/80 text-ink ring-1 ring-edge ring-inset hover:text-key hover:ring-key',
    quiet: 'text-key hover:bg-key-soft',
    danger: 'text-bad hover:bg-bad-soft',
    delete: 'bg-bad text-white hover:bg-bad-dark',
};

export function Button( { look = 'plain', icon, children, className = '', ...rest } ) {
    return (
        <button type="button" className={ `skc-press inline-flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-lg px-4 font-semibold whitespace-nowrap disabled:cursor-default disabled:opacity-55 ${ looks[ look ] } ${ className }` } { ...rest }>
            { icon && <Icon name={ icon } className="size-[18px]" /> }
            { children }
        </button>
    );
}

export function IconButton( { icon, label, ...rest } ) {
    return <button type="button" title={ label } aria-label={ label } className="skc-press grid size-9 flex-none cursor-pointer place-items-center rounded-lg text-soft hover:bg-key-soft hover:text-key" { ...rest }><Icon name={ icon } /></button>;
}

/** Copies a text. "value" can be a function, for a key that still has to be fetched. */
export function CopyButton( { value, label, small } ) {
    const [ state, setState ] = useState( '' );
    const timer = useRef();
    useEffect( () => () => clearTimeout( timer.current ), [] );
    const run = async () => {
        const good = await Promise.resolve( typeof value === 'function' ? value() : value ).then( copy ).then( () => true, () => false );
        setState( good ? 'copied' : 'failed' );
        clearTimeout( timer.current );
        timer.current = setTimeout( () => setState( '' ), 1800 );
    };
    const icon = state === 'copied' ? 'check' : 'copy';
    return (
        <>
            { small ? <IconButton icon={ icon } label={ `${ t.copy }: ${ label }` } onClick={ run } /> : (
                <Button onClick={ run } icon={ icon } aria-label={ `${ t.copy }: ${ label }` } className="min-w-[104px]">{ state === 'copied' ? t.copied : t.copy }</Button>
            ) }
            <span role="status" className={ state === 'failed' ? 'text-bad' : 'screen-reader-text' }>{ state === 'copied' ? t.copied : state === 'failed' && t.failed }</span>
        </>
    );
}

export function Notice( { bad, children } ) {
    return <p role="status" className={ `skc-appear rounded-lg px-4 py-3 ${ bad ? 'bg-bad-soft text-bad' : 'bg-key-soft text-key-dark' }` }>{ children }</p>;
}

export function Panel( { className = '', children, ...rest } ) {
    return <section className={ `grid grid-cols-1 skc-glass rounded-[22px] p-6 sm:p-8 ${ className }` } { ...rest }>{ children }</section>;
}

export function Heading( { title, text, children } ) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
            <div className="max-w-[110ch]">
                <h2 className="text-[22px] leading-tight font-bold tracking-tight text-ink">{ title }</h2>
                { text && <p className="mt-1.5 text-soft">{ text }</p> }
            </div>
            { children }
        </div>
    );
}

/** A form field with its label. The field inside has the same id. */
export function Field( { id, label, help, children } ) {
    return (
        <div className="grid grid-cols-1 gap-1.5">
            <label htmlFor={ id } className="font-semibold text-ink">{ label }</label>
            { children }
            { help && <p id={ `${ id }-help` } className="text-soft">{ help }</p> }
        </div>
    );
}

/** Opens and closes smoothly. What is closed cannot be reached with the keyboard. */
export function Fold( { open, children } ) {
    return <div className="skc-fold" data-open={ open } inert={ open ? undefined : '' }><div className="min-h-0 overflow-hidden">{ children }</div></div>;
}

export function Switch( { on, label, ...rest } ) {
    return <button type="button" role="switch" aria-checked={ on } aria-label={ label } className="skc-switch" { ...rest }><span /></button>;
}

/** A group of links or buttons, with one blue background that slides to the chosen one. */
export function Slider( { as: Tag = 'div', chosen, round, className, children, ...rest } ) {
    const group = useRef();
    const [ place, setPlace ] = useState( null );
    useLayoutEffect( () => {
        const measure = () => {
            const item = group.current.querySelector( '[aria-current], [aria-pressed="true"]' );
            setPlace( { width: item.offsetWidth, height: item.offsetHeight, transform: `translate(${ item.offsetLeft }px, ${ item.offsetTop }px)` } );
        };
        measure();
        const watch = new window.ResizeObserver( measure ); // The font comes in later, and the window can change.
        [ group.current, ...group.current.querySelectorAll( 'a, button' ) ].forEach( ( part ) => watch.observe( part ) );
        return () => watch.disconnect();
    }, [ chosen ] );
    return (
        <Tag ref={ group } className={ `relative ${ className }` } { ...rest }>
            { place && <span className={ `skc-slide skc-main absolute top-0 left-0 ${ round }` } style={ place } aria-hidden="true" /> }
            { children }
        </Tag>
    );
}

/** A few choices next to each other, of which one is chosen. */
export function Choice( { label, options, value, onChange } ) {
    const index = options.findIndex( ( [ id ] ) => id === value );
    return (
        <div role="group" aria-label={ label } className="relative grid auto-cols-fr grid-flow-col rounded-xl bg-[#c9d2f0]/55 p-1">
            <span className="skc-slide absolute top-1 bottom-1 left-1 rounded-lg bg-white shadow-[0_1px_3px_#1b257040]" style={ { width: `calc((100% - 8px) / ${ options.length })`, transform: `translateX(${ index * 100 }%)` } } aria-hidden="true" />
            { options.map( ( [ id, name ] ) => (
                <button key={ id } type="button" aria-pressed={ id === value } onClick={ () => onChange( id ) } className={ `relative min-h-9 cursor-pointer rounded-lg px-4 font-semibold transition-colors ${ id === value ? 'text-ink' : 'text-soft hover:text-ink' }` }>{ name }</button>
            ) ) }
        </div>
    );
}

/** A text to copy. A key in it is hidden on the screen, but copied for real. */
export function CopyBox( { title, text, screen = text } ) {
    return (
        <div className="skc-night overflow-hidden rounded-2xl">
            <div className="flex items-center justify-between gap-4 border-b border-white/10 py-2 pr-2 pl-5">
                <h3 className="font-semibold text-white">{ title }</h3>
                <CopyButton value={ text } label={ title } />
            </div>
            <pre className="max-h-[420px] overflow-auto px-5 py-4 font-mono text-[13px] leading-relaxed whitespace-pre-wrap wrap-anywhere text-[#DDE3FF]">{ screen }</pre>
        </div>
    );
}
