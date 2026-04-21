<?php
/**
 * Question Card Rendering - Matches parent plugin exactly
 * @package JobSolutionsClient
 * @version 1.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Render single question card from API data
 */
function jssc_render_question($question, $context = 'archive') {
    $number = isset($question['number']) ? $question['number'] : '';
    $question_text = isset($question['question']) ? $question['question'] : '';
    $answer = isset($question['answer']) ? (int) $question['answer'] : 0;
    $options = isset($question['options']) ? $question['options'] : [];
    $answer_mode = get_option('jssc_answer_mode', 'highlight');
    
    $labels = jssc_get_option_labels();
    
    // Determine if there's no correct answer
    $no_answer = ($answer === 0 || $answer > count($options));
    
    // Build answer text
    if ($no_answer) {
        $answer_text = __('সঠিক উত্তর অপশনে নেই।', 'job-solutions-client');
    } else {
        $correct_option = null;
        foreach ($options as $opt) {
            if ($opt['index'] == $answer) {
                $correct_option = $opt;
                break;
            }
        }
        $answer_text = $correct_option ? $correct_option['label'] . ') ' . strip_tags($correct_option['text']) : '';
    }
    
    $number_display = '';
    if (!empty($number) && is_numeric(trim($number))) {
        $number_display = trim($number) . '. ';
    }
    
    $allowed_html = jssc_allowed_html();
    
    ob_start();
    ?>
    <article class="jss-question-card" data-question-id="<?php echo esc_attr($question['id']); ?>" data-answer-mode="<?php echo esc_attr($answer_mode); ?>">
        <div class="jss-question-content">
            <span class="jss-question-number"><?php echo esc_html($number_display); ?></span>
            <span class="jss-question-label"><?php _e('প্রশ্নঃ', 'job-solutions-client'); ?></span>
            <span class="jss-question-text"><?php echo wp_kses($question_text, $allowed_html); ?></span>
        </div>
        
        <div class="jss-options" data-answer="<?php echo esc_attr($answer); ?>">
            <?php foreach ($options as $opt): ?>
                <div class="jss-option" data-option="<?php echo esc_attr($opt['index']); ?>">
                    <span class="jss-option-label"><?php echo esc_html($opt['label']); ?>)</span>
                    <span class="jss-option-text"><?php echo wp_kses($opt['text'], $allowed_html); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="jss-answer-section">
            <button type="button" class="jss-answer-btn" aria-expanded="false" 
                    data-no-answer="<?php echo $no_answer ? '1' : '0'; ?>"
                    data-mode="<?php echo esc_attr($answer_mode); ?>">
                <span class="jss-btn-text-show"><?php _e('উত্তর দেখুন', 'job-solutions-client'); ?></span>
                <span class="jss-btn-text-hide"><?php _e('উত্তর লুকান', 'job-solutions-client'); ?></span>
            </button>
            
            <?php 
            $show_answer_box = ($answer_mode === 'text') || $no_answer;
            ?>
            <?php if ($show_answer_box): ?>
            <div class="jss-answer-text <?php echo $no_answer ? 'jss-no-answer' : ''; ?>" aria-hidden="true">
                <span class="jss-answer-prefix"><?php _e('উত্তরঃ', 'job-solutions-client'); ?></span>
                <span class="jss-answer-value"><?php echo esc_html($answer_text); ?></span>
            </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

/**
 * Render questions list from API data
 */
