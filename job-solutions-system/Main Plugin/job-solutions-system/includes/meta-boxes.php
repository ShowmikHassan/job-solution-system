<?php
/**
 * Meta Boxes with WYSIWYG Editors
 * @package JobSolutionsSystem
 * @version 3.1.0
 */

if (!defined('ABSPATH')) exit;

add_action('add_meta_boxes', function() {
    add_meta_box(
        'jss_question_data',
        __('Question Data', 'job-solutions-system'),
        'jss_render_question_meta_box',
        jss_cpt_key(),
        'normal',
        'high'
    );
});

function jss_render_question_meta_box($post) {
    wp_nonce_field('jss_save_question_data', 'jss_question_nonce');
    
    $number = get_post_meta($post->ID, 'number', true);
    $question = get_post_meta($post->ID, 'question', true);
    $answer = get_post_meta($post->ID, 'answer', true);
    
    $labels = ['ক', 'খ', 'গ', 'ঘ', 'ঙ'];
    $colors = jss_get_option_colors();
    ?>
    
    <div class="jss-meta-box">
        <!-- Number Field -->
        <div class="jss-field">
            <label for="jss_number">
                <strong><?php _e('Number', 'job-solutions-system'); ?></strong>
                <span class="jss-required">*</span>
            </label>
            <p class="jss-field-hint"><?php _e('Question number (numeric only)', 'job-solutions-system'); ?></p>
            <input type="text" id="jss_number" name="jss_number" value="<?php echo esc_attr($number); ?>" class="jss-number-input">
        </div>
        
        <!-- Question Field with WYSIWYG -->
        <div class="jss-field jss-field-wide">
            <label for="jss_question_editor">
                <strong><?php _e('Question', 'job-solutions-system'); ?></strong>
                <span class="jss-required">*</span>
            </label>
            <p class="jss-field-hint"><?php _e('Enter the question. Use Add Media to insert images.', 'job-solutions-system'); ?></p>
            <?php
            wp_editor($question, 'jss_question_editor', [
                'textarea_name' => 'jss_question',
                'textarea_rows' => 5,
                'media_buttons' => true,
                'teeny' => false,
                'quicktags' => true,
                'tinymce' => [
                    'toolbar1' => 'bold,italic,underline,|,bullist,numlist,|,link,unlink,|,wp_adv',
                    'toolbar2' => 'strikethrough,hr,forecolor,|,pastetext,removeformat,|,charmap,|,undo,redo',
                ],
            ]);
            ?>
        </div>
        
        <!-- Options - Single Column Layout (1 per row) -->
        <div class="jss-options-container">
            <h3 class="jss-options-title"><?php _e('Answer Options', 'job-solutions-system'); ?></h3>
            <?php for ($i = 1; $i <= 5; $i++): 
                $opt_value = get_post_meta($post->ID, "option{$i}", true);
                $color = $colors[$i];
                $is_optional = ($i === 5);
            ?>
            <div class="jss-option-field" style="border-left-color: <?php echo $color; ?>;">
                <label for="jss_option<?php echo $i; ?>_editor">
                    <strong><?php printf(__('Option %d (%s)', 'job-solutions-system'), $i, $labels[$i-1]); ?></strong>
                    <?php if ($is_optional): ?>
                        <span class="jss-optional">(<?php _e('optional', 'job-solutions-system'); ?>)</span>
                    <?php endif; ?>
                </label>
                <?php
                wp_editor($opt_value, "jss_option{$i}_editor", [
                    'textarea_name' => "jss_option{$i}",
                    'textarea_rows' => 3,
                    'media_buttons' => true,
                    'teeny' => true,
                    'quicktags' => ['buttons' => 'strong,em,link,img'],
                    'tinymce' => [
                        'toolbar1' => 'bold,italic,underline,link,unlink',
                        'toolbar2' => '',
                    ],
                ]);
                ?>
            </div>
            <?php endfor; ?>
        </div>
        
        <!-- Answer Selection -->
        <div class="jss-field">
            <label for="jss_answer">
                <strong><?php _e('Correct Answer', 'job-solutions-system'); ?></strong>
                <span class="jss-required">*</span>
            </label>
            <p class="jss-field-hint"><?php _e('Select the correct option. Choose "No correct answer" if none applies.', 'job-solutions-system'); ?></p>
            <select id="jss_answer" name="jss_answer" class="jss-answer-select">
                <option value="0" <?php selected($answer, 0); ?>><?php _e('No correct answer (সঠিক উত্তর অপশনে নেই)', 'job-solutions-system'); ?></option>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                <option value="<?php echo $i; ?>" <?php selected($answer, $i); ?>>
                    <?php echo $i . ' - ' . $labels[$i-1]; ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    
    <style>
        .jss-meta-box { padding: 0; }
        .jss-field { padding: 15px 0; border-bottom: 1px solid #eee; }
        .jss-field:last-child { border-bottom: none; }
        .jss-field label { display: block; margin-bottom: 5px; }
        .jss-field-hint { color: #666; font-size: 12px; margin: 0 0 8px 0; }
        .jss-required { color: #d63638; }
        .jss-optional { color: #999; font-weight: normal; font-size: 12px; }
        .jss-number-input { width: 100px; padding: 8px; font-size: 16px; }
        
        /* Single Column Options Layout */
        .jss-options-container { 
            padding: 15px 0; 
            border-bottom: 1px solid #eee;
        }
        .jss-options-title {
            margin: 0 0 15px 0;
            padding: 0;
            font-size: 14px;
            font-weight: 600;
            color: #1d2327;
        }
        .jss-option-field { 
            border-left: 4px solid #ccc; 
            padding-left: 15px; 
            margin-bottom: 20px;
        }
        .jss-option-field:last-child {
            margin-bottom: 0;
        }
        .jss-option-field label { 
            margin-bottom: 8px; 
            display: block; 
        }
        
        .jss-answer-select { min-width: 300px; padding: 10px; font-size: 14px; }
        .jss-field-wide { padding: 15px 0; }
        #jss_question_data .inside { padding: 15px; margin: 0; }
    </style>
    <?php
}

add_action('save_post', function($post_id, $post, $update) {
    // Skip if not our post type
    if ($post->post_type !== jss_cpt_key()) {
        return;
    }
    
    // Skip if no nonce
    if (!isset($_POST['jss_question_nonce'])) {
        return;
    }
    
    // Verify nonce
    if (!wp_verify_nonce($_POST['jss_question_nonce'], 'jss_save_question_data')) {
        return;
    }
    
    // Skip autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Check permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    // Prevent infinite loop - use a static flag
    static $is_saving = false;
    if ($is_saving) {
        return;
    }
    $is_saving = true;
    
    $allowed_html = jss_allowed_html();
    
    // Save number
    if (isset($_POST['jss_number'])) {
        $number = sanitize_text_field($_POST['jss_number']);
        update_post_meta($post_id, 'number', $number);
    }
    
    // Save question (allow HTML)
    if (isset($_POST['jss_question'])) {
        $question = wp_kses($_POST['jss_question'], $allowed_html);
        update_post_meta($post_id, 'question', $question);
    }
    
    // Save options (allow HTML)
    for ($i = 1; $i <= 5; $i++) {
        if (isset($_POST["jss_option{$i}"])) {
            $option = wp_kses($_POST["jss_option{$i}"], $allowed_html);
            update_post_meta($post_id, "option{$i}", $option);
        }
    }
    
    // Save answer
    if (isset($_POST['jss_answer'])) {
        $answer = intval($_POST['jss_answer']);
        if ($answer >= 0 && $answer <= 5) {
            update_post_meta($post_id, 'answer', $answer);
        }
    }
    
    // Update post title from question (without triggering another save)
    $question = get_post_meta($post_id, 'question', true);
    if (!empty($question)) {
        $new_title = jss_truncate_text(strip_tags($question), 12);
        if ($post->post_title !== $new_title) {
            global $wpdb;
            $wpdb->update(
                $wpdb->posts,
                ['post_title' => $new_title],
                ['ID' => $post_id],
                ['%s'],
                ['%d']
            );
            clean_post_cache($post_id);
        }
    }
    
    $is_saving = false;
}, 10, 3);
