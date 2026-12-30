<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Support\Shell;

/** Run PHP and commands. */
class Code {
    public static function tools() {
        $about = static function ( $input ) {
            return $input['code'] ?? $input['command'] ?? '';
        };
        return [
            'run-php'     => [
                'label'       => __( 'Run PHP', 'sitekeycard' ),
                'description' => 'Runs PHP code inside this WordPress site, with all functions of WordPress, wp-admin and the active plugins, and $wpdb. No opening <?php tag. Use "return" to get a value back; printed text comes back too. Errors come back with file and line. The code runs once and is not saved: put lasting code in a plugin with write-file.',
                'input'       => [ 'code' => [ 'type' => 'string', 'description' => 'PHP code without <?php.' ] ],
                'required'    => [ 'code' ],
                'run'         => [ self::class, 'php' ],
                'about'       => $about,
            ],
            'run-command' => [
                'label'       => __( 'Run command', 'sitekeycard' ),
                'description' => 'Runs a command on the server, in the WordPress folder. "wp" is WP-CLI, already set to this site and your user, for example: wp plugin install contact-form-7 --activate. Other shell commands work too. No questions can be answered, so add --yes where a command asks. Returns the exit code, output and errors. Some hosts do not allow commands; then use run-php.',
                'input'       => [
                    'command' => [ 'type' => 'string' ],
                    'folder'  => [ 'type' => 'string', 'description' => 'Folder to run in, from the WordPress folder or a full path. Default: the WordPress folder.' ],
                    'seconds' => [ 'type' => 'integer', 'minimum' => 1, 'maximum' => 280, 'description' => 'Stop the command after this time. Default 120.' ],
                ],
                'required'    => [ 'command' ],
                'run'         => [ self::class, 'command' ],
                'about'       => $about,
            ],
        ];
    }

    public static function php( array $input ) {
        $code     = preg_replace( '/^\s*<\?php\b/', '', $input['code'] );
        $warnings = [];
        set_error_handler( static function ( $type, $message, $file, $line ) use ( &$warnings ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- the AI needs the warnings
            if ( ( error_reporting() & $type ) && count( $warnings ) < 20 ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions, WordPress.PHP.DiscouragedPHPFunctions, PluginCheck.CodeAnalysis.PHPErrorReporting -- only reads it, to respect @
                $warnings[] = "$message in " . str_replace( ABSPATH, '', $file ) . " on line $line";
            }
            return true;
        } );
        $level = ob_get_level();
        ob_start();
        try {
            $value = self::evaluate( $code );
        } finally {
            $output = '';
            while ( ob_get_level() > $level ) {
                $output = ob_get_clean() . $output;
            }
            restore_error_handler();
        }
        $result = [ 'return' => self::plain( $value ) ];
        if ( $output !== '' ) {
            $result['output'] = self::cut( $output );
        }
        if ( $warnings ) {
            $result['warnings'] = array_values( array_unique( $warnings ) );
        }
        return $result;
    }

    /** Alone in a function, so that the code does not see or change our variables. */
    private static function evaluate() {
        global $wpdb, $wp, $wp_query, $wp_rewrite;
        return eval( func_get_arg( 0 ) ); // phpcs:ignore Squiz.PHP.Eval, Generic.PHP.ForbiddenFunctions -- this is what the tool is for, and only the key of an administrator opens it
    }

    /** Values that JSON cannot hold come back as text. */
    private static function plain( $value ) {
        $json = wp_json_encode( $value, JSON_PARTIAL_OUTPUT_ON_ERROR );
        if ( $json === false || ( is_object( $value ) && $json === '{}' ) ) {
            return self::cut( print_r( $value, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- readable text for the AI
        }
        return strlen( $json ) > Shell::LIMIT ? self::cut( $json ) : json_decode( $json, true );
    }

    private static function cut( $text ) {
        return Shell::cut( $text );
    }

    public static function command( array $input ) {
        return Shell::run( $input['command'], $input['folder'] ?? '', $input['seconds'] ?? 120 );
    }
}
