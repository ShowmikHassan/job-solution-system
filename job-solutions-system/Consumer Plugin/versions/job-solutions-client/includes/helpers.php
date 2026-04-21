<?php
/**
 * Helper Functions
 * @package JobSolutionsClient
 * @version 1.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Get option labels (ক, খ, গ, ঘ, ঙ)
 */
function jssc_get_option_labels() {
    return ['ক', 'খ', 'গ', 'ঘ', 'ঙ'];
}

/**
 * Get allowed HTML for question content
 */
function jssc_allowed_html() {
    return [
        'strong' => [],
        'em' => [],
        'b' => [],
        'i' => [],
        'u' => [],
        'sub' => [],
        'sup' => [],
        'br' => [],
        'span' => ['class' => [], 'style' => []],
        'img' => [
            'src' => [],
            'alt' => [],
            'width' => [],
            'height' => [],
            'class' => [],
            'style' => [],
        ],
    ];
}

/**
 * Get default style colors
 */
function jssc_get_default_colors() {
    return [
        'primary' => '#6016ff',
        'primary_dark' => '#3b1078',
        'success' => '#10b981',
        'success_bg' => '#ecfdf5',
        'orange' => '#f97316',
        'orange_dark' => '#ea580c',
        'text' => '#1f2937',
        'text_light' => '#6b7280',
        'border' => '#e5e7eb',
        'bg' => '#f9fafb',
        'white' => '#ffffff',
        'warning' => '#f59e0b',
        'warning_bg' => '#fffbeb',
    ];
}

/**
 * Get current filter values from URL (supports both query params and rewrite rules)
 */
function jssc_get_current_filters() {
    // Check $_GET first (query parameters like ?exam=X)
    $exam = isset($_GET['exam']) ? sanitize_text_field($_GET['exam']) : '';
    $edition = isset($_GET['edition']) ? sanitize_text_field($_GET['edition']) : '';
    $subject = isset($_GET['subject']) ? sanitize_text_field($_GET['subject']) : '';
    
    // If not in $_GET, check query vars (from URL rewrite rules like /job-solution/exam/edition/)
    if (empty($exam)) {
        $exam = get_query_var('jssc_exam', '');
    }
    if (empty($edition)) {
        $edition = get_query_var('jssc_edition', '');
    }
    
    return [
        'exam' => $exam,
        'edition' => $edition,
        'subject' => $subject,
    ];
}

/**
 * Build exam hierarchy from API data
 */
function jssc_build_exam_hierarchy($exams) {
    $hierarchy = [];
    
    foreach ($exams as $exam) {
        $hierarchy[$exam['slug']] = [];
        
        if (!empty($exam['editions'])) {
            foreach ($exam['editions'] as $edition) {
                $hierarchy[$exam['slug']][] = [
                    'slug' => $edition['slug'],
                    'name' => $edition['name'],
                ];
            }
        }
    }
    
    return $hierarchy;
}

/**
 * Check if API client is ready
 */
function jssc_is_ready() {
    $client = jssc_get_api_client();
    return $client->is_enabled();
}

/**
 * Get error message for display
 */
function jssc_get_not_configured_message() {
    if (!get_option('jssc_enabled', false)) {
        return __('Job Solutions Client is not enabled. Please configure it in the admin settings.', 'job-solutions-client');
    }
    
    if (empty(get_option('jssc_api_url', ''))) {
        return __('API URL is not configured. Please set it in the admin settings.', 'job-solutions-client');
    }

    if (empty(get_option('jssc_api_key', ''))) {
        return __('API Key is not configured. Please set it in the admin settings.', 'job-solutions-client');
    }
    
    return __('Job Solutions Client is not properly configured.', 'job-solutions-client');
}

/**
 * AJAX handler to flush permalinks
 */
function jssc_ajax_flush_permalinks() {
    check_ajax_referer('jssc_admin_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-client')]);
    }
    
    // Register rules just in case
    if (function_exists('jssc_register_rewrite_rules')) {
        jssc_register_rewrite_rules();
    }
    
    flush_rewrite_rules();
    
    wp_send_json_success(['message' => __('Permalinks flushed successfully', 'job-solutions-client')]);
}
add_action('wp_ajax_jssc_flush_permalinks', 'jssc_ajax_flush_permalinks');
