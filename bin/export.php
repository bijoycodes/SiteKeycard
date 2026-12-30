<?php
/**
 * composer export: makes release/<plugin>-<version>.zip, ready for WordPress.
 * Leaves out everything in .distignore and all hidden files.
 * Finds the name and version by itself, so the same file works in every plugin.
 */
if ( PHP_SAPI !== 'cli' ) {
    exit;
}

function stop( $message ) {
    fwrite( STDERR, "Export stopped: $message\n" );
    exit( 1 );
}

function find( $pattern, $file ) {
    return preg_match( $pattern, (string) file_get_contents( $file ), $match ) ? $match[1] : '(not found)';
}

$root = dirname( __DIR__ );
class_exists( 'ZipArchive' ) || stop( 'PHP needs the zip extension.' );
is_file( "$root/.distignore" ) || stop( '.distignore is missing. It says what stays out of the zip.' );

// The main file is the one with the plugin header. Its name is the name of the plugin.
$main = array_values( array_filter( glob( "$root/*.php" ), static function ( $file ) {
    return preg_match( '/^[ \t\/*#@]*Plugin Name:/mi', (string) file_get_contents( $file ) );
} ) );
count( $main ) === 1 || stop( 'there must be one PHP file with "Plugin Name:" in the plugin folder.' );
$main = $main[0];
$slug = basename( $main, '.php' );

// The same version has to be everywhere, or people get the wrong one.
$version = find( '/^[ \t\/*#@]*Version:\s*(\S+)/mi', $main );
preg_match( '/^\d+(\.\d+)+$/', $version ) || stop( "\"$version\" in $slug.php is not a version number." );
$others = [];
if ( strpos( file_get_contents( $main ), '_VERSION' ) !== false ) {
    $others[ "constant in $slug.php" ] = find( "/_VERSION'\s*,[^;]*'(\d[^']*)'/", $main );
}
if ( is_file( "$root/readme.txt" ) ) {
    $others['Stable tag in readme.txt'] = find( '/^Stable tag:\s*(\S+)/mi', "$root/readme.txt" );
}
foreach ( $others as $place => $other ) {
    $other === $version || stop( "the plugin has version $version, but the $place is $other." );
}

// What the plugin cannot run without: the autoloader that it loads, and the built screens.
preg_match_all( "~'/?(vendor/[^']+\.php)'~", file_get_contents( $main ), $needed );
$needed = $needed[1];
if ( is_dir( "$root/src" ) ) {
    $needed[] = 'assets/build';
}
foreach ( $needed as $path ) {
    file_exists( "$root/$path" ) || stop( "$path is missing." );
}

$skip  = array_filter( array_map( 'trim', file( "$root/.distignore" ) ) );
$files = new RecursiveIteratorIterator( new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ),
    static function ( $file ) use ( $root, $skip ) {
        $path = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
        return $file->getFilename()[0] !== '.' && ! in_array( $path, $skip, true );
    }
) );
$paths = [];
foreach ( $files as $file ) {
    $paths[] = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
}
sort( $paths );

$target = "$root/release/$slug-$version.zip";
is_dir( "$root/release" ) || mkdir( "$root/release" );
$zip = new ZipArchive();
$zip->open( "$target.tmp", ZipArchive::CREATE | ZipArchive::OVERWRITE ) === true || stop( 'the zip could not be created.' );
foreach ( $paths as $path ) {
    $zip->addFile( "$root/$path", "$slug/$path" ) || stop( "$path could not be added." );
}
$zip->close() && rename( "$target.tmp", $target ) || stop( 'the zip could not be saved.' );

printf( "release/%s (%d files, %d KB)\n", basename( $target ), count( $paths ), ceil( filesize( $target ) / 1024 ) );
