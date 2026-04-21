<?php
/**
 * Custom Post Type and Taxonomies
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Register Custom Post Type
 */
function jss_register_post_type() {
    $labels = [
        'name' => __('Questions', 'job-solutions-system'),
        'singular_name' => __('Question', 'job-solutions-system'),
        'menu_name' => __('Job Solutions', 'job-solutions-system'),
        'add_new' => __('Add New', 'job-solutions-system'),
        'add_new_item' => __('Add New Question', 'job-solutions-system'),
        'edit_item' => __('Edit Question', 'job-solutions-system'),
        'new_item' => __('New Question', 'job-solutions-system'),
        'view_item' => __('View Question', 'job-solutions-system'),
        'view_items' => __('View Questions', 'job-solutions-system'),
        'search_items' => __('Search Questions', 'job-solutions-system'),
        'not_found' => __('No questions found', 'job-solutions-system'),
        'not_found_in_trash' => __('No questions found in trash', 'job-solutions-system'),
        'all_items' => __('All Questions', 'job-solutions-system'),
        'archives' => __('Question Archives', 'job-solutions-system'),
    ];
    
    $args = [
        'labels' => $labels,
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'query_var' => true,
        'rewrite' => [
            'slug' => 'job-solutions',
            'with_front' => false,
        ],
        'capability_type' => 'post',
        'has_archive' => true,
        'hierarchical' => false,
        'menu_position' => 5,
        'menu_icon' => 'dashicons-welcome-learn-more',
        'supports' => ['title', 'author'],
        'show_in_rest' => true,
    ];
    
    register_post_type(jss_cpt_key(), $args);
}
add_action('init', 'jss_register_post_type');

/**
 * Register Taxonomies
 */
function jss_register_taxonomies() {
    // Exam Taxonomy (hierarchical - parent exam > edition)
    $exam_labels = [
        'name' => __('Exams', 'job-solutions-system'),
        'singular_name' => __('Exam', 'job-solutions-system'),
        'search_items' => __('Search Exams', 'job-solutions-system'),
        'all_items' => __('All Exams', 'job-solutions-system'),
        'parent_item' => __('Parent Exam', 'job-solutions-system'),
        'parent_item_colon' => __('Parent Exam:', 'job-solutions-system'),
        'edit_item' => __('Edit Exam', 'job-solutions-system'),
        'update_item' => __('Update Exam', 'job-solutions-system'),
        'add_new_item' => __('Add New Exam', 'job-solutions-system'),
        'new_item_name' => __('New Exam Name', 'job-solutions-system'),
        'menu_name' => __('Exams', 'job-solutions-system'),
    ];
    
    $exam_args = [
        'labels' => $exam_labels,
        'hierarchical' => true,
        'public' => true,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => [
            'slug' => 'exam',
            'hierarchical' => true,
            'with_front' => false,
        ],
        'show_in_rest' => true,
    ];
    
    register_taxonomy('job_exam', [jss_cpt_key()], $exam_args);
    
    // Subject Taxonomy (non-hierarchical)
    $subject_labels = [
        'name' => __('Subjects', 'job-solutions-system'),
        'singular_name' => __('Subject', 'job-solutions-system'),
        'search_items' => __('Search Subjects', 'job-solutions-system'),
        'all_items' => __('All Subjects', 'job-solutions-system'),
        'edit_item' => __('Edit Subject', 'job-solutions-system'),
        'update_item' => __('Update Subject', 'job-solutions-system'),
        'add_new_item' => __('Add New Subject', 'job-solutions-system'),
        'new_item_name' => __('New Subject Name', 'job-solutions-system'),
        'menu_name' => __('Subjects', 'job-solutions-system'),
    ];
    
    $subject_args = [
        'labels' => $subject_labels,
        'hierarchical' => false,
        'public' => true,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => [
            'slug' => 'subject',
            'with_front' => false,
        ],
        'show_in_rest' => true,
    ];
    
    register_taxonomy('job_subject', [jss_cpt_key()], $subject_args);
}
add_action('init', 'jss_register_taxonomies');

/**
 * Add custom rewrite rules for job-solution/{exam}/{edition} URLs
 * These work by adding a custom query var that we validate in parse_request
 */
