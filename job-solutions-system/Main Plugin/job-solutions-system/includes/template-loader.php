<?php
/**
 * Template Loader - Theme Integration for Job Solutions
 * Inherits active theme's layout and page structure
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Add body classes for JSS pages
 */
add_filter('body_class', function($classes) {
    if (jss_is_jss_page()) {
        $classes[] = 'jss-page';
    }
    
    if (is_post_type_archive(jss_cpt_key())) {
        $classes[] = 'jss-archive';
    }
    
    if (is_tax([jss_tax_exam(), jss_tax_subject()])) {
        $classes[] = 'jss-taxonomy';
    }
    
    if (is_singular(jss_cpt_key())) {
        $classes[] = 'jss-single';
    }
    
    return $classes;
});

/**
 * Filter the single template to output our content
 */
add_filter('the_content', function($content) {
    if (!in_the_loop() || !is_main_query()) {
        return $content;
    }
    
    // Single job solution
    if (is_singular(jss_cpt_key())) {
        global $post;
        ob_start();
        ?>
        <div class="jss-single-question-wrapper">
            <?php echo jss_render_question($post->ID, 'single'); ?>
            
            <nav class="jss-single-nav">
                <?php
                $prev = get_previous_post(true, '', jss_tax_exam());
                $next = get_next_post(true, '', jss_tax_exam());
                ?>
                
                <div class="jss-nav-prev">
                    <?php if ($prev): ?>
                        <a href="<?php echo get_permalink($prev); ?>">
                            <span class="jss-nav-arrow">&laquo;</span>
                            <span class="jss-nav-text"><?php _e('Previous Question', 'job-solutions-system'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="jss-nav-back">
                    <?php
                    $exams = get_the_terms($post->ID, jss_tax_exam());
                    $back_url = get_post_type_archive_link(jss_cpt_key());
                    $back_text = __('Back to Questions', 'job-solutions-system');
                    
                    if ($exams && !is_wp_error($exams)) {
                        foreach ($exams as $exam) {
                            if ($exam->parent !== 0) {
                                $back_url = get_term_link($exam);
                                $back_text = sprintf(__('Back to %s', 'job-solutions-system'), $exam->name);
                                break;
                            }
                        }
                    }
                    ?>
                    <a href="<?php echo esc_url($back_url); ?>" class="jss-back-btn">
                        <?php echo esc_html($back_text); ?>
                    </a>
                </div>
                
                <div class="jss-nav-next">
                    <?php if ($next): ?>
                        <a href="<?php echo get_permalink($next); ?>">
                            <span class="jss-nav-text"><?php _e('Next Question', 'job-solutions-system'); ?></span>
                            <span class="jss-nav-arrow">&raquo;</span>
                        </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
        <?php
        return ob_get_clean();
    }
    
    return $content;
});

/**
 * Check if we're on a JSS filter page (custom URL with jss_filter_exam/jss_filter_edition)
 */
function jss_is_filter_page() {
    $exam_slug = get_query_var('jss_filter_exam');
    return !empty($exam_slug);
}

/**
 * Handle archive and taxonomy pages - inject content using pre_get_posts and the_posts
 */
add_action('template_redirect', function() {
    $is_jss_archive = is_post_type_archive(jss_cpt_key());
    $is_jss_tax = is_tax([jss_tax_exam(), jss_tax_subject()]);
    $is_jss_filter = jss_is_filter_page();
    
    if ($is_jss_archive || $is_jss_tax || $is_jss_filter) {
        // Remove default loop output
        add_filter('the_posts', function($posts, $query) use ($is_jss_filter) {
            if (!$query->is_main_query()) {
                return $posts;
            }
            
            // Return a dummy post to allow the loop to run once
            $is_archive = is_post_type_archive(jss_cpt_key());
            $is_tax = is_tax([jss_tax_exam(), jss_tax_subject()]);
            
            if ($is_archive || $is_tax || $is_jss_filter) {
                global $wp_query;
                $wp_query->found_posts = 1;
                $wp_query->max_num_pages = 1;
                
                // Create dummy post for theme to loop
                $dummy = new stdClass();
                $dummy->ID = 0;
                $dummy->post_title = jss_get_page_title();
                $dummy->post_content = jss_get_archive_content();
                $dummy->post_type = jss_cpt_key();
                $dummy->post_status = 'publish';
                $dummy->post_author = 1;
                $dummy->post_date = current_time('mysql');
                $dummy->post_date_gmt = current_time('mysql', 1);
                $dummy->post_name = 'jss-archive';
                $dummy->comment_status = 'closed';
                $dummy->ping_status = 'closed';
                $dummy->filter = 'raw';
                
                return [$dummy];
            }
            
            return $posts;
        }, 10, 2);
    }
});

/**
 * Get archive content for job solutions
 */
function jss_get_archive_content() {
    // First check for custom filter URLs
    $filter_exam = get_query_var('jss_filter_exam');
    $filter_edition = get_query_var('jss_filter_edition');
    
    if ($filter_exam) {
        // Custom filter URL
        if ($filter_edition) {
            // Has both exam and edition
            $shortcode = sprintf(
                '[job_solution exam="%s" edition="%s"]',
                esc_attr($filter_exam),
                esc_attr($filter_edition)
            );
        } else {
            // Only exam
            $shortcode = sprintf(
                '[job_solution exam="%s"]',
                esc_attr($filter_exam)
            );
        }
        return do_shortcode($shortcode);
    }
    
    // Build shortcode based on current taxonomy context
    if (is_tax(jss_tax_exam())) {
        $term = get_queried_object();
        if ($term && !is_wp_error($term)) {
            // Check if it's an edition (has parent) or parent exam
            if ($term->parent > 0) {
                // It's an edition
                $parent = get_term($term->parent, jss_tax_exam());
                $shortcode = sprintf(
                    '[job_solution exam="%s" edition="%s"]',
                    esc_attr($parent && !is_wp_error($parent) ? $parent->slug : ''),
                    esc_attr($term->slug)
                );
            } else {
                // It's a parent exam
                $shortcode = sprintf(
                    '[job_solution exam="%s"]',
                    esc_attr($term->slug)
                );
            }
        } else {
            $shortcode = '[job_solution]';
        }
    } elseif (is_tax(jss_tax_subject())) {
        $term = get_queried_object();
        if ($term && !is_wp_error($term)) {
            $shortcode = sprintf(
                '[job_solution subject="%s"]',
                esc_attr($term->slug)
            );
        } else {
            $shortcode = '[job_solution]';
        }
    } else {
        $shortcode = '[job_solution]';
    }
    
    return do_shortcode($shortcode);
}

/**
 * Get page title for JSS pages - integrates with theme
 */
function jss_get_page_title(): string {
    // Check for custom filter URLs first
    $filter_exam = get_query_var('jss_filter_exam');
    $filter_edition = get_query_var('jss_filter_edition');
    
    if ($filter_exam) {
        // Get exam term name
        $exam_term = get_term_by('slug', $filter_exam, jss_tax_exam());
        
        if ($filter_edition) {
            // Get edition term name
            $edition_term = get_term_by('slug', $filter_edition, jss_tax_exam());
            if ($edition_term && !is_wp_error($edition_term)) {
                return $edition_term->name;
            }
        }
        
        if ($exam_term && !is_wp_error($exam_term)) {
            return $exam_term->name;
        }
    }
    
    if (is_post_type_archive(jss_cpt_key())) {
        $archive_title = post_type_archive_title('', false);
        return $archive_title ?: __('Job Solution', 'job-solutions-system');
    }
    
    if (is_tax([jss_tax_exam(), jss_tax_subject()])) {
        $term = get_queried_object();
        if ($term && !is_wp_error($term)) {
            return $term->name;
        }
    }
    
    if (is_singular(jss_cpt_key())) {
        $number = get_post_meta(get_the_ID(), 'number', true);
        $question = get_post_meta(get_the_ID(), 'question', true);
        if ($number) {
            return sprintf(__('Question %s', 'job-solutions-system'), $number);
        }
        return jss_truncate_text(strip_tags($question), 10);
    }
    
    return __('Job Solution', 'job-solutions-system');
}

/**
 * Fix document title for job solution pages
 */
add_filter('document_title_parts', function($title) {
    if (is_singular(jss_cpt_key())) {
        $number = get_post_meta(get_the_ID(), 'number', true);
        if ($number) {
            $title['title'] = sprintf(__('Question %s', 'job-solutions-system'), $number);
        } else {
            $question = get_post_meta(get_the_ID(), 'question', true);
            $title['title'] = jss_truncate_text(strip_tags($question), 10);
        }
    }
    
    if (is_post_type_archive(jss_cpt_key())) {
        $title['title'] = __('Job Solution', 'job-solutions-system');
    }
    
    if (is_tax([jss_tax_exam(), jss_tax_subject()])) {
        $term = get_queried_object();
        if ($term && !is_wp_error($term)) {
            $title['title'] = $term->name;
        }
    }
    
    return $title;
});

/**
 * Filter archive title
 */
add_filter('get_the_archive_title', function($title) {
    if (is_post_type_archive(jss_cpt_key())) {
        return __('Job Solution', 'job-solutions-system');
    }
    
    if (is_tax([jss_tax_exam(), jss_tax_subject()])) {
        $term = get_queried_object();
        if ($term && !is_wp_error($term)) {
            return $term->name;
        }
    }
    
    return $title;
});

/**
 * Add entry title filter for themes that use it
 */
add_filter('the_title', function($title, $post_id = null) {
    if (!$post_id || !in_the_loop() || !is_main_query()) {
        return $title;
    }
    
    $post = get_post($post_id);
    if (!$post || $post->post_type !== jss_cpt_key()) {
        return $title;
    }
    
    // For single pages
    if (is_singular(jss_cpt_key())) {
        $number = get_post_meta($post_id, 'number', true);
        if ($number) {
            return sprintf(__('Question %s', 'job-solutions-system'), $number);
        }
        $question = get_post_meta($post_id, 'question', true);
        return jss_truncate_text(strip_tags($question), 10);
    }
    
    return $title;
}, 10, 2);

/**
 * Support for Yoast SEO and other SEO plugins
 */
add_filter('wpseo_title', function($title) {
    if (is_singular(jss_cpt_key())) {
        $number = get_post_meta(get_the_ID(), 'number', true);
        if ($number) {
            return sprintf(__('Question %s', 'job-solutions-system'), $number) . ' - ' . get_bloginfo('name');
        }
    }
    return $title;
});

/**
 * Override template for JSS archive and taxonomy pages
 * This ensures our content is displayed instead of theme's default archive cards
 */
add_filter('template_include', function($template) {
    // Check if this is a JSS filter page (custom rewrite rules)
    $is_jss_filter = jss_is_filter_page();
    $is_jss_archive = is_post_type_archive(jss_cpt_key());
    $is_jss_tax = is_tax([jss_tax_exam(), jss_tax_subject()]);
    
    if (!$is_jss_filter && !$is_jss_archive && !$is_jss_tax) {
        return $template;
    }
    
    // Force load the custom template from the plugin directory
    $plugin_template = JSS_PLUGIN_DIR . 'templates/archive-job-solution.php';
    
    if (file_exists($plugin_template)) {
        return $plugin_template;
    }

    // Try to find a theme template first (allow themes to override)
    $custom_templates = [
        'jss-archive.php',
        'archive-job_solution.php',
    ];
    
    foreach ($custom_templates as $custom_template) {
        $located = locate_template($custom_template);
        if ($located) {
            return $located;
        }
    }
    
    // (Legacy inline fallbacks removed in favor of strict template requirement)
    
    // Try to use page.php or single.php as base template (fallback)
    $base_templates = ['page.php', 'single.php', 'singular.php', 'index.php'];
    foreach ($base_templates as $base) {
        $located = locate_template($base);
        if ($located) {
            return $located;
        }
    }
    
    return $template;
}, 99);
