<?php
namespace Bijoy\SiteKeycard\Admin;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Activity\Log;
use Bijoy\SiteKeycard\Mcp\Server;
use Bijoy\SiteKeycard\Rest\Screen;
use Bijoy\SiteKeycard\Support\Guide;
use Bijoy\SiteKeycard\Tools\Toolbox;
use Bijoy\SiteKeycard\Traits\Singleton;

/** wp-admin → SiteKeycard. The screen is made with React, see src/. */
class Page {
    use Singleton;

    const SLUG       = 'sitekeycard';
    const CAPABILITY = 'manage_options';

    /** Hook of our page, known after admin_menu. */
    private $hook = '';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
        add_filter( 'plugin_action_links_' . plugin_basename( SITEKEYCARD_PLUGIN_FILE ), [ $this, 'action_links' ] );
    }

    public function add_menu() {
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions, WordPress.WP.AlternativeFunctions -- WordPress wants the icon as a data address
        $icon       = 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( SITEKEYCARD_PLUGIN_DIR . 'assets/menu-icon.svg' ) );
        $name       = __( 'SiteKeycard', 'sitekeycard' );
        $this->hook = add_menu_page( $name, $name, self::CAPABILITY, self::SLUG, [ $this, 'render' ], $icon, 77 );
    }

    public function action_links( $links ) {
        array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Open', 'sitekeycard' ) . '</a>' );
        return $links;
    }

    public function enqueue( $hook ) {
        if ( $hook !== $this->hook || ! current_user_can( self::CAPABILITY ) ) {
            return;
        }
        wp_enqueue_style( 'sitekeycard-admin', SITEKEYCARD_PLUGIN_URL . 'assets/build/admin.css', [], SITEKEYCARD_PLUGIN_VERSION );
        wp_enqueue_script( 'sitekeycard-admin', SITEKEYCARD_PLUGIN_URL . 'assets/build/admin.js', [ 'wp-element', 'wp-api-fetch' ], SITEKEYCARD_PLUGIN_VERSION, true );
        wp_add_inline_script( 'sitekeycard-admin', 'window.siteKeycard = ' . wp_json_encode( $this->config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
    }

    /** Why an AI in the browser cannot connect to this site, as the name of a text. Empty when it can. */
    private static function browser() {
        $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        if ( preg_match( '/^(localhost|127\.|10\.|192\.168\.|\[)|\.(local|test|localhost|invalid|internal)$/i', $host ) || strpos( $host, '.' ) === false ) {
            return 'noLocal';
        }
        if ( ! wp_is_using_https() ) {
            return 'noHttps';
        }
        return get_option( 'permalink_structure' ) ? '' : 'noLinks';
    }

    /** Everything the script needs. All texts are here, so they can be translated in PHP. */
    private function config() {
        $name = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) ) ), '-' );
        return [
            'site'       => preg_replace( '~^https?://~i', '', untrailingslashit( home_url() ) ),
            'name'       => $name !== '' ? $name : 'wordpress',
            'url'        => Server::url(),
            'keys'       => Screen::keys(),
            'rules'      => Guide::owner(),
            'rulesLimit' => Guide::LIMIT,
            'log'        => Log::find(),
            'tools'      => Toolbox::labels(),
            'guides'     => Guides::all(),
            // Without HTTPS others on the network can read the key. On a local site nobody can.
            'insecure'   => ! wp_is_using_https() && wp_get_environment_type() !== 'local',
            'browser'    => self::browser(),
            'text'       => [
                'tabKeys'       => __( 'Keys', 'sitekeycard' ),
                'tabSetup'      => __( 'Set up your AI', 'sitekeycard' ),
                'tabRules'      => __( 'Your instructions', 'sitekeycard' ),
                'tabLog'        => __( 'Log', 'sitekeycard' ),
                'address'       => __( 'Address', 'sitekeycard' ),
                'copy'          => __( 'Copy', 'sitekeycard' ),
                'copied'        => __( 'Copied', 'sitekeycard' ),
                'cancel'        => __( 'Cancel', 'sitekeycard' ),
                'failed'        => __( 'It did not work. Load the page again and try once more.', 'sitekeycard' ),
                'loading'       => __( 'Loading', 'sitekeycard' ),
                'insecure'      => __( 'This site does not use HTTPS, so others on the network could read a key. Turn on HTTPS before you connect.', 'sitekeycard' ),
                'keysTitle'     => __( 'Your keys', 'sitekeycard' ),
                'keysText'      => __( 'An AI app with a key can do everything an administrator can do. Give each app its own key, so you can stop one without the others.', 'sitekeycard' ),
                'noneTitle'     => __( 'Make your first key', 'sitekeycard' ),
                'noneText'      => __( 'Your AI app uses it to work on this site as you, with everything an administrator can do.', 'sitekeycard' ),
                'create'        => __( 'Create key', 'sitekeycard' ),
                'creating'      => __( 'Creating', 'sitekeycard' ),
                'name'          => __( 'Name of the key', 'sitekeycard' ),
                'nameExample'   => __( 'Claude on my laptop', 'sitekeycard' ),
                'off'           => __( 'Off', 'sitekeycard' ),
                'on'            => __( 'On', 'sitekeycard' ),
                'onHelp'        => __( 'AI apps can use this key.', 'sitekeycard' ),
                'offHelp'       => __( 'This key is refused until you turn it on.', 'sitekeycard' ),
                'key'           => __( 'Key', 'sitekeycard' ),
                'showKey'       => __( 'Show key', 'sitekeycard' ),
                'hideKey'       => __( 'Hide key', 'sitekeycard' ),
                'cannotShow'    => __( 'This key was made before keys could be shown. It still works. To see a key, create a new one and delete this one.', 'sitekeycard' ),
                'invalid'       => __( 'The user of this key is no longer an administrator, so it does not work.', 'sitekeycard' ),
                'user'          => __( 'Works as', 'sitekeycard' ),
                'made'          => __( 'Made on', 'sitekeycard' ),
                'used'          => __( 'Last used', 'sitekeycard' ),
                'rename'        => __( 'Change the name', 'sitekeycard' ),
                'save'          => __( 'Save', 'sitekeycard' ),
                'useKey'        => __( 'Set up an AI app with this key', 'sitekeycard' ),
                'delete'        => __( 'Delete key', 'sitekeycard' ),
                'deleteTitle'   => __( 'Delete this key?', 'sitekeycard' ),
                'deleteText'    => __( 'AI apps that use it stop working at once. This cannot be undone.', 'sitekeycard' ),
                'chooseKey'     => __( 'Key', 'sitekeycard' ),
                'pasteKey'      => __( 'Paste another key', 'sitekeycard' ),
                'yourKey'       => __( 'Your key', 'sitekeycard' ),
                'yourKeyHelp'   => __( 'It is filled in below. It is not saved or sent.', 'sitekeycard' ),
                'needPaste'     => __( 'This key cannot be shown, so paste it here. Or create a new key on the tab Keys.', 'sitekeycard' ),
                'needKey'       => __( 'Create a key first. Then it is filled in here.', 'sitekeycard' ),
                'isOff'         => __( 'This key is off, so the app will be refused.', 'sitekeycard' ),
                'test'          => __( 'Test the key', 'sitekeycard' ),
                'testing'       => __( 'Testing', 'sitekeycard' ),
                'testGood'      => __( 'The key works.', 'sitekeycard' ),
                /* translators: %s: HTTP status number */
                'testBad'       => __( 'The site refused the key (%s). Is it on? Some servers remove the Authorization header; ask your host to let it through.', 'sitekeycard' ),
                'inBrowser'     => __( 'Browser', 'sitekeycard' ),
                'chooseApp'     => __( 'Where is your AI?', 'sitekeycard' ),
                'onComputer'    => __( 'Computer', 'sitekeycard' ),
                'addTo'         => __( 'Add to Claude', 'sitekeycard' ),
                'signIn'        => __( 'Sign in, no key', 'sitekeycard' ),
                'inChat'        => __( 'Paste in the chat', 'sitekeycard' ),
                'oneCommand'    => __( 'One command', 'sitekeycard' ),
                'settingsFile'  => __( 'Settings file', 'sitekeycard' ),
                'other'         => __( 'For apps with MCP', 'sitekeycard' ),
                'signInText'    => __( 'You do not need to copy a key. You sign in on your own site, and SiteKeycard makes a key for this app by itself. You find it on the tab Keys.', 'sitekeycard' ),
                'signedIn'      => __( 'Connected from', 'sitekeycard' ),
                'noLocal'       => __( 'This site is only on your own computer, so an AI in the browser cannot reach it. Install SiteKeycard on a live site with HTTPS and follow these steps there. Apps on your computer do work here.', 'sitekeycard' ),
                'noHttps'       => __( 'An AI in the browser connects only to a site with HTTPS. Turn on HTTPS first.', 'sitekeycard' ),
                'noLinks'       => __( 'Go to Settings, then Permalinks, and choose anything other than Plain. Without that, an AI in the browser cannot connect.', 'sitekeycard' ),
                'easy'          => __( 'Let your AI do it', 'sitekeycard' ),
                'steps'         => __( 'Do it yourself', 'sitekeycard' ),
                /* translators: %s: name of an AI app */
                'easyHelp'      => __( 'Send this message to %s on your own computer. It adds the site to its own settings and tells you what to do next.', 'sitekeycard' ),
                'easyNo'        => __( 'Claude Desktop cannot change its own settings. Send this message to Claude Code, or choose "Do it yourself".', 'sitekeycard' ),
                'easyWarn'      => __( 'The copied message has your real key in it. Send it only to an AI app on your own computer that you trust.', 'sitekeycard' ),
                'message'       => __( 'Message for your AI', 'sitekeycard' ),
                'textToCopy'    => __( 'Text to copy', 'sitekeycard' ),
                'orCommand'     => __( 'Or run this in a terminal (Mac and Linux)', 'sitekeycard' ),
                'tryIt'         => __( 'Try it. Ask your AI:', 'sitekeycard' ),
                'tryText'       => __( 'Give me an overview of my WordPress site.', 'sitekeycard' ),
                'placeholder'   => __( 'YOUR-KEY', 'sitekeycard' ),
                'rules'         => __( 'Your instructions', 'sitekeycard' ),
                'rulesText'     => __( 'Rules that every AI app reads before it starts. Do not put passwords here.', 'sitekeycard' ),
                'rulesExamples' => __( 'Add an example', 'sitekeycard' ),
                'rule1'         => __( 'Write all texts in simple English.', 'sitekeycard' ),
                'rule2'         => __( 'Our brand colour is #3340E6.', 'sitekeycard' ),
                'rule3'         => __( 'Make new pages as a draft, and let me check them first.', 'sitekeycard' ),
                'saveRules'     => __( 'Save instructions', 'sitekeycard' ),
                'saving'        => __( 'Saving', 'sitekeycard' ),
                'saved'         => __( 'Saved', 'sitekeycard' ),
                'savedText'     => __( 'The AI reads them the next time it starts.', 'sitekeycard' ),
                'unsaved'       => __( 'Not saved yet', 'sitekeycard' ),
                'log'           => __( 'What your AI did', 'sitekeycard' ),
                'logText'       => __( 'Passwords and keys are hidden as far as they can be recognized. Lines are removed after 30 days.', 'sitekeycard' ),
                'logNone'       => __( 'Nothing yet', 'sitekeycard' ),
                'logNoneText'   => __( 'When an AI app works on the site, you see here what you asked, what it did and what came back.', 'sitekeycard' ),
                'logNoneFound'  => __( 'Nothing found. Try another word, or show everything.', 'sitekeycard' ),
                'search'        => __( 'Search in the log', 'sitekeycard' ),
                'show'          => __( 'Show', 'sitekeycard' ),
                'showAll'       => __( 'Everything', 'sitekeycard' ),
                'showChanges'   => __( 'Changes', 'sitekeycard' ),
                'showErrors'    => __( 'Errors', 'sitekeycard' ),
                'refresh'       => __( 'Refresh', 'sitekeycard' ),
                'more'          => __( 'Show more', 'sitekeycard' ),
                'clear'         => __( 'Clear the log', 'sitekeycard' ),
                'clearText'     => __( 'This removes the whole log. It cannot be undone.', 'sitekeycard' ),
                'connected'     => __( 'Connected', 'sitekeycard' ),
                'error'         => __( 'Error', 'sitekeycard' ),
                'input'         => __( 'What the AI sent', 'sitekeycard' ),
                'result'        => __( 'What came back', 'sitekeycard' ),
                'empty'         => __( 'Nothing', 'sitekeycard' ),
                /* translators: %s: number of seconds */
                'took'          => __( 'Took %s seconds', 'sitekeycard' ),
            ],
        ];
    }

    public function render() {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1 class="screen-reader-text"><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <hr class="wp-header-end">
            <noscript><div class="notice notice-error"><p><?php esc_html_e( 'This page needs JavaScript.', 'sitekeycard' ); ?></p></div></noscript>
            <div id="skc"></div>
        </div>
        <?php
    }
}
