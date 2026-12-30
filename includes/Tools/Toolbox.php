<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Auth\Key;
use Bijoy\SiteKeycard\Mcp\Server;
use Bijoy\SiteKeycard\Support\Guard;

/** Makes a WordPress ability of every tool. */
class Toolbox {
    const PREFIX   = 'sitekeycard/';
    const CATEGORY = 'sitekeycard';

    /**
     * Classes with tools(): name => label, description (for the AI, so not translated), input (JSON schema properties),
     * required, run, about (what it works on, for the log), and readonly when it changes nothing.
     */
    const CLASSES = [ Overview::class, Code::class, Api::class, Files::class, Elementor::class, Media::class, Abilities::class ];

    /** Tools that change something must tell why, so that the owner can follow it in the log. */
    const REQUEST = [ 'type' => 'string', 'minLength' => 1, 'description' => 'For the log of the site owner: in one short sentence, what the user asked you that this is part of. In the language of the user, without passwords.' ];

    /** Names for people, for our own screen. */
    public static function labels() {
        $labels = [];
        foreach ( self::CLASSES as $class ) {
            foreach ( $class::tools() as $name => $tool ) {
                $labels[ $name ] = $tool['label'];
            }
        }
        return $labels;
    }

    /** @return string[] Names of the abilities. */
    public static function register() {
        $names = [];
        foreach ( self::CLASSES as $class ) {
            foreach ( $class::tools() as $name => $tool ) {
                $readonly = ! empty( $tool['readonly'] );
                $fields   = $tool['input'] ?? [];
                $required = $tool['required'] ?? [];
                if ( ! $readonly ) {
                    $fields     = [ 'request' => self::REQUEST ] + $fields;
                    $required[] = 'request';
                }
                $schema = [ 'type' => 'object', 'properties' => $fields, 'default' => [], 'additionalProperties' => false ];
                if ( $required ) {
                    $schema['required'] = $required;
                }
                wp_register_ability( self::PREFIX . $name, [
                    'label'               => $tool['label'],
                    'description'         => $tool['description'],
                    'category'            => self::CATEGORY,
                    'input_schema'        => $schema,
                    'execute_callback'    => static function ( $input = [] ) use ( $name, $tool, $readonly ) {
                        $input   = (array) $input;
                        $request = $input['request'] ?? '';
                        unset( $input['request'] );
                        return Guard::run( [
                            'tool'    => $name,
                            'about'   => isset( $tool['about'] ) ? $tool['about']( $input ) : '',
                            'app'     => Server::app(),
                            'request' => $request,
                            'input'   => $input,
                            'changes' => ! $readonly && ( $name !== 'wordpress-api' || ( $input['method'] ?? 'GET' ) !== 'GET' ),
                        ], $tool['run'], $input );
                    },
                    'permission_callback' => [ Key::class, 'is_signed_in' ],
                    'meta'                => [
                        'show_in_rest' => false,
                        'annotations'  => [ 'readonly' => $readonly, 'destructive' => ! $readonly, 'idempotent' => $readonly ],
                    ],
                ] );
                $names[] = self::PREFIX . $name;
            }
        }
        return $names;
    }
}
