<?php
namespace Bijoy\SiteKeycard\Auth;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/** The page where an administrator lets an AI app in the browser in: <site>/sitekeycard-connect. */
class ConnectPage {
    const NONCE = 'sitekeycard-connect';

    /** Known apps, by the site that gets the answer. A name that an app gives itself proves nothing. */
    const APPS = [
        'chatgpt.com'       => 'ChatGPT',
        'claude.ai'         => 'Claude',
        'claude.com'        => 'Claude',
        'gemini.google.com' => 'Gemini',
        'grok.com'          => 'Grok',
        'x.ai'              => 'Grok',
        'perplexity.ai'     => 'Perplexity',
        'mistral.ai'        => 'Mistral',
        'manus.im'          => 'Manus',
    ];

    public static function show() {
        nocache_headers();
        header( 'X-Frame-Options: DENY' );
        header( "Content-Security-Policy: frame-ancestors 'none'" );
        header( 'Referrer-Policy: no-referrer' );
        header( 'X-Robots-Tag: noindex' );

        $post = isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST';
        // phpcs:ignore WordPress.Security.NonceVerification -- checked below, before anything happens
        $from = $post ? $_POST : $_GET;
        $in   = [];
        foreach ( [ 'client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'resource' ] as $name ) {
            // Not changed, because the app compares them. Escaped where they are used.
            $in[ $name ] = isset( $from[ $name ] ) && is_string( $from[ $name ] ) ? wp_unslash( $from[ $name ] ) : '';
        }

        // Until the app and its address are right, never send anybody there.
        $app = SignIn::app( $in['client_id'] );
        if ( ! $app || ! SignIn::is_url_of( $app, $in['redirect_uri'] ) ) {
            self::page( __( 'This link does not work', 'sitekeycard' ), '<p>' . esc_html__( 'Go back to your AI app and connect this site again.', 'sitekeycard' ) . '</p>', 400 );
            return;
        }
        if ( $in['response_type'] !== 'code' || $in['code_challenge_method'] !== 'S256' || ! preg_match( '/^[A-Za-z0-9_-]{43}$/', $in['code_challenge'] ) ) {
            self::back( $in, [ 'error' => 'invalid_request' ] );
            return;
        }
        if ( ! SignIn::is_for_us( $in['resource'] ) ) {
            self::back( $in, [ 'error' => 'invalid_target' ] );
            return;
        }
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( wp_login_url( home_url( '/' . SignIn::PAGE ) . '?' . http_build_query( $in ) ) );
            return;
        }
        if ( ! current_user_can( Key::CAPABILITY ) ) {
            self::page( __( 'Only an administrator can do this', 'sitekeycard' ), '<p>' . esc_html__( 'Log in as an administrator of this site, and connect again.', 'sitekeycard' ) . '</p>', 403 );
            return;
        }

        $host  = (string) wp_parse_url( $in['redirect_uri'], PHP_URL_HOST );
        $known = self::known( $host );
        $name  = $known ?: ( $app['name'] !== '' ? $app['name'] : $host );
        if ( ! $post ) {
            self::question( $in, $name, $host, $known !== '' );
            return;
        }
        $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, self::NONCE . $in['client_id'] ) ) {
            self::page( __( 'This page was open too long', 'sitekeycard' ), '<p>' . esc_html__( 'Go back to your AI app and connect this site again.', 'sitekeycard' ) . '</p>', 403 );
            return;
        }
        if ( ! isset( $_POST['connect'] ) ) {
            self::back( $in, [ 'error' => 'access_denied' ] );
            return;
        }
        self::back( $in, [
            'code' => SignIn::code( [
                'client_id'    => $in['client_id'],
                'redirect_uri' => $in['redirect_uri'],
                'challenge'    => $in['code_challenge'],
                'user'         => get_current_user_id(),
                'name'         => $name,
                'from'         => $host,
            ] ),
        ] );
    }

    private static function known( $host ) {
        foreach ( self::APPS as $site => $name ) {
            if ( $host === $site || substr( $host, -strlen( $site ) - 1 ) === ".$site" ) {
                return $name;
            }
        }
        return '';
    }

    /** Back to the app, with its own state and our name, so it knows that the answer is from us. */
    private static function back( array $in, array $answer ) {
        $answer += [ 'iss' => SignIn::issuer() ];
        if ( $in['state'] !== '' ) {
            $answer['state'] = $in['state'];
        }
        $url = $in['redirect_uri'] . ( strpos( $in['redirect_uri'], '?' ) === false ? '?' : '&' ) . http_build_query( $answer, '', '&', PHP_QUERY_RFC3986 );
        wp_redirect( $url, 303, 'SiteKeycard' ); // phpcs:ignore WordPress.Security.SafeRedirect -- the address of the app, checked in show()
    }

    private static function question( array $in, $name, $host, $known ) {
        $fields = '';
        foreach ( $in as $field => $value ) {
            $fields .= '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $value ) . '">';
        }
        $warning = '';
        if ( SignIn::is_local( $in['redirect_uri'] ) ) {
            $warning = __( 'This is an app on your own computer. Connect only if you started this yourself just now.', 'sitekeycard' );
        } elseif ( ! $known ) {
            $warning = __( 'SiteKeycard does not know this app. Connect only if you started this yourself just now, and you trust the site above.', 'sitekeycard' );
        }
        $user = wp_get_current_user();
        $body = '<p>' . esc_html__( 'It can then do everything that you can do as an administrator: change pages, products, plugins, users and files.', 'sitekeycard' ) . '</p>'
            . '<dl><dt>' . esc_html__( 'Site', 'sitekeycard' ) . '</dt><dd>' . esc_html( preg_replace( '~^https?://~', '', home_url() ) ) . '</dd>'
            . '<dt>' . esc_html__( 'Goes to', 'sitekeycard' ) . '</dt><dd>' . esc_html( $host ) . '</dd>'
            . '<dt>' . esc_html__( 'Works as', 'sitekeycard' ) . '</dt><dd>' . esc_html( $user->display_name ) . '</dd></dl>'
            . ( $warning !== '' ? '<p class="warning">' . esc_html( $warning ) . '</p>' : '' )
            . '<form method="post" action="' . esc_url( home_url( '/' . SignIn::PAGE ) ) . '">' . $fields . wp_nonce_field( self::NONCE . $in['client_id'], '_wpnonce', false, false )
            /* translators: %s: name of an AI app */
            . '<button name="connect" value="1">' . esc_html( sprintf( __( 'Connect %s', 'sitekeycard' ), $name ) ) . '</button><button class="plain" name="cancel" value="1">' . esc_html__( 'Cancel', 'sitekeycard' ) . '</button></form>'
            . '<p class="small">' . esc_html__( 'You can stop this at any time: turn the key of this app off, or delete it, in SiteKeycard.', 'sitekeycard' ) . '</p>';
        /* translators: %s: name of an AI app */
        self::page( sprintf( __( 'Let %s work on this site?', 'sitekeycard' ), $name ), $body );
    }

    /** @param string $body HTML, already escaped. */
    private static function page( $title, $body, $status = 200 ) {
        status_header( $status );
        header( 'Content-Type: text/html; charset=utf-8' );
        ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $title ); ?></title>
