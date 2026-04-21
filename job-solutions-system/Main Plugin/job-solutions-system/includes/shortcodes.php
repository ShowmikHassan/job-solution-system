<?php
/**
 * Shortcodes
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Main shortcode: [job_solution]
 * Displays questions with filter toolbar
 */
function jss_shortcode_job_solution($atts) {
    $atts = shortcode_atts([
        'exam' => '',
        'edition' => '',
        'subject' => '',
        'per_page' => '',
        'show_toolbar' => 'true',
    ], $atts, 'job_solution');
    
    // Get filters from URL or shortcode attributes
    $url_filters = jss_get_current_filters();
    
    $filters = [
        'exam' => !empty($atts['exam']) ? $atts['exam'] : $url_filters['exam'],
        'edition' => !empty($atts['edition']) ? $atts['edition'] : $url_filters['edition'],
        'subject' => !empty($atts['subject']) ? $atts['subject'] : $url_filters['subject'],
    ];
    
    // Build query
    $query_args = [
        'exam' => $filters['exam'],
        'edition' => $filters['edition'],
        'subject' => $filters['subject'],
    ];
    
    if (!empty($atts['per_page'])) {
        $query_args['posts_per_page'] = absint($atts['per_page']);
    }
    
    // Fix pagination
    if (get_query_var('paged')) {
        $query_args['paged'] = get_query_var('paged');
    } elseif (get_query_var('page')) {
        $query_args['paged'] = get_query_var('page');
    } else {
        $query_args['paged'] = 1;
    }
    
    $query = jss_build_questions_query($query_args);
    
    // Get total for showing counts
    $total_posts = jss_get_total_questions_count();
    $found_posts = $query->found_posts;
    
    ob_start();
    
    echo '<div class="jss-container">';
    
    // Toolbar - always show all dropdowns, just pre-select fixed values
    if ($atts['show_toolbar'] !== 'false') {
        $toolbar_args = [
            'show_exam' => true,     // Always show exam dropdown
            'show_edition' => true,  // Always show edition dropdown
            'show_subject' => true,  // Always show subject dropdown
            'fixed_exam' => $atts['exam'],
            'fixed_edition' => $atts['edition'],
            'fixed_subject' => $atts['subject'],
        ];
        
        echo jss_render_toolbar($toolbar_args, $found_posts, $query->post_count);
    }
    
    // Questions
    echo jss_render_questions($query);
    
    echo '</div>';
    
    wp_reset_postdata();
    
    return ob_get_clean();
}
add_shortcode('job_solution', 'jss_shortcode_job_solution');

/**
 * Single question shortcode: [job_solution_single id="123"]
 */
function jss_shortcode_job_solution_single($atts) {
    $atts = shortcode_atts([
        'id' => 0,
    ], $atts, 'job_solution_single');
    
    $post_id = absint($atts['id']);
    
    if (!$post_id) {
        return '<p class="jss-error">' . __('Please specify a question ID.', 'job-solutions-system') . '</p>';
    }
    
    $post = get_post($post_id);
    
    if (!$post || $post->post_type !== jss_cpt_key() || $post->post_status !== 'publish') {
        return '<p class="jss-error">' . __('Question not found.', 'job-solutions-system') . '</p>';
    }
    
    ob_start();
    echo '<div class="jss-container jss-single-container">';
    echo jss_render_question($post_id, 'single');
    echo '</div>';
    
    return ob_get_clean();
}
add_shortcode('job_solution_single', 'jss_shortcode_job_solution_single');

/**
 * Exam shortcode: [job_solution_exam slug="bcs-preliminary"]
 */
function jss_shortcode_job_solution_exam($atts) {
    $atts = shortcode_atts([
        'slug' => '',
        'per_page' => '',
        'show_toolbar' => 'true',
    ], $atts, 'job_solution_exam');
    
    if (empty($atts['slug'])) {
        return '<p class="jss-error">' . __('Please specify an exam slug.', 'job-solutions-system') . '</p>';
    }
    
    // Pass to main shortcode
    return jss_shortcode_job_solution([
        'exam' => $atts['slug'],
        'per_page' => $atts['per_page'],
        'show_toolbar' => $atts['show_toolbar'],
    ]);
}
add_shortcode('job_solution_exam', 'jss_shortcode_job_solution_exam');

/**
 * Subject shortcode: [job_solution_subject slug="bangla"]
 */
function jss_shortcode_job_solution_subject($atts) {
    $atts = shortcode_atts([
        'slug' => '',
        'per_page' => '',
        'show_toolbar' => 'true',
    ], $atts, 'job_solution_subject');
    
    if (empty($atts['slug'])) {
        return '<p class="jss-error">' . __('Please specify a subject slug.', 'job-solutions-system') . '</p>';
    }
    
    // Pass to main shortcode
    return jss_shortcode_job_solution([
        'subject' => $atts['slug'],
        'per_page' => $atts['per_page'],
        'show_toolbar' => $atts['show_toolbar'],
    ]);
}
add_shortcode('job_solution_subject', 'jss_shortcode_job_solution_subject');
