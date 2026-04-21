<?php
/**
 * Settings Page
 * @package JobSolutionsClient
 * @version 1.0.0
 */

if (!defined('ABSPATH')) exit;

// Register settings
add_action('admin_init', function() {
    register_setting('jssc_connection_settings', 'jssc_enabled');
    register_setting('jssc_connection_settings', 'jssc_api_url');
    register_setting('jssc_connection_settings', 'jssc_api_key');
    register_setting('jssc_connection_settings', 'jssc_cache_duration');
    register_setting('jssc_general_settings', 'jssc_answer_mode');
    register_setting('jssc_general_settings', 'jssc_items_per_page');
    register_setting('jssc_style_settings', 'jssc_style_colors');
    register_setting('jssc_style_settings', 'jssc_style_text');
});

/**
 * Render settings page
 */
function jssc_render_settings_page() {
    // Notices handled in job-solutions-client.php via load hook
    
    $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'connection';
    ?>
    <div class="wrap jssc-settings-wrap">
        <div class="jssc-dashboard">
            <!-- Sidebar Navigation -->
            <aside class="jssc-sidebar">
                <div class="jssc-sidebar-inner">
                    <div class="jssc-sidebar-header">
                        <div class="jssc-sidebar-logo">
                            <span class="dashicons dashicons-welcome-learn-more"></span>
                        </div>
                        <h2 class="jssc-sidebar-title"><?php _e('Job Solutions Client', 'job-solutions-client'); ?></h2>
                        <span class="jssc-sidebar-version">v<?php echo JSSC_VERSION; ?></span>
                    </div>
                    
                    <nav class="jssc-nav">
                        <a href="<?php echo admin_url('admin.php?page=jssc-settings&tab=connection'); ?>" 
                           class="jssc-nav-item <?php echo $current_tab === 'connection' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-cloud"></span>
                            <?php _e('API Connection', 'job-solutions-client'); ?>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=jssc-settings&tab=general'); ?>" 
                           class="jssc-nav-item <?php echo $current_tab === 'general' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-admin-settings"></span>
                            <?php _e('General', 'job-solutions-client'); ?>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=jssc-settings&tab=style'); ?>" 
                           class="jssc-nav-item <?php echo $current_tab === 'style' ? 'active' : ''; ?>">
                            <span class="dashicons dashicons-art"></span>
                            <?php _e('Colors & Style', 'job-solutions-client'); ?>
                        </a>
                    </nav>
                </div>
            </aside>
            
            <!-- Main Content -->
            <main class="jssc-main-content">
                <?php 
                switch ($current_tab) {
                    case 'connection':
                        jssc_render_connection_tab();
                        break;
                    case 'general':
                        jssc_render_general_tab();
                        break;
                    case 'style':
                        jssc_render_style_tab();
                        break;
                    default:
                        jssc_render_connection_tab();
                }
                ?>
            </main>
        </div>
    </div>
    <?php
}

/**
 * Connection Tab
 */
