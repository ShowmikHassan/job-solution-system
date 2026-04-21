<?php
/**
 * Template Loader - Custom URL handling for /job-solution/ URLs
 * Similar to Main Plugin's URL structure
 * @package JobSolutionsClient
 * @version 1.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Register custom rewrite rules for /job-solution/ URLs
 */
/**
 * Get pages that contain the job_solution shortcode
 */
function jssc_get_archive_pages() {
    // For now, let's bypass the transient to ensure we always find pages during debugging
    // $pages = get_transient('jssc_archive_pages');
    $pages = false;
    
    if (false === $pages) {
        $pages = [];
        $query = new WP_Query([
            'post_type' => 'page',
            'posts_per_page' => -1,
            's' => '[job_solution',
            'fields' => 'ids' // Optimized to just get IDs
        ]);

        if ($query->have_posts()) {
            foreach ($query->posts as $post_id) {
                // Double check content just in case the search was fuzzy
                $content = get_post_field('post_content', $post_id);
                if (has_shortcode($content, 'job_solution')) {
                    $post = get_post($post_id);
                    $pages[] = $post->post_name;
                }
            }
        }
        
        // set_transient('jssc_archive_pages', $pages, DAY_IN_SECONDS);
    }
    
    return $pages;
}

/**
 * Register custom rewrite rules for dynamic shortcode pages
 */
function jssc_register_rewrite_rules() {
    // 1. Default /job-solution/ rules (Virtual Page)
    // This allows the URL to work even if no page extends it, using template_redirect
    add_rewrite_rule(
        '^job-solution/page/([0-9]+)/?$',
        'index.php?jssc_page=archive&paged=$matches[1]',
        'top'
    );
    add_rewrite_rule(
        '^job-solution/([^/]+)/page/([0-9]+)/?$',
        'index.php?jssc_page=archive&jssc_exam=$matches[1]&paged=$matches[2]',
        'top'
    );
    add_rewrite_rule(
        '^job-solution/([^/]+)/([^/]+)/page/([0-9]+)/?$',
        'index.php?jssc_page=archive&jssc_exam=$matches[1]&jssc_edition=$matches[2]&paged=$matches[3]',
        'top'
    );
    add_rewrite_rule(
        '^job-solution/([^/]+)/([^/]+)/?$',
        'index.php?jssc_page=archive&jssc_exam=$matches[1]&jssc_edition=$matches[2]',
        'top'
    );
    add_rewrite_rule(
        '^job-solution/([^/]+)/?$',
        'index.php?jssc_page=archive&jssc_exam=$matches[1]',
        'top'
    );
    // Base rule last usually, but 'top' priority handles order
    add_rewrite_rule(
        '^job-solution/?$',
        'index.php?jssc_page=archive',
        'top'
    );

    // 2. Dynamic Pages (Theme Compatible)
    // For pages that actually exist, we rewrite to index.php?pagename=slug
    $slugs = jssc_get_archive_pages();

    foreach ($slugs as $slug) {
        // Skip default if it exists as a page to avoid conflict, relying on the virtual rules above
        // or prioritize the real page. Let's treat them as distinct.
        if ($slug === 'job-solution') continue;

        // Base URL pagination
        add_rewrite_rule(
            '^' . $slug . '/page/([0-9]+)/?$',
            'index.php?pagename=' . $slug . '&jssc_page=archive&paged=$matches[1]',
            'top'
        );

        // Exam filter pagination
        add_rewrite_rule(
            '^' . $slug . '/([^/]+)/page/([0-9]+)/?$',
            'index.php?pagename=' . $slug . '&jssc_page=archive&jssc_exam=$matches[1]&paged=$matches[2]',
            'top'
        );

        // Exam filter
        add_rewrite_rule(
            '^' . $slug . '/([^/]+)/?$',
            'index.php?pagename=' . $slug . '&jssc_page=archive&jssc_exam=$matches[1]',
            'top'
        );
        
        // Exam + Edition filter pagination
        add_rewrite_rule(
            '^' . $slug . '/([^/]+)/([^/]+)/page/([0-9]+)/?$',
            'index.php?pagename=' . $slug . '&jssc_page=archive&jssc_exam=$matches[1]&jssc_edition=$matches[2]&paged=$matches[3]',
            'top'
        );

        // Exam + Edition filter
        add_rewrite_rule(
            '^' . $slug . '/([^/]+)/([^/]+)/?$',
            'index.php?pagename=' . $slug . '&jssc_page=archive&jssc_exam=$matches[1]&jssc_edition=$matches[2]',
            'top'
        );
    }
}
add_action('init', 'jssc_register_rewrite_rules');

