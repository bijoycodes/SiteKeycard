<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

// phpcs:disable WordPress.WP.AlternativeFunctions -- files are what this class is for. WP_Filesystem can ask for FTP and cannot copy in parts

use Bijoy\SiteKeycard\Files\{Backup, Disk};
use Bijoy\SiteKeycard\Support\Shell;

/** Find, read, change and delete files. */
class Files {
    const PATH = 'From the WordPress folder, for example wp-content/plugins/my-plugin/my-plugin.php, or a full path.';

    public static function tools() {
        $path  = [ 'type' => 'string', 'minLength' => 1, 'description' => self::PATH ];
        $about = static function ( $input ) {
            return $input['path'] ?? $input['backup'] ?? '';
        };
        return [
            'list-files'   => [
                'label'       => __( 'List files', 'sitekeycard' ),
                'description' => 'Shows what is in a folder.',
                'input'       => [
                    'path'  => [ 'type' => 'string', 'description' => self::PATH . ' Default: the WordPress folder.' ],
                    'depth' => [ 'type' => 'integer', 'minimum' => 1, 'maximum' => 10, 'description' => 'How many levels of folders. Default 1.' ],
                ],
                'readonly'    => true,
                'run'         => [ self::class, 'list_files' ],
                'about'       => $about,
            ],
            'search-files' => [
                'label'       => __( 'Search files', 'sitekeycard' ),
                'description' => 'Finds text in files, with file and line number. Skips node_modules, .git and files over 2 MB.',
                'input'       => [
                    'text'  => [ 'type' => 'string', 'minLength' => 1 ],
                    'path'  => [ 'type' => 'string', 'description' => self::PATH . ' Default: wp-content.' ],
                    'types' => [ 'type' => 'string', 'description' => 'File types, for example "php,css". Default: all text files.' ],
                    'regex' => [ 'type' => 'boolean', 'description' => 'Read "text" as a regular expression (PCRE, without delimiters).' ],
                ],
                'required'    => [ 'text' ],
                'readonly'    => true,
                'run'         => [ self::class, 'search' ],
                'about'       => static function ( $input ) {
                    return $input['text'];
                },
            ],
            'read-file'    => [
                'label'       => __( 'Read file', 'sitekeycard' ),
                'description' => 'Reads a text file. Long files come in parts: use "from" for the next lines.',
                'input'       => [
                    'path'  => $path,
                    'from'  => [ 'type' => 'integer', 'minimum' => 1, 'description' => 'First line. Default 1.' ],
                    'lines' => [ 'type' => 'integer', 'minimum' => 1, 'maximum' => 5000, 'description' => 'Default 2000.' ],
                ],
                'required'    => [ 'path' ],
                'readonly'    => true,
                'run'         => [ self::class, 'read' ],
                'about'       => $about,
            ],
            'write-file'   => [
                'label'       => __( 'Write file', 'sitekeycard' ),
                'description' => 'Makes a file, or replaces the whole content of a file. Missing folders are made. PHP with a syntax error is refused, and when the change crashes the site it is undone; you get the error. So write the files that others need first, and the main file last. The old version is kept for 7 days.',
                'input'       => [ 'path' => $path, 'content' => [ 'type' => 'string' ] ],
                'required'    => [ 'path', 'content' ],
                'run'         => [ self::class, 'write' ],
                'about'       => $about,
            ],
            'edit-file'    => [
                'label'       => __( 'Edit file', 'sitekeycard' ),
                'description' => 'Changes parts of a file. Each "old" text must be in the file exactly once, unless "all" is true. All edits are saved together, or none. The same protection as write-file.',
                'input'       => [
                    'path'  => $path,
                    'edits' => [
                        'type'     => 'array',
                        'minItems' => 1,
                        'items'    => [
                            'type'       => 'object',
                            'properties' => [
                                'old' => [ 'type' => 'string', 'minLength' => 1 ],
                                'new' => [ 'type' => 'string' ],
                                'all' => [ 'type' => 'boolean', 'description' => 'Replace every place.' ],
                            ],
                            'required'   => [ 'old', 'new' ],
                        ],
                    ],
                ],
                'required'    => [ 'path', 'edits' ],
                'run'         => [ self::class, 'edit' ],
                'about'       => $about,
            ],
            'delete-file'  => [
                'label'       => __( 'Delete file', 'sitekeycard' ),
                'description' => 'Deletes a file, or a folder with everything in it. A copy is kept for 7 days. To remove a plugin with its data, use run-command with "wp plugin uninstall" instead.',
                'input'       => [ 'path' => $path ],
                'required'    => [ 'path' ],
                'run'         => [ self::class, 'delete' ],
                'about'       => $about,
            ],
            'put-back'     => [
                'label'       => __( 'Put back', 'sitekeycard' ),
                'description' => 'Brings back an old version of a file or folder that write-file, edit-file or delete-file changed in the last 7 days. Without "backup": shows the list of backups, newest first.',
                'input'       => [
                    'backup' => [ 'type' => 'string', 'description' => 'The id from the list or from the answer of the change.' ],
                    'path'   => [ 'type' => 'string', 'description' => 'Show only backups with this text in the path.' ],
                ],
                'run'         => [ self::class, 'put_back' ],
                'about'       => $about,
            ],
        ];
    }

