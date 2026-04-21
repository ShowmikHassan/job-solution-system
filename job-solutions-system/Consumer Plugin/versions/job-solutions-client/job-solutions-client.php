<?php
/**
 * Plugin Name: Job Solutions Client
 * Plugin URI: https://showmikhassan.com
 * Description: Connect to Job Solutions System API to display questions from a parent site. No local database storage - real-time API fetching.
 * Version: 1.2.0
 * Author: Showmik Hassan
 * Author URI: https://showmikhassan.com
 * License: GPL v2 or later
 * Text Domain: job-solutions-client
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

define('JSSC_VERSION', '1.2.0');
define('JSSC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JSSC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JSSC_PLUGIN_FILE', __FILE__);

/**
 * Initialize plugin
 */
function jssc_init() {
    require_once JSSC_PLUGIN_DIR . 'includes/helpers.php';
    require_once JSSC_PLUGIN_DIR . 'includes/api-client.php';
    require_once JSSC_PLUGIN_DIR . 'includes/render.php';
    require_once JSSC_PLUGIN_DIR . 'includes/shortcodes.php';
    require_once JSSC_PLUGIN_DIR . 'includes/template-loader.php';
    
    if (is_admin()) {
        require_once JSSC_PLUGIN_DIR . 'includes/settings.php';
    }
}
add_action('plugins_loaded', 'jssc_init');

/**
 * Activation hook
 */
function jssc_activate() {
    // Set default options
    if (get_option('jssc_enabled') === false) {
        update_option('jssc_enabled', false);
    }
    if (get_option('jssc_cache_duration') === false) {
        update_option('jssc_cache_duration', 900);
    }
    if (get_option('jssc_answer_mode') === false) {
        update_option('jssc_answer_mode', 'highlight');
    }
    if (get_option('jssc_items_per_page') === false) {
        update_option('jssc_items_per_page', 200);
    }
    
    // Register rewrite rules and flush
    if (function_exists('jssc_register_rewrite_rules')) {
        jssc_register_rewrite_rules();
    }
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'jssc_activate');

/**
 * Admin menu
 */
function jssc_admin_menu() {
    $hook = add_menu_page(
        __('Job Solutions Client', 'job-solutions-client'),
        __('Job Solutions', 'job-solutions-client'),
        'manage_options',
        'jssc-settings',
        'jssc_render_settings_page',
        'dashicons-welcome-learn-more',
        30
    );

    add_action("load-$hook", function() {
        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
    });
}
add_action('admin_menu', 'jssc_admin_menu');

/**
 * Admin assets
 */
function jssc_admin_assets($hook) {
    if (strpos($hook, 'jssc-settings') === false) return;
    
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    
    wp_enqueue_style(
        'jssc-admin',
        JSSC_PLUGIN_URL . 'assets/css/admin.css',
        [],
        JSSC_VERSION
    );
    
    wp_enqueue_script(
        'jssc-admin',
        JSSC_PLUGIN_URL . 'assets/js/admin.js',
        ['jquery', 'wp-color-picker'],
        JSSC_VERSION,
        true
    );
    
    wp_localize_script('jssc-admin', 'jsscAdmin', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('jssc_admin_nonce'),
        'i18n' => [
            'testing' => __('Testing connection...', 'job-solutions-client'),
            'success' => __('Connection successful!', 'job-solutions-client'),
            'failed' => __('Connection failed.', 'job-solutions-client'),
            'clearing' => __('Clearing cache...', 'job-solutions-client'),
            'cleared' => __('Cache cleared!', 'job-solutions-client'),
        ],
    ]);
}
add_action('admin_enqueue_scripts', 'jssc_admin_assets');

/**
 * Frontend assets
 */
function jssc_frontend_assets() {
    if (!jssc_should_load_assets()) return;
    
    // Get custom colors
    $colors = get_option('jssc_style_colors', []);
    $defaults = jssc_get_default_colors();
    $colors = wp_parse_args($colors, $defaults);
    
    wp_enqueue_style(
        'jssc-frontend',
        JSSC_PLUGIN_URL . 'assets/css/frontend.css',
        [],
        JSSC_VERSION
    );
    
    // Add custom CSS variables
    $custom_css = ":root {\n";
    foreach ($colors as $key => $value) {
        $css_var = '--jss-' . str_replace('_', '-', $key);
        $custom_css .= "    {$css_var}: {$value};\n";
    }
    $custom_css .= "}";
    wp_add_inline_style('jssc-frontend', $custom_css);
    
    wp_enqueue_script(
        'jssc-frontend',
        JSSC_PLUGIN_URL . 'assets/js/frontend.js',
        ['jquery'],
        JSSC_VERSION,
        true
    );
    
    wp_localize_script('jssc-frontend', 'jsscFrontend', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('jssc_frontend_nonce'),
        'answerMode' => get_option('jssc_answer_mode', 'highlight'),
    ]);
}
add_action('wp_enqueue_scripts', 'jssc_frontend_assets');

/**
 * Check if we should load frontend assets
 */
function jssc_should_load_assets() {
    global $post;
    
    // Check if we are on a custom job solution page
    if (get_query_var('jssc_page') === 'archive') {
        return true;
    }

    if (!is_a($post, 'WP_Post')) return false;
    
    // Check for shortcodes in content
    return (
        has_shortcode($post->post_content, 'job_solution') ||
        has_shortcode($post->post_content, 'job_solution_single') ||
        has_shortcode($post->post_content, 'job_solution_exam') ||
        has_shortcode($post->post_content, 'job_solution_subject')
    );
}

/**
 * Load text domain
 */
function jssc_load_textdomain() {
    load_plugin_textdomain('job-solutions-client', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('init', 'jssc_load_textdomain');

/**
 * Clear cached pages and flush rules on save
 */
function jssc_on_save_post($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    
    // Clear the cache so it rebuilds on next init
    delete_transient('jssc_archive_pages');
    
    // Flush rules if it's a page
    if (get_post_type($post_id) === 'page') {
        flush_rewrite_rules(); // Note: This is expensive but necessary for immediate URL updates
    }
}
add_action('save_post', 'jssc_on_save_post');
add_action('delete_post', 'jssc_on_save_post');
