<?php
namespace Bijoy\SiteKeycard\Support;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/** Runs commands on the server, and finds WP-CLI. Set SITEKEYCARD_PHP and SITEKEYCARD_WP_CLI in wp-config.php when it is not found. */
class Shell {
    /** Most characters of one output. More only costs the AI attention. */
    const LIMIT = 100000;

    public static function run( $command, $folder, $seconds ) {
        if ( ! function_exists( 'proc_open' ) ) {
            return new \WP_Error( 'sitekeycard_no_commands', 'This server does not allow commands (proc_open is disabled). Use run-php.' );
        }
        $folder = $folder === '' ? ABSPATH : ( path_is_absolute( $folder ) ? $folder : ABSPATH . $folder );
        if ( ! is_dir( $folder ) ) {
            return new \WP_Error( 'sitekeycard_no_folder', "The folder $folder does not exist." );
        }

        $env         = array_filter( getenv(), 'is_string' );
        $env['PATH'] = implode( PATH_SEPARATOR, array_filter( [ $env['PATH'] ?? '', '/opt/homebrew/bin', '/usr/local/bin', '/usr/bin', '/bin', '/usr/sbin', '/sbin' ] ) );
        if ( empty( $env['HOME'] ) ) {
            $user        = function_exists( 'posix_getpwuid' ) ? posix_getpwuid( posix_geteuid() ) : null;
            $env['HOME'] = $user['dir'] ?? sys_get_temp_dir();
        }

        $wp     = null;
        $script = $command;
        if ( preg_match( '/(^|[\s;&|(`])wp\s/', "$command " ) ) {
            $wp = self::wp_cli( $env );
            if ( is_wp_error( $wp ) && preg_match( '/^\s*wp\s/', "$command " ) ) {
                return $wp;
            }
            if ( is_string( $wp ) ) {
                $script = DIRECTORY_SEPARATOR === '\\'
                    ? preg_replace_callback( '/^\s*wp\s/', static function () use ( $wp ) { return "$wp "; }, $command )
                    : "wp() { $wp \"\$@\"; }\n$command";
            }
        }

        $shell   = DIRECTORY_SEPARATOR === '\\' ? $script : [ '/bin/sh', '-c', $script ];
        $process = proc_open( $shell, [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'pipe', 'w' ] ], $pipes, $folder, $env ); // phpcs:ignore Generic.PHP.ForbiddenFunctions -- this is what the tool is for, and only the key of an administrator opens it
        if ( ! is_resource( $process ) ) {
            return new \WP_Error( 'sitekeycard_no_start', 'The command could not be started.' );
        }
        fclose( $pipes[0] ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a pipe, not a file
        $texts = [ 1 => '', 2 => '' ];
        $open  = [ 1 => $pipes[1], 2 => $pipes[2] ];
        foreach ( $open as $pipe ) {
            stream_set_blocking( $pipe, false );
        }
        $end     = microtime( true ) + $seconds;
        $stopped = false;
        while ( $open ) {
            $read  = array_values( $open );
            $write = null;
            $other = null;
            stream_select( $read, $write, $other, 0, 200000 );
            foreach ( $open as $number => $pipe ) {
                $part = (string) stream_get_contents( $pipe );
                // Keep reading after the limit, or the command waits forever.
                if ( strlen( $texts[ $number ] ) <= self::LIMIT ) {
                    $texts[ $number ] .= $part;
                }
                if ( feof( $pipe ) ) {
                    fclose( $pipe ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a pipe, not a file
                    unset( $open[ $number ] );
                }
            }
            if ( $open && microtime( true ) > $end ) {
                $stopped = true;
                self::stop( $process );
                break;
            }
        }
        $code = proc_close( $process );
        return array_filter( [
            'exit_code' => $stopped ? -1 : $code,
            'output'    => self::cut( $texts[1] ),
            'errors'    => self::cut( $texts[2] ),
            'stopped'   => $stopped ? "The command was stopped after $seconds seconds." : null,
        ], static function ( $value ) {
            return $value !== null && $value !== '';
        } );
    }

    public static function cut( $text ) {
        $text = wp_check_invalid_utf8( $text ) === '' && $text !== '' ? mb_convert_encoding( $text, 'UTF-8', 'UTF-8' ) : $text;
        return strlen( $text ) > self::LIMIT ? mb_strcut( $text, 0, self::LIMIT ) . "\n[The rest is left out. Ask for less at once.]" : $text;
    }

    /** The shell does not pass a stop on to the commands it started. */
    private static function stop( $process ) {
        $pid = proc_get_status( $process )['pid'];
        if ( DIRECTORY_SEPARATOR !== '\\' && function_exists( 'exec' ) ) {
            exec( 'pkill -TERM -P ' . (int) $pid . ' 2>/dev/null' ); // phpcs:ignore Generic.PHP.ForbiddenFunctions -- a number of our own process
        }
        proc_terminate( $process, 9 );
    }

    /** @return string|\WP_Error Start of the command, ready for the shell. */
    private static function wp_cli( array $env ) {
        $wp = defined( 'SITEKEYCARD_WP_CLI' ) ? SITEKEYCARD_WP_CLI : self::find( [ 'wp', 'wp-cli.phar', 'wp-cli' ], explode( PATH_SEPARATOR, $env['PATH'] . PATH_SEPARATOR . $env['HOME'] . '/bin' . PATH_SEPARATOR . $env['HOME'] . '/.local/bin' ) );
        if ( ! $wp || ! is_readable( $wp ) ) {
            return new \WP_Error( 'sitekeycard_no_wp_cli', 'WP-CLI was not found on this server. Use run-php or wordpress-api. When it is installed, set its path in wp-config.php: define( \'SITEKEYCARD_WP_CLI\', \'/path/to/wp\' );' );
        }
        $start = (string) file_get_contents( $wp, false, null, 0, 200 ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the server
        $parts = [];
        if ( strpos( $start, '<?php' ) !== false ) {
            // Use the PHP and settings of the site: the PHP of the terminal may not reach the database.
            $php = defined( 'SITEKEYCARD_PHP' ) ? SITEKEYCARD_PHP : self::find( [ 'php', 'php.exe' ], array_merge( [ dirname( PHP_BINARY ), dirname( PHP_BINARY, 2 ) . '/bin', PHP_BINDIR ], explode( PATH_SEPARATOR, $env['PATH'] ) ) );
            if ( ! $php ) {
                return new \WP_Error( 'sitekeycard_no_php', 'PHP for commands was not found. Set its path in wp-config.php: define( \'SITEKEYCARD_PHP\', \'/path/to/php\' );' );
            }
            $parts[] = escapeshellarg( $php );
            if ( php_ini_loaded_file() ) {
                array_push( $parts, '-c', escapeshellarg( php_ini_loaded_file() ) );
            }
            foreach ( [ 'mysqli.default_socket' => (string) ini_get( 'mysqli.default_socket' ), 'memory_limit' => '512M', 'display_errors' => 'stderr' ] as $name => $value ) {
                if ( $value !== '' ) {
                    array_push( $parts, '-d', escapeshellarg( "$name=$value" ) );
                }
            }
        }
        array_push( $parts, escapeshellarg( $wp ), '--path=' . escapeshellarg( ABSPATH ), '--user=' . get_current_user_id(), '--no-color' );
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 ) {
            $parts[] = '--allow-root';
        }
        return implode( ' ', $parts );
    }

    private static function find( array $names, array $folders ) {
        foreach ( array_filter( $folders ) as $folder ) {
            foreach ( $names as $name ) {
                $file = rtrim( $folder, '/\\' ) . '/' . $name;
                if ( @is_file( $file ) && @is_executable( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- open_basedir warns about folders that are closed
                    return $file;
                }
            }
        }
        return null;
    }
}
