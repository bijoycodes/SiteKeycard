<?php
namespace Bijoy\SiteKeycard\Files;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

// phpcs:disable WordPress.WP.AlternativeFunctions -- files are what this class is for. WP_Filesystem can ask for FTP and cannot copy in parts

/**
 * Keeps the last version of changed and deleted files for 7 days, in wp-content/sitekeycard-backups.
 * Each backup is one .php file that stops at once when somebody opens it, so nobody can read it over the internet.
 * After that first line: a line of JSON about the backup, then per item a line of JSON and the bytes.
 */
class Backup {
    const DAYS  = 7;
    const LIMIT = 209715200; // 200 MB
    const START = "<?php exit; __halt_compiler();\n";

    public static function folder() {
        return WP_CONTENT_DIR . '/sitekeycard-backups';
    }

    /** @return string|\WP_Error Number of the backup. */
    public static function keep( $path ) {
        $folder = self::folder();
        if ( ! wp_mkdir_p( $folder ) ) {
            return new \WP_Error( 'sitekeycard_backup', "The backup folder $folder could not be made, so nothing was changed." );
        }
        if ( ! is_file( "$folder/index.php" ) ) {
            file_put_contents( "$folder/index.php", "<?php\n// Silence is golden.\n" );
        }
        $items = self::items( $path );
        $size  = 0;
        foreach ( $items as $item ) {
            $size += is_file( $item ) && ! is_link( $item ) ? (int) filesize( $item ) : 0;
        }
        if ( $size > self::LIMIT ) {
            return new \WP_Error( 'sitekeycard_backup', 'This is larger than 200 MB, too large for a backup, so nothing was changed. If it may go without a backup, use run-command.' );
        }

        $id   = gmdate( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 6 ) );
        $file = "$folder/$id.php";
        $out  = fopen( $file, 'wb' );
        $good = $out && self::put( $out, self::START . wp_json_encode( [ 'path' => $path, 'folder' => is_dir( $path ) && ! is_link( $path ), 'time' => time() ] ) . "\n" );
        foreach ( $good ? $items : [] as $item ) {
            $data = [ 'name' => base64_encode( (string) substr( $item, strlen( $path ) ) ) ]; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- names can hold any byte
            if ( is_link( $item ) ) {
                $data['link'] = readlink( $item );
            } elseif ( is_dir( $item ) ) {
                $data['dir'] = true;
            } else {
                $data['size'] = filesize( $item );
                $data['mode'] = fileperms( $item ) & 0777;
            }
            $good = self::put( $out, wp_json_encode( $data ) . "\n" );
            if ( $good && isset( $data['size'] ) ) {
                $in   = fopen( $item, 'rb' );
                $good = $in && stream_copy_to_stream( $in, $out ) === $data['size'];
                $in && fclose( $in );
            }
            if ( ! $good ) {
                break;
            }
        }
        if ( $out && ! fclose( $out ) ) {
            $good = false;
        }
        if ( ! $good ) {
            wp_delete_file( $file );
            return new \WP_Error( 'sitekeycard_backup', 'The backup could not be saved, so nothing was changed. The disk may be full, or a file cannot be read.' );
        }
        return $id;
    }

    /** @return string|\WP_Error The path that is back. */
    public static function restore( $id ) {
        $info = self::info( $id );
        if ( ! $info ) {
            return new \WP_Error( 'sitekeycard_backup', "There is no backup $id. Backups are kept for " . self::DAYS . ' days.' );
        }
        $in = fopen( self::file( $id ), 'rb' );
        fgets( $in );
        fgets( $in );
        while ( ( $line = fgets( $in ) ) !== false ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition, WordPress.CodeAnalysis.AssignmentInCondition -- reads line by line
            $data   = json_decode( $line, true );
            $target = is_array( $data ) ? $info['path'] . base64_decode( $data['name'] ) : ''; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- see keep()
            if ( isset( $data['dir'] ) ) {
                $good = wp_mkdir_p( $target );
            } elseif ( isset( $data['link'] ) ) {
                $good = is_link( $target ) || symlink( $data['link'], $target );
            } else {
                $good = isset( $data['size'] ) && wp_mkdir_p( dirname( $target ) );
                $out  = $good ? fopen( $target, 'wb' ) : false;
                $good = $out && ( $data['size'] === 0 || stream_copy_to_stream( $in, $out, $data['size'] ) === $data['size'] );
                $out && fclose( $out );
                $good && @chmod( $target, $data['mode'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- another user can own the file
                Disk::forget( $target );
            }
            if ( ! $good ) {
                fclose( $in );
                return new \WP_Error( 'sitekeycard_backup', "The backup could not be put back completely. It stopped at $target." );
            }
        }
        fclose( $in );
        return $info['path'];
    }

    /** Newest first. */
    public static function all() {
        $list = [];
        foreach ( array_reverse( glob( self::folder() . '/*-*-*.php' ) ?: [] ) as $file ) {
            $id   = basename( $file, '.php' );
            $info = self::info( $id );
            if ( $info ) {
                $list[] = [ 'id' => $id, 'path' => $info['path'], 'folder' => $info['folder'], 'saved' => wp_date( 'Y-m-d H:i:s', $info['time'] ), 'bytes' => filesize( $file ) ];
            }
        }
        return $list;
    }

    public static function info( $id ) {
        $in = preg_match( '/^\d{8}-\d{6}-[0-9a-f]{12}$/', $id ) && is_file( self::file( $id ) ) ? fopen( self::file( $id ), 'rb' ) : false;
        if ( ! $in ) {
            return null;
        }
        fgets( $in );
        $info = json_decode( (string) fgets( $in ), true );
        fclose( $in );
        return isset( $info['path'] ) ? $info : null;
    }

    public static function prune() {
        foreach ( glob( self::folder() . '/*-*-*.php' ) ?: [] as $file ) {
            if ( filemtime( $file ) < time() - self::DAYS * DAY_IN_SECONDS ) {
                wp_delete_file( $file );
            }
        }
    }

    private static function file( $id ) {
        return self::folder() . "/$id.php";
    }

    private static function put( $out, $text ) {
        return fwrite( $out, $text ) === strlen( $text );
    }

    /** The path itself first, then everything in it. Links are not followed. */
    private static function items( $path ) {
        $items = [ $path ];
        if ( is_dir( $path ) && ! is_link( $path ) ) {
            foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $path, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST ) as $file ) {
                $items[] = $file->getPathname();
            }
        }
        return $items;
    }
}