/**
 * Register query variables
 */
function jssc_register_query_vars($vars) {
    // Add jssc_page to public query vars so we can check it
    $vars[] = 'jssc_page';
    $vars[] = 'jssc_exam';
    $vars[] = 'jssc_edition';
    return $vars;
}
add_filter('query_vars', 'jssc_register_query_vars');

/**
 * Handle template redirect for VIRTUAL /job-solution/ pages ONLY
 * For real pages, we let WP handle the template loading.
 */
function jssc_template_redirect() {
    $jssc_page = get_query_var('jssc_page');
    
    // Only intervene if it's the virtual archive AND NOT a real page being shown
    if ($jssc_page === 'archive' && !is_page()) {
        global $wp_query;
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        // set 200 OK
        status_header(200);
        
        // Load the plugin's default fallback template if it exists, or just basic include
        // But wait, if we are here, there is NO page content. We must inject or load a template.
        // Let's force a basic template load
        add_filter('template_include', 'jssc_force_virtual_template');
    }
}
add_action('template_redirect', 'jssc_template_redirect');

function jssc_force_virtual_template($template) {
    // Force load the custom template from the plugin directory
    $plugin_template = JSSC_PLUGIN_DIR . 'templates/archive-job-solution.php';
    
    if (file_exists($plugin_template)) {
        return $plugin_template;
    }
    
    // Fallback if file missing (shouldn't happen)
    $new_template = locate_template(['job-solutions-client/archive.php', 'jssc-archive.php', 'page.php', 'index.php']);
    if ($new_template) return $new_template;
    
    return $template;
}

/**
 * Inject content ONLY for the VIRTUAL /job-solution/ endpoint
 * Real pages already have the shortcode in their content.
 */
function jssc_virtual_content_injector($content) {
    // Only inject if we are on the virtual endpoint (no real page ID)
    if (get_query_var('jssc_page') !== 'archive') {
        return $content;
    }

    // Strict check: we must be in the main query loop
    if (!in_the_loop() || !is_main_query()) {
        return $content;
    }
    
    // Check if we are on the virtual page request (no physical page ID)
    if (!get_queried_object_id()) {
         return jssc_get_virtual_archive_content();
    }
    
    return $content;
}
// We don't really need this if we recommend creating a page.
// But to prevent 404 on the default URL if they deleted the page:
 add_filter('the_content', 'jssc_virtual_content_injector');

function jssc_get_virtual_archive_content() {
    $exam = get_query_var('jssc_exam', '');
    $edition = get_query_var('jssc_edition', '');
    $subject = isset($_GET['subject']) ? sanitize_text_field($_GET['subject']) : '';
    
    $shortcode = '[job_solution';
    if ($exam) $shortcode .= ' exam="' . esc_attr($exam) . '"';
    if ($edition) $shortcode .= ' edition="' . esc_attr($edition) . '"';
    if ($subject) $shortcode .= ' subject="' . esc_attr($subject) . '"';
    $shortcode .= ']';
    
    return '<div class="jssc-archive-wrapper">' . do_shortcode($shortcode) . '</div>';
}

/**
 * Get the resolved page title using real exam/edition names from the API.
 * Cached with static variable so the API is only called once per request.
 */
