<?php
/**
 * Query Modifications
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Modify main query for job_solution archives
 */
function jss_modify_archive_query($query) {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    
    $is_jss_archive = (
        $query->is_post_type_archive(jss_cpt_key()) ||
        $query->is_tax('job_exam') ||
        $query->is_tax('job_subject')
    );
    
    if (!$is_jss_archive) {
        return;
    }
    
    // Set posts per page
    $per_page = get_option('jss_items_per_page', 200);
    $query->set('posts_per_page', $per_page);
    
    // Default ordering by number meta
    $query->set('meta_key', 'number');
    $query->set('orderby', 'meta_value_num');
    $query->set('order', 'ASC');
    
    // Apply filters from URL
    $filters = jss_get_current_filters();
    $tax_query = [];
    
    // Exam filter
    if (!empty($filters['exam'])) {
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'slug',
            'terms' => $filters['exam'],
            'include_children' => true,
        ];
    }
    
    // Edition filter (more specific than exam)
    if (!empty($filters['edition'])) {
        // Remove the exam filter if edition is set
        $tax_query = array_filter($tax_query, function($item) {
            return $item['field'] !== 'slug' || $item['taxonomy'] !== 'job_exam';
        });
        
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'slug',
            'terms' => $filters['edition'],
            'include_children' => false,
        ];
    }
    
    // Subject filter
    if (!empty($filters['subject'])) {
        $tax_query[] = [
            'taxonomy' => 'job_subject',
            'field' => 'slug',
            'terms' => $filters['subject'],
        ];
    }
    
    if (!empty($tax_query)) {
        if (count($tax_query) > 1) {
            $tax_query['relation'] = 'AND';
        }
        $query->set('tax_query', $tax_query);
    }
}
add_action('pre_get_posts', 'jss_modify_archive_query');

/**
 * Build custom WP_Query for shortcodes
 */
function jss_build_questions_query($args = []) {
    $defaults = [
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'posts_per_page' => get_option('jss_items_per_page', 200),
        'meta_key' => 'number',
        'orderby' => 'meta_value_num',
        'order' => 'ASC',
        'paged' => max(1, get_query_var('paged')),
    ];
    
    $query_args = wp_parse_args($args, $defaults);
    
    // Handle taxonomy filters
    $tax_query = [];
    
    if (!empty($args['exam'])) {
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'slug',
            'terms' => $args['exam'],
            'include_children' => true,
        ];
    }
    
    if (!empty($args['edition'])) {
        // Remove exam filter if edition is specified
        $tax_query = [];
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'slug',
            'terms' => $args['edition'],
            'include_children' => false,
        ];
    }
    
    if (!empty($args['subject'])) {
        $tax_query[] = [
            'taxonomy' => 'job_subject',
            'field' => 'slug',
            'terms' => $args['subject'],
        ];
    }
    
    if (!empty($tax_query)) {
        if (count($tax_query) > 1) {
            $tax_query['relation'] = 'AND';
        }
        $query_args['tax_query'] = $tax_query;
    }
    
    // Clean up custom args
    unset($query_args['exam'], $query_args['edition'], $query_args['subject']);
    
    return new WP_Query($query_args);
}

/**
 * Get total count for current filters
 */
function jss_get_filtered_count($filters = []) {
    $args = [
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ];
    
    $tax_query = [];
    
    if (!empty($filters['exam'])) {
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'slug',
            'terms' => $filters['exam'],
            'include_children' => true,
        ];
    }
    
    if (!empty($filters['edition'])) {
        $tax_query = [];
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'slug',
            'terms' => $filters['edition'],
            'include_children' => false,
        ];
    }
    
    if (!empty($filters['subject'])) {
        $tax_query[] = [
            'taxonomy' => 'job_subject',
            'field' => 'slug',
            'terms' => $filters['subject'],
        ];
    }
    
    if (!empty($tax_query)) {
        if (count($tax_query) > 1) {
            $tax_query['relation'] = 'AND';
        }
        $args['tax_query'] = $tax_query;
    }
    
    $query = new WP_Query($args);
    return $query->found_posts;
}
