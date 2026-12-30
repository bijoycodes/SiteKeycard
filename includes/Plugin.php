<?php
namespace Bijoy\SiteKeycard;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

// Include the traits
use Bijoy\SiteKeycard\Traits\{Singleton, Log};

class Plugin {
    use Singleton, Log;

    const DAILY = 'sitekeycard_daily';

    public function __construct() {
        // Initialize the plugin
        $this->init();
    }

    private function init() {
        $this->include_files();
        $this->init_hooks();
        $this->init_classes();
    }

    private function include_files() {
        // Include necessary files here
    }

    private function init_hooks() {
        // Once a day: remove old backups and old actions
        add_action( self::DAILY, [ Files\Backup::class, 'prune' ] );
        add_action( self::DAILY, [ Activity\Log::class, 'prune' ] );
        add_action( 'init', [ $this, 'schedule' ] );
    }

    public function schedule() {
        if ( ! wp_next_scheduled( self::DAILY ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY );
        }
    }

    private function init_classes() {
        // Create instances of necessary classes here
        Mcp\Server::instance();
        Auth\SignIn::instance();
        Rest\Screen::instance();
        if ( is_admin() ) {
            Admin\Page::instance();
        }
    }
}