function jssc_render_questions($questions, $pagination = []) {
    if (empty($questions)) {
        return '<div class="jss-no-results">' . __('কোনো প্রশ্ন পাওয়া যায়নি।', 'job-solutions-client') . '</div>';
    }
    
    // Get text settings
    $text_settings = get_option('jssc_style_text', []);
    $defaults = [
        'question_size' => '18',
        'question_weight' => '600',
        'option_size' => '15',
        'option_weight' => '400',
        'font_transform' => 'none',
        'toolbar_size' => '14',
    ];
    $text_settings = wp_parse_args($text_settings, $defaults);

    // Build inline styles
    $styles = sprintf(
        '--jss-q-size: %spx; --jss-q-weight: %s; --jss-opt-size: %spx; --jss-opt-weight: %s; --jss-text-transform: %s; --jss-toolbar-size: %spx;',
        esc_attr($text_settings['question_size']),
        esc_attr($text_settings['question_weight']),
        esc_attr($text_settings['option_size']),
        esc_attr($text_settings['option_weight']),
        esc_attr($text_settings['font_transform']),
        esc_attr($text_settings['toolbar_size'])
    );
    
    ob_start();
    ?>
    <div class="jss-questions-list" style="<?php echo $styles; ?>">
        <?php foreach ($questions as $question): ?>
            <?php echo jssc_render_question($question); ?>
        <?php endforeach; ?>
    </div>
    
    <?php
    // Pagination
    if (!empty($pagination) && $pagination['total_pages'] > 1) {
        $current_page = $pagination['current_page'];
        $total_pages = $pagination['total_pages'];
        
        echo '<nav class="jss-pagination">';
        
        // Previous
        if ($current_page > 1) {
            $prev_url = add_query_arg('paged', $current_page - 1);
            echo '<a href="' . esc_url($prev_url) . '" class="prev page-numbers">&laquo;</a>';
        }
        
        // Page numbers
        $start = max(1, $current_page - 2);
        $end = min($total_pages, $current_page + 2);
        
        if ($start > 1) {
            echo '<a href="' . esc_url(add_query_arg('paged', 1)) . '" class="page-numbers">1</a>';
            if ($start > 2) {
                echo '<span class="page-numbers dots">…</span>';
            }
        }
        
        for ($i = $start; $i <= $end; $i++) {
            if ($i == $current_page) {
                echo '<span class="page-numbers current">' . $i . '</span>';
            } else {
                echo '<a href="' . esc_url(add_query_arg('paged', $i)) . '" class="page-numbers">' . $i . '</a>';
            }
        }
        
        if ($end < $total_pages) {
            if ($end < $total_pages - 1) {
                echo '<span class="page-numbers dots">…</span>';
            }
            echo '<a href="' . esc_url(add_query_arg('paged', $total_pages)) . '" class="page-numbers">' . $total_pages . '</a>';
        }
        
        // Next
        if ($current_page < $total_pages) {
            $next_url = add_query_arg('paged', $current_page + 1);
            echo '<a href="' . esc_url($next_url) . '" class="next page-numbers">&raquo;</a>';
        }
        
        echo '</nav>';
    }
    
    return ob_get_clean();
}

/**
 * Render toolbar - matches parent plugin exactly
 */
