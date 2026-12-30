<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/** What other plugins offer through the WordPress Abilities API. */
class Abilities {
    public static function tools() {
        return [
            'plugin-abilities' => [
                'label'       => __( 'Plugin abilities', 'sitekeycard' ),
                'description' => 'Lists the abilities (ready-made actions) that WordPress and other plugins offer. With "name": what that ability needs and returns.',
                'input'       => [ 'name' => [ 'type' => 'string' ] ],
                'readonly'    => true,
                'run'         => [ self::class, 'show' ],
                'about'       => static function ( $input ) {
                    return $input['name'] ?? '';
                },
            ],
            'run-ability'      => [
                'label'       => __( 'Run ability', 'sitekeycard' ),
                'description' => 'Runs an ability from plugin-abilities.',
                'input'       => [
                    'name'  => [ 'type' => 'string' ],
                    'input' => [ 'type' => [ 'object', 'array', 'string', 'number', 'boolean', 'null' ], 'description' => 'As the input schema of the ability asks. Leave out when it needs nothing.' ],
                ],
                'required'    => [ 'name' ],
                'run'         => [ self::class, 'run' ],
                'about'       => static function ( $input ) {
                    return $input['name'];
                },
            ],
        ];
    }

    private static function is_ours( $name ) {
        return strpos( $name, Toolbox::PREFIX ) === 0;
    }

    private static function find( $name ) {
        $ability = wp_has_ability( $name ) && ! self::is_ours( $name ) ? wp_get_ability( $name ) : null;
        return $ability ? $ability : new \WP_Error( 'sitekeycard_ability', "There is no ability $name. Call plugin-abilities for the list." );
    }

    public static function show( array $input ) {
        if ( ! empty( $input['name'] ) ) {
            $ability = self::find( $input['name'] );
            return is_wp_error( $ability ) ? $ability : [
                'name'        => $ability->get_name(),
                'description' => $ability->get_description(),
                'input'       => $ability->get_input_schema(),
                'output'      => $ability->get_output_schema(),
            ];
        }
        $list = [];
        foreach ( wp_get_abilities() as $ability ) {
            if ( ! self::is_ours( $ability->get_name() ) ) {
                $list[] = [ 'name' => $ability->get_name(), 'description' => $ability->get_description() ];
            }
        }
        return [ 'abilities' => $list ];
    }

    public static function run( array $input ) {
        $ability = self::find( $input['name'] );
        if ( is_wp_error( $ability ) ) {
            return $ability;
        }
        $result = $ability->execute( $input['input'] ?? null );
        return is_wp_error( $result ) ? $result : [ 'result' => $result ];
    }
}