function jssc_render_connection_tab() {
    $enabled = get_option('jssc_enabled', false);
    $api_url = get_option('jssc_api_url', '');
    $api_key = get_option('jssc_api_key', '');
    $cache_duration = get_option('jssc_cache_duration', 900);
    
    $connection_status = jssc_get_connection_status();
    $stats = jssc_get_api_stats();
    ?>
    
    <!-- Connection Status Card -->
    <div class="jssc-card jssc-status-card <?php echo 'jssc-status-' . $connection_status['status']; ?>">
        <div class="jssc-status-content">
            <div class="jssc-status-icon">
                <?php if ($connection_status['status'] === 'connected'): ?>
                    <span class="dashicons dashicons-yes-alt"></span>
                <?php elseif ($connection_status['status'] === 'disabled'): ?>
                    <span class="dashicons dashicons-hidden"></span>
                <?php elseif ($connection_status['status'] === 'unknown'): ?>
                    <span class="dashicons dashicons-clock"></span>
                <?php elseif ($connection_status['status'] === 'blocked'): ?>
                    <span class="dashicons dashicons-shield"></span>
                <?php else: ?>
                    <span class="dashicons dashicons-warning"></span>
                <?php endif; ?>
            </div>
            <div class="jssc-status-info">
                <h3>
                    <?php 
                    switch ($connection_status['status']) {
                        case 'connected':
                            _e('Connected to Parent Site', 'job-solutions-client');
                            break;
                        case 'disabled':
                            _e('API Connection Disabled', 'job-solutions-client');
                            break;
                        case 'not_configured':
                            _e('Not Configured', 'job-solutions-client');
                            break;
                        case 'blocked':
                            _e('Connection Blocked', 'job-solutions-client');
                            break;
                        case 'unknown':
                            // Changing "Unchecked" to something more actionable or defaulting to Not Configured logic if minimal
                            if (empty($api_key) || empty($api_url)) {
                                _e('Not Configured', 'job-solutions-client');
                            } else {
                                _e('Status Unknown - Click Test Connection', 'job-solutions-client');
                            }
                            break;
                        default:
                            _e('Connection Error', 'job-solutions-client');
                    }
                    ?>
                </h3>
                <?php if ($connection_status['message']): ?>
                    <p class="jssc-status-message"><?php echo nl2br(esc_html($connection_status['message'])); ?></p>
                <?php endif; ?>
                
                <?php if ($connection_status['status'] === 'connected'): ?>
                    <div class="jssc-connection-stats">
                        <span><strong><?php echo number_format_i18n($stats['total_questions']); ?></strong> <?php _e('Questions', 'job-solutions-client'); ?></span>
                        <span><strong><?php echo number_format_i18n($stats['total_exams']); ?></strong> <?php _e('Exams', 'job-solutions-client'); ?></span>
                        <span><strong><?php echo number_format_i18n($stats['total_subjects']); ?></strong> <?php _e('Subjects', 'job-solutions-client'); ?></span>
                        <span class="jssc-access-badge jssc-access-<?php echo esc_attr($stats['access_level']); ?>">
                            <?php echo $stats['access_level'] === 'full' ? __('Full Access', 'job-solutions-client') : __('Limited Access', 'job-solutions-client'); ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Settings Form -->
    <form method="post" action="options.php" id="jssc-connection-form">
        <?php settings_fields('jssc_connection_settings'); ?>
        
        <div class="jssc-card">
            <div class="jssc-card-header">
                <h2><span class="dashicons dashicons-admin-plugins"></span> <?php _e('API Configuration', 'job-solutions-client'); ?></h2>
            </div>
            <div class="jssc-card-body">
                <div class="jssc-form-grid">
                    <div class="jssc-form-field jssc-form-field-full">
                        <label class="jssc-toggle">
                            <input type="checkbox" name="jssc_enabled" value="1" <?php checked($enabled, true); ?>>
                            <span class="jssc-toggle-slider"></span>
                            <span class="jssc-toggle-label"><?php _e('Enable API Connection', 'job-solutions-client'); ?></span>
                        </label>
                        <p class="jssc-field-hint"><?php _e('Enable to fetch questions from the parent site via API', 'job-solutions-client'); ?></p>
                    </div>
                    
                    <div class="jssc-form-field">
                        <label for="jssc_api_url"><?php _e('Parent Site API URL', 'job-solutions-client'); ?> <span class="required">*</span></label>
                        <input type="url" id="jssc_api_url" name="jssc_api_url" value="<?php echo esc_url($api_url); ?>" 
                               placeholder="https://example.com/wp-json/jss/v1" class="jssc-input-url">
                        <p class="jssc-field-hint"><?php _e('Full URL to the Job Solutions API endpoint', 'job-solutions-client'); ?></p>
                    </div>
                    
                    <div class="jssc-form-field">
                        <label for="jssc_api_key"><?php _e('API Key', 'job-solutions-client'); ?> <span class="required">*</span></label>
                        <div class="jssc-input-password">
                            <input type="password" id="jssc_api_key" name="jssc_api_key" value="<?php echo esc_attr($api_key); ?>" 
                                   placeholder="jss_xxxxxxxx..." autocomplete="off">
                            <button type="button" class="jssc-toggle-password" id="jssc-toggle-key">
                                <span class="dashicons dashicons-visibility"></span>
                            </button>
                        </div>
                        <p class="jssc-field-hint"><?php _e('API key provided by the parent site administrator', 'job-solutions-client'); ?></p>
                    </div>
                    
                    <div class="jssc-form-field">
                        <label for="jssc_cache_duration"><?php _e('Cache Duration', 'job-solutions-client'); ?></label>
                        <div class="jssc-input-group">
                            <input type="number" id="jssc_cache_duration" name="jssc_cache_duration" 
                                   value="<?php echo esc_attr($cache_duration); ?>" min="0" max="86400" class="jssc-input-number">
                            <span class="jssc-input-suffix"><?php _e('seconds', 'job-solutions-client'); ?></span>
                        </div>
                        <p class="jssc-field-hint"><?php _e('How long to cache API responses locally (0 = no cache)', 'job-solutions-client'); ?></p>
                    </div>
                </div>
            </div>
            <div class="jssc-card-footer">
                <div class="jssc-footer-actions">
                    <?php submit_button(__('Save Settings', 'job-solutions-client'), 'jssc-btn jssc-btn-primary', 'submit', false); ?>
                    <button type="button" class="jssc-btn jssc-btn-secondary" id="jssc-test-connection">
                        <span class="dashicons dashicons-update"></span>
                        <?php _e('Test Connection', 'job-solutions-client'); ?>
                    </button>
                    <button type="button" class="jssc-btn jssc-btn-outline" id="jssc-clear-cache">
                        <span class="dashicons dashicons-trash"></span>
                        <?php _e('Clear Cache', 'job-solutions-client'); ?>
                    </button>
                    <button type="button" class="jssc-btn jssc-btn-outline" id="jssc-flush-permalinks" style="margin-left: 10px;">
                        <span class="dashicons dashicons-admin-links"></span>
                        <?php _e('Flush Permalinks', 'job-solutions-client'); ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
    
    <!-- Test Result Modal -->
    <div class="jssc-modal" id="jssc-test-modal" style="display:none;">
        <div class="jssc-modal-content">
            <div class="jssc-modal-icon" id="jssc-test-icon">
                <span class="dashicons dashicons-update jssc-spin"></span>
            </div>
            <h3 id="jssc-test-title"><?php _e('Testing Connection...', 'job-solutions-client'); ?></h3>
            <p id="jssc-test-message"></p>
            <div id="jssc-test-data" class="jssc-test-data"></div>
            <button type="button" class="jssc-btn jssc-btn-primary" id="jssc-close-test-modal" style="display:none;">
                <?php _e('Close', 'job-solutions-client'); ?>
            </button>
        </div>
    </div>
    
    <!-- Shortcodes Reference -->
    <div class="jssc-card" style="margin-top: 20px;">
        <div class="jssc-card-header">
            <h2><span class="dashicons dashicons-shortcode"></span> <?php _e('Shortcodes Reference', 'job-solutions-client'); ?></h2>
        </div>
        <div class="jssc-card-body">
            <table class="jssc-shortcode-table">
                <thead>
                    <tr><th><?php _e('Shortcode', 'job-solutions-client'); ?></th><th><?php _e('Description', 'job-solutions-client'); ?></th></tr>
                </thead>
                <tbody>
                    <tr><td><code>[job_solution]</code></td><td><?php _e('Display all questions with filter toolbar', 'job-solutions-client'); ?></td></tr>
                    <tr><td><code>[job_solution exam="bcs"]</code></td><td><?php _e('Filter by exam', 'job-solutions-client'); ?></td></tr>
                    <tr><td><code>[job_solution subject="bangla"]</code></td><td><?php _e('Filter by subject', 'job-solutions-client'); ?></td></tr>
                    <tr><td><code>[job_solution_single id="123"]</code></td><td><?php _e('Display single question', 'job-solutions-client'); ?></td></tr>
                    <tr><td><code>[job_solution per_page="50"]</code></td><td><?php _e('Custom items per page', 'job-solutions-client'); ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

/**
 * General Tab
 */
function jssc_render_general_tab() {
    $mode = get_option('jssc_answer_mode', 'highlight');
    $per_page = get_option('jssc_items_per_page', 200);
    ?>
    <form method="post" action="options.php">
        <?php settings_fields('jssc_general_settings'); ?>
        
        <div class="jssc-card">
            <div class="jssc-card-header">
                <h2><span class="dashicons dashicons-admin-appearance"></span> <?php _e('Display Settings', 'job-solutions-client'); ?></h2>
            </div>
            <div class="jssc-card-body">
                <div class="jssc-settings-grid">
                    <div class="jssc-setting-item">
                        <div class="jssc-setting-icon">
                            <span class="dashicons dashicons-yes-alt"></span>
                        </div>
                        <div class="jssc-setting-content">
                            <h3><?php _e('Answer Display Style', 'job-solutions-client'); ?></h3>
                            <p class="jssc-setting-desc"><?php _e('Choose how correct answers are displayed', 'job-solutions-client'); ?></p>
                            <div class="jssc-radio-cards">
                                <label class="jssc-radio-card <?php echo $mode === 'highlight' ? 'selected' : ''; ?>">
                                    <input type="radio" name="jssc_answer_mode" value="highlight" <?php checked($mode, 'highlight'); ?>>
                                    <span class="jssc-radio-card-icon">
                                        <span class="dashicons dashicons-admin-customizer"></span>
                                    </span>
                                    <span class="jssc-radio-card-title"><?php _e('Highlight', 'job-solutions-client'); ?></span>
                                    <span class="jssc-radio-card-desc"><?php _e('Green highlight on correct option', 'job-solutions-client'); ?></span>
                                </label>
                                <label class="jssc-radio-card <?php echo $mode === 'text' ? 'selected' : ''; ?>">
                                    <input type="radio" name="jssc_answer_mode" value="text" <?php checked($mode, 'text'); ?>>
                                    <span class="jssc-radio-card-icon">
                                        <span class="dashicons dashicons-text"></span>
                                    </span>
                                    <span class="jssc-radio-card-title"><?php _e('Text Box', 'job-solutions-client'); ?></span>
                                    <span class="jssc-radio-card-desc"><?php _e('Answer shown in text box below', 'job-solutions-client'); ?></span>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="jssc-setting-item">
                        <div class="jssc-setting-icon">
                            <span class="dashicons dashicons-editor-ol"></span>
                        </div>
                        <div class="jssc-setting-content">
                            <h3><?php _e('Questions Per Page', 'job-solutions-client'); ?></h3>
                            <p class="jssc-setting-desc"><?php _e('Number of questions displayed per page', 'job-solutions-client'); ?></p>
                            <div class="jssc-pagination-options">
                                <?php 
                                $current = (int) $per_page;
                                for ($i = 50; $i <= 500; $i += 50): 
                                    $active = $current === $i ? 'active' : '';
                                ?>
                                <label class="jssc-pagination-option <?php echo $active; ?>">
                                    <input type="radio" name="jssc_items_per_page" value="<?php echo $i; ?>" <?php checked($current, $i); ?>>
                                    <span><?php echo $i; ?></span>
                                </label>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="jssc-card-footer">
                <?php submit_button(__('Save Settings', 'job-solutions-client'), 'jssc-btn jssc-btn-primary', 'submit', false); ?>
            </div>
        </div>
    </form>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.jssc-radio-card input[type="radio"]').forEach(function(input) {
            input.addEventListener('change', function() {
                document.querySelectorAll('.jssc-radio-card input[name="' + this.name + '"]').forEach(function(inp) {
                    inp.closest('.jssc-radio-card').classList.remove('selected');
                });
                this.closest('.jssc-radio-card').classList.add('selected');
            });
        });
    });
    </script>
    <?php
}