function jss_add_filter_rewrite_rules() {
    // Add rewrite rules for job-solution/{exam}/{edition}/page/{paged}/
    add_rewrite_rule(
        '^job-solution/([^/]+)/([^/]+)/page/([0-9]+)/?$',
        'index.php?jss_filter_exam=$matches[1]&jss_filter_edition=$matches[2]&paged=$matches[3]',
        'top'
    );

    // Add rewrite rules for job-solution/{exam}/{edition}/
    add_rewrite_rule(
        '^job-solution/([^/]+)/([^/]+)/?$',
        'index.php?jss_filter_exam=$matches[1]&jss_filter_edition=$matches[2]',
        'top'
    );
    
    // Add rewrite rules for job-solution/{exam}/page/{paged}/
    add_rewrite_rule(
        '^job-solution/([^/]+)/page/([0-9]+)/?$',
        'index.php?jss_filter_exam=$matches[1]&paged=$matches[2]',
        'top'
    );

    // Add rewrite rules for job-solution/{exam}/
    add_rewrite_rule(
        '^job-solution/([^/]+)/?$',
        'index.php?jss_filter_exam=$matches[1]',
        'top'
    );
}
add_action('init', 'jss_add_filter_rewrite_rules', 20);

/**
 * Register custom query vars for filter URLs
 */
function jss_register_filter_query_vars($vars) {
    $vars[] = 'jss_filter_exam';
    $vars[] = 'jss_filter_edition';
    return $vars;
}
add_filter('query_vars', 'jss_register_filter_query_vars');

/**
 * Handle filter query vars - convert to taxonomy query if valid terms
 * IMPORTANT: Do NOT clear query vars - they are needed by template_redirect for content injection
 */
function jss_handle_filter_request($query) {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    
    $exam_slug = get_query_var('jss_filter_exam');
    $edition_slug = get_query_var('jss_filter_edition');
    
    if (!$exam_slug) {
        return;
    }
    
    // Determine which slug to check - edition takes priority if provided
    $slug_to_check = $edition_slug ?: $exam_slug;
    
    // Check if this is a valid exam term
    $exam_term = get_term_by('slug', $slug_to_check, 'job_exam');
    
    if ($exam_term && !is_wp_error($exam_term)) {
        // Valid taxonomy term - set up taxonomy query
        $query->set('job_exam', $exam_term->slug);
        $query->set('post_type', jss_cpt_key());
        $query->is_tax = true;
        $query->is_archive = true;
        $query->is_singular = false;
        $query->queried_object = $exam_term;
        $query->queried_object_id = $exam_term->term_id;
        
        // DO NOT clear the query vars - template_redirect needs them!
        // The jss_filter_exam and jss_filter_edition are used by jss_get_archive_content()
        // to build the correct shortcode
    }
    // If not a valid term, let WordPress handle it normally (may result in 404 or single post)
}
add_action('pre_get_posts', 'jss_handle_filter_request', 1);


/**
 * Flush rewrite rules on taxonomy term creation/update
 */
function jss_flush_rewrite_on_term_change($term_id, $tt_id, $taxonomy) {
    if (in_array($taxonomy, ['job_exam', 'job_subject'])) {
        flush_rewrite_rules();
    }
}
add_action('created_term', 'jss_flush_rewrite_on_term_change', 10, 3);
add_action('edited_term', 'jss_flush_rewrite_on_term_change', 10, 3);

/**
 * Custom permalink structure for questions
 */
function jss_custom_post_link($permalink, $post) {
    if ($post->post_type !== jss_cpt_key()) {
        return $permalink;
    }
    
    return $permalink;
}
add_filter('post_type_link', 'jss_custom_post_link', 10, 2);

/**
 * Add custom body classes
 */
function jss_body_classes($classes) {
    if (is_singular(jss_cpt_key())) {
        $classes[] = 'jss-single-question';
    }
    
    if (is_post_type_archive(jss_cpt_key())) {
        $classes[] = 'jss-archive';
    }
    
    if (is_tax('job_exam')) {
        $classes[] = 'jss-exam-archive';
    }
    
    if (is_tax('job_subject')) {
        $classes[] = 'jss-subject-archive';
    }
    
    return $classes;
}
add_filter('body_class', 'jss_body_classes');
