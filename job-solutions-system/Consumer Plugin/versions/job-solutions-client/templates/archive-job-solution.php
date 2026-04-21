<?php
/**
 * Archive Template - Custom Template for Job Solutions
 * Override the theme's default page template
 * @package JobSolutionsClient
 * @version 1.0.0
 */

if (!defined('ABSPATH')) exit;

get_header();

// Get filter variables
$exam_slug = get_query_var('jssc_exam');
$edition_slug = get_query_var('jssc_edition');
$subject_slug = isset($_GET['subject']) ? sanitize_text_field($_GET['subject']) : '';

// Get styles
$colors = get_option('jssc_style_colors', []);
$header_bg = isset($colors['header_bg']) ? $colors['header_bg'] : '#f3f4f6';
$text_color = isset($colors['text']) ? $colors['text'] : '#1f2937';

// Calculate Titles & Breadcrumbs
$title = __('Job Solutions', 'job-solutions-client');
$description = '';
$breadcrumbs = [];
$breadcrumbs[] = '<a href="' . home_url() . '">' . __('Home', 'job-solutions-client') . '</a>';

// We need data to show proper titles/desc. 
// Ideally we would fetch this from API, but for speed on every page load, 
// we rely on what we can infer or fetch lightly. 
// For full details (like description), we might need an API call.

$api = jssc_get_api_client();
$current_term_name = '';

if ($exam_slug) {
    // Attempt to get exam details if needed, or just format the slug
    // For a robust solution, we should probably fetch the exam details
    // But to avoid blocking page load too much, maybe we rely on list cache?
    // Let's try to fetch single exam details if we are on a specific exam page
    
    // NOTE: This adds an API call on page load. Ensure caching is enabled!
    $exam_data = $api->get_exam($exam_slug);
    
    if (!is_wp_error($exam_data) && !empty($exam_data['data'])) {
        $data = $exam_data['data'];
        $current_term_name = $data['name'];
        $title = $data['name'];
        $description = isset($data['description']) ? $data['description'] : '';
    } else {
        $title = ucwords(str_replace('-', ' ', $exam_slug));
    }
    
    $breadcrumbs[] = '<a href="' . home_url('/job-solution/') . '">' . __('Questions', 'job-solutions-client') . '</a>';
    
    if ($edition_slug) {
        $breadcrumbs[] = '<a href="' . home_url('/job-solution/' . $exam_slug . '/') . '">' . $title . '</a>';
        // If edition is present, update title to edition
        // We might need to fetch edition details too, but the 'get_exam' call typically returns hierarchy
        // Let's just format edition slug for now to save another API call unless we dig into the exam data deeply
        $edition_name = ucwords(str_replace('-', ' ', $edition_slug));
        
        // Try to find edition name in the exam data if we have it
        if (!empty($exam_data['data']['editions'])) {
            foreach ($exam_data['data']['editions'] as $ed) {
                if ($ed['slug'] === $edition_slug) {
                    $edition_name = $ed['name'];
                    if (isset($ed['description']) && !empty($ed['description'])) {
                        $description = $ed['description'];
                    }
                    break;
                }
            }
        }
        $title = $edition_name;
        $breadcrumbs[] = $edition_name;
    } else {
        $breadcrumbs[] = $title;
    }
    
} else {
    $breadcrumbs[] = __('Questions', 'job-solutions-client');
}

?>

<div class="jssc-custom-template">
    
    <!-- Custom Page Header - Full Width -->
    <div class="jssc-page-header" style="background-color: <?php echo esc_attr($header_bg); ?>;">
        <div class="jssc-container">
            <h1 class="jssc-page-title" style="color: <?php echo esc_attr($text_color); ?>;"><?php echo esc_html($title); ?></h1>
            
            <?php if ($description): ?>
            <div class="jssc-page-description"><?php echo wp_kses_post(wpautop($description)); ?></div>
            <?php endif; ?>
            
            <div class="jssc-breadcrumb">
                <?php echo implode('<span class="jssc-breadcrumb-sep">></span>', $breadcrumbs); ?>
            </div>
        </div>
    </div>

    <!-- Main Content - Boxed -->
    <div class="jssc-main-wrapper jssc-container">
        <?php 
        // Logic to render the shortcode content manually since we bypassed the_content filter
        // We construct the shortcode arguments based on query variables
        $args = [];
        if ($exam_slug) $args[] = 'exam="' . esc_attr($exam_slug) . '"';
        if ($edition_slug) $args[] = 'edition="' . esc_attr($edition_slug) . '"';
        if ($subject_slug) $args[] = 'subject="' . esc_attr($subject_slug) . '"';
        
        $shortcode_str = '[job_solution ' . implode(' ', $args) . ']';
        echo do_shortcode($shortcode_str);
        ?>
    </div>

</div>

<?php
get_footer();
