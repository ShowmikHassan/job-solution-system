<?php
/**
 * Question Card Rendering - Supports highlight and text modes
 * @package JobSolutionsSystem
 * @version 3.3.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Render single question card
 */
function jss_render_question($post_id, $context = 'archive') {
    $number = get_post_meta($post_id, 'number', true);
    $question = get_post_meta($post_id, 'question', true);
    $answer = (int) get_post_meta($post_id, 'answer', true);
    $answer_mode = get_option('jss_answer_mode', 'highlight');
    
    $labels = jss_get_option_labels();
    $options = [];
    
    for ($i = 1; $i <= 4; $i++) {
        $option_value = get_post_meta($post_id, "option{$i}", true);
        $options[$i] = $option_value;
    }
    
    $option5 = get_post_meta($post_id, 'option5', true);
    if ($option5 !== '' && $option5 !== null && strlen(trim(strip_tags($option5))) > 0) {
        $options[5] = $option5;
    }
    
    // Determine if there's no correct answer (answer=0 or invalid)
    $no_answer = ($answer === 0 || $answer > 5 || !isset($options[$answer]));
    
    // Build answer text for text mode or no-answer cases
    if ($no_answer) {
        $answer_text = __('সঠিক উত্তর অপশনে নেই।', 'job-solutions-system');
    } else {
        // Get the correct option text with label
        $answer_text = $labels[$answer - 1] . ') ' . strip_tags($options[$answer]);
    }
    
    $number_display = '';
    if (!empty($number) && is_numeric(trim($number))) {
        $number_display = trim($number) . '. ';
    }
    
    $allowed_html = jss_allowed_html();
    
    ob_start();
    ?>
    <article class="jss-question-card" data-question-id="<?php echo esc_attr($post_id); ?>" data-answer-mode="<?php echo esc_attr($answer_mode); ?>">
        <div class="jss-question-content">
            <span class="jss-question-number"><?php echo esc_html($number_display); ?></span>
            <span class="jss-question-label"><?php _e('প্রশ্নঃ', 'job-solutions-system'); ?></span>
            <span class="jss-question-text"><?php echo wp_kses($question, $allowed_html); ?></span>
        </div>
        
        <div class="jss-options" data-answer="<?php echo esc_attr($answer); ?>">
            <?php foreach ($options as $index => $text): ?>
                <div class="jss-option" data-option="<?php echo esc_attr($index); ?>">
                    <span class="jss-option-label"><?php echo esc_html($labels[$index - 1]); ?>)</span>
                    <span class="jss-option-text"><?php echo wp_kses($text, $allowed_html); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="jss-answer-section">
            <button type="button" class="jss-answer-btn" aria-expanded="false" 
                    data-no-answer="<?php echo $no_answer ? '1' : '0'; ?>"
                    data-mode="<?php echo esc_attr($answer_mode); ?>">
                <span class="jss-btn-text-show"><?php _e('উত্তর দেখুন', 'job-solutions-system'); ?></span>
                <span class="jss-btn-text-hide"><?php _e('উত্তর লুকান', 'job-solutions-system'); ?></span>
            </button>
            
            <?php 
            // Show answer text box in these cases:
            // 1. Text mode - always show (for all questions)
            // 2. Highlight mode - only when no_answer is true
            $show_answer_box = ($answer_mode === 'text') || $no_answer;
            ?>
            <?php if ($show_answer_box): ?>
            <div class="jss-answer-text <?php echo $no_answer ? 'jss-no-answer' : ''; ?>" aria-hidden="true">
                <span class="jss-answer-prefix"><?php _e('উত্তরঃ', 'job-solutions-system'); ?></span>
                <span class="jss-answer-value"><?php echo esc_html($answer_text); ?></span>
            </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

/**
 * Render questions list
 */
function jss_render_questions($query) {
    if (!$query->have_posts()) {
        return '<div class="jss-no-results">' . __('কোনো প্রশ্ন পাওয়া যায়নি।', 'job-solutions-system') . '</div>';
    }
    
    // Get text settings
    $text_settings = get_option('jss_style_text', []);
    $defaults = [
        'question_size' => '18',
        'question_weight' => '600',
        'option_size' => '15',
        'option_weight' => '400',
        'font_transform' => 'none',
    ];
    $text_settings = wp_parse_args($text_settings, $defaults);
    
    // Build inline styles
    $styles = sprintf(
        '--jss-q-size: %spx; --jss-q-weight: %s; --jss-opt-size: %spx; --jss-opt-weight: %s; --jss-text-transform: %s;',
        esc_attr($text_settings['question_size']),
        esc_attr($text_settings['question_weight']),
        esc_attr($text_settings['option_size']),
        esc_attr($text_settings['option_weight']),
        esc_attr($text_settings['font_transform'])
    );
    
    ob_start();
    ?>
    <div class="jss-questions-list" style="<?php echo $styles; ?>">
        <?php
        while ($query->have_posts()) {
            $query->the_post();
            echo jss_render_question(get_the_ID());
        }
        wp_reset_postdata();
        ?>
    </div>
    
    <?php
    $total_pages = $query->max_num_pages;
    if ($total_pages > 1) {
        echo '<nav class="jss-pagination">';
        echo paginate_links([
            'total' => $total_pages,
            'current' => max(1, get_query_var('paged')),
            'prev_text' => '&laquo;',
            'next_text' => '&raquo;',
            'mid_size' => 2,
            'total' => $total_pages,
            'current' => max(1, get_query_var('paged')),
            'prev_text' => '&laquo;',
            'next_text' => '&raquo;',
            'mid_size' => 2,
            'add_args' => array_filter(array_diff_key($_GET, array_flip(['paged', 'page']))), // Preserve params except pagination
        ]);
        echo '</nav>';
    }
    
    return ob_get_clean();
}
