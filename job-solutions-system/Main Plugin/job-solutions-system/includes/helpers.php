<?php
/**
 * Helper Functions
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Get CPT key
 */
function jss_cpt_key() {
    return 'job_solution';
}

/**
 * Get option labels (ক, খ, গ, ঘ, ঙ)
 */
function jss_get_option_labels() {
    return ['ক', 'খ', 'গ', 'ঘ', 'ঙ'];
}

/**
 * Get allowed HTML for question content
 */
function jss_allowed_html() {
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
function jss_get_default_colors() {
    return [
        'primary' => '#2563eb',
        'primary_hover' => '#1d4ed8',
        'secondary' => '#64748b',
        'success' => '#16a34a',
        'success_light' => '#dcfce7',
        'border' => '#e2e8f0',
        'card_bg' => '#ffffff',
        'card_shadow' => 'rgba(0, 0, 0, 0.08)',
        'text' => '#1e293b',
        'text_light' => '#64748b',
        'option_hover' => '#f1f5f9',
        'highlight_bg' => '#dcfce7',
    ];
}

/**
 * Get exam hierarchy (parent exams with their editions)
 */
function jss_get_exam_hierarchy() {
    $parents = get_terms([
        'taxonomy' => 'job_exam',
        'hide_empty' => false,
        'parent' => 0,
        'orderby' => 'name',
        'order' => 'ASC',
    ]);
    
    if (is_wp_error($parents)) {
        return [];
    }
    
    $hierarchy = [];
    foreach ($parents as $parent) {
        $children = get_terms([
            'taxonomy' => 'job_exam',
            'hide_empty' => false,
            'parent' => $parent->term_id,
            'orderby' => 'name',
            'order' => 'ASC',
        ]);
        
        $hierarchy[$parent->term_id] = [
            'term' => $parent,
            'children' => is_wp_error($children) ? [] : $children,
        ];
    }
    
    return $hierarchy;
}

/**
 * Get all subjects
 */
function jss_get_subjects() {
    $subjects = get_terms([
        'taxonomy' => 'job_subject',
        'hide_empty' => false,
        'orderby' => 'name',
        'order' => 'ASC',
    ]);
    
    return is_wp_error($subjects) ? [] : $subjects;
}

/**
 * Get current filter values from URL
 * Checks multiple sources: GET params, query vars (from rewrite rules), and taxonomy context
 */
function jss_get_current_filters() {
    $exam = '';
    $edition = '';
    $subject = '';
    
    // First check GET parameters
    if (isset($_GET['exam'])) {
        $exam = sanitize_text_field($_GET['exam']);
    }
    if (isset($_GET['edition'])) {
        $edition = sanitize_text_field($_GET['edition']);
    }
    if (isset($_GET['subject'])) {
        $subject = sanitize_text_field($_GET['subject']);
    }
    
    // Check query vars from rewrite rules (e.g., /job-solution/bcs-preliminary/10th-bcs/)
    if (empty($exam) && get_query_var('jss_filter_exam')) {
        $exam = sanitize_text_field(get_query_var('jss_filter_exam'));
    }
    if (empty($edition) && get_query_var('jss_filter_edition')) {
        $edition = sanitize_text_field(get_query_var('jss_filter_edition'));
    }
    
    // Check taxonomy context (e.g., /job-solution-exam/bcs-preliminary/)
    if (empty($exam) && is_tax(jss_tax_exam())) {
        $term = get_queried_object();
        if ($term && !is_wp_error($term)) {
            if ($term->parent > 0) {
                // It's an edition (child term)
                $parent = get_term($term->parent, jss_tax_exam());
                if ($parent && !is_wp_error($parent)) {
                    $exam = $parent->slug;
                }
                $edition = $term->slug;
            } else {
                // It's a parent exam
                $exam = $term->slug;
            }
        }
    }
    
    // Check subject taxonomy context
    if (empty($subject) && is_tax(jss_tax_subject())) {
        $term = get_queried_object();
        if ($term && !is_wp_error($term)) {
            $subject = $term->slug;
        }
    }
    
    return [
        'exam' => $exam,
        'edition' => $edition,
        'subject' => $subject,
    ];
}

/**
 * Build filter URL
 */
function jss_build_filter_url($filters = []) {
    $base_url = get_post_type_archive_link(jss_cpt_key());
    
    $query_args = [];
    foreach ($filters as $key => $value) {
        if (!empty($value)) {
            $query_args[$key] = $value;
        }
    }
    
    if (!empty($query_args)) {
        $base_url = add_query_arg($query_args, $base_url);
    }
    
    return $base_url;
}

/**
 * Get total questions count
 */
function jss_get_total_questions_count() {
    $count = wp_count_posts(jss_cpt_key());
    return isset($count->publish) ? $count->publish : 0;
}

/**
 * Get questions count by exam
 */
function jss_get_questions_count_by_exam($exam_slug) {
    $term = get_term_by('slug', $exam_slug, 'job_exam');
    if (!$term) return 0;
    
    return $term->count;
}

/**
 * Get questions count by subject
 */
function jss_get_questions_count_by_subject($subject_slug) {
    $term = get_term_by('slug', $subject_slug, 'job_subject');
    if (!$term) return 0;
    
    return $term->count;
}

/**
 * Get exam term by slug
 */
function jss_get_exam_by_slug($slug) {
    return get_term_by('slug', $slug, 'job_exam');
}

/**
 * Get subject term by slug
 */
function jss_get_subject_by_slug($slug) {
    return get_term_by('slug', $slug, 'job_subject');
}

/**
 * Get parent exam for an edition
 */
function jss_get_parent_exam($edition_term) {
    if (!$edition_term || !$edition_term->parent) {
        return null;
    }
    
    return get_term($edition_term->parent, 'job_exam');
}

/**
 * Check if term is a parent exam (not an edition)
 */
function jss_is_parent_exam($term) {
    if (!$term) return false;
    return $term->parent === 0;
}

/**
 * Get all editions for a parent exam
 */
function jss_get_editions_for_exam($parent_exam_id) {
    $editions = get_terms([
        'taxonomy' => 'job_exam',
        'hide_empty' => false,
        'parent' => $parent_exam_id,
        'orderby' => 'name',
        'order' => 'ASC',
    ]);
    
    return is_wp_error($editions) ? [] : $editions;
}

/**
 * Sanitize and validate question data
 */
function jss_sanitize_question_data($data) {
    $sanitized = [];
    
    $sanitized['number'] = isset($data['number']) ? sanitize_text_field($data['number']) : '';
    $sanitized['question'] = isset($data['question']) ? wp_kses($data['question'], jss_allowed_html()) : '';
    
    for ($i = 1; $i <= 5; $i++) {
        $key = "option{$i}";
        $sanitized[$key] = isset($data[$key]) ? wp_kses($data[$key], jss_allowed_html()) : '';
    }
    
    $sanitized['answer'] = isset($data['answer']) ? absint($data['answer']) : 0;
    
    return $sanitized;
}

/**
 * Get question meta
 */
function jss_get_question_meta($post_id) {
    return [
        'number' => get_post_meta($post_id, 'number', true),
        'question' => get_post_meta($post_id, 'question', true),
        'option1' => get_post_meta($post_id, 'option1', true),
        'option2' => get_post_meta($post_id, 'option2', true),
        'option3' => get_post_meta($post_id, 'option3', true),
        'option4' => get_post_meta($post_id, 'option4', true),
        'option5' => get_post_meta($post_id, 'option5', true),
        'answer' => (int) get_post_meta($post_id, 'answer', true),
    ];
}

/**
 * Save question meta
 */
function jss_save_question_meta($post_id, $data) {
    $sanitized = jss_sanitize_question_data($data);
    
    foreach ($sanitized as $key => $value) {
        update_post_meta($post_id, $key, $value);
    }
}

/**
 * Generate unique slug for question
 */
function jss_generate_question_slug($number, $question) {
    $slug = '';
    
    if (!empty($number)) {
        $slug .= $number . '-';
    }
    
    $slug .= sanitize_title(mb_substr($question, 0, 50));
    
    return $slug;
}

/**
 * Format number for display (Bengali numerals support)
 */
function jss_format_number($number) {
    return number_format_i18n($number);
}

/**
 * Debug log helper
 */
function jss_log($message, $data = null) {
    if (!defined('WP_DEBUG') || !WP_DEBUG) return;
    
    $log = '[JSS] ' . $message;
    if ($data !== null) {
        $log .= ' - ' . print_r($data, true);
    }
    
    error_log($log);
}

/**
 * Returns the exam taxonomy slug
 */
function jss_tax_exam(): string {
    return 'job_exam';
}

/**
 * Returns the subject taxonomy slug
 */
function jss_tax_subject(): string {
    return 'job_subject';
}

/**
 * Check if current page is a JSS page
 */
function jss_is_jss_page(): bool {
    $cpt = jss_cpt_key();
    return is_post_type_archive($cpt) || 
           is_tax([jss_tax_exam(), jss_tax_subject()]) || 
           is_singular($cpt);
}

/**
 * Get option label colors
 */
function jss_get_option_colors(): array {
    return [
        1 => '#f97316',
        2 => '#8b5cf6',
        3 => '#ec4899',
        4 => '#f59e0b',
        5 => '#10b981',
    ];
}

/**
 * Truncate text utility
 */
function jss_truncate_text(string $text, int $words = 12): string {
    return wp_trim_words(strip_tags($text), $words, '…');
}

/**
 * AJAX handler to flush permalinks
 */
function jss_ajax_flush_permalinks() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    flush_rewrite_rules();
    
    wp_send_json_success(['message' => __('Permalinks flushed successfully', 'job-solutions-system')]);
}
add_action('wp_ajax_jss_flush_permalinks', 'jss_ajax_flush_permalinks');
