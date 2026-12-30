<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/** Put images and other files in the media library. */
class Media {
    public static function tools() {
        return [
            'upload-media' => [
                'label'       => __( 'Upload media', 'sitekeycard' ),
                'description' => 'Puts a file in the media library, from an address ("url"), from a file on the server ("path"), or from its content ("base64" with "name"). Returns the id and address for use in pages, products and Elementor. Always give images an "alt" text.',
                'input'       => [
                    'url'      => [ 'type' => 'string' ],
                    'path'     => [ 'type' => 'string', 'description' => Files::PATH . ' The file stays where it is.' ],
                    'base64'   => [ 'type' => 'string' ],
                    'name'     => [ 'type' => 'string', 'description' => 'File name with type, for example team.jpg.' ],
                    'title'    => [ 'type' => 'string' ],
                    'alt'      => [ 'type' => 'string' ],
                    'caption'  => [ 'type' => 'string' ],
                    'post'     => [ 'type' => 'integer', 'description' => 'Page, post or product that it belongs to.' ],
                    'featured' => [ 'type' => 'boolean', 'description' => 'Also make it the main image of "post".' ],
                ],
                'run'         => [ self::class, 'upload' ],
                'about'       => static function ( $input ) {
                    return $input['name'] ?? $input['path'] ?? strtok( $input['url'] ?? '', '?' );
                },
            ],
        ];
    }

    public static function upload( array $input ) {
        if ( count( array_intersect_key( $input, array_flip( [ 'url', 'path', 'base64' ] ) ) ) !== 1 ) {
            return new \WP_Error( 'sitekeycard_media', 'Give one of "url", "path" or "base64".' );
        }
        $post = $input['post'] ?? 0;
        if ( $post && ! get_post( $post ) ) {
            return new \WP_Error( 'sitekeycard_media', "There is no post $post." );
        }
        $file = isset( $input['url'] ) ? download_url( $input['url'], 120 ) : wp_tempnam( 'sitekeycard' );
        if ( is_wp_error( $file ) ) {
            return $file;
        }
        $problem = null;
        if ( isset( $input['path'] ) ) {
            $path    = \Bijoy\SiteKeycard\Files\Disk::path( $input['path'] );
            $problem = is_file( $path ) && copy( $path, $file ) ? null : "$path cannot be read.";
        } elseif ( isset( $input['base64'] ) ) {
            $data    = base64_decode( preg_replace( '/^data:[^,]*,/', '', $input['base64'] ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- files come this way in JSON
            $problem = $data && file_put_contents( $file, $data ) ? null : 'The base64 content is not valid.';
        }

        $name = $input['name'] ?? basename( rawurldecode( (string) wp_parse_url( $input['url'] ?? $input['path'] ?? '', PHP_URL_PATH ) ) );
        if ( ! $problem && ! wp_check_filetype( $name )['ext'] ) {
            // An address such as /image?id=5 has no type in its name.
            $type  = wp_get_image_mime( $file );
            $end   = $type ? array_search( $type, wp_get_mime_types(), true ) : false;
            $name .= $end ? '.' . explode( '|', $end )[0] : '';
        }
        if ( $problem ) {
            wp_delete_file( $file );
            return new \WP_Error( 'sitekeycard_media', $problem );
        }

        $id = media_handle_sideload( [ 'name' => $name !== '' ? $name : 'file', 'tmp_name' => $file ], $post, null, wp_slash( array_filter( [
            'post_title'   => $input['title'] ?? null,
            'post_excerpt' => $input['caption'] ?? null,
        ] ) ) );
        if ( is_wp_error( $id ) ) {
            wp_delete_file( $file );
            return $id;
        }
        if ( isset( $input['alt'] ) ) {
            update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $input['alt'] ) ) );
        }
        if ( $post && ! empty( $input['featured'] ) ) {
            set_post_thumbnail( $post, $id );
        }
        $meta = wp_get_attachment_metadata( $id );
        return array_filter( [ 'id' => $id, 'url' => wp_get_attachment_url( $id ), 'type' => get_post_mime_type( $id ), 'width' => $meta['width'] ?? null, 'height' => $meta['height'] ?? null ] );
    }
}
