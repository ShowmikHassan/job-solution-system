<?php
/**
 * Admin Columns with Quick Edit Support
 * @package JobSolutionsSystem
 * @version 3.0.0
 */

if (!defined('ABSPATH')) exit;

// Register custom columns
add_filter('manage_' . jss_cpt_key() . '_posts_columns', function($columns) {
    $new_columns = [];
    
    foreach ($columns as $key => $value) {
        if ($key === 'title') {
            $new_columns[$key] = $value;
            $new_columns['jss_number'] = __('No.', 'job-solutions-system');
            $new_columns['jss_question'] = __('Question', 'job-solutions-system');
            $new_columns['jss_sync_status'] = __('Sync', 'job-solutions-system');
        } elseif ($key === 'date') {
            $new_columns['jss_answer'] = __('Answer', 'job-solutions-system');
            $new_columns[$key] = $value;
        } else {
            $new_columns[$key] = $value;
        }
    }
    
    return $new_columns;
});

// Render column content
add_action('manage_' . jss_cpt_key() . '_posts_custom_column', function($column, $post_id) {
    $colors = jss_get_option_colors();
    $labels = jss_get_option_labels();
    
    switch ($column) {
        case 'jss_number':
            echo esc_html(get_post_meta($post_id, 'number', true) ?: '-');
            break;
        case 'jss_question':
            echo esc_html(jss_truncate_text(strip_tags(get_post_meta($post_id, 'question', true)), 15));
            break;
        case 'jss_sync_status':
            $is_synced = get_post_meta($post_id, '_jss_synced', true);
            if ($is_synced) {
                echo '<span class="dashicons dashicons-yes-alt jss-sync-yes"></span>';
            } else {
                echo '<span class="dashicons dashicons-dismiss jss-sync-no"></span>';
            }
            break;
        case 'jss_answer':
            $answer = (int) get_post_meta($post_id, 'answer', true);
            if ($answer > 0 && $answer <= 5) {
                $color = $colors[$answer];
                printf(
                    '<span class="jss-answer-badge" style="background-color: %s;">%s</span>',
                    esc_attr($color),
                    esc_html($labels[$answer - 1])
                );
            } else {
                echo '<span class="jss-no-answer-badge">-</span>';
            }
            break;
    }
}, 10, 2);

// Make columns sortable
add_filter('manage_edit-' . jss_cpt_key() . '_sortable_columns', function($columns) {
    $columns['jss_number'] = 'jss_number';
    return $columns;
});

// Handle sorting
add_action('pre_get_posts', function($query) {
    if (!is_admin() || !$query->is_main_query()) return;
    if ($query->get('post_type') !== jss_cpt_key()) return;
    
    if ($query->get('orderby') === 'jss_number') {
        $query->set('meta_key', 'number');
        $query->set('orderby', 'meta_value_num');
    }
});

// Admin filters
add_action('restrict_manage_posts', function($post_type) {
    if ($post_type !== jss_cpt_key()) return;
    
    wp_dropdown_categories([
        'show_option_all' => __('All Exams', 'job-solutions-system'),
        'taxonomy' => jss_tax_exam(),
        'name' => jss_tax_exam(),
        'selected' => $_GET[jss_tax_exam()] ?? '',
        'hierarchical' => true,
        'depth' => 2,
        'show_count' => true,
        'value_field' => 'slug',
    ]);
    
    wp_dropdown_categories([
        'show_option_all' => __('All Subjects', 'job-solutions-system'),
        'taxonomy' => jss_tax_subject(),
        'name' => jss_tax_subject(),
        'selected' => $_GET[jss_tax_subject()] ?? '',
        'hierarchical' => true,
        'show_count' => true,
        'value_field' => 'slug',
    ]);
});

// Quick Edit fields
add_action('quick_edit_custom_box', function($column_name, $post_type) {
    if ($post_type !== jss_cpt_key()) return;
    if ($column_name !== 'jss_number') return;
    
    $labels = jss_get_option_labels();
    ?>
    <fieldset class="inline-edit-col-right jss-quick-edit">
        <div class="inline-edit-col">
            <h4><?php _e('Question Data', 'job-solutions-system'); ?></h4>
            
            <label class="inline-edit-group">
                <span class="title"><?php _e('Number', 'job-solutions-system'); ?></span>
                <input type="text" name="jss_number" class="jss-qe-number" style="width:80px;">
            </label>
            
            <label class="inline-edit-group" style="display:block;margin-top:10px;">
                <span class="title"><?php _e('Question', 'job-solutions-system'); ?></span>
                <textarea name="jss_question" class="jss-qe-question" rows="3" style="width:100%;"></textarea>
            </label>
            
            <?php for ($i = 1; $i <= 5; $i++): ?>
            <label class="inline-edit-group" style="display:block;margin-top:5px;">
                <span class="title"><?php printf(__('Option %d (%s)', 'job-solutions-system'), $i, $labels[$i-1]); ?></span>
                <input type="text" name="jss_option<?php echo $i; ?>" class="jss-qe-option<?php echo $i; ?>" style="width:100%;">
            </label>
            <?php endfor; ?>
            
            <label class="inline-edit-group" style="display:block;margin-top:10px;">
                <span class="title"><?php _e('Answer', 'job-solutions-system'); ?></span>
                <select name="jss_answer" class="jss-qe-answer">
                    <option value="0"><?php _e('No correct answer', 'job-solutions-system'); ?></option>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <option value="<?php echo $i; ?>"><?php echo $i . ' - ' . $labels[$i-1]; ?></option>
                    <?php endfor; ?>
                </select>
            </label>
        </div>
    </fieldset>
    <?php
}, 10, 2);

// Hidden data for Quick Edit
add_filter('post_row_actions', function($actions, $post) {
    if ($post->post_type !== jss_cpt_key()) return $actions;
    
    $number = get_post_meta($post->ID, 'number', true);
    $question = get_post_meta($post->ID, 'question', true);
    $answer = get_post_meta($post->ID, 'answer', true);
    
    echo '<span class="hidden jss-qe-data-number">' . esc_html($number) . '</span>';
    echo '<span class="hidden jss-qe-data-question">' . esc_html(strip_tags($question)) . '</span>';
    
    for ($i = 1; $i <= 5; $i++) {
        $opt = get_post_meta($post->ID, "option{$i}", true);
        echo '<span class="hidden jss-qe-data-option' . $i . '">' . esc_html(strip_tags($opt)) . '</span>';
    }
    
    echo '<span class="hidden jss-qe-data-answer">' . esc_html($answer) . '</span>';
    
    return $actions;
}, 10, 2);

// Quick Edit JS
add_action('admin_footer-edit.php', function() {
    global $post_type;
    if ($post_type !== jss_cpt_key()) return;
    ?>
    <script>
    jQuery(function($) {
        var wp_inline_edit = inlineEditPost.edit;
        
        inlineEditPost.edit = function(id) {
            wp_inline_edit.apply(this, arguments);
            
            var post_id = 0;
            if (typeof(id) == 'object') {
                post_id = parseInt(this.getId(id));
            }
            
            if (post_id > 0) {
                var row = $('#post-' + post_id);
                var editRow = $('#edit-' + post_id);
                
                editRow.find('.jss-qe-number').val(row.find('.jss-qe-data-number').text());
                editRow.find('.jss-qe-question').val(row.find('.jss-qe-data-question').text());
                editRow.find('.jss-qe-option1').val(row.find('.jss-qe-data-option1').text());
                editRow.find('.jss-qe-option2').val(row.find('.jss-qe-data-option2').text());
                editRow.find('.jss-qe-option3').val(row.find('.jss-qe-data-option3').text());
                editRow.find('.jss-qe-option4').val(row.find('.jss-qe-data-option4').text());
                editRow.find('.jss-qe-option5').val(row.find('.jss-qe-data-option5').text());
                editRow.find('.jss-qe-answer').val(row.find('.jss-qe-data-answer').text());
            }
        };
    });
    </script>
    <?php
});

// Save Quick Edit
add_action('save_post_' . jss_cpt_key(), function($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    
    // Only process if quick edit (no nonce from meta box)
    if (isset($_POST['jss_number']) && !isset($_POST['jss_question_nonce'])) {
        update_post_meta($post_id, 'number', sanitize_text_field($_POST['jss_number']));
        
        if (isset($_POST['jss_question'])) {
            update_post_meta($post_id, 'question', sanitize_textarea_field($_POST['jss_question']));
        }
        
        for ($i = 1; $i <= 5; $i++) {
            if (isset($_POST["jss_option{$i}"])) {
                update_post_meta($post_id, "option{$i}", sanitize_text_field($_POST["jss_option{$i}"]));
            }
        }
        
        if (isset($_POST['jss_answer'])) {
            update_post_meta($post_id, 'answer', intval($_POST['jss_answer']));
        }
    }
}, 5);

// Admin styles
add_action('admin_head', function() {
    global $pagenow, $post_type;
    if ($pagenow !== 'edit.php' || $post_type !== jss_cpt_key()) return;
    ?>
    <style>
        .column-jss_number { width: 60px !important; }
        
        /* Sync Column */
        th.column-jss_sync_status, 
        td.column-jss_sync_status { 
            width: 60px; 
            text-align: center !important; 
        }
        .jss-sync-yes, .jss-sync-no {
            display: inline-block;
            margin: 0 auto;
        }
        
        .column-jss_question { width: 30%; }
        
        /* Answer Column */
        th.column-jss_answer,
        td.column-jss_answer { 
            width: 80px; 
            text-align: center !important; 
        }
        
        .jss-answer-badge { 
            color: #fff; 
            padding: 4px 12px; 
            border-radius: 4px; 
            font-weight: 600;
            display: inline-block;
            margin: 0 auto; /* Center the badge itself */
        }
        .jss-no-answer-badge {
            color: #999;
            font-weight: 600;
            display: block;
            text-align: center;
        }
        
        .jss-sync-yes { color: #10b981; font-size: 24px; width: 24px; height: 24px; }
        .jss-sync-no { color: #ff0000; font-size: 20px; width: 20px; height: 20px; }
        
        .jss-quick-edit .inline-edit-col { padding: 10px; }
        .jss-quick-edit .title { display: block; margin-bottom: 5px; font-weight: 600; }
        .hidden { display: none !important; }
    </style>
    <?php
});