    public static function list_files( array $input ) {
        $path = Disk::path( $input['path'] ?? '' );
        if ( ! is_dir( $path ) ) {
            return self::missing( $path );
        }
        $list  = [];
        $files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $path, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST, \RecursiveIteratorIterator::CATCH_GET_CHILD );
        $files->setMaxDepth( ( $input['depth'] ?? 1 ) - 1 );
        $more = false;
        foreach ( $files as $file ) {
            if ( count( $list ) >= 1000 ) {
                $more = true;
                break;
            }
            $name   = wp_normalize_path( substr( $file->getPathname(), strlen( $path ) + ( $path === '/' ? 0 : 1 ) ) );
            $exists = file_exists( $file->getPathname() );
            $list[] = $file->isDir() ? "$name/" : $name . ( $exists ? ' (' . size_format( $file->getSize(), 1 ) . ', ' . wp_date( 'Y-m-d H:i', $file->getMTime() ) . ')' : ' (broken link)' );
        }
        sort( $list );
        return array_filter( [ 'folder' => $path, 'files' => $list, 'note' => $more ? 'There is more. Look in a deeper folder.' : null ], static function ( $value ) {
            return $value !== null;
        } );
    }

    public static function search( array $input ) {
        $path = Disk::path( $input['path'] ?? WP_CONTENT_DIR );
        if ( ! file_exists( $path ) ) {
            return self::missing( $path );
        }
        $pattern = ! empty( $input['regex'] ) ? '~' . str_replace( '~', '\~', $input['text'] ) . '~u' : null;
        if ( $pattern && @preg_match( $pattern, '' ) === false ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- answered here
            return new \WP_Error( 'sitekeycard_regex', 'This is not a valid regular expression.' );
        }
        $types = array_filter( array_map( static function ( $type ) {
            return strtolower( trim( $type, " .\t*" ) );
        }, explode( ',', $input['types'] ?? '' ) ) );
        $files = is_file( $path ) ? [ new \SplFileInfo( $path ) ] : new \RecursiveIteratorIterator( new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator( $path, \FilesystemIterator::SKIP_DOTS ),
            static function ( $file ) {
                return ! in_array( $file->getFilename(), [ 'node_modules', '.git', 'sitekeycard-backups' ], true );
            }
        ), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD );

        $found = [];
        $note  = null;
        $end   = microtime( true ) + 40;
        foreach ( $files as $file ) {
            if ( microtime( true ) > $end ) {
                $note = 'Stopped after 40 seconds. Search in a smaller folder.';
                break;
            }
            if ( ! $file->isFile() || $file->getSize() > 2 * MB_IN_BYTES || ( $types && ! in_array( strtolower( $file->getExtension() ), $types, true ) ) ) {
                continue;
            }
            $text = (string) @file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- unreadable files are skipped
            if ( strpos( $text, "\0" ) !== false || ( ! $pattern && strpos( $text, $input['text'] ) === false ) ) {
                continue;
            }
            foreach ( explode( "\n", $text ) as $number => $line ) {
                if ( $pattern ? @preg_match( $pattern, $line ) : strpos( $line, $input['text'] ) !== false ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a line can be no UTF-8
                    $found[] = Disk::short( wp_normalize_path( $file->getPathname() ) ) . ':' . ( $number + 1 ) . ': ' . mb_substr( trim( wp_check_invalid_utf8( $line, true ) ), 0, 300 );
                }
            }
            if ( count( $found ) >= 200 ) {
                $found = array_slice( $found, 0, 200 );
                $note  = 'Only the first 200 places. Search for more exact text.';
                break;
            }
        }
        return array_filter( [ 'found' => $found, 'note' => $note ], static function ( $value ) {
            return $value !== null;
        } );
    }

    public static function read( array $input ) {
        $path = Disk::path( $input['path'] );
        if ( ! is_file( $path ) ) {
            return self::missing( $path );
        }
        $in = @fopen( $path, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- answered below
        if ( ! $in ) {
            return new \WP_Error( 'sitekeycard_file', "$path cannot be read. The server does not allow it." );
        }
        $from  = $input['from'] ?? 1;
        $last  = $from + ( $input['lines'] ?? 2000 ) - 1;
        $text  = '';
        $count = 0;
        $end   = 0;
        while ( ( $line = fgets( $in ) ) !== false ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition, WordPress.CodeAnalysis.AssignmentInCondition -- reads line by line
            ++$count;
            if ( $count >= $from && $count <= $last && ( $text === '' || strlen( $text ) + strlen( $line ) <= Shell::LIMIT ) ) {
                $text .= $line;
                $end   = $count;
            } elseif ( $count >= $from ) {
                $last = min( $last, $count - 1 );
            }
        }
        fclose( $in );
        if ( strpos( $text, "\0" ) !== false ) {
            return new \WP_Error( 'sitekeycard_file', "$path is not a text file (" . size_format( filesize( $path ), 1 ) . ').' );
        }
        return array_filter( [
            'path'    => Disk::short( $path ),
            'lines'   => $count,
            'content' => Shell::cut( $text ),
            'note'    => $end && $end < $count ? 'This is up to line ' . $end . ". Continue with from: " . ( $end + 1 ) . '.' : null,
        ], static function ( $value ) {
            return $value !== null;
        } );
    }

    public static function write( array $input ) {
        return Disk::write( Disk::path( $input['path'] ), $input['content'] );
    }

    public static function edit( array $input ) {
        $path = Disk::path( $input['path'] );
        if ( ! is_file( $path ) ) {
            return self::missing( $path );
        }
        $text = file_get_contents( $path );
        if ( $text === false ) {
            return new \WP_Error( 'sitekeycard_file', "$path cannot be read." );
        }
        foreach ( $input['edits'] as $number => $edit ) {
            $old   = $edit['old'];
            $new   = $edit['new'];
            $count = substr_count( $text, $old );
            if ( $count === 0 && strpos( $text, "\r\n" ) !== false ) {
                // The file has Windows line ends, which the AI does not see.
                $old   = str_replace( "\n", "\r\n", str_replace( "\r\n", "\n", $old ) );
                $new   = str_replace( "\n", "\r\n", str_replace( "\r\n", "\n", $new ) );
                $count = substr_count( $text, $old );
            }
            if ( $count === 0 || ( $count > 1 && empty( $edit['all'] ) ) ) {
                $reason = $count === 0 ? 'was not found' : "was found $count times; add text around it, or use \"all\"";
                return new \WP_Error( 'sitekeycard_edit', 'Nothing was saved: the old text of edit ' . ( $number + 1 ) . " $reason." );
            }
            $text = str_replace( $old, $new, $text );
        }
        return Disk::write( $path, $text );
    }

    public static function delete( array $input ) {
        return Disk::delete( Disk::path( $input['path'] ) );
    }

    public static function put_back( array $input ) {
        if ( ! empty( $input['backup'] ) ) {
            return Disk::put_back( $input['backup'] );
        }
        $search = $input['path'] ?? '';
        $list   = array_filter( Backup::all(), static function ( $backup ) use ( $search ) {
            return $search === '' || strpos( $backup['path'], $search ) !== false;
        } );
        return [ 'backups' => array_slice( array_values( $list ), 0, 100 ) ];
    }

    private static function missing( $path ) {
        return new \WP_Error( 'sitekeycard_file', file_exists( $path ) ? "$path is " . ( is_dir( $path ) ? 'a folder.' : 'not a folder.' ) : "$path does not exist." );
    }
}
