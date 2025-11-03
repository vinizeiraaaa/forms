<?php
/**
 * Plugin Name: My Rocket Forms
 * Plugin URI: https://myrocketforms.com
 * Description: Advanced form builder with drag-and-drop interface, conditional logic, and powerful integrations
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yoursite.com
 * License: GPL v2 or later
 * Text Domain: my-rocket-forms
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

defined('ABSPATH') || exit;

// Define constants
define('MRF_VERSION', '1.0.0');
define('MRF_PLUGIN_FILE', __FILE__);
define('MRF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MRF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MRF_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Autoload via Composer
if (file_exists(MRF_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once MRF_PLUGIN_DIR . 'vendor/autoload.php';
}

/**
 * Main plugin class
 */
final class MyRocketForms {
    
    private static $instance = null;
    
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
    }
    
    private function init_hooks() {
        register_activation_hook(MRF_PLUGIN_FILE, [$this, 'activate']);
        register_deactivation_hook(MRF_PLUGIN_FILE, [$this, 'deactivate']);
        
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('init', [$this, 'init']);
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('rest_api_init', [$this, 'init_rest_api']);
    }
    
    public function activate() {
        // Run migrations
        require_once MRF_PLUGIN_DIR . 'migrations/001_initial_schema.php';
        MRF_Migration_001::run();
        
        // Set default options
        add_option('mrf_version', MRF_VERSION);
        add_option('mrf_db_version', '1');
        
        // Create uploads directory
        $upload_dir = wp_upload_dir();
        $mrf_upload_dir = $upload_dir['basedir'] . '/mrf-uploads';
        if (!file_exists($mrf_upload_dir)) {
            wp_mkdir_p($mrf_upload_dir);
            file_put_contents($mrf_upload_dir . '/.htaccess', 'deny from all');
        }
        
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    public function load_textdomain() {
        load_plugin_textdomain('my-rocket-forms', false, dirname(MRF_PLUGIN_BASENAME) . '/languages');
    }
    
    public function init() {
        // Register shortcodes
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-render.php';
        MRF_Render::register_shortcode();
        
        // Register Gutenberg block
        if (function_exists('register_block_type')) {
            register_block_type(MRF_PLUGIN_DIR . 'build/block.json');
        }
    }
    
    public function add_admin_menu() {
        add_menu_page(
            __('My Rocket Forms', 'my-rocket-forms'),
            __('Rocket Forms', 'my-rocket-forms'),
            'manage_options',
            'my-rocket-forms',
            [$this, 'render_admin_page'],
            'dashicons-feedback',
            30
        );
        
        add_submenu_page(
            'my-rocket-forms',
            __('All Forms', 'my-rocket-forms'),
            __('All Forms', 'my-rocket-forms'),
            'manage_options',
            'my-rocket-forms',
            [$this, 'render_admin_page']
        );
        
        add_submenu_page(
            'my-rocket-forms',
            __('Add New', 'my-rocket-forms'),
            __('Add New', 'my-rocket-forms'),
            'manage_options',
            'my-rocket-forms-new',
            [$this, 'render_admin_page']
        );
        
        add_submenu_page(
            'my-rocket-forms',
            __('Entries', 'my-rocket-forms'),
            __('Entries', 'my-rocket-forms'),
            'manage_options',
            'my-rocket-forms-entries',
            [$this, 'render_admin_page']
        );
        
        add_submenu_page(
            'my-rocket-forms',
            __('Settings', 'my-rocket-forms'),
            __('Settings', 'my-rocket-forms'),
            'manage_options',
            'my-rocket-forms-settings',
            [$this, 'render_admin_page']
        );
    }
    
    public function render_admin_page() {
        echo '<div id="mrf-admin-root"></div>';
    }
    
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'my-rocket-forms') === false) {
            return;
        }
        
        $asset_file = MRF_PLUGIN_DIR . 'build/assets/index.js';
        if (!file_exists($asset_file)) {
            return;
        }
        
        wp_enqueue_style(
            'mrf-admin',
            MRF_PLUGIN_URL . 'build/assets/index.css',
            [],
            MRF_VERSION
        );
        
        wp_enqueue_script(
            'mrf-admin',
            MRF_PLUGIN_URL . 'build/assets/index.js',
            ['wp-element'],
            MRF_VERSION,
            true
        );
        
        wp_localize_script('mrf-admin', 'mrfAdmin', [
            'apiUrl' => rest_url('mrf/v1'),
            'nonce' => wp_create_nonce('wp_rest'),
            'adminUrl' => admin_url('admin.php?page=my-rocket-forms'),
            'pluginUrl' => MRF_PLUGIN_URL,
            'version' => MRF_VERSION,
        ]);
    }
    
    public function enqueue_frontend_assets() {
        wp_register_style(
            'mrf-frontend',
            MRF_PLUGIN_URL . 'build/assets/frontend.css',
            [],
            MRF_VERSION
        );
        
        wp_register_script(
            'mrf-frontend',
            MRF_PLUGIN_URL . 'build/assets/frontend.js',
            ['wp-element'],
            MRF_VERSION,
            true
        );
        
        wp_localize_script('mrf-frontend', 'mrfFrontend', [
            'apiUrl' => rest_url('mrf/v1'),
        ]);
    }
    
    public function init_rest_api() {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-rest.php';
        $rest = new MRF_REST();
        $rest->register_routes();
    }
}

// Initialize plugin
function mrf() {
    return MyRocketForms::instance();
}

mrf();