<style>
@font-face { font-family: "SiteKeycard Grotesk"; src: url("<?php echo esc_url( SITEKEYCARD_PLUGIN_URL . 'assets/fonts/schibsted-grotesk.woff2' ); ?>") format("woff2"); font-weight: 400 900; font-display: swap; }
* { box-sizing: border-box; margin: 0; }
body { position: relative; isolation: isolate; min-height: 100vh; display: grid; place-items: center; overflow-x: hidden; padding: 24px 16px; background: #E8EDFB; color: #141B3F; font: 16px/1.5 "SiteKeycard Grotesk", -apple-system, "Segoe UI", Roboto, sans-serif; }
body::before, body::after { content: ""; position: fixed; z-index: -1; top: 50%; left: 50%; width: 420px; height: 560px; border-radius: 72px; animation: back 1.1s cubic-bezier(.2, .8, .2, 1) backwards; }
body::before { margin: -330px 0 0 -90px; background: linear-gradient(160deg, #FFB499, #FF8B6B); opacity: .8; rotate: 14deg; }
body::after { margin: -240px 0 0 -350px; background: linear-gradient(200deg, #8C9DFF, #A9DBFF); opacity: .75; rotate: -10deg; }
main { width: 100%; max-width: 460px; border-radius: 26px; background: linear-gradient(140deg, #ffffffe0, #ffffffb3); box-shadow: inset 0 0 0 1px #ffffffb8, inset 0 1px 0 #fff, 0 30px 60px -28px #1b257080; -webkit-backdrop-filter: blur(26px) saturate(1.5); backdrop-filter: blur(26px) saturate(1.5); animation: in .6s cubic-bezier(.2, .8, .2, 1) backwards; }
header { padding: 28px 32px 0; }
header img { display: block; width: 60px; height: 60px; margin-left: -6px; }
section { display: grid; gap: 18px; padding: 16px 32px 30px; }
h1 { font-size: 26px; line-height: 1.2; letter-spacing: -.02em; overflow-wrap: anywhere; }
p, dt { color: #4C567E; }
dl { display: grid; grid-template-columns: auto 1fr; gap: 6px 20px; padding: 14px 18px; border-radius: 14px; background: #ffffff94; box-shadow: inset 0 0 0 1px #D3DAF0; }
dd { font-weight: 600; overflow-wrap: anywhere; }
.warning { padding: 12px 16px; border-radius: 12px; background: #FDE7E4; color: #B0261C; }
.small { font-size: 14px; }
form { display: flex; flex-wrap: wrap; gap: 10px; }
button { flex: 1 1 auto; min-height: 48px; padding: 0 20px; border: 0; border-radius: 12px; background: linear-gradient(180deg, #4857F5, #2F3BDD); box-shadow: inset 0 1px 0 #ffffff59, 0 12px 20px -12px #1b2570b3; color: #fff; font: inherit; font-weight: 600; cursor: pointer; transition: filter .16s, transform .16s; }
button:hover { filter: brightness(.9); }
button:active { transform: scale(.98); }
button.plain { flex-grow: 0; background: #E2E7FF; box-shadow: none; color: #2530B8; }
button.plain:hover { filter: brightness(.96); }
button:focus-visible { outline: 2px solid #3340E6; outline-offset: 2px; }
@keyframes in { from { opacity: 0; transform: translateY(24px) scale(.98); } }
@keyframes back { from { opacity: 0; rotate: 0deg; } }
@media (prefers-reduced-motion: reduce) { main, body::before, body::after { animation: none; } }
@media (prefers-reduced-transparency: reduce) { main { background: #fff; } }
</style>
</head>
<body>
<main>
<header><img src="<?php echo esc_url( SITEKEYCARD_PLUGIN_URL . 'assets/logo.svg' ); ?>" alt="SiteKeycard" width="60" height="60"></header>
<section>
<h1><?php echo esc_html( $title ); ?></h1>
<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped where it is made ?>
</section>
</main>
</body>
</html>
        <?php
    }
}