/**
 * Style Tab
 */
function jssc_render_style_tab() {
    $colors = get_option('jssc_style_colors', []);
    $defaults = [
        'primary' => '#6366f1',
        'primary_dark' => '#4f46e5',
        'success' => '#10b981',
        'success_bg' => '#ecfdf5',
        'action' => '#f97316',
        'action_dark' => '#ea580c',
        'warning' => '#f59e0b',
        'warning_bg' => '#fffbeb',
        'text' => '#1f2937',
        'text_light' => '#6b7280',
        'border' => '#e5e7eb',
        'bg' => '#f9fafb',
        'white' => '#ffffff'
    ];
    $colors = wp_parse_args($colors, $defaults);
    
    $text_settings = get_option('jssc_style_text', []);
    $text_defaults = [
        'question_size' => '18',
        'question_weight' => '600',
        'option_size' => '15',
        'option_weight' => '400',
        'font_transform' => 'none',
        'toolbar_size' => '14',
    ];
    $text_settings = wp_parse_args($text_settings, $text_defaults);
    ?>
    <form method="post" action="options.php">
        <?php settings_fields('jssc_style_settings'); ?>
        
        <!-- Color Settings Card -->
        <div class="jssc-card jssc-card-settings-colors" style="overflow: visible;">
            <div class="jssc-card-header jssc-card-header-gradient">
                <h2><span class="dashicons dashicons-art"></span> <?php _e('Color Settings', 'job-solutions-client'); ?></h2>
            </div>
            <div class="jssc-card-body" style="overflow: visible;">
                <p class="jssc-style-intro"><?php _e('Customize the colors used throughout the frontend display.', 'job-solutions-client'); ?></p>
                
                <div class="jssc-color-grid">
                    <div class="jssc-color-section">
                        <h3><?php _e('Primary Colors', 'job-solutions-client'); ?></h3>
                        <div class="jssc-color-row">
                            <label for="jssc_color_primary"><?php _e('Primary', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_primary" name="jssc_style_colors[primary]" 
                                   value="<?php echo esc_attr($colors['primary']); ?>" class="jssc-color-picker" data-default-color="#6366f1">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_primary_dark"><?php _e('Primary Dark', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_primary_dark" name="jssc_style_colors[primary_dark]" 
                                   value="<?php echo esc_attr($colors['primary_dark']); ?>" class="jssc-color-picker" data-default-color="#4f46e5">
                        </div>
                    </div>

                    <div class="jssc-color-section">
                        <h3><?php _e('Success Colors', 'job-solutions-client'); ?></h3>
                        <div class="jssc-color-row">
                            <label for="jssc_color_success"><?php _e('Success', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_success" name="jssc_style_colors[success]" 
                                   value="<?php echo esc_attr($colors['success']); ?>" class="jssc-color-picker" data-default-color="#10b981">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_success_bg"><?php _e('Success Background', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_success_bg" name="jssc_style_colors[success_bg]" 
                                   value="<?php echo esc_attr($colors['success_bg']); ?>" class="jssc-color-picker" data-default-color="#ecfdf5">
                        </div>
                    </div>

                    <div class="jssc-color-section">
                        <h3><?php _e('Action Colors', 'job-solutions-client'); ?></h3>
                        <div class="jssc-color-row">
                            <label for="jssc_color_action"><?php _e('Action', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_action" name="jssc_style_colors[action]" 
                                   value="<?php echo esc_attr($colors['action']); ?>" class="jssc-color-picker" data-default-color="#f97316">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_action_dark"><?php _e('Action Dark', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_action_dark" name="jssc_style_colors[action_dark]" 
                                   value="<?php echo esc_attr($colors['action_dark']); ?>" class="jssc-color-picker" data-default-color="#ea580c">
                        </div>
                    </div>

                    <div class="jssc-color-section">
                        <h3><?php _e('Warning Colors', 'job-solutions-client'); ?></h3>
                        <div class="jssc-color-row">
                            <label for="jssc_color_warning"><?php _e('Warning', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_warning" name="jssc_style_colors[warning]" 
                                   value="<?php echo esc_attr($colors['warning']); ?>" class="jssc-color-picker" data-default-color="#f59e0b">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_warning_bg"><?php _e('Warning Background', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_warning_bg" name="jssc_style_colors[warning_bg]" 
                                   value="<?php echo esc_attr($colors['warning_bg']); ?>" class="jssc-color-picker" data-default-color="#fffbeb">
                        </div>
                    </div>

                    <div class="jssc-color-section">
                        <h3><?php _e('Text Colors', 'job-solutions-client'); ?></h3>
                        <div class="jssc-color-row">
                            <label for="jssc_color_text"><?php _e('Text', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_text" name="jssc_style_colors[text]" 
                                   value="<?php echo esc_attr($colors['text']); ?>" class="jssc-color-picker" data-default-color="#1f2937">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_text_light"><?php _e('Text Light', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_text_light" name="jssc_style_colors[text_light]" 
                                   value="<?php echo esc_attr($colors['text_light']); ?>" class="jssc-color-picker" data-default-color="#6b7280">
                        </div>
                    </div>

                    <div class="jssc-color-section">
                        <h3><?php _e('Background Colors', 'job-solutions-client'); ?></h3>
                        <div class="jssc-color-row">
                            <label for="jssc_color_border"><?php _e('Border', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_border" name="jssc_style_colors[border]" 
                                   value="<?php echo esc_attr($colors['border']); ?>" class="jssc-color-picker" data-default-color="#e5e7eb">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_bg"><?php _e('Background', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_bg" name="jssc_style_colors[bg]" 
                                   value="<?php echo esc_attr($colors['bg']); ?>" class="jssc-color-picker" data-default-color="#f9fafb">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_white"><?php _e('White', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_white" name="jssc_style_colors[white]" 
                                   value="<?php echo esc_attr($colors['white']); ?>" class="jssc-color-picker" data-default-color="#ffffff">
                        </div>
                        <div class="jssc-color-row">
                            <label for="jssc_color_header_bg"><?php _e('Header Background', 'job-solutions-client'); ?></label>
                            <input type="text" id="jssc_color_header_bg" name="jssc_style_colors[header_bg]" 
                                   value="<?php echo esc_attr(isset($colors['header_bg']) ? $colors['header_bg'] : '#f3f4f6'); ?>" class="jssc-color-picker" data-default-color="#f3f4f6">
                        </div>
                    </div>
                </div>
            </div>
            <div class="jssc-card-footer">
                <div class="jssc-style-actions">
                    <button type="submit" class="jssc-btn jssc-btn-primary">
                        <span class="dashicons dashicons-saved"></span>
                        <?php _e('Save Colors', 'job-solutions-client'); ?>
                    </button>
                    <button type="button" class="jssc-btn jssc-btn-secondary" id="jssc-reset-colors">
                        <span class="dashicons dashicons-image-rotate"></span>
                        <?php _e('Reset to Defaults', 'job-solutions-client'); ?>
                    </button>
                </div>
            </div>
        </div> <!-- End jssc-card -->
        
        <!-- Text Typography Card -->
        <div class="jssc-card" style="margin-top: 24px;">
            <div class="jssc-card-header jssc-card-header-gradient">
                <h2><span class="dashicons dashicons-editor-textcolor"></span> <?php _e('Text Typography', 'job-solutions-client'); ?></h2>
            </div>
            <div class="jssc-card-body">
                <p class="jssc-style-intro"><?php _e('Customize font sizes and styles for questions, options, and toolbar elements.', 'job-solutions-client'); ?></p>
                
                <!-- Questions -->
                <div class="jssc-typography-section">
                    <div class="jssc-typography-title">
                        <span class="dashicons dashicons-editor-help"></span>
                        <?php _e('Question Style', 'job-solutions-client'); ?>
                    </div>
                    <div class="jssc-color-grid">
                        <div class="jssc-color-section" style="width: 100%;">
                            <label class="jssc-form-label"><?php _e('Font Size', 'job-solutions-client'); ?></label>
                            <div class="jssc-chip-group">
                                <?php 
                                $sizes = [14, 15, 16, 17, 18, 19, 20, 22, 24];
                                foreach ($sizes as $size) : 
                                    $val = strval($size);
                                ?>
                                <label class="jssc-chip-label">
                                    <input type="radio" name="jssc_style_text[question_size]" value="<?php echo $val; ?>" <?php checked($text_settings['question_size'], $val); ?>>
                                    <span class="jssc-chip"><?php echo $size; ?>px</span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="jssc-color-section" style="width: 100%; margin-top: 15px;">
                            <label class="jssc-form-label"><?php _e('Font Weight', 'job-solutions-client'); ?></label>
                            <div class="jssc-chip-group">
                                <?php 
                                $weights = [
                                    '400' => 'Normal',
                                    '500' => 'Medium',
                                    '600' => 'Semi-Bold',
                                    '700' => 'Bold'
                                ];
                                foreach ($weights as $val => $label) : 
                                ?>
                                <label class="jssc-chip-label">
                                    <input type="radio" name="jssc_style_text[question_weight]" value="<?php echo $val; ?>" <?php checked($text_settings['question_weight'], $val); ?>>
                                    <span class="jssc-chip"><?php echo $label; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Options -->
                <div class="jssc-typography-section">
                    <div class="jssc-typography-title">
                        <span class="dashicons dashicons-editor-ul"></span>
                        <?php _e('Option Style', 'job-solutions-client'); ?>
                    </div>
                    <div class="jssc-color-grid">
                        <div class="jssc-color-section" style="width: 100%;">
                            <label class="jssc-form-label"><?php _e('Font Size', 'job-solutions-client'); ?></label>
                            <div class="jssc-chip-group">
                                <?php 
                                foreach ($sizes as $size) : 
                                    $val = strval($size);
                                ?>
                                <label class="jssc-chip-label">
                                    <input type="radio" name="jssc_style_text[option_size]" value="<?php echo $val; ?>" <?php checked($text_settings['option_size'], $val); ?>>
                                    <span class="jssc-chip"><?php echo $size; ?>px</span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="jssc-color-section" style="width: 100%; margin-top: 15px;">
                            <label class="jssc-form-label"><?php _e('Font Weight', 'job-solutions-client'); ?></label>
                            <div class="jssc-chip-group">
                                <?php 
                                foreach ($weights as $val => $label) : 
                                ?>
                                <label class="jssc-chip-label">
                                    <input type="radio" name="jssc_style_text[option_weight]" value="<?php echo $val; ?>" <?php checked($text_settings['option_weight'], $val); ?>>
                                    <span class="jssc-chip"><?php echo $label; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Toolbar & Utils -->
                <div class="jssc-typography-section">
                    <div class="jssc-typography-title">
                        <span class="dashicons dashicons-admin-tools"></span>
                        <?php _e('Toolbar & Utilities', 'job-solutions-client'); ?>
                    </div>
                    <div class="jssc-color-grid">
                        <div class="jssc-color-section" style="width: 100%;">
                            <label class="jssc-form-label"><?php _e('Toolbar Font Size', 'job-solutions-client'); ?></label>
                            <div class="jssc-chip-group">
                                <?php 
                                $sm_sizes = [12, 13, 14, 15, 16];
                                foreach ($sm_sizes as $size) : 
                                    $val = strval($size);
                                ?>
                                <label class="jssc-chip-label">
                                    <input type="radio" name="jssc_style_text[toolbar_size]" value="<?php echo $val; ?>" <?php checked(isset($text_settings['toolbar_size']) ? $text_settings['toolbar_size'] : '14', $val); ?>>
                                    <span class="jssc-chip"><?php echo $size; ?>px</span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="jssc-color-section" style="width: 100%; margin-top: 15px;">
                            <label class="jssc-form-label"><?php _e('Text Transform', 'job-solutions-client'); ?></label>
                            <div class="jssc-chip-group">
                                <?php 
                                $transforms = [
                                    'none' => 'None',
                                    'capitalize' => 'Aa',
                                    'uppercase' => 'AA',
                                    'lowercase' => 'aa'
                                ];
                                foreach ($transforms as $val => $label) : 
                                ?>
                                <label class="jssc-chip-label">
                                    <input type="radio" name="jssc_style_text[font_transform]" value="<?php echo $val; ?>" <?php checked($text_settings['font_transform'], $val); ?>>
                                    <span class="jssc-chip"><?php echo $label; ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="jssc-card-footer">
                <div class="jssc-style-actions">
                    <button type="submit" class="jssc-btn jssc-btn-primary">
                        <span class="dashicons dashicons-saved"></span>
                        <?php _e('Save Settings', 'job-solutions-client'); ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
    
    <script>
    jQuery(document).ready(function($) {
        $('.jssc-color-picker').wpColorPicker();
        
        $('#jssc-reset-colors').on('click', function() {
            if(confirm('<?php _e('Are you sure you want to reset all colors?', 'job-solutions-client'); ?>')) {
                $('.jssc-color-picker').each(function() {
                    var defaultColor = $(this).data('default-color');
                    $(this).wpColorPicker('color', defaultColor);
                });
            }
        });
    });
    </script>
    <?php
}
