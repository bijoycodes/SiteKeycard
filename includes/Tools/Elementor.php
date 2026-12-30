<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Support\Shell;
use Elementor\Plugin as ElementorPlugin;

/** Read and change Elementor designs. Saved by Elementor itself, so its styles and history stay right. */
class Elementor {
    public static function tools() {
        $id      = [ 'type' => [ 'integer', 'string' ], 'description' => 'Number of the page, post or template. "kit" is the site-wide design: global colours, fonts and theme style.' ];
        $element = [ 'type' => 'object', 'description' => 'One element, like get-elementor-page shows it: {"elType":"container","settings":{...},"elements":[...]} or {"elType":"widget","widgetType":"heading","settings":{"title":"Hello"}}. An id is made when it is missing.' ];
        $about   = static function ( $input ) {
            return isset( $input['id'] ) ? '#' . $input['id'] : ( $input['title'] ?? $input['widget'] ?? '' );
        };
        return [
            'get-elementor-page'  => [
                'label'       => __( 'Get Elementor page', 'sitekeycard' ),
                'description' => 'Reads the design of an Elementor page or template: page settings and all elements. For a large page, first use "outline" to see the structure, then "element" for one part.',
                'input'       => [
                    'id'      => $id,
                    'outline' => [ 'type' => 'boolean', 'description' => 'Only the structure: id, type and a bit of text per element.' ],
                    'element' => [ 'type' => 'string', 'description' => 'Only the element with this id.' ],
                ],
                'required'    => [ 'id' ],
                'readonly'    => true,
                'run'         => [ self::class, 'get' ],
                'about'       => $about,
            ],
            'save-elementor-page' => [
                'label'       => __( 'Save Elementor page', 'sitekeycard' ),
                'description' => 'Makes or changes an Elementor page. New page: leave out "id" and give "title" and "elements". Change parts: give "id" and "changes"; the rest of the page stays. Replace everything: give "id" and "elements". Look up settings with elementor-widgets first, because wrong setting names are ignored. Elementor keeps the earlier version in its history.',
                'input'       => [
                    'id'       => $id,
                    'title'    => [ 'type' => 'string' ],
                    'status'   => [ 'type' => 'string', 'enum' => [ 'publish', 'draft', 'private', 'pending' ], 'description' => 'A new page is a draft when you leave this out.' ],
                    'type'     => [ 'type' => 'string', 'description' => 'For a new one: wp-page (default), wp-post, section, page, container, or a type of Elementor Pro such as header or footer.' ],
                    'template' => [ 'type' => 'string', 'description' => 'Page layout: default, elementor_canvas (no header and footer) or elementor_header_footer (full width).' ],
                    'settings' => [ 'type' => 'object', 'description' => 'Page settings to change. The others stay. A list, such as system_colors of the kit, is replaced as a whole.' ],
                    'elements' => [ 'type' => 'array', 'items' => $element, 'description' => 'The whole design, from top to bottom.' ],
                    'changes'  => [
                        'type'        => 'array',
                        'description' => 'Steps in order. update: merges "settings" into the element (null removes one). replace: puts "element" in its place. insert: adds "element" inside "parent" (or the page) at "position" (0 is first; at the end when left out). move: moves "id" to "parent" and "position". delete.',
                        'items'       => [
                            'type'       => 'object',
                            'properties' => [
                                'action'   => [ 'type' => 'string', 'enum' => [ 'update', 'replace', 'insert', 'move', 'delete' ] ],
                                'id'       => [ 'type' => 'string', 'description' => 'Id of the element. Not for insert.' ],
                                'settings' => [ 'type' => 'object' ],
                                'element'  => $element,
                                'parent'   => [ 'type' => 'string' ],
                                'position' => [ 'type' => 'integer', 'minimum' => 0 ],
                            ],
                            'required'   => [ 'action' ],
                        ],
                    ],
                ],
                'run'         => [ self::class, 'save' ],
                'about'       => $about,
            ],
            'elementor-widgets'   => [
                'label'       => __( 'Elementor widgets', 'sitekeycard' ),
                'description' => 'Without "widget": all widgets and layout elements that this site has. With "widget": its settings, with type, default and options.',
                'input'       => [
                    'widget' => [ 'type' => 'string', 'description' => 'For example heading, button, container.' ],
                    'tab'    => [ 'type' => 'string', 'enum' => [ 'content', 'layout', 'style', 'advanced', 'all' ], 'description' => 'Default: everything except advanced.' ],
                ],
                'readonly'    => true,
                'run'         => [ self::class, 'widgets' ],
                'about'       => $about,
            ],
        ];
    }

    private static function off() {
        return class_exists( ElementorPlugin::class ) && ElementorPlugin::$instance ? null : new \WP_Error( 'sitekeycard_elementor', 'Elementor is not active on this site.' );
    }

    /** @return \Elementor\Core\Base\Document|\WP_Error */
    private static function document( $id ) {
        $elementor = ElementorPlugin::$instance;
        $id        = $id === 'kit' ? $elementor->kits_manager->get_active_id() : (int) $id;
        $document  = $id && get_post( $id ) ? $elementor->documents->get( $id, false ) : null;
        return $document ? $document : new \WP_Error( 'sitekeycard_elementor', "There is no page $id that Elementor can open." );
    }

    public static function get( array $input ) {
        $document = self::off() ?? self::document( $input['id'] );
        if ( is_wp_error( $document ) ) {
            return $document;
        }
        $elements = $document->get_elements_data();
        $elements = is_array( $elements ) ? $elements : [];
        if ( ! empty( $input['element'] ) ) {
            $found = self::find( $elements, $input['element'] );
            return $found ? [ 'element' => self::tidy( [ $found ] )[0] ] : new \WP_Error( 'sitekeycard_elementor', "There is no element {$input['element']} on this page." );
        }
        $post   = $document->get_post();
        $result = [
            'id'        => $post->ID,
            'title'     => $post->post_title,
            'status'    => $post->post_status,
            'type'      => $document->get_name(),
            'elementor' => (bool) $document->is_built_with_elementor(),
            'template'  => get_page_template_slug( $post->ID ) ?: 'default',
            'url'       => get_permalink( $post ),
            'settings'  => (object) self::page_settings( $post->ID ),
        ];
        if ( ! empty( $input['outline'] ) ) {
            $result['outline'] = self::outline( $elements );
            return $result;
        }
        $result['elements'] = self::tidy( $elements );
        $size               = strlen( (string) wp_json_encode( $result ) );
        if ( $size > 2 * Shell::LIMIT ) {
            $result['elements'] = null;
            $result['outline']  = self::outline( $elements );
            $result['note']     = "The whole page is too large to show ($size characters). Read parts with \"element\".";
        }
        return $result;
    }

    public static function save( array $input ) {
        $off = self::off();
        if ( $off ) {
            return $off;
        }
        if ( isset( $input['elements'], $input['changes'] ) ) {
            return new \WP_Error( 'sitekeycard_elementor', 'Give "elements" or "changes", not both.' );
        }
        if ( ! isset( $input['id'] ) && ! isset( $input['elements'] ) ) {
            return new \WP_Error( 'sitekeycard_elementor', 'Give "id" to change a page, or "elements" to make a new one.' );
        }

        // Check everything first, so that a mistake does not leave a half page.
        $document = isset( $input['id'] ) ? self::document( $input['id'] ) : null;
        if ( is_wp_error( $document ) ) {
            return $document;
        }
        $elements = $input['elements'] ?? null;
        if ( isset( $input['changes'] ) ) {
            $elements = $document->get_elements_data();
            $elements = is_array( $elements ) ? $elements : [];
            foreach ( $input['changes'] as $number => $change ) {
                $problem = self::change( $elements, $change );
                if ( $problem ) {
                    return new \WP_Error( 'sitekeycard_elementor', 'Nothing was saved. Change ' . ( $number + 1 ) . ": $problem" );
                }
            }
        }
        if ( $elements !== null ) {
            $used     = [];
            $problems = [];
            $elements = self::complete( $elements, $used, $problems );
            if ( $problems ) {
                return new \WP_Error( 'sitekeycard_elementor', 'Nothing was saved. ' . implode( ' ', array_slice( array_unique( $problems ), 0, 10 ) ) );
            }
        }

        $made = false;
        if ( ! $document ) {
            $type     = $input['type'] ?? 'wp-page';
            $data     = [ 'post_title' => $input['title'] ?? '', 'post_status' => 'draft' ];
            $document = ElementorPlugin::$instance->documents->create( $type, wp_slash( $data ) );
            if ( is_wp_error( $document ) ) {
                return $document;
            }
            $made = true;
        }
        $id   = $document->get_post()->ID;
        $save = [];
        if ( $elements !== null ) {
            $save['elements'] = $elements;
            $document->set_is_built_with_elementor( true );
        }
        if ( isset( $input['settings'] ) ) {
            $save['settings'] = self::merge( self::page_settings( $id ), $input['settings'] );
        }
        try {
            if ( $save && ! $document->save( $save ) ) {
                throw new \Exception( 'Elementor did not save the page.' );
            }
        } catch ( \Throwable $error ) {
            if ( $made ) {
                wp_delete_post( $id, true );
            }
            throw $error;
        }

        $post = array_filter( [ 'post_title' => $input['title'] ?? null, 'post_status' => $input['status'] ?? null ] );
        if ( isset( $input['template'] ) ) {
            update_post_meta( $id, '_wp_page_template', $input['template'] );
        }
        if ( $post ) {
            $done = wp_update_post( wp_slash( [ 'ID' => $id ] + $post ), true );
            if ( is_wp_error( $done ) ) {
                return $done;
            }
        }
        if ( isset( $input['id'] ) && $input['id'] === 'kit' ) {
            ElementorPlugin::$instance->files_manager->clear_cache(); // Every page uses the kit.
        }
        $document = ElementorPlugin::$instance->documents->get( $id, false );
        return [
            'id'      => $id,
            'status'  => get_post_status( $id ),
            'url'     => get_permalink( $id ),
            'preview' => $document->get_wp_preview_url(),
            'edit'    => $document->get_edit_url(),
            'outline' => self::outline( (array) $document->get_elements_data() ),
        ];
    }

    public static function widgets( array $input ) {
        $off = self::off();
        if ( $off ) {
            return $off;
        }
        $widgets  = ElementorPlugin::$instance->widgets_manager->get_widget_types();
        $elements = ElementorPlugin::$instance->elements_manager->get_element_types();
        if ( empty( $input['widget'] ) ) {
            $list = [];
            foreach ( $widgets as $name => $widget ) {
                if ( $widget->show_in_panel() ) {
                    $list[ $name ] = $widget->get_title();
                }
            }
            return [ 'elements' => array_values( array_diff( array_keys( $elements ), [ 'widget' ] ) ), 'widgets' => $list ];
        }

        $name = $input['widget'];
        $type = $widgets[ $name ] ?? $elements[ $name ] ?? null;
        if ( ! $type ) {
            return new \WP_Error( 'sitekeycard_elementor', "There is no widget $name. Call elementor-widgets without \"widget\" for the list." );
        }
        if ( method_exists( $type, 'get_props_schema' ) ) {
            return [
                'widget'   => $name,
                'note'     => 'This is a new "atomic" element. Each setting has the form {"$$type":"string","value":"Hello"}, with the key of its type. Styles are classes in "styles" of the element.',
                'settings' => json_decode( (string) wp_json_encode( $type::get_props_schema() ), true ),
            ];
        }
        $tab      = $input['tab'] ?? null;
        $settings = [];
        $section  = '';
        foreach ( $type->get_controls() as $id => $control ) {
            if ( $control['type'] === 'section' ) {
                $section = $control['label'] ?? $id;
            }
            $where = $control['tab'] ?? 'content';
            if ( $tab ? ( $tab !== 'all' && $where !== $tab ) : $where === 'advanced' ) {
                continue;
            }
            if ( in_array( $control['type'], [ 'section', 'tabs', 'tab', 'heading', 'divider', 'raw_html', 'notice', 'alert', 'button', 'deprecated_notice', 'hidden' ], true ) || preg_match( '/_(tablet|mobile|laptop|widescreen|tablet_extra|mobile_extra)$/', $id ) ) {
                continue;
            }
            $settings[ $id ] = self::control( $control ) + [ 'section' => wp_strip_all_tags( $section ), 'tab' => $where ];
        }
        return [ 'widget' => $name, 'elType' => isset( $widgets[ $name ] ) ? 'widget' : $name, 'note' => 'For tablet and phone add _tablet or _mobile to the names with "responsive".', 'settings' => $settings ];
    }

    private static function control( array $control ) {
        $info = [ 'type' => $control['type'] ];
        foreach ( [ 'label', 'default', 'options', 'size_units', 'condition', 'return_value' ] as $key ) {
            if ( isset( $control[ $key ] ) && $control[ $key ] !== '' && $control[ $key ] !== [] ) {
                $info[ $key ] = is_string( $control[ $key ] ) ? wp_strip_all_tags( $control[ $key ] ) : $control[ $key ];
            }
        }
        if ( isset( $info['options'] ) && is_array( $info['options'] ) ) {
            $info['options'] = array_slice( array_keys( $info['options'] ), 0, 40 );
        }
        if ( ! empty( $control['is_responsive'] ) || ! empty( $control['responsive'] ) ) {
            $info['responsive'] = true;
        }
        if ( ! empty( $control['fields'] ) && is_array( $control['fields'] ) ) {
            foreach ( $control['fields'] as $key => $field ) {
                $info['fields'][ $field['name'] ?? $key ] = self::control( $field );
            }
        }
        return $info;
    }

    private static function page_settings( $id ) {
        $settings = get_post_meta( $id, '_elementor_page_settings', true );
        return is_array( $settings ) ? $settings : [];
    }

    private static function merge( array $settings, $changes ) {
        foreach ( (array) $changes as $name => $value ) {
            if ( $value === null ) {
                unset( $settings[ $name ] );
            } else {
                $settings[ $name ] = $value;
            }
        }
        return $settings;
    }

    private static function find( array $elements, $id ) {
        foreach ( $elements as $element ) {
            $found = ( $element['id'] ?? '' ) === $id ? $element : self::find( $element['elements'] ?? [], $id );
            if ( $found ) {
                return $found;
            }
        }
        return null;
    }

    /** Runs $callback( &$list, $index ) for the element with this id. */
    private static function at( array &$elements, $id, callable $callback ) {
        foreach ( array_keys( $elements ) as $index ) {
            if ( ( $elements[ $index ]['id'] ?? '' ) === $id ) {
                $callback( $elements, $index );
                return true;
            }
            if ( ! empty( $elements[ $index ]['elements'] ) && self::at( $elements[ $index ]['elements'], $id, $callback ) ) {
                return true;
            }
        }
        return false;
    }

    /** @return string|null What is wrong. */
    private static function change( array &$elements, array $change ) {
        $action = $change['action'];
        $id     = $change['id'] ?? '';
        if ( $action !== 'insert' && ! self::find( $elements, $id ) ) {
            return "there is no element \"$id\".";
        }
        if ( in_array( $action, [ 'insert', 'replace' ], true ) && empty( $change['element'] ) ) {
            return "$action needs \"element\".";
        }
        if ( $action === 'update' ) {
            if ( ! isset( $change['settings'] ) ) {
                return 'update needs "settings".';
            }
            self::at( $elements, $id, static function ( &$list, $index ) use ( $change ) {
                $list[ $index ]['settings'] = self::merge( (array) ( $list[ $index ]['settings'] ?? [] ), $change['settings'] );
            } );
            return null;
        }
        if ( $action === 'replace' ) {
            self::at( $elements, $id, static function ( &$list, $index ) use ( $change, $id ) {
                $list[ $index ] = $change['element'] + [ 'id' => $id ];
            } );
            return null;
        }

        $element = $action === 'insert' ? $change['element'] : self::find( $elements, $id );
        $parent  = $change['parent'] ?? '';
        if ( $action === 'move' && $parent !== '' && ( $parent === $id || self::find( $element['elements'] ?? [], $parent ) ) ) {
            return 'an element cannot move into itself.';
        }
        if ( $action !== 'delete' && $parent !== '' && ! self::find( $elements, $parent ) ) {
            return "there is no parent \"$parent\".";
        }
        if ( $action !== 'insert' ) {
            self::at( $elements, $id, static function ( &$list, $index ) {
                array_splice( $list, $index, 1 );
            } );
        }
        if ( $action === 'delete' ) {
            return null;
        }
        if ( $parent === '' ) {
            array_splice( $elements, $change['position'] ?? count( $elements ), 0, [ $element ] );
        } else {
            self::at( $elements, $parent, static function ( &$list, $index ) use ( $change, $element ) {
                $inside = $list[ $index ]['elements'] ?? [];
                array_splice( $inside, $change['position'] ?? count( $inside ), 0, [ $element ] );
                $list[ $index ]['elements'] = $inside;
            } );
        }
        return null;
    }

    /** Adds what Elementor needs, and finds what it would leave out without a word. */
    private static function complete( array $elements, array &$used, array &$problems, $inner = false ) {
        $list = [];
        foreach ( array_values( $elements ) as $element ) {
            $element = (array) $element;
            $type    = $element['elType'] ?? ( isset( $element['widgetType'] ) ? 'widget' : '' );
            $widget  = $element['widgetType'] ?? '';
            if ( $type === 'widget' ? ! ElementorPlugin::$instance->widgets_manager->get_widget_types( $widget ) : ! ElementorPlugin::$instance->elements_manager->get_element_types( $type ) ) {
                $problems[] = $type === 'widget' ? "There is no widget \"$widget\"." : "There is no elType \"$type\".";
                continue;
            }
            $id = (string) ( $element['id'] ?? '' );
            while ( $id === '' || isset( $used[ $id ] ) ) {
                $id = substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
            }
            $used[ $id ] = true;
            $done        = [ 'id' => $id, 'elType' => $type, 'settings' => (array) ( $element['settings'] ?? [] ) ];
            if ( $type === 'widget' ) {
                $done['widgetType'] = $widget;
            }
            $done['elements'] = self::complete( (array) ( $element['elements'] ?? [] ), $used, $problems, true );
            $done['isInner']  = isset( $element['isInner'] ) ? (bool) $element['isInner'] : ( $inner && $type === 'container' );
            $list[]           = $done + $element; // Keeps what newer versions add, such as "styles".
        }
        return $list;
    }

    /** Without empty parts, which only cost the AI attention. */
    private static function tidy( array $elements ) {
        return array_map( static function ( $element ) {
            foreach ( [ 'settings', 'elements', 'isInner', 'styles', 'editor_settings', 'interactions', 'htmlCache' ] as $key ) {
                if ( empty( $element[ $key ] ) || $key === 'htmlCache' ) {
                    unset( $element[ $key ] );
                }
            }
            if ( isset( $element['elements'] ) ) {
                $element['elements'] = self::tidy( $element['elements'] );
            }
            return $element;
        }, $elements );
    }

    private static function outline( array $elements ) {
        return array_map( static function ( $element ) {
            $text = '';
            foreach ( [ 'title', 'editor', 'text', 'title_text', 'html', 'shortcode' ] as $key ) {
                if ( ! empty( $element['settings'][ $key ] ) && is_string( $element['settings'][ $key ] ) ) {
                    $text = mb_substr( trim( wp_strip_all_tags( $element['settings'][ $key ] ) ), 0, 60 );
                    break;
                }
            }
            return array_filter( [
                'id'       => $element['id'],
                'type'     => $element['widgetType'] ?? $element['elType'],
                'text'     => $text,
                'elements' => empty( $element['elements'] ) ? null : self::outline( $element['elements'] ),
            ] );
        }, array_values( $elements ) );
    }
}
