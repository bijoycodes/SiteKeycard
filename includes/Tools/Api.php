<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Support\Shell;

/** The REST API of WordPress and all plugins, called inside the site. */
class Api {
    public static function tools() {
        return [
            'wordpress-api' => [
                'label'       => __( 'WordPress API', 'sitekeycard' ),
                'description' => 'Calls any REST route of this site as administrator: posts, pages, media, comments, users, menus, settings, plugins, and all of WooCommerce (/wc/v3/...). Examples: GET /wp/v2/pages, POST /wp/v2/pages with params {"title":"About","content":"...","status":"publish"}, POST /wp/v2/pages/12 to change, DELETE /wp/v2/pages/12 with {"force":true} to delete for good, POST /wc/v3/products. Add {"context":"edit"} to read the raw content. Use api-routes to find routes and their params.',
                'input'       => [
                    'method' => [ 'type' => 'string', 'enum' => [ 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' ], 'default' => 'GET' ],
                    'route'  => [ 'type' => 'string', 'description' => 'Starts with /, for example /wp/v2/pages/12. A query string is allowed.' ],
                    'params' => [ 'type' => 'object', 'description' => 'Query or body of the request. "_fields" keeps the answer short, for example "id,title".' ],
                ],
                'required'    => [ 'route' ],
                'run'         => [ self::class, 'call' ],
                'about'       => static function ( $input ) {
                    return ( $input['method'] ?? 'GET' ) . ' ' . $input['route'];
                },
            ],
            'api-routes'    => [
                'label'       => __( 'API routes', 'sitekeycard' ),
                'description' => 'Finds REST routes. With "search": the routes that contain that text. With "route": the methods and params of that one route.',
                'input'       => [
                    'search' => [ 'type' => 'string', 'description' => 'For example "coupons" or "wp/v2/menu".' ],
                    'route'  => [ 'type' => 'string', 'description' => 'For example /wc/v3/products or /wc/v3/products/12.' ],
                ],
                'readonly'    => true,
                'run'         => [ self::class, 'routes' ],
                'about'       => static function ( $input ) {
                    return $input['route'] ?? $input['search'] ?? '';
                },
            ],
        ];
    }

    public static function call( array $input ) {
        $method = $input['method'] ?? 'GET';
        $params = (array) ( $input['params'] ?? [] );
        $parts  = explode( '?', $input['route'], 2 );
        $route  = '/' . trim( preg_replace( '~^(https?://[^/]+)?/?(wp-json/)?~', '', $parts[0] ), '/' );
        if ( ! empty( $parts[1] ) ) {
            wp_parse_str( $parts[1], $query );
            $params += $query;
        }

        $request = new \WP_REST_Request( $method, $route );
        if ( $method === 'GET' || $method === 'DELETE' ) {
            $request->set_query_params( $params );
        } else {
            $request->set_header( 'Content-Type', 'application/json' );
            $request->set_body( wp_json_encode( (object) $params ) );
        }
        $server   = rest_get_server();
        $response = rest_do_request( $request );
        if ( isset( $params['_fields'] ) ) {
            $request->set_param( '_fields', $params['_fields'] );
            $response = rest_filter_response_fields( $response, $server, $request );
        }
        $data = json_decode( (string) wp_json_encode( $response->get_data() ), true );
        if ( $response->is_error() ) {
            $details = isset( $data['data'] ) ? ' ' . wp_json_encode( $data['data'] ) : '';
            return new \WP_Error( 'sitekeycard_api', "$method $route: " . ( $data['message'] ?? 'error' ) . ' (' . ( $data['code'] ?? $response->get_status() ) . ')' . $details );
        }

        $result = [ 'status' => $response->get_status(), 'data' => self::without_links( $data ) ];
        foreach ( [ 'X-WP-Total' => 'total', 'X-WP-TotalPages' => 'pages' ] as $header => $name ) {
            if ( isset( $response->get_headers()[ $header ] ) ) {
                $result[ $name ] = (int) $response->get_headers()[ $header ];
            }
        }
        $size = strlen( (string) wp_json_encode( $result ) );
        if ( $size > 2 * Shell::LIMIT ) {
            $result['data'] = is_array( $data ) && isset( $data['id'] ) ? [ 'id' => $data['id'] ] : null;
            $result['note'] = "The request was done, but the answer is too large to show ($size characters). Read it in parts, with _fields or a smaller per_page.";
        }
        return $result;
    }

    private static function without_links( $data ) {
        if ( is_array( $data ) ) {
            unset( $data['_links'] );
            foreach ( $data as $key => $item ) {
                if ( is_int( $key ) && is_array( $item ) ) {
                    unset( $data[ $key ]['_links'] );
                }
            }
        }
        return $data;
    }

    public static function routes( array $input ) {
        $routes = rest_get_server()->get_routes();
        if ( ! empty( $input['route'] ) ) {
            $wanted = '/' . trim( $input['route'], '/' );
            foreach ( $routes as $pattern => $handlers ) {
                if ( $pattern !== $wanted && ! preg_match( '@^' . $pattern . '$@i', $wanted ) ) {
                    continue;
                }
                $methods = [];
                foreach ( $handlers as $handler ) {
                    $args = [];
                    foreach ( $handler['args'] ?? [] as $name => $arg ) {
                        $args[ $name ] = array_intersect_key( (array) $arg, array_flip( [ 'type', 'description', 'required', 'enum', 'default', 'items', 'properties' ] ) );
                        if ( empty( $args[ $name ]['required'] ) ) {
                            unset( $args[ $name ]['required'] );
                        }
                    }
                    $methods[] = [ 'methods' => implode( ', ', array_keys( $handler['methods'] ) ), 'params' => $args ];
                }
                $json = (string) wp_json_encode( $methods );
                return [ 'route' => $pattern, 'handlers' => strlen( $json ) > 2 * Shell::LIMIT ? Shell::cut( $json ) : json_decode( $json, true ) ];
            }
            return new \WP_Error( 'sitekeycard_no_route', "There is no route $wanted. Search with a part of the name." );
        }

        $search = strtolower( trim( $input['search'] ?? '' ) );
        if ( $search === '' ) {
            return [ 'namespaces' => rest_get_server()->get_namespaces(), 'note' => 'Search with a part of a route to see the routes.' ];
        }
        $found = [];
        foreach ( $routes as $pattern => $handlers ) {
            if ( stripos( $pattern, $search ) !== false ) {
                $methods = [];
                foreach ( $handlers as $handler ) {
                    $methods += $handler['methods'] ?? [];
                }
                $found[] = implode( ', ', array_keys( $methods ) ) . ' ' . preg_replace( '/\(\?P<(\w+)>[^)]*\)+/', '{$1}', $pattern );
            }
        }
        return [ 'routes' => array_slice( $found, 0, 200 ), 'found' => count( $found ) ];
    }
}
