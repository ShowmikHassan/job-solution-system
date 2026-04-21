<?php
/**
 * Plugin Name: Job Solutions System
 * Plugin URI: https://showmikhassan.com
 * Description: Complete question management system with API microservice support for distributing questions to multiple websites.
 * Version: 1.2.0
 * Author: Showmik Hassan
 * Author URI: https://showmikhassan.com
 * License: GPL v2 or later
 * Text Domain: job-solutions-system
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

define('JSS_VERSION', '1.2.0');
define('JSS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JSS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JSS_PLUGIN_FILE', __FILE__);
define('JSS_BASENAME', plugin_basename(__FILE__));
define('JSS_PATH', JSS_PLUGIN_DIR);

/**
 * Initialize plugin
 */
function jss_init() {
    // Core includes
    require_once JSS_PLUGIN_DIR . 'includes/helpers.php';
    require_once JSS_PLUGIN_DIR . 'includes/cpt-taxonomy.php';
    require_once JSS_PLUGIN_DIR . 'includes/query.php';
    require_once JSS_PLUGIN_DIR . 'includes/toolbar.php';
    require_once JSS_PLUGIN_DIR . 'includes/render.php';
    require_once JSS_PLUGIN_DIR . 'includes/shortcodes.php';
    require_once JSS_PLUGIN_DIR . 'includes/template-loader.php';
    
    // Admin includes
    if (is_admin()) {
        require_once JSS_PLUGIN_DIR . 'includes/admin-menu.php';
        require_once JSS_PLUGIN_DIR . 'includes/admin-columns.php';
        require_once JSS_PLUGIN_DIR . 'includes/meta-boxes.php';
        require_once JSS_PLUGIN_DIR . 'includes/settings.php';
        require_once JSS_PLUGIN_DIR . 'includes/csv-importer.php';
        
        // API includes (Phase 2)
        if (file_exists(JSS_PLUGIN_DIR . 'includes/api/database.php')) {
            require_once JSS_PLUGIN_DIR . 'includes/api/database.php';
            require_once JSS_PLUGIN_DIR . 'includes/api/authentication.php';
            require_once JSS_PLUGIN_DIR . 'includes/api/rate-limiter.php';
            require_once JSS_PLUGIN_DIR . 'includes/api/client-manager.php';
            require_once JSS_PLUGIN_DIR . 'includes/api/endpoints.php';
            require_once JSS_PLUGIN_DIR . 'includes/api/settings-api.php';
            require_once JSS_PLUGIN_DIR . 'includes/api/analytics.php';
        }
    }
    
    // API endpoints (always load for REST API)
    if (file_exists(JSS_PLUGIN_DIR . 'includes/api/endpoints.php')) {
        require_once JSS_PLUGIN_DIR . 'includes/api/database.php';
        require_once JSS_PLUGIN_DIR . 'includes/api/authentication.php';
        require_once JSS_PLUGIN_DIR . 'includes/api/rate-limiter.php';
        require_once JSS_PLUGIN_DIR . 'includes/api/client-manager.php'; // Required for jss_get_client_allowed_exams()
        require_once JSS_PLUGIN_DIR . 'includes/api/endpoints.php';
    }
}
add_action('plugins_loaded', 'jss_init');

/**
 * Activation hook
 */
function jss_activate() {
    // Register CPT and taxonomies
    require_once JSS_PLUGIN_DIR . 'includes/helpers.php';
    require_once JSS_PLUGIN_DIR . 'includes/cpt-taxonomy.php';
    jss_register_post_type();
    jss_register_taxonomies();
    jss_add_filter_rewrite_rules();

    
    // Create API tables if api/database.php exists
    if (file_exists(JSS_PLUGIN_DIR . 'includes/api/database.php')) {
        require_once JSS_PLUGIN_DIR . 'includes/api/database.php';
        jss_create_api_tables();
    }
    
    // Flush rewrite rules
    flush_rewrite_rules();
    
    // Set default options
    if (get_option('jss_answer_mode') === false) {
        update_option('jss_answer_mode', 'highlight');
    }
    if (get_option('jss_items_per_page') === false) {
        update_option('jss_items_per_page', 200);
    }
}
register_activation_hook(__FILE__, 'jss_activate');

/**
 * Deactivation hook
 */
function jss_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'jss_deactivate');

/**
 * Enqueue admin assets
 */
