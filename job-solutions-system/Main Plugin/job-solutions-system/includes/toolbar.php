<?php
/**
 * Filter Toolbar with inline results counter
 * @package JobSolutionsSystem
 * @version 3.5.0
 */

if (!defined('ABSPATH')) exit;

function jss_render_toolbar($args = [], $found_posts = 0, $current_count = 0) {
    $defaults = [
        'show_exam' => true,
        'show_edition' => true,
        'show_subject' => true,
        'fixed_exam' => '',
        'fixed_edition' => '',
        'fixed_subject' => '',
    ];
    
    $args = wp_parse_args($args, $defaults);
    // ... existing initialization ...
    $current = jss_get_current_filters();
    
    if ($args['fixed_exam']) $current['exam'] = $args['fixed_exam'];
    if ($args['fixed_edition']) $current['edition'] = $args['fixed_edition'];
    if ($args['fixed_subject']) $current['subject'] = $args['fixed_subject'];
    
    $exam_hierarchy = jss_get_exam_hierarchy();
    $subjects = jss_get_subjects();
    
    $hierarchy_data = [];
    foreach ($exam_hierarchy as $parent_id => $data) {
        $parent_slug = $data['term']->slug;
        $hierarchy_data[$parent_slug] = [];
        foreach ($data['children'] as $child) {
            $hierarchy_data[$parent_slug][] = [
                'slug' => $child->slug,
                'name' => $child->name,
            ];
        }
    }
    
    $current_data = [
        'exam' => $current['exam'],
        'edition' => $current['edition'],
        'subject' => $current['subject'],
    ];
    
    // Eye Open Icon (rays on top) - Show answers
    $eye_open_svg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Eye on rounded">
      <path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12z"/>
      <circle cx="12" cy="12" r="3" fill="none"/>
      <circle cx="14" cy="10" r="0.8" fill="currentColor" />
    </svg>';
    
    // Eye Closed Icon (rays on bottom) - Hide answers
    $eye_closed_svg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Eye off">
      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
      <circle cx="12" cy="12" r="3" fill="currentColor" stroke="none"/>
      <line x1="2.5" y1="2.5" x2="21.5" y2="21.5"/>
    </svg>';
    
    ob_start();
    ?>
    <!-- Desktop Toolbar - New Layout: Labels on top, dropdowns + filter button, then showing + eye on right -->
    <div class="jss-toolbar jss-toolbar-desktop" 
         data-hierarchy='<?php echo esc_attr(json_encode($hierarchy_data)); ?>'
         data-current='<?php echo esc_attr(json_encode($current_data)); ?>'>
        <div class="jss-toolbar-inner">
            <div class="jss-toolbar-filters">
                <?php if ($args['show_exam']): ?>
                <div class="jss-filter-group">
                    <label class="jss-filter-label"><?php _e('Exam', 'job-solutions-system'); ?></label>
                    <select class="jss-filter-select" id="jss-exam-filter" data-filter="exam">
                        <option value=""><?php _e('All Exams', 'job-solutions-system'); ?></option>
                        <?php foreach ($exam_hierarchy as $parent_id => $data): ?>
                            <option value="<?php echo esc_attr($data['term']->slug); ?>" <?php selected($current['exam'], $data['term']->slug); ?>>
                                <?php echo esc_html($data['term']->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($args['show_edition']): ?>
                <div class="jss-filter-group">
                    <label class="jss-filter-label"><?php _e('Edition', 'job-solutions-system'); ?></label>
                    <select class="jss-filter-select" id="jss-edition-filter" data-filter="edition">
                        <option value=""><?php _e('All', 'job-solutions-system'); ?></option>
                        <?php
                        if ($current['exam'] && isset($hierarchy_data[$current['exam']])) {
                            foreach ($hierarchy_data[$current['exam']] as $child) {
                                printf(
                                    '<option value="%s" %s>%s</option>',
                                    esc_attr($child['slug']),
                                    selected($current['edition'], $child['slug'], false),
                                    esc_html($child['name'])
                                );
                            }
                        }
                        ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($args['show_subject']): ?>
                <div class="jss-filter-group">
                    <label class="jss-filter-label"><?php _e('Subject', 'job-solutions-system'); ?></label>
                    <select class="jss-filter-select" id="jss-subject-filter" data-filter="subject">
                        <option value=""><?php _e('All Subjects', 'job-solutions-system'); ?></option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo esc_attr($subject->slug); ?>" <?php selected($current['subject'], $subject->slug); ?>>
                                <?php echo esc_html($subject->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <!-- Filter Button - beside Subject dropdown -->
                <div class="jss-filter-group jss-filter-group-btn">
                    <label class="jss-filter-label jss-filter-label-spacer">&nbsp;</label>
                    <button type="button" class="jss-filter-btn" id="jss-filter-button">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                        <?php _e('Filter', 'job-solutions-system'); ?>
                    </button>
                </div>
            </div>
            
            <div class="jss-toolbar-right">
                <div class="jss-toolbar-results">
                    <?php
                    printf(
                        __('Showing <strong>%s</strong> results of <strong>%s</strong>', 'job-solutions-system'),
                        number_format_i18n($current_count),
                        number_format_i18n($found_posts) // Total found for this category
                    );
                    ?>
                </div>
                
                <button type="button" class="jss-toggle-all-btn" id="jss-toggle-all-answers" title="<?php esc_attr_e('Show/Hide All Answers', 'job-solutions-system'); ?>">
                    <span class="jss-toggle-show"><?php echo $eye_open_svg; ?></span>
                    <span class="jss-toggle-hide"><?php echo $eye_closed_svg; ?></span>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Mobile Toolbar - Eye button moved to toolbar bar beside showing results -->
    <div class="jss-toolbar-mobile">
        <div class="jss-mobile-bar">
            <button type="button" class="jss-mobile-filter-btn" id="jss-open-offcanvas">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                <?php _e('Filter', 'job-solutions-system'); ?>
            </button>
            
            <div class="jss-mobile-right">
                <span class="jss-mobile-results">
                    <?php
                    printf(
                        __('Showing <strong>%s</strong> of <strong>%s</strong>', 'job-solutions-system'),
                        number_format_i18n($found_posts),
                        number_format_i18n($total_posts)
                    );
                    ?>
                </span>
                <button type="button" class="jss-mobile-toggle-btn" id="jss-mobile-toggle-answers" title="<?php esc_attr_e('Show/Hide All Answers', 'job-solutions-system'); ?>">
                    <span class="jss-toggle-show">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Eye on rounded">
                          <path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12z"/>
                          <circle cx="12" cy="12" r="3" fill="none"/>
                          <circle cx="14" cy="10" r="0.8" fill="currentColor" />
                        </svg>
                    </span>
                    <span class="jss-toggle-hide">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Eye off">
                          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                          <circle cx="12" cy="12" r="3" fill="currentColor" stroke="none"/>
                          <line x1="2.5" y1="2.5" x2="21.5" y2="21.5"/>
                        </svg>
                    </span>
                </button>
            </div>
        </div>
        
        <div class="jss-offcanvas-overlay" id="jss-offcanvas-overlay"></div>
        
        <div class="jss-offcanvas" id="jss-offcanvas">
            <div class="jss-offcanvas-header">
                <h3><?php _e('Filter', 'job-solutions-system'); ?></h3>
                <button type="button" class="jss-offcanvas-close" id="jss-close-offcanvas">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            
            <div class="jss-offcanvas-body" 
                 data-hierarchy='<?php echo esc_attr(json_encode($hierarchy_data)); ?>'
                 data-current='<?php echo esc_attr(json_encode($current_data)); ?>'>
                <?php if ($args['show_exam']): ?>
                <div class="jss-offcanvas-group">
                    <label class="jss-offcanvas-label"><?php _e('Exam', 'job-solutions-system'); ?></label>
                    <select class="jss-offcanvas-select" id="jss-mobile-exam-filter">
                        <option value=""><?php _e('All Exams', 'job-solutions-system'); ?></option>
                        <?php foreach ($exam_hierarchy as $parent_id => $data): ?>
                            <option value="<?php echo esc_attr($data['term']->slug); ?>" <?php selected($current['exam'], $data['term']->slug); ?>>
                                <?php echo esc_html($data['term']->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($args['show_edition']): ?>
                <div class="jss-offcanvas-group">
                    <label class="jss-offcanvas-label"><?php _e('Edition', 'job-solutions-system'); ?></label>
                    <select class="jss-offcanvas-select" id="jss-mobile-edition-filter">
                        <option value=""><?php _e('All', 'job-solutions-system'); ?></option>
                        <?php
                        if ($current['exam'] && isset($hierarchy_data[$current['exam']])) {
                            foreach ($hierarchy_data[$current['exam']] as $child) {
                                printf(
                                    '<option value="%s" %s>%s</option>',
                                    esc_attr($child['slug']),
                                    selected($current['edition'], $child['slug'], false),
                                    esc_html($child['name'])
                                );
                            }
                        }
                        ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($args['show_subject']): ?>
                <div class="jss-offcanvas-group">
                    <label class="jss-offcanvas-label"><?php _e('Subject', 'job-solutions-system'); ?></label>
                    <select class="jss-offcanvas-select" id="jss-mobile-subject-filter">
                        <option value=""><?php _e('All Subjects', 'job-solutions-system'); ?></option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo esc_attr($subject->slug); ?>" <?php selected($current['subject'], $subject->slug); ?>>
                                <?php echo esc_html($subject->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="jss-offcanvas-footer">
                <button type="button" class="jss-offcanvas-btn jss-offcanvas-apply" id="jss-mobile-filter-button">
                    <?php _e('Apply Filter', 'job-solutions-system'); ?>
                </button>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}