function jssc_render_toolbar($args = [], $found_posts = 0, $total_posts = 0) {
    $defaults = [
        'show_exam' => true,
        'show_edition' => true,
        'show_subject' => true,
        'fixed_exam' => '',
        'fixed_edition' => '',
        'fixed_subject' => '',
        'exams' => [],
        'subjects' => [],
    ];
    
    $args = wp_parse_args($args, $defaults);
    $current = jssc_get_current_filters();
    
    if ($args['fixed_exam']) $current['exam'] = $args['fixed_exam'];
    if ($args['fixed_edition']) $current['edition'] = $args['fixed_edition'];
    if ($args['fixed_subject']) $current['subject'] = $args['fixed_subject'];
    
    // Build hierarchy data for JavaScript
    $hierarchy_data = jssc_build_exam_hierarchy($args['exams']);
    
    $current_data = [
        'exam' => $current['exam'],
        'edition' => $current['edition'],
        'subject' => $current['subject'],
    ];
    
    // SVG icons
    $eye_open_svg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3" fill="none"/><circle cx="14" cy="10" r="0.8" fill="currentColor"/></svg>';
    
    $eye_closed_svg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3" fill="currentColor" stroke="none"/><line x1="2.5" y1="2.5" x2="21.5" y2="21.5"/></svg>';
    
    // Get text settings for toolbar
    $text_settings = get_option('jssc_style_text', []);
    $toolbar_size = isset($text_settings['toolbar_size']) ? $text_settings['toolbar_size'] : '14';
    $toolbar_style = sprintf('--jss-toolbar-size: %spx;', esc_attr($toolbar_size));

    ob_start();
    ?>
    <!-- Desktop Toolbar -->
    <div class="jss-toolbar jss-toolbar-desktop" 
         style="<?php echo $toolbar_style; ?>"
         data-hierarchy='<?php echo esc_attr(json_encode($hierarchy_data)); ?>'
         data-current='<?php echo esc_attr(json_encode($current_data)); ?>'>
        <div class="jss-toolbar-inner">
            <div class="jss-toolbar-filters">
                <?php if ($args['show_exam']): ?>
                <div class="jss-filter-group">
                    <label class="jss-filter-label"><?php _e('Exam', 'job-solutions-client'); ?></label>
                    <select class="jss-filter-select" id="jss-exam-filter" data-filter="exam">
                        <option value=""><?php _e('All Exams', 'job-solutions-client'); ?></option>
                        <?php foreach ($args['exams'] as $exam): ?>
                            <option value="<?php echo esc_attr($exam['slug']); ?>" <?php selected($current['exam'], $exam['slug']); ?>>
                                <?php echo esc_html($exam['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($args['show_edition']): ?>
                <div class="jss-filter-group">
                    <label class="jss-filter-label"><?php _e('Edition', 'job-solutions-client'); ?></label>
                    <select class="jss-filter-select" id="jss-edition-filter" data-filter="edition">
                        <option value=""><?php _e('All', 'job-solutions-client'); ?></option>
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
                    <label class="jss-filter-label"><?php _e('Subject', 'job-solutions-client'); ?></label>
                    <select class="jss-filter-select" id="jss-subject-filter" data-filter="subject">
                        <option value=""><?php _e('All Subjects', 'job-solutions-client'); ?></option>
                        <?php foreach ($args['subjects'] as $subject): ?>
                            <option value="<?php echo esc_attr($subject['slug']); ?>" <?php selected($current['subject'], $subject['slug']); ?>>
                                <?php echo esc_html($subject['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="jss-filter-group jss-filter-group-btn">
                    <label class="jss-filter-label jss-filter-label-spacer">&nbsp;</label>
                    <button type="button" class="jss-filter-btn" id="jss-filter-button">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                        <?php _e('Filter', 'job-solutions-client'); ?>
                    </button>
                </div>
            </div>
            
            <div class="jss-toolbar-right">
                <div class="jss-toolbar-results">
                    <?php
                    printf(
                        __('Showing <strong>%s</strong> results of <strong>%s</strong>', 'job-solutions-client'),
                        number_format_i18n($found_posts),
                        number_format_i18n($total_posts)
                    );
                    ?>
                </div>
                
                <button type="button" class="jss-toggle-all-btn" id="jss-toggle-all-answers" title="<?php esc_attr_e('Show/Hide All Answers', 'job-solutions-client'); ?>">
                    <span class="jss-toggle-show"><?php echo $eye_open_svg; ?></span>
                    <span class="jss-toggle-hide"><?php echo $eye_closed_svg; ?></span>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Mobile Toolbar -->
    <div class="jss-toolbar-mobile" style="<?php echo $toolbar_style; ?>">
        <div class="jss-mobile-bar">
            <button type="button" class="jss-mobile-filter-btn" id="jss-open-offcanvas">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                <?php _e('Filter', 'job-solutions-client'); ?>
            </button>
            
            <div class="jss-mobile-right">
                <span class="jss-mobile-results">
                    <?php
                    printf(
                        __('Showing <strong>%s</strong> of <strong>%s</strong>', 'job-solutions-client'),
                        number_format_i18n($found_posts),
                        number_format_i18n($total_posts)
                    );
                    ?>
                </span>
                <button type="button" class="jss-mobile-toggle-btn" id="jss-mobile-toggle-answers" title="<?php esc_attr_e('Show/Hide All Answers', 'job-solutions-client'); ?>">
                    <span class="jss-toggle-show"><?php echo $eye_open_svg; ?></span>
                    <span class="jss-toggle-hide"><?php echo $eye_closed_svg; ?></span>
                </button>
            </div>
        </div>
        
        <div class="jss-offcanvas-overlay" id="jss-offcanvas-overlay"></div>
        
        <div class="jss-offcanvas" id="jss-offcanvas">
            <div class="jss-offcanvas-header">
                <h3><?php _e('Filter', 'job-solutions-client'); ?></h3>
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
                    <label class="jss-offcanvas-label"><?php _e('Exam', 'job-solutions-client'); ?></label>
                    <select class="jss-offcanvas-select" id="jss-mobile-exam-filter">
                        <option value=""><?php _e('All Exams', 'job-solutions-client'); ?></option>
                        <?php foreach ($args['exams'] as $exam): ?>
                            <option value="<?php echo esc_attr($exam['slug']); ?>" <?php selected($current['exam'], $exam['slug']); ?>>
                                <?php echo esc_html($exam['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($args['show_edition']): ?>
                <div class="jss-offcanvas-group">
                    <label class="jss-offcanvas-label"><?php _e('Edition', 'job-solutions-client'); ?></label>
                    <select class="jss-offcanvas-select" id="jss-mobile-edition-filter">
                        <option value=""><?php _e('All', 'job-solutions-client'); ?></option>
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
                    <label class="jss-offcanvas-label"><?php _e('Subject', 'job-solutions-client'); ?></label>
                    <select class="jss-offcanvas-select" id="jss-mobile-subject-filter">
                        <option value=""><?php _e('All Subjects', 'job-solutions-client'); ?></option>
                        <?php foreach ($args['subjects'] as $subject): ?>
                            <option value="<?php echo esc_attr($subject['slug']); ?>" <?php selected($current['subject'], $subject['slug']); ?>>
                                <?php echo esc_html($subject['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="jss-offcanvas-footer">
                <button type="button" class="jss-offcanvas-btn jss-offcanvas-apply" id="jss-mobile-filter-button">
                    <?php _e('Apply Filter', 'job-solutions-client'); ?>
                </button>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