function jss_admin_assets($hook) {
    $screen = get_current_screen();
    
    if (!$screen) return;
    
    $is_jss_screen = (
        $screen->post_type === jss_cpt_key() ||
        strpos($hook, 'jss-settings') !== false
    );
    
    if (!$is_jss_screen) return;
    
    wp_enqueue_style(
        'jss-admin',
        JSS_PLUGIN_URL . 'assets/css/admin.css',
        [],
        JSS_VERSION
    );
    
    wp_enqueue_script(
        'jss-admin',
        JSS_PLUGIN_URL . 'assets/js/admin.js',
        ['jquery'],
        JSS_VERSION,
        true
    );
    
    wp_localize_script('jss-admin', 'JSS_Admin', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('jss_ajax_nonce'),
        'i18n' => [
            'confirmDelete' => __('Are you sure you want to delete the selected items?', 'job-solutions-system'),
            'processing' => __('Processing...', 'job-solutions-system'),
            'success' => __('Success!', 'job-solutions-system'),
            'error' => __('Error occurred. Please try again.', 'job-solutions-system'),
            'selectFile' => __('Please select a file.', 'job-solutions-system'),
            'invalidFile' => __('Invalid file type. Please select a CSV file.', 'job-solutions-system'),
            'noData' => __('No valid data found.', 'job-solutions-system'),
            'importComplete' => __('Import complete!', 'job-solutions-system'),
            'deleteComplete' => __('Delete complete!', 'job-solutions-system'),
            'copied' => __('Copied!', 'job-solutions-system'),
            'testingConnection' => __('Testing connection...', 'job-solutions-system'),
            'connectionSuccess' => __('Connection successful!', 'job-solutions-system'),
            'connectionFailed' => __('Connection failed.', 'job-solutions-system'),
        ],
    ]);
    
    // Chart.js for analytics
    if (strpos($hook, 'jss-settings') !== false && isset($_GET['tab']) && $_GET['tab'] === 'analytics') {
        wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', [], '4.4.1', true);
    }
}
add_action('admin_enqueue_scripts', 'jss_admin_assets');

/**
 * Enqueue frontend assets
 */
function jss_frontend_assets() {
    if (!jss_should_load_assets()) return;
    
    // Get custom colors
    $colors = get_option('jss_style_colors', []);
    $defaults = jss_get_default_colors();
    $colors = wp_parse_args($colors, $defaults);
    
    wp_enqueue_style(
        'jss-frontend',
        JSS_PLUGIN_URL . 'assets/css/frontend.css',
        [],
        JSS_VERSION
    );
    
    // Add custom CSS variables
    $custom_css = ":root {\n";
    foreach ($colors as $key => $value) {
        $css_var = '--jss-' . str_replace('_', '-', $key);
        $custom_css .= "    {$css_var}: {$value};\n";
    }
    $custom_css .= "}";
    wp_add_inline_style('jss-frontend', $custom_css);
    
    wp_enqueue_script(
        'jss-frontend',
        JSS_PLUGIN_URL . 'assets/js/frontend.js',
        ['jquery'],
        JSS_VERSION,
        true
    );
    
    wp_localize_script('jss-frontend', 'jssFrontend', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('jss_frontend_nonce'),
        'answerMode' => get_option('jss_answer_mode', 'highlight'),
    ]);
}
add_action('wp_enqueue_scripts', 'jss_frontend_assets');

/**
 * Check if we should load frontend assets
 */
function jss_should_load_assets() {
    global $post;
    
    // Check if viewing job_solution post type
    if (is_singular(jss_cpt_key()) || is_post_type_archive(jss_cpt_key())) {
        return true;
    }
    
    // Check taxonomy archives
    if (is_tax('job_exam') || is_tax('job_subject')) {
        return true;
    }
    
    // Check for custom filter URLs (jss_filter_exam query var)
    if (get_query_var('jss_filter_exam')) {
        return true;
    }
    
    // Check for shortcodes in content
    if (is_a($post, 'WP_Post') && (
        has_shortcode($post->post_content, 'job_solution') ||
        has_shortcode($post->post_content, 'job_solution_single') ||
        has_shortcode($post->post_content, 'job_solution_exam') ||
        has_shortcode($post->post_content, 'job_solution_subject')
    )) {
        return true;
    }
    
    return false;
}


/**
 * Load text domain
 */
function jss_load_textdomain() {
    load_plugin_textdomain('job-solutions-system', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('init', 'jss_load_textdomain');
