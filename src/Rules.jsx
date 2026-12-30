import { config, saveRules, t } from './api';
import { Button, Heading, Icon, Notice, Panel } from './parts';

export function Rules() {
    const [ text, setText ] = useState( config.rules );
    const [ state, setState ] = useState( '' );
    const changed = text !== config.rules;
    const edit = ( value ) => {
        setText( value.slice( 0, config.rulesLimit ) );
        setState( '' );
    };
    const save = async () => {
        setState( 'busy' );
        setState( await saveRules( text ).then( () => {
            config.rules = text; // For when this tab opens again.
            return 'saved';
        }, () => 'failed' ) );
    };
    return (
        <div className="grid grid-cols-1 gap-7">
            <Heading title={ t.rules } text={ t.rulesText } />
            <Panel className="gap-5">
                <textarea id="skc-rules" aria-label={ t.rules } className="skc-field text-[15px] leading-relaxed" rows="9" maxLength={ config.rulesLimit } value={ text } onChange={ ( event ) => edit( event.target.value ) } />
                <div className="flex flex-wrap items-center gap-2">
                    <span className="mr-1 text-soft">{ t.rulesExamples }</span>
                    { [ t.rule1, t.rule2, t.rule3 ].filter( ( rule ) => ! text.includes( rule ) ).map( ( rule ) => (
                        <button key={ rule } type="button" className="skc-press cursor-pointer rounded-lg bg-key-soft px-3 py-1.5 text-left text-key-dark hover:bg-key hover:text-white" onClick={ () => edit( text.trim() ? `${ text.trimEnd() }\n${ rule }` : rule ) }>{ rule }</button>
                    ) ) }
                </div>
                { state === 'failed' && <Notice bad>{ t.failed }</Notice> }
                <div className="flex flex-wrap items-center gap-4 border-t border-line pt-5">
                    <Button look="primary" onClick={ save } disabled={ state === 'busy' || ! changed }>{ state === 'busy' ? t.saving : t.saveRules }</Button>
                    <span role="status">
                        { state === 'saved' && <span className="skc-fade flex items-center gap-2 text-key"><Icon name="check" /><span><strong className="font-semibold">{ t.saved }.</strong> { t.savedText }</span></span> }
                        { changed && state === '' && <span className="skc-fade text-soft">{ t.unsaved }</span> }
                    </span>
                </div>
            </Panel>
        </div>
    );
}
