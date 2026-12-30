<?php
namespace Bijoy\SiteKeycard\Files;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

// phpcs:disable WordPress.WP.AlternativeFunctions -- files are what this class is for. WP_Filesystem can ask for FTP and cannot copy in parts

use Bijoy\SiteKeycard\Support\SiteCheck;

/**
 * Changes files in a way that keeps the site alive: PHP with a syntax error is refused,
 * and a change that crashes the site is undone.
 */
class Disk {
    /** Full path. A relative path starts at the WordPress folder. "." and ".." are worked out, also when the file does not exist yet. */
    public static function path( $path ) {
        $path  = wp_normalize_path( trim( $path ) );
        $path  = path_is_absolute( $path ) ? $path : wp_normalize_path( ABSPATH ) . $path;
        $parts = [];
        foreach ( explode( '/', $path ) as $part ) {
            if ( $part === '..' ) {
                array_pop( $parts );
            } elseif ( $part !== '.' && $part !== '' ) {
                $parts[] = $part;
            }
        }
        return ( $path[0] === '/' ? '/' : '' ) . implode( '/', $parts );
    }

    /** Short path for the AI. */
    public static function short( $path ) {
        $root = wp_normalize_path( ABSPATH );
        return strpos( $path, $root ) === 0 ? substr( $path, strlen( $root ) ) : $path;
    }

    /** @return array|\WP_Error */
    public static function write( $path, $content ) {
        if ( is_dir( $path ) ) {
            return new \WP_Error( 'sitekeycard_file', "$path is a folder." );
        }
        $error = self::is_php( $path ) ? self::syntax_error( $content ) : null;
        if ( $error ) {
            return new \WP_Error( 'sitekeycard_syntax', "Not saved, because the PHP has a syntax error: $error" );
        }
        $existed = is_file( $path );
        $backup  = $existed ? Backup::keep( $path ) : null;
        if ( is_wp_error( $backup ) ) {
            return $backup;
        }
        $made   = self::first_missing( dirname( $path ) );
        $result = self::attempt(
            $path,
            static function () use ( $path, $content ) {
                return self::put( $path, $content );
            },
            static function () use ( $path, $backup, $made ) {
                $backup ? Backup::restore( $backup ) : self::remove( $made ?: $path );
            }
        );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        return array_filter( [ 'saved' => self::short( $path ), 'new' => ! $existed, 'bytes' => strlen( $content ), 'backup' => $backup, 'note' => $result ] );
    }

    /** @return array|\WP_Error */
    public static function delete( $path ) {
        if ( ! file_exists( $path ) && ! is_link( $path ) ) {
            return new \WP_Error( 'sitekeycard_file', "$path does not exist." );
        }
        $needed = self::needed( $path );
        if ( $needed ) {
            return new \WP_Error( 'sitekeycard_file', "Not deleted: the site or this connection cannot work without $needed." );
        }
        $backup = Backup::keep( $path );
        if ( is_wp_error( $backup ) ) {
            return $backup;
        }
        $result = self::attempt(
            $path,
            static function () use ( $path ) {
                return self::remove( $path );
            },
            static function () use ( $backup ) {
                Backup::restore( $backup );
            }
        );
        return is_wp_error( $result ) ? $result : array_filter( [ 'deleted' => self::short( $path ), 'backup' => $backup, 'note' => $result ] );
    }

    /** What the site or this connection would lose with this path. Only looks. @return string|null */
    public static function needed( $path ) {
        foreach ( [ ABSPATH, WP_CONTENT_DIR, WP_PLUGIN_DIR, get_theme_root(), wp_get_upload_dir()['basedir'], ABSPATH . 'wp-admin', ABSPATH . 'wp-includes', SITEKEYCARD_PLUGIN_DIR, Backup::folder() ] as $needed ) {
            if ( strpos( trailingslashit( wp_normalize_path( $needed ) ), trailingslashit( $path ) ) === 0 ) {
                return $needed;
            }
        }
        return null;
    }

