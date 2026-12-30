import { config, t } from './api';
import { Keys } from './Keys';
import { Log } from './Log';
import { Rules } from './Rules';
import { Setup } from './Setup';
import { Logo, Notice, Slider } from './parts';

const tabs = [ [ 'keys', t.tabKeys ], [ 'setup', t.tabSetup ], [ 'rules', t.tabRules ], [ 'log', t.tabLog ] ];
const fromAddress = () => tabs.map( ( [ id ] ) => id ).find( ( id ) => window.location.hash === `#${ id }` ) || 'keys';

function Tabs( { tab } ) {
    return (
        <Slider as="nav" chosen={ tab } className="flex flex-wrap gap-x-1" round="rounded-[10px]" aria-label="SiteKeycard">
            { tabs.map( ( [ id, name ] ) => <a key={ id } href={ `#${ id }` } aria-current={ id === tab ? 'page' : undefined } className="skc-tab">{ name }</a> ) }
        </Slider>
    );
}

function App() {
    const [ tab, setTab ] = useState( fromAddress );
    const [ keys, setKeys ] = useState( config.keys );
    const [ chosen, setChosen ] = useState( '' );

    useEffect( () => {
        const change = () => {
            setTab( fromAddress() );
            window.scrollTo( 0, 0 );
        };
        window.addEventListener( 'hashchange', change );
        return () => window.removeEventListener( 'hashchange', change );
    }, [] );
    const use = ( id ) => {
        setChosen( id );
        window.location.hash = 'setup';
    };

    const screens = {
        keys: () => <Keys keys={ keys } setKeys={ setKeys } chosen={ chosen } setChosen={ setChosen } use={ use } />,
        setup: () => <Setup keys={ keys } chosen={ chosen } setChosen={ setChosen } />,
        rules: () => <Rules />,
        log: () => <Log keys={ keys } />,
    };
    return (
        <div className="grid grid-cols-1 gap-7 pt-5 pb-14">
            <header className="skc-bar skc-glass flex flex-wrap items-center justify-between gap-x-8 gap-y-2 rounded-[20px] p-2.5">
                <div className="flex items-center gap-2.5 pl-1">
                    <Logo />
                    <span className="text-[24px] leading-none font-extrabold tracking-[-0.03em] text-ink">SiteKeycard</span>
                </div>
                <Tabs tab={ tab } />
            </header>
            { config.insecure && <Notice bad>{ t.insecure }</Notice> }
            <main key={ tab } className="skc-screen min-w-0">{ screens[ tab ]() }</main>
        </div>
    );
}

const root = document.getElementById( 'skc' );
if ( root ) {
    createRoot( root ).render( <App /> );
}
