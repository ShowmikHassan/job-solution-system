<?php
/**
 * Shortcodes
 * @package JobSolutionsClient
 * @version 1.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Main shortcode: [job_solution]
 */
function jssc_shortcode_job_solution($atts) {
    $atts = shortcode_atts([
        'exam' => '',
        'edition' => '',
        'subject' => '',
        'per_page' => '',
        'show_toolbar' => 'true',
    ], $atts, 'job_solution');
    
    // Check if client is ready
    if (!jssc_is_ready()) {
        return '<div class="jss-error">' . jssc_get_not_configured_message() . '</div>';
    }
    
    $client = jssc_get_api_client();
    
    // Get filters from URL or shortcode attributes
    $url_filters = jssc_get_current_filters();
    
    $filters = [
        'exam' => !empty($atts['exam']) ? $atts['exam'] : $url_filters['exam'],
        'edition' => !empty($atts['edition']) ? $atts['edition'] : $url_filters['edition'],
        'subject' => !empty($atts['subject']) ? $atts['subject'] : $url_filters['subject'],
    ];
    
    // Build query args
    $query_args = array_filter([
        'exam' => $filters['exam'],
        'edition' => $filters['edition'],
        'subject' => $filters['subject'],
        'page' => max(1, get_query_var('paged', 1)),
        'per_page' => !empty($atts['per_page']) ? absint($atts['per_page']) : get_option('jssc_items_per_page', 200),
    ]);
    
    // Fetch questions
    $result = $client->get_questions($query_args);
    
    if (is_wp_error($result)) {
        return '<div class="jss-error">' . esc_html($result->get_error_message()) . '</div>';
    }
    
    $questions = isset($result['data']['questions']) ? $result['data']['questions'] : [];
    $pagination = isset($result['data']['pagination']) ? $result['data']['pagination'] : [];
    
    // Get exams and subjects for toolbar
    $exams_result = $client->get_exams();
    $subjects_result = $client->get_subjects();
    
    $exams = isset($exams_result['data']) ? $exams_result['data'] : [];
    $subjects = isset($subjects_result['data']) ? $subjects_result['data'] : [];
    
    // Get stats for counts - showing count is the number on this page
    $total_posts = isset($pagination['total']) ? $pagination['total'] : 0;
    $showing_count = count($questions);
    
    ob_start();
    
    echo '<div class="jss-container">';
    
    // Toolbar - always show all filter dropdowns for flexibility
    if ($atts['show_toolbar'] !== 'false') {
        $toolbar_args = [
            'show_exam' => true,
            'show_edition' => true,
            'show_subject' => true,
            'fixed_exam' => $filters['exam'],
            'fixed_edition' => $filters['edition'],
            'fixed_subject' => $filters['subject'],
            'exams' => $exams,
            'subjects' => $subjects,
        ];
        
        echo jssc_render_toolbar($toolbar_args, $showing_count, $total_posts);
    }
    
    // Questions
    echo jssc_render_questions($questions, $pagination);
    
    echo '</div>';
    
    return ob_get_clean();
}
add_shortcode('job_solution', 'jssc_shortcode_job_solution');

/**
 * Single question shortcode: [job_solution_single id="123"]
 */
function jssc_shortcode_job_solution_single($atts) {
    $atts = shortcode_atts([
        'id' => 0,
    ], $atts, 'job_solution_single');
    
    $question_id = absint($atts['id']);
    
    if (!$question_id) {
        return '<p class="jss-error">' . __('Please specify a question ID.', 'job-solutions-client') . '</p>';
    }
    
    if (!jssc_is_ready()) {
        return '<div class="jss-error">' . jssc_get_not_configured_message() . '</div>';
    }
    
    $client = jssc_get_api_client();
    $result = $client->get_question($question_id);
    
    if (is_wp_error($result)) {
        return '<div class="jss-error">' . esc_html($result->get_error_message()) . '</div>';
    }
    
    if (!isset($result['data'])) {
        return '<p class="jss-error">' . __('Question not found.', 'job-solutions-client') . '</p>';
    }
    
    ob_start();
    echo '<div class="jss-container jss-single-container">';
    echo jssc_render_question($result['data'], 'single');
    echo '</div>';
    
    return ob_get_clean();
}
add_shortcode('job_solution_single', 'jssc_shortcode_job_solution_single');

/**
 * Exam shortcode: [job_solution_exam slug="bcs-preliminary"]
 */
function jssc_shortcode_job_solution_exam($atts) {
    $atts = shortcode_atts([
        'slug' => '',
        'per_page' => '',
        'show_toolbar' => 'true',
    ], $atts, 'job_solution_exam');
    
    if (empty($atts['slug'])) {
        return '<p class="jss-error">' . __('Please specify an exam slug.', 'job-solutions-client') . '</p>';
    }
    
    return jssc_shortcode_job_solution([
        'exam' => $atts['slug'],
        'per_page' => $atts['per_page'],
        'show_toolbar' => $atts['show_toolbar'],
    ]);
}
add_shortcode('job_solution_exam', 'jssc_shortcode_job_solution_exam');

/**
 * Subject shortcode: [job_solution_subject slug="bangla"]
 */
function jssc_shortcode_job_solution_subject($atts) {
    $atts = shortcode_atts([
        'slug' => '',
        'per_page' => '',
        'show_toolbar' => 'true',
    ], $atts, 'job_solution_subject');
    
    if (empty($atts['slug'])) {
        return '<p class="jss-error">' . __('Please specify a subject slug.', 'job-solutions-client') . '</p>';
    }
    
    return jssc_shortcode_job_solution([
        'subject' => $atts['slug'],
        'per_page' => $atts['per_page'],
        'show_toolbar' => $atts['show_toolbar'],
    ]);
}
add_shortcode('job_solution_subject', 'jssc_shortcode_job_solution_subject');