function jssc_get_resolved_page_title() {
    static $cached_title = null;
    if ($cached_title !== null) return $cached_title;

    $exam_slug = get_query_var('jssc_exam', '');
    $edition_slug = get_query_var('jssc_edition', '');
    $cached_title = __('Job Solutions', 'job-solutions-client');

    if (empty($exam_slug)) {
        return $cached_title;
    }

    // Fallback: just format the slug
    $exam_name = ucwords(str_replace('-', ' ', $exam_slug));
    $edition_name = '';

    // Try to get real names from API
    if (function_exists('jssc_get_api_client') && function_exists('jssc_is_ready') && jssc_is_ready()) {
        $api = jssc_get_api_client();
        $exam_data = $api->get_exam($exam_slug);

        if (!is_wp_error($exam_data) && !empty($exam_data['data'])) {
            $exam_name = $exam_data['data']['name'];

            if ($edition_slug && !empty($exam_data['data']['editions'])) {
                foreach ($exam_data['data']['editions'] as $ed) {
                    if ($ed['slug'] === $edition_slug) {
                        $edition_name = $ed['name'];
                        break;
                    }
                }
            }
        }
    }

    // Build the final title
    if ($edition_slug && $edition_name) {
        $cached_title = $edition_name;
    } elseif ($edition_slug) {
        $cached_title = ucwords(str_replace('-', ' ', $edition_slug));
    } else {
        $cached_title = $exam_name;
    }

    return $cached_title;
}

/**
 * Modify wp_title for /job-solution/ pages
 */
function jssc_filter_title($title, $sep = '|') {
    if (get_query_var('jssc_page') !== 'archive') return $title;
    return jssc_get_resolved_page_title() . ' ' . $sep . ' ';
}
add_filter('wp_title', 'jssc_filter_title', 10, 2);

/**
 * Document title parts filter
 */
function jssc_document_title_parts($title) {
    if (get_query_var('jssc_page') !== 'archive') return $title;
    $title['title'] = jssc_get_resolved_page_title();
    return $title;
}
add_filter('document_title_parts', 'jssc_document_title_parts');

/**
 * Pre-get document title - highest priority override for themes that set their own title.
 */
function jssc_pre_get_document_title($title) {
    if (get_query_var('jssc_page') !== 'archive') return $title;
    return jssc_get_resolved_page_title();
}
add_filter('pre_get_document_title', 'jssc_pre_get_document_title', 999);

/**
 * Fallback: Force document.title via JS in wp_head.
 */
function jssc_force_title_via_js() {
    if (get_query_var('jssc_page') !== 'archive') return;

    $page_title = jssc_get_resolved_page_title();
    $site_name = get_bloginfo('name');
    $full_title = $page_title . ' - ' . $site_name;

    echo '<script>document.title = ' . wp_json_encode($full_title) . ';</script>' . "\n";
}
add_action('wp_head', 'jssc_force_title_via_js', 999);

/**
 * Flush rewrite rules on plugin activation
 */
function jssc_flush_rewrite_rules_on_activation() {
    jssc_register_rewrite_rules();
    flush_rewrite_rules();
}

/**
 * Generate URL for filter navigation
 */
function jssc_get_filter_url($exam = '', $edition = '', $subject = '') {
    // Dynamically get the base URL from the current page
    $base_url = jssc_get_base_url();
    
    if ($exam) {
        $base_url .= $exam . '/';
    }
    if ($edition) {
        $base_url .= $edition . '/';
    }
    
    if ($subject) {
        $base_url = add_query_arg('subject', $subject, $base_url);
    }
    
    return $base_url;
}

/**
 * Get base URL for filters (used by JavaScript)
 */
function jssc_get_base_url() {
    // If we are deep in a rewrite rule (jssc_page=archive), try to get the current page ID
    if (get_query_var('jssc_page') === 'archive') {
         $page_id = get_queried_object_id();
         if ($page_id) {
             return get_permalink($page_id);
         }
    }
    
    // If we are on a normal page, use its permalink
    if (is_page()) {
        return get_permalink();
    }

    // Fallback default
    return home_url('/job-solution/'); 
}