    /** @return array|\WP_Error */
    public static function put_back( $id ) {
        $info = Backup::info( $id );
        if ( ! $info ) {
            return new \WP_Error( 'sitekeycard_backup', "There is no backup $id." );
        }
        $path    = $info['path'];
        $current = file_exists( $path ) ? Backup::keep( $path ) : null;
        if ( is_wp_error( $current ) ) {
            return $current;
        }
        $result = self::attempt(
            $path,
            static function () use ( $id ) {
                $done = Backup::restore( $id );
                return is_wp_error( $done ) ? $done : true;
            },
            static function () use ( $current, $path ) {
                $current ? Backup::restore( $current ) : self::remove( $path );
            }
        );
        return is_wp_error( $result ) ? $result : array_filter( [ 'put_back' => self::short( $path ), 'backup_of_what_was_there' => $current, 'note' => $result ] );
    }

    /** PHP keeps compiled files in memory. */
    public static function forget( $path ) {
        clearstatcache( true, $path );
        if ( self::is_php( $path ) ) {
            wp_opcache_invalidate( $path, true );
        }
    }

    /** @return string|null|\WP_Error A note, or nothing to tell. */
    private static function attempt( $path, callable $do, callable $undo ) {
        $check = self::runs_on_every_page( $path );
        $done  = $do();
        if ( is_wp_error( $done ) ) {
            $undo();
            return $done;
        }
        $error = $check ? SiteCheck::error() : null;
        if ( $error === false ) {
            return 'The site could not open itself, so it was not checked for a crash. Check it yourself.';
        }
        if ( $error === null ) {
            return null;
        }
        $undo();
        if ( is_string( SiteCheck::error() ) ) {
            $done = $do(); // Broken before this change too, and this may be a step of the repair.
            return is_wp_error( $done ) ? $done : "The change was saved, but the site is still broken, as it was before: $error";
        }
        return new \WP_Error( 'sitekeycard_crash', "This change crashed the site, so it was undone. The site works again. Error: $error" );
    }

    /** Whether a mistake here can take the site down. Plugins and themes that are not active cannot. */
    private static function runs_on_every_page( $path ) {
        if ( ! is_dir( $path ) && ! self::is_php( $path ) && ! in_array( basename( $path ), [ '.htaccess', '.user.ini', 'php.ini', 'theme.json', 'block.json' ], true ) ) {
            return false;
        }
        $file    = trailingslashit( $path );
        $plugins = trailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) );
        if ( strpos( $file, $plugins ) === 0 ) {
            $name = explode( '/', substr( $file, strlen( $plugins ) ) )[0];
            foreach ( array_merge( (array) get_option( 'active_plugins', [] ), array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) ) as $plugin ) {
                if ( explode( '/', $plugin )[0] === $name ) {
                    return true;
                }
            }
            return false;
        }
        $themes = trailingslashit( wp_normalize_path( get_theme_root() ) );
        if ( strpos( $file, $themes ) === 0 ) {
            return in_array( explode( '/', substr( $file, strlen( $themes ) ) )[0], [ get_template(), get_stylesheet() ], true );
        }
        return true;
    }

    private static function put( $path, $content ) {
        $good = wp_mkdir_p( dirname( $path ) ) && @file_put_contents( $path, $content, LOCK_EX ) === strlen( $content ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- answered below
        self::forget( $path );
        return $good ? true : new \WP_Error( 'sitekeycard_file', "$path could not be written. The server may not allow it, or the disk is full." );
    }

    /** @return true|\WP_Error */
    private static function remove( $path ) {
        if ( is_dir( $path ) && ! is_link( $path ) ) {
            foreach ( new \FilesystemIterator( $path ) as $item ) {
                $done = self::remove( $item->getPathname() );
                if ( is_wp_error( $done ) ) {
                    return $done;
                }
            }
            $good = @rmdir( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- answered below
        } else {
            $good = ! file_exists( $path ) && ! is_link( $path ) || @unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- answered below
            self::forget( $path );
        }
        return $good ? true : new \WP_Error( 'sitekeycard_file', "$path could not be deleted." );
    }

    /** The highest folder that write() will make, so that undoing leaves nothing behind. */
    private static function first_missing( $folder ) {
        $missing = null;
        while ( ! is_dir( $folder ) && dirname( $folder ) !== $folder ) {
            $missing = $folder;
            $folder  = dirname( $folder );
        }
        return $missing;
    }

    private static function is_php( $path ) {
        return (bool) preg_match( '/\.(php\d?|phtml)$/i', $path );
    }

    private static function syntax_error( $content ) {
        try {
            token_get_all( $content, TOKEN_PARSE );
        } catch ( \ParseError $error ) {
            return $error->getMessage() . ' on line ' . $error->getLine();
        }
        return null;
    }
}
