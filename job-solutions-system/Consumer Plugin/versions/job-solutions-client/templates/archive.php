<?php
/**
 * Archive Template for Job Solutions Client
 * @package JobSolutionsClient
 */

if (!defined('ABSPATH')) exit;

get_header();

// Get filter values from URL
$exam = get_query_var('jssc_exam', '');
$edition = get_query_var('jssc_edition', '');
$subject = isset($_GET['subject']) ? sanitize_text_field($_GET['subject']) : '';

// Build shortcode attributes
$shortcode = '[job_solution';
if ($exam) {
    $shortcode .= ' exam="' . esc_attr($exam) . '"';
}
if ($edition) {
    $shortcode .= ' edition="' . esc_attr($edition) . '"';
}
if ($subject) {
    $shortcode .= ' subject="' . esc_attr($subject) . '"';
}
$shortcode .= ']';
?>

<main id="primary" class="site-main jssc-archive-main">
    <div class="jssc-archive-container">
        <?php echo do_shortcode($shortcode); ?>
    </div>
</main>

<?php
get_footer();
