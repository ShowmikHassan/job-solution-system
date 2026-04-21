<?php
/**
 * Archive Template - Custom Template for Job Solutions (Main Plugin)
 * Override the theme's default page template
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

get_header();

// Get styles
$colors = get_option('jss_style_colors', []);
$header_bg = isset($colors['header_bg']) ? $colors['header_bg'] : '#f3f4f6';
$text_color = isset($colors['text']) ? $colors['text'] : '#1f2937';

// Calculate Titles & Breadcrumbs
$title = jss_get_page_title();
$description = '';
$breadcrumbs = [];
$breadcrumbs[] = '<a href="' . home_url() . '">' . __('Home', 'job-solutions-system') . '</a>';

// Logic to determine context (Filter, Term, Archive)
$filter_exam = get_query_var('jss_filter_exam');
$filter_edition = get_query_var('jss_filter_edition');

if ($filter_exam) {
    // Custom rewrite rule context
    $breadcrumbs[] = '<a href="' . get_post_type_archive_link(jss_cpt_key()) . '">' . __('Questions', 'job-solutions-system') . '</a>';
    
    $exam_term = get_term_by('slug', $filter_exam, jss_tax_exam());
    if ($exam_term && !is_wp_error($exam_term)) {
        if ($filter_edition) {
            // Exam -> Edition
            // Link to Exam (though we might not have a clean URL for just exam if using this structure, let's assume we do)
            // Actually, if we are in this structure, we might need to build the URL manually or use term link
             $breadcrumbs[] = '<a href="' . get_term_link($exam_term) . '">' . $exam_term->name . '</a>';
             
             $edition_term = get_term_by('slug', $filter_edition, jss_tax_exam());
             if ($edition_term) {
                 $title = $edition_term->name; // Set title to edition name
                 $breadcrumbs[] = $edition_term->name;
                 $description = term_description($edition_term->term_id, jss_tax_exam());
             } else {
                 $breadcrumbs[] = ucwords(str_replace('-', ' ', $filter_edition));
             }
        } else {
            // Just Exam
            $title = $exam_term->name;
            $breadcrumbs[] = $exam_term->name;
            $description = term_description($exam_term->term_id, jss_tax_exam());
        }
    } else {
        $breadcrumbs[] = ucwords(str_replace('-', ' ', $filter_exam));
    }
} elseif (is_tax()) {
    $breadcrumbs[] = '<a href="' . get_post_type_archive_link(jss_cpt_key()) . '">' . __('Questions', 'job-solutions-system') . '</a>';
    $term = get_queried_object();
    
    // Check for parents
    if ($term->parent) {
        $ancestors = get_ancestors($term->term_id, $term->taxonomy);
        $ancestors = array_reverse($ancestors);
        foreach ($ancestors as $ancestor_id) {
            $ancestor = get_term($ancestor_id, $term->taxonomy);
            $breadcrumbs[] = '<a href="' . get_term_link($ancestor) . '">' . $ancestor->name . '</a>';
        }
    }
    
    $title = $term->name;
    $breadcrumbs[] = $term->name;
    $description = term_description($term->term_id, $term->taxonomy);
} elseif (is_post_type_archive(jss_cpt_key())) {
    $breadcrumbs[] = __('Questions', 'job-solutions-system');
    $description = get_the_post_type_description();
} else {
    // Fallback
   $breadcrumbs[] = get_the_title();
}

?>

<div class="jss-custom-template">
    
    <!-- Custom Page Header - Full Width -->
    <div class="jss-page-header" style="background-color: <?php echo esc_attr($header_bg); ?>;">
        <div class="jss-container">
            <h1 class="jss-page-title" style="color: <?php echo esc_attr($text_color); ?>;"><?php echo esc_html($title); ?></h1>
            
            <?php if ($description): ?>
            <div class="jss-page-description"><?php echo wp_kses_post($description); ?></div>
            <?php endif; ?>
            
            <div class="jss-breadcrumb">
                <?php echo implode('<span class="jss-breadcrumb-sep">></span>', $breadcrumbs); ?>
            </div>
        </div>
    </div>

    <!-- Main Content - Boxed -->
    <div class="jss-main-wrapper jss-container">
        <?php 
        echo jss_get_archive_content();
        ?>
    </div>

</div>

<?php
get_footer();
