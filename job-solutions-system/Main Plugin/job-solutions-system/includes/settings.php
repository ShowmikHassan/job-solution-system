<?php
/**
 * Settings Page - Modern Dashboard Layout
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

add_action('admin_init', function() {
    register_setting('jss_settings', 'jss_answer_mode');
    register_setting('jss_settings', 'jss_items_per_page');
    register_setting('jss_style_settings', 'jss_style_colors');
    register_setting('jss_style_settings', 'jss_style_text');
});

function jss_render_settings_page() {
    // Remove all notices to prevent them from breaking the custom layout
    remove_all_actions('admin_notices');
    remove_all_actions('all_admin_notices');

    $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
    $api_enabled = file_exists(JSS_PLUGIN_DIR . 'includes/api/settings-api.php');
    
    // Get stats for dashboard
    $total_questions = wp_count_posts(jss_cpt_key());
    $total_count = ($total_questions->publish ?? 0) + ($total_questions->draft ?? 0);
    $exam_count = wp_count_terms(['taxonomy' => jss_tax_exam(), 'hide_empty' => false]);
    $subject_count = wp_count_terms(['taxonomy' => jss_tax_subject(), 'hide_empty' => false]);
    ?>
    <div class="wrap jss-settings-wrap">
        <div class="jss-dashboard">
            <!-- Sidebar Navigation -->
            <aside class="jss-sidebar">
                <div class="jss-sidebar-inner">
                    <div class="jss-sidebar-header">
                        <div class="jss-sidebar-logo">
                            <span class="dashicons dashicons-welcome-learn-more"></span>
                        </div>
                        <h2 class="jss-sidebar-title"><?php _e('Job Solutions', 'job-solutions-system'); ?></h2>
                        <span class="jss-sidebar-version">v<?php echo JSS_VERSION; ?></span>
                    </div>
                    
                    <nav class="jss-nav">
                        <a href="<?php echo admin_url('edit.php?post_type=' . jss_cpt_key() . '&page=jss-settings&tab=general'); ?>" 
                           class="jss-nav-item <?php echo $current_tab === 'general' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-admin-settings"></span>
                            <?php _e('General', 'job-solutions-system'); ?>
                        </a>
                        <a href="<?php echo admin_url('edit.php?post_type=' . jss_cpt_key() . '&page=jss-settings&tab=style'); ?>" 
                           class="jss-nav-item <?php echo $current_tab === 'style' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-art"></span>
                            <?php _e('Colors & Style', 'job-solutions-system'); ?>
                        </a>
                        
                        <div class="jss-nav-divider"></div>
                        
                        <a href="<?php echo admin_url('edit.php?post_type=' . jss_cpt_key() . '&page=jss-settings&tab=import'); ?>" 
                           class="jss-nav-item <?php echo $current_tab === 'import' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-upload"></span>
                            <?php _e('Import Questions', 'job-solutions-system'); ?>
                        </a>
                        <a href="<?php echo admin_url('edit.php?post_type=' . jss_cpt_key() . '&page=jss-settings&tab=delete'); ?>" 
                           class="jss-nav-item <?php echo $current_tab === 'delete' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-trash"></span>
                            <?php _e('Bulk Delete', 'job-solutions-system'); ?>
                        </a>
                        
                        <?php if ($api_enabled): ?>
                        <div class="jss-nav-divider"></div>
                        
                        <a href="<?php echo admin_url('edit.php?post_type=' . jss_cpt_key() . '&page=jss-settings&tab=api'); ?>" 
                           class="jss-nav-item <?php echo $current_tab === 'api' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-rest-api"></span>
                            <?php _e('API Provider', 'job-solutions-system'); ?>
                        </a>
                        <a href="<?php echo admin_url('edit.php?post_type=' . jss_cpt_key() . '&page=jss-settings&tab=analytics'); ?>" 
                           class="jss-nav-item <?php echo $current_tab === 'analytics' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-chart-area"></span>
                            <?php _e('Analytics', 'job-solutions-system'); ?>
                        </a>
                        <?php endif; ?>
                    </nav>
                </div>
            </aside>
            
            <!-- Main Content -->
            <main class="jss-main-content">
                <?php if ($current_tab === 'general'): ?>
                    <!-- Stats Cards -->
                    <div class="jss-stats-grid">
                        <div class="jss-stat-card">
                            <div class="jss-stat-icon jss-stat-icon-purple">
                                <span class="dashicons dashicons-editor-help"></span>
                            </div>
                            <div class="jss-stat-content">
                                <h3><?php echo number_format_i18n($total_count); ?></h3>
                                <p><?php _e('Total Questions', 'job-solutions-system'); ?></p>
                            </div>
                        </div>
                        <div class="jss-stat-card">
                            <div class="jss-stat-icon jss-stat-icon-blue">
                                <span class="dashicons dashicons-clipboard"></span>
                            </div>
                            <div class="jss-stat-content">
                                <h3><?php echo is_wp_error($exam_count) ? 0 : number_format_i18n($exam_count); ?></h3>
                                <p><?php _e('Exams', 'job-solutions-system'); ?></p>
                            </div>
                        </div>
                        <div class="jss-stat-card">
                            <div class="jss-stat-icon jss-stat-icon-green">
                                <span class="dashicons dashicons-book"></span>
                            </div>
                            <div class="jss-stat-content">
                                <h3><?php echo is_wp_error($subject_count) ? 0 : number_format_i18n($subject_count); ?></h3>
                                <p><?php _e('Subjects', 'job-solutions-system'); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php 
                switch ($current_tab) {
                    case 'general':
                        jss_render_general_tab();
                        break;
                    case 'style':
                        jss_render_style_tab();
                        break;
                    case 'import':
                        jss_render_import_tab();
                        break;
                    case 'delete':
                        jss_render_delete_tab();
                        break;
                    case 'api':
                        if ($api_enabled && function_exists('jss_render_api_provider_tab')) {
                            jss_render_api_provider_tab();
                        } else {
                            jss_render_api_coming_soon();
                        }
                        break;
                    case 'analytics':
                        if ($api_enabled && function_exists('jss_render_analytics_tab')) {
                            jss_render_analytics_tab();
                        } else {
                            jss_render_api_coming_soon();
                        }
                        break;
                    default:
                        jss_render_general_tab();
                }
                ?>
            </main>
        </div>
    </div>
    <?php
}

function jss_render_api_coming_soon() {
    ?>
    <div class="jss-card">
        <div class="jss-card-body" style="text-align: center; padding: 80px 40px;">
            <div style="font-size: 72px; margin-bottom: 24px;">🚀</div>
            <h2 style="margin: 0 0 12px; font-size: 24px; color: #1f2937;"><?php _e('API Features Coming Soon', 'job-solutions-system'); ?></h2>
            <p style="color: #6b7280; max-width: 500px; margin: 0 auto; font-size: 16px; line-height: 1.6;">
                <?php _e('The API Provider and Analytics features will be available in the next update. Stay tuned!', 'job-solutions-system'); ?>
            </p>
        </div>
    </div>
    <?php
}

function jss_render_general_tab() {
    $mode = get_option('jss_answer_mode', 'highlight');
    $per_page = get_option('jss_items_per_page', 200);
    ?>
    <form method="post" action="options.php">
        <?php settings_fields('jss_settings'); ?>
        
        <div class="jss-card">
            <div class="jss-card-header jss-card-header-gradient">
                <h2><span class="dashicons dashicons-visibility"></span> <?php _e('Display Settings', 'job-solutions-system'); ?></h2>
            </div>
            <div class="jss-card-body">
                <div class="jss-settings-grid">
                    <div class="jss-setting-item">
                        <div class="jss-setting-icon">
                            <span class="dashicons dashicons-yes-alt"></span>
                        </div>
                        <div class="jss-setting-content">
                            <h3><?php _e('Answer Display Style', 'job-solutions-system'); ?></h3>
                            <p class="jss-setting-desc"><?php _e('Choose how correct answers are displayed to users', 'job-solutions-system'); ?></p>
                            <div class="jss-radio-cards">
                                <label class="jss-radio-card <?php echo $mode === 'highlight' ? 'selected' : ''; ?>">
                                    <input type="radio" name="jss_answer_mode" value="highlight" <?php checked($mode, 'highlight'); ?>>
                                    <span class="jss-radio-card-icon">
                                        <span class="dashicons dashicons-admin-customizer"></span>
                                    </span>
                                    <span class="jss-radio-card-title"><?php _e('Highlight Mode', 'job-solutions-system'); ?></span>
                                    <span class="jss-radio-card-desc"><?php _e('Correct option highlighted with green color', 'job-solutions-system'); ?></span>
                                </label>
                                <label class="jss-radio-card <?php echo $mode === 'text' ? 'selected' : ''; ?>">
                                    <input type="radio" name="jss_answer_mode" value="text" <?php checked($mode, 'text'); ?>>
                                    <span class="jss-radio-card-icon">
                                        <span class="dashicons dashicons-text"></span>
                                    </span>
                                    <span class="jss-radio-card-title"><?php _e('Text Mode', 'job-solutions-system'); ?></span>
                                    <span class="jss-radio-card-desc"><?php _e('Shows answer text box below options', 'job-solutions-system'); ?></span>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="jss-setting-item">
                        <div class="jss-setting-icon">
                            <span class="dashicons dashicons-editor-ol"></span>
                        </div>
                        <div class="jss-setting-content">
                            <h3><?php _e('Questions Per Page', 'job-solutions-system'); ?></h3>
                            <p class="jss-setting-desc"><?php _e('Number of questions displayed on each page', 'job-solutions-system'); ?></p>
                            <div class="jss-chip-group">
                                <?php 
                                $current = (int) $per_page;
                                for ($i = 50; $i <= 500; $i += 50): 
                                ?>
                                <label class="jss-chip-label">
                                    <input type="radio" name="jss_items_per_page" value="<?php echo $i; ?>" <?php checked($current, $i); ?>>
                                    <span class="jss-chip"><?php echo $i; ?></span>
                                </label>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="jss-card-footer">
                <button type="submit" class="jss-btn jss-btn-primary">
                    <span class="dashicons dashicons-saved"></span>
                    <?php _e('Save Settings', 'job-solutions-system'); ?>
                </button>
                <button type="button" class="jss-btn jss-btn-secondary" id="jss-flush-permalinks" style="margin-left: 10px;">
                    <span class="dashicons dashicons-admin-links"></span>
                    <?php _e('Flush Permalinks', 'job-solutions-system'); ?>
                </button>
            </div>
        </div>
    </form>
    
    <!-- Shortcodes Reference Card -->
    <div class="jss-card jss-card-shortcodes">
        <div class="jss-card-header">
            <h2><span class="dashicons dashicons-shortcode"></span> <?php _e('Shortcodes Reference', 'job-solutions-system'); ?></h2>
        </div>
        <div class="jss-card-body">
            <p class="jss-shortcode-intro"><?php _e('Use these shortcodes to display questions on any page or post.', 'job-solutions-system'); ?></p>
            
            <h3><?php _e('Basic Shortcode', 'job-solutions-system'); ?></h3>
            <table class="jss-shortcode-table">
                <thead>
                    <tr><th><?php _e('Shortcode', 'job-solutions-system'); ?></th><th><?php _e('Description', 'job-solutions-system'); ?></th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[job_solution]</code></td>
                        <td><?php _e('Display all questions with full filter toolbar', 'job-solutions-system'); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <h3><?php _e('Filter by Exam/Edition/Subject', 'job-solutions-system'); ?></h3>
            <table class="jss-shortcode-table">
                <thead>
                    <tr><th><?php _e('Shortcode', 'job-solutions-system'); ?></th><th><?php _e('Description', 'job-solutions-system'); ?></th></tr>
                </thead>
                <tbody>
                    <tr><td><code>[job_solution exam="bcs-preliminary"]</code></td><td><?php _e('Filter by parent exam', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>[job_solution edition="10th-bcs"]</code></td><td><?php _e('Filter by edition', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>[job_solution subject="bangla"]</code></td><td><?php _e('Filter by subject', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>[job_solution exam="bcs" edition="10th-bcs" subject="bangla"]</code></td><td><?php _e('Combined filters', 'job-solutions-system'); ?></td></tr>
                </tbody>
            </table>
            
            <h3><?php _e('Display Options', 'job-solutions-system'); ?></h3>
            <table class="jss-shortcode-table">
                <thead>
                    <tr><th><?php _e('Shortcode', 'job-solutions-system'); ?></th><th><?php _e('Description', 'job-solutions-system'); ?></th></tr>
                </thead>
                <tbody>
                    <tr><td><code>[job_solution per_page="50"]</code></td><td><?php _e('Custom questions per page', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>[job_solution show_toolbar="false"]</code></td><td><?php _e('Hide the filter toolbar', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>[job_solution_single id="123"]</code></td><td><?php _e('Display single question by ID', 'job-solutions-system'); ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function jss_render_style_tab() {
    $colors = get_option('jss_style_colors', []);
    
    $defaults = [
        'primary' => '#6016ff',
        'primary_dark' => '#3b1078',
        'success' => '#10b981',
        'success_bg' => '#ecfdf5',
        'orange' => '#f97316',
        'orange_dark' => '#ea580c',
        'text' => '#1f2937',
        'text_light' => '#6b7280',
        'border' => '#e5e7eb',
        'bg' => '#f9fafb',
        'white' => '#ffffff',
        'warning' => '#f59e0b',
        'warning_bg' => '#fffbeb',
    ];
    
    $colors = wp_parse_args($colors, $defaults);
    
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    
    // Text Settings
    $text_settings = get_option('jss_style_text', []);
    $text_defaults = [
        'question_size' => '18',
        'question_weight' => '600',
        'option_size' => '15',
        'option_weight' => '400',
        'font_transform' => 'none',
    ];
    $text_settings = wp_parse_args($text_settings, $text_defaults);
    ?>
    <form method="post" action="options.php">
        <?php settings_fields('jss_style_settings'); ?>
        
        <div class="jss-card">
            <div class="jss-card-header jss-card-header-gradient">
                <h2><span class="dashicons dashicons-art"></span> <?php _e('Frontend Color Customization', 'job-solutions-system'); ?></h2>
            </div>
            <div class="jss-card-body">
                <p class="jss-style-intro"><?php _e('Customize the colors used throughout the Job Solutions frontend to match your theme.', 'job-solutions-system'); ?></p>
                
                <div class="jss-color-grid">
                    <div class="jss-color-section">
                        <h3><?php _e('Primary Colors', 'job-solutions-system'); ?></h3>
                        <div class="jss-color-row">
                            <label for="jss_color_primary"><?php _e('Primary', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_primary" name="jss_style_colors[primary]" 
                                   value="<?php echo esc_attr($colors['primary']); ?>" class="jss-color-picker" data-default-color="#6016ff">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_primary_dark"><?php _e('Primary Dark', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_primary_dark" name="jss_style_colors[primary_dark]" 
                                   value="<?php echo esc_attr($colors['primary_dark']); ?>" class="jss-color-picker" data-default-color="#3b1078">
                        </div>
                    </div>
                    
                    <div class="jss-color-section">
                        <h3><?php _e('Success Colors', 'job-solutions-system'); ?></h3>
                        <div class="jss-color-row">
                            <label for="jss_color_success"><?php _e('Success', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_success" name="jss_style_colors[success]" 
                                   value="<?php echo esc_attr($colors['success']); ?>" class="jss-color-picker" data-default-color="#10b981">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_success_bg"><?php _e('Success BG', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_success_bg" name="jss_style_colors[success_bg]" 
                                   value="<?php echo esc_attr($colors['success_bg']); ?>" class="jss-color-picker" data-default-color="#ecfdf5">
                        </div>
                    </div>
                    
                    <div class="jss-color-section">
                        <h3><?php _e('Action Colors', 'job-solutions-system'); ?></h3>
                        <div class="jss-color-row">
                            <label for="jss_color_orange"><?php _e('Action', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_orange" name="jss_style_colors[orange]" 
                                   value="<?php echo esc_attr($colors['orange']); ?>" class="jss-color-picker" data-default-color="#f97316">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_orange_dark"><?php _e('Action Dark', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_orange_dark" name="jss_style_colors[orange_dark]" 
                                   value="<?php echo esc_attr($colors['orange_dark']); ?>" class="jss-color-picker" data-default-color="#ea580c">
                        </div>
                    </div>
                    
                    <div class="jss-color-section">
                        <h3><?php _e('Warning Colors', 'job-solutions-system'); ?></h3>
                        <div class="jss-color-row">
                            <label for="jss_color_warning"><?php _e('Warning', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_warning" name="jss_style_colors[warning]" 
                                   value="<?php echo esc_attr($colors['warning']); ?>" class="jss-color-picker" data-default-color="#f59e0b">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_warning_bg"><?php _e('Warning BG', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_warning_bg" name="jss_style_colors[warning_bg]" 
                                   value="<?php echo esc_attr($colors['warning_bg']); ?>" class="jss-color-picker" data-default-color="#fffbeb">
                        </div>
                    </div>
                    
                    <div class="jss-color-section">
                        <h3><?php _e('Text Colors', 'job-solutions-system'); ?></h3>
                        <div class="jss-color-row">
                            <label for="jss_color_text"><?php _e('Text', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_text" name="jss_style_colors[text]" 
                                   value="<?php echo esc_attr($colors['text']); ?>" class="jss-color-picker" data-default-color="#1f2937">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_text_light"><?php _e('Text Light', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_text_light" name="jss_style_colors[text_light]" 
                                   value="<?php echo esc_attr($colors['text_light']); ?>" class="jss-color-picker" data-default-color="#6b7280">
                        </div>
                    </div>
                    
                    <div class="jss-color-section">
                        <h3><?php _e('Background Colors', 'job-solutions-system'); ?></h3>
                        <div class="jss-color-row">
                            <label for="jss_color_border"><?php _e('Border', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_border" name="jss_style_colors[border]" 
                                   value="<?php echo esc_attr($colors['border']); ?>" class="jss-color-picker" data-default-color="#e5e7eb">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_bg"><?php _e('Background', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_bg" name="jss_style_colors[bg]" 
                                   value="<?php echo esc_attr($colors['bg']); ?>" class="jss-color-picker" data-default-color="#f9fafb">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_white"><?php _e('White', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_white" name="jss_style_colors[white]" 
                                   value="<?php echo esc_attr($colors['white']); ?>" class="jss-color-picker" data-default-color="#ffffff">
                        </div>
                        <div class="jss-color-row">
                            <label for="jss_color_header_bg"><?php _e('Header Background', 'job-solutions-system'); ?></label>
                            <input type="text" id="jss_color_header_bg" name="jss_style_colors[header_bg]" 
                                   value="<?php echo esc_attr(isset($colors['header_bg']) ? $colors['header_bg'] : '#f3f4f6'); ?>" class="jss-color-picker" data-default-color="#f3f4f6">
                        </div>
                    </div>
                </div>
            </div>
            <div class="jss-card-footer">
                <div class="jss-style-actions">
                    <button type="submit" class="jss-btn jss-btn-primary">
                        <span class="dashicons dashicons-saved"></span>
                        <?php _e('Save Colors', 'job-solutions-system'); ?>
                    </button>
                    <button type="button" class="jss-btn jss-btn-secondary" id="jss-reset-colors">
                        <span class="dashicons dashicons-image-rotate"></span>
                        <?php _e('Reset to Defaults', 'job-solutions-system'); ?>
                    </button>
                </div>
            </div>
        </div>

        <div class="jss-card">
            <div class="jss-card-header jss-card-header-gradient">
                <h2><span class="dashicons dashicons-editor-textcolor"></span> <?php _e('Text Typography', 'job-solutions-system'); ?></h2>
            </div>
            <div class="jss-card-body">
                <p class="jss-style-intro"><?php _e('Customize font sizes and styles for questions, options, and toolbar elements.', 'job-solutions-system'); ?></p>
                
                <!-- Questions -->
                <div class="jss-typography-section">
                    <div class="jss-typography-title">
                        <span class="dashicons dashicons-editor-help"></span>
                        <?php _e('Question Style', 'job-solutions-system'); ?>
                    </div>
                    <div class="jss-color-grid">
                        <div class="jss-color-section" style="width: 100%;">
                            <label class="jss-form-label"><?php _e('Font Size', 'job-solutions-system'); ?></label>
                            <div class="jss-chip-group">
                                <?php 
                                $sizes = [14, 15, 16, 17, 18, 19, 20, 22, 24];
                                foreach ($sizes as $size) : 
                                    $val = strval($size);
                                ?>
                                <label class="jss-chip-label">
                                    <input type="radio" name="jss_style_text[question_size]" value="<?php echo $val; ?>" <?php checked($text_settings['question_size'], $val); ?>>
                                    <span class="jss-chip"><?php echo $size; ?>px</span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="jss-color-section" style="width: 100%; margin-top: 15px;">
                            <label class="jss-form-label"><?php _e('Font Weight', 'job-solutions-system'); ?></label>
                            <div class="jss-chip-group">
                                <?php 
                                $weights = [
                                    '400' => 'Normal',
                                    '500' => 'Medium',
                                    '600' => 'Semi-Bold',
                                    '700' => 'Bold'
                                ];
                                foreach ($weights as $val => $label) : 
                                ?>
                                <label class="jss-chip-label">
                                    <input type="radio" name="jss_style_text[question_weight]" value="<?php echo $val; ?>" <?php checked($text_settings['question_weight'], $val); ?>>
                                    <span class="jss-chip"><?php echo $label; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Options -->
                <div class="jss-typography-section">
                    <div class="jss-typography-title">
                        <span class="dashicons dashicons-editor-ul"></span>
                        <?php _e('Option Style', 'job-solutions-system'); ?>
                    </div>
                    <div class="jss-color-grid">
                        <div class="jss-color-section" style="width: 100%;">
                            <label class="jss-form-label"><?php _e('Font Size', 'job-solutions-system'); ?></label>
                            <div class="jss-chip-group">
                                <?php 
                                foreach ($sizes as $size) : 
                                    $val = strval($size);
                                ?>
                                <label class="jss-chip-label">
                                    <input type="radio" name="jss_style_text[option_size]" value="<?php echo $val; ?>" <?php checked($text_settings['option_size'], $val); ?>>
                                    <span class="jss-chip"><?php echo $size; ?>px</span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="jss-color-section" style="width: 100%; margin-top: 15px;">
                            <label class="jss-form-label"><?php _e('Font Weight', 'job-solutions-system'); ?></label>
                            <div class="jss-chip-group">
                                <?php 
                                foreach ($weights as $val => $label) : 
                                ?>
                                <label class="jss-chip-label">
                                    <input type="radio" name="jss_style_text[option_weight]" value="<?php echo $val; ?>" <?php checked($text_settings['option_weight'], $val); ?>>
                                    <span class="jss-chip"><?php echo $label; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Toolbar & Utils -->
                <div class="jss-typography-section">
                    <div class="jss-typography-title">
                        <span class="dashicons dashicons-admin-tools"></span>
                        <?php _e('Toolbar & Utilities', 'job-solutions-system'); ?>
                    </div>
                    <div class="jss-color-grid">
                        <div class="jss-color-section" style="width: 100%;">
                            <label class="jss-form-label"><?php _e('Toolbar Font Size', 'job-solutions-system'); ?></label>
                            <div class="jss-chip-group">
                                <?php 
                                $sm_sizes = [12, 13, 14, 15, 16];
                                foreach ($sm_sizes as $size) : 
                                    $val = strval($size);
                                ?>
                                <label class="jss-chip-label">
                                    <input type="radio" name="jss_style_text[toolbar_size]" value="<?php echo $val; ?>" <?php checked(isset($text_settings['toolbar_size']) ? $text_settings['toolbar_size'] : '14', $val); ?>>
                                    <span class="jss-chip"><?php echo $size; ?>px</span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="jss-color-section" style="width: 100%; margin-top: 15px;">
                            <label class="jss-form-label"><?php _e('Text Transform', 'job-solutions-system'); ?></label>
                            <div class="jss-chip-group">
                                <?php 
                                $transforms = [
                                    'none' => 'None',
                                    'capitalize' => 'Aa',
                                    'uppercase' => 'AA',
                                    'lowercase' => 'aa'
                                ];
                                foreach ($transforms as $val => $label) : 
                                ?>
                                <label class="jss-chip-label">
                                    <input type="radio" name="jss_style_text[font_transform]" value="<?php echo $val; ?>" <?php checked($text_settings['font_transform'], $val); ?>>
                                    <span class="jss-chip"><?php echo $label; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="jss-card-footer">
                <div class="jss-style-actions">
                    <button type="submit" class="jss-btn jss-btn-primary">
                        <span class="dashicons dashicons-saved"></span>
                        <?php _e('Save Settings', 'job-solutions-system'); ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
    
    <script>
    jQuery(document).ready(function($) {
        $('.jss-color-picker').wpColorPicker();
    });
    </script>
    <?php
}

function jss_render_import_tab() {
    ?>
    <div class="jss-card">
        <div class="jss-card-header jss-card-header-info">
            <h2><span class="dashicons dashicons-media-spreadsheet"></span> <?php _e('CSV File Upload', 'job-solutions-system'); ?></h2>
        </div>
        <div class="jss-card-body">
            <div class="jss-file-upload">
                <input type="file" id="jss-csv-file" accept=".csv">
                <label for="jss-csv-file">
                    <div class="jss-file-upload-icon">
                        <span class="dashicons dashicons-upload"></span>
                    </div>
                    <span class="jss-file-text"><?php _e('Choose CSV file or drag here', 'job-solutions-system'); ?></span>
                    <span class="jss-file-hint"><?php _e('Supports .csv files', 'job-solutions-system'); ?></span>
                </label>
            </div>
            
            <div id="jss-csv-status" class="jss-status-message"></div>
            <div id="jss-csv-preview" class="jss-preview-container"></div>
            
            <div class="jss-import-actions">
                <button type="button" class="jss-btn jss-btn-primary" id="jss-csv-import-btn" disabled>
                    <span class="dashicons dashicons-database-import"></span>
                    <span id="jss-csv-import-btn-text"><?php _e('Import CSV File', 'job-solutions-system'); ?></span>
                </button>
                <button type="button" class="jss-btn jss-btn-secondary" id="jss-csv-clear-btn" style="display:none;">
                    <span class="dashicons dashicons-dismiss"></span>
                    <?php _e('Clear', 'job-solutions-system'); ?>
                </button>
            </div>
        </div>
    </div>
    
    <div class="jss-card">
        <div class="jss-card-header jss-card-header-success">
            <h2><span class="dashicons dashicons-clipboard"></span> <?php _e('Paste from Google Sheets', 'job-solutions-system'); ?></h2>
        </div>
        <div class="jss-card-body">
            <div class="jss-alert jss-alert-info">
                <div class="jss-alert-icon">
                    <span class="dashicons dashicons-info"></span>
                </div>
                <div class="jss-alert-content">
                    <strong><?php _e('How to import from Google Sheets:', 'job-solutions-system'); ?></strong>
                    <p>1. Open Google Sheets → Select all data including header<br>
                       2. Copy (Ctrl+C or Cmd+C)<br>
                       3. Paste in the text area below (Ctrl+V or Cmd+V)<br>
                       4. Click "Import Questions"</p>
                </div>
            </div>
            
            <textarea id="jss-paste-area" class="jss-textarea jss-paste-textarea" placeholder="<?php esc_attr_e('Paste your data here...', 'job-solutions-system'); ?>"></textarea>
            
            <div id="jss-paste-status" class="jss-status-message"></div>
            <div id="jss-paste-preview" class="jss-preview-container"></div>
            
            <button type="button" class="jss-btn jss-btn-success" id="jss-import-btn" disabled>
                <span class="dashicons dashicons-database-import"></span>
                <span id="jss-import-btn-text"><?php _e('Import Questions', 'job-solutions-system'); ?></span>
            </button>
        </div>
    </div>
    
    <!-- Import Progress Modal -->
    <div class="jss-modal" id="jss-import-modal">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-loading">
                <span class="dashicons dashicons-update jss-spin"></span>
            </div>
            <h3><?php _e('Importing Questions...', 'job-solutions-system'); ?></h3>
            <div class="jss-progress-container">
                <div class="jss-progress-bar">
                    <div class="jss-progress-fill" id="jss-import-progress"></div>
                </div>
                <div class="jss-progress-text" id="jss-import-progress-text">0%</div>
            </div>
            <p class="jss-progress-detail" id="jss-import-detail"><?php _e('Starting...', 'job-solutions-system'); ?></p>
            <button type="button" class="jss-btn jss-btn-danger jss-btn-sm" id="jss-import-cancel">
                <span class="dashicons dashicons-no"></span>
                <?php _e('Cancel Import', 'job-solutions-system'); ?>
            </button>
        </div>
    </div>
    
    <!-- Import Result Modal -->
    <div class="jss-modal" id="jss-import-result-modal">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-success">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <h3><?php _e('Import Complete!', 'job-solutions-system'); ?></h3>
            <div class="jss-result-stats" id="jss-import-stats"></div>
            <button type="button" class="jss-btn jss-btn-primary" id="jss-import-result-close">
                <?php _e('OK', 'job-solutions-system'); ?>
            </button>
        </div>
    </div>
    
    <!-- CSV Column Reference -->
    <div class="jss-card">
        <div class="jss-card-header">
            <h2><span class="dashicons dashicons-editor-table"></span> <?php _e('CSV Column Reference', 'job-solutions-system'); ?></h2>
        </div>
        <div class="jss-card-body">
            <table class="jss-shortcode-table">
                <thead>
                    <tr><th><?php _e('Column Name', 'job-solutions-system'); ?></th><th><?php _e('Description', 'job-solutions-system'); ?></th></tr>
                </thead>
                <tbody>
                    <tr><td><code>number</code></td><td><?php _e('Question number', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>slug</code></td><td><?php _e('Custom post slug (optional)', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>question</code></td><td><?php _e('Question text (supports HTML, images)', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>option1-5</code></td><td><?php _e('Answer options', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>answer</code></td><td><?php _e('Correct answer: 1-5, or 0 for none', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>Subject</code></td><td><?php _e('Subject name', 'job-solutions-system'); ?></td></tr>
                    <tr><td><code>[Exam Name]</code></td><td><?php _e('Column = Parent Exam, Value = Edition', 'job-solutions-system'); ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function jss_render_delete_tab() {
    $exam_hierarchy = jss_get_exam_hierarchy();
    $subjects = jss_get_subjects();
    $total = wp_count_posts(jss_cpt_key());
    $total_count = ($total->publish ?? 0) + ($total->draft ?? 0);
    ?>
    <div class="jss-card">
        <div class="jss-card-header jss-card-header-danger">
            <h2><span class="dashicons dashicons-trash"></span> <?php _e('Bulk Delete Questions', 'job-solutions-system'); ?></h2>
        </div>
        <div class="jss-card-body">
            <div class="jss-alert jss-alert-warning">
                <div class="jss-alert-icon">
                    <span class="dashicons dashicons-warning"></span>
                </div>
                <div class="jss-alert-content">
                    <strong><?php _e('Warning:', 'job-solutions-system'); ?></strong>
                    <p><?php _e('This action cannot be undone. Deleted questions are permanently removed from the database.', 'job-solutions-system'); ?></p>
                </div>
            </div>
            
            <div class="jss-filter-grid">
                <div class="jss-filter-item">
                    <label><?php _e('Exam', 'job-solutions-system'); ?></label>
                    <select id="jss-delete-exam" class="jss-select">
                        <option value=""><?php _e('All Exams', 'job-solutions-system'); ?></option>
                        <?php foreach ($exam_hierarchy as $data): ?>
                            <option value="<?php echo esc_attr($data['term']->slug); ?>">
                                <?php echo esc_html($data['term']->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="jss-filter-item">
                    <label><?php _e('Edition', 'job-solutions-system'); ?></label>
                    <select id="jss-delete-edition" class="jss-select">
                        <option value=""><?php _e('All Editions', 'job-solutions-system'); ?></option>
                    </select>
                </div>
                
                <div class="jss-filter-item">
                    <label><?php _e('Subject', 'job-solutions-system'); ?></label>
                    <select id="jss-delete-subject" class="jss-select">
                        <option value=""><?php _e('All Subjects', 'job-solutions-system'); ?></option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo esc_attr($subject->slug); ?>">
                                <?php echo esc_html($subject->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="jss-count-box">
                <div class="jss-count-icon">
                    <span class="dashicons dashicons-editor-help"></span>
                </div>
                <div class="jss-count-content">
                    <span class="jss-count-label"><?php _e('Questions Found:', 'job-solutions-system'); ?></span>
                    <span class="jss-count-number" id="jss-delete-count"><?php echo number_format_i18n($total_count); ?></span>
                </div>
            </div>
            
            <button type="button" class="jss-btn jss-btn-danger" id="jss-delete-btn">
                <span class="dashicons dashicons-trash"></span>
                <span id="jss-delete-btn-text"><?php _e('Delete Questions', 'job-solutions-system'); ?></span>
            </button>
        </div>
    </div>
    
    <script type="text/javascript">
        var jssExamHierarchy = <?php 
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
            echo json_encode($hierarchy_data);
        ?>;
    </script>
    
    <!-- Delete Confirmation Modal -->
    <div class="jss-modal" id="jss-delete-confirm-modal">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-warning">
                <span class="dashicons dashicons-warning"></span>
            </div>
            <h3><?php _e('Confirm Delete', 'job-solutions-system'); ?></h3>
            <p id="jss-delete-confirm-text"></p>
            <div class="jss-modal-buttons">
                <button type="button" class="jss-btn jss-btn-secondary" id="jss-delete-cancel"><?php _e('Cancel', 'job-solutions-system'); ?></button>
                <button type="button" class="jss-btn jss-btn-danger" id="jss-delete-confirm"><?php _e('Yes, Delete', 'job-solutions-system'); ?></button>
            </div>
        </div>
    </div>
    
    <!-- Delete Progress Modal -->
    <div class="jss-modal" id="jss-delete-modal">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-loading">
                <span class="dashicons dashicons-update jss-spin"></span>
            </div>
            <h3><?php _e('Deleting Questions...', 'job-solutions-system'); ?></h3>
            <div class="jss-progress-container">
                <div class="jss-progress-bar">
                    <div class="jss-progress-fill" id="jss-delete-progress"></div>
                </div>
                <div class="jss-progress-text" id="jss-delete-progress-text">0%</div>
            </div>
            <p class="jss-progress-detail" id="jss-delete-detail"><?php _e('Starting...', 'job-solutions-system'); ?></p>
        </div>
    </div>
    
    <!-- Delete Result Modal -->
    <div class="jss-modal" id="jss-delete-result-modal">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-success">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <h3><?php _e('Delete Complete!', 'job-solutions-system'); ?></h3>
            <p id="jss-delete-result-text"></p>
            <button type="button" class="jss-btn jss-btn-primary" id="jss-delete-result-close"><?php _e('OK', 'job-solutions-system'); ?></button>
        </div>
    </div>
    <?php
}
