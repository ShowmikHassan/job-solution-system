<?php
/**
 * API Settings Pages
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

// Register settings
add_action('admin_init', function() {
    register_setting('jss_api_settings', 'jss_api_enabled');
    register_setting('jss_api_settings', 'jss_api_rate_limit');
    register_setting('jss_api_settings', 'jss_api_cache_duration');
    register_setting('jss_api_settings', 'jss_api_log_retention');
});

/**
 * Render API Provider tab
 */
function jss_render_api_provider_tab() {
    // Ensure tables exist
    if (!jss_tables_exist()) {
        jss_create_api_tables();
    }
    
    $api_enabled = get_option('jss_api_enabled', false);
    $rate_limit = get_option('jss_api_rate_limit', 100);
    $cache_duration = get_option('jss_api_cache_duration', 300);
    $log_retention = get_option('jss_api_log_retention', 30);
    $api_url = home_url('/wp-json/jss/v1/');
    
    $clients = jss_get_clients();
    $exam_hierarchy = jss_get_exam_hierarchy();
    
    // Calculate pending sync count
    $pending_sync_query = new WP_Query([
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_query' => [
            'relation' => 'OR',
            [
                'key' => '_jss_synced',
                'compare' => 'NOT EXISTS',
            ],
            [
                'key' => '_jss_synced',
                'value' => '1',
                'compare' => '!=',
            ]
        ]
    ]);
    $pending_sync_count = $pending_sync_query->found_posts;
    ?>
    
    <!-- API Settings -->
    <div class="jss-card">
        <div class="jss-card-header">
            <h2><span class="dashicons dashicons-rest-api"></span> <?php _e('API Settings', 'job-solutions-system'); ?></h2>
        </div>
        <div class="jss-card-body">
            <form method="post" action="options.php" id="jss-api-settings-form">
                <?php settings_fields('jss_api_settings'); ?>
                
                <!-- Horizontal API Settings Row -->
                <div class="jss-api-inline-settings">
                    <div class="jss-api-inline-item jss-api-toggle-item">
                        <label class="jss-switch">
                            <input type="checkbox" name="jss_api_enabled" value="1" <?php checked($api_enabled, true); ?>>
                            <span class="jss-switch-slider"></span>
                        </label>
                        <div class="jss-api-inline-text">
                            <span class="jss-api-inline-label"><?php _e('Enable API', 'job-solutions-system'); ?></span>
                            <span class="jss-api-inline-hint"><?php _e('Allow external sites to access questions via API', 'job-solutions-system'); ?></span>
                        </div>
                    </div>
                    
                    <div class="jss-api-inline-item">
                        <label class="jss-api-inline-label"><?php _e('API Base URL', 'job-solutions-system'); ?></label>
                        <div class="jss-api-url-field">
                            <input type="text" value="<?php echo esc_url($api_url); ?>" readonly class="jss-input-readonly">
                            <button type="button" class="jss-btn-icon-circle jss-copy-btn" data-copy="<?php echo esc_url($api_url); ?>" title="<?php esc_attr_e('Copy URL', 'job-solutions-system'); ?>">
                                <span class="dashicons dashicons-clipboard"></span>
                            </button>
                        </div>
                    </div>
                    
                    <div class="jss-api-inline-item jss-api-inline-small">
                        <label class="jss-api-inline-label"><?php _e('Default Rate Limit', 'job-solutions-system'); ?></label>
                        <div class="jss-inline-input-group">
                            <input type="number" name="jss_api_rate_limit" value="<?php echo esc_attr($rate_limit); ?>" min="1" max="1000">
                            <span class="jss-input-suffix"><?php _e('requests/min', 'job-solutions-system'); ?></span>
                        </div>
                    </div>
                    
                    <div class="jss-api-inline-item jss-api-inline-small">
                        <label class="jss-api-inline-label"><?php _e('Cache Duration', 'job-solutions-system'); ?></label>
                        <div class="jss-inline-input-group">
                            <input type="number" name="jss_api_cache_duration" value="<?php echo esc_attr($cache_duration); ?>" min="0" max="86400">
                            <span class="jss-input-suffix"><?php _e('seconds', 'job-solutions-system'); ?></span>
                        </div>
                    </div>
                    
                    <div class="jss-api-inline-item jss-api-inline-small">
                        <label class="jss-api-inline-label"><?php _e('Log Retention', 'job-solutions-system'); ?></label>
                        <div class="jss-inline-input-group">
                            <input type="number" name="jss_api_log_retention" value="<?php echo esc_attr($log_retention); ?>" min="1" max="365">
                            <span class="jss-input-suffix"><?php _e('days', 'job-solutions-system'); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="jss-api-settings-actions">
                    <button type="submit" class="jss-btn jss-btn-primary">
                        <span class="dashicons dashicons-saved"></span>
                        <?php _e('Save Settings', 'job-solutions-system'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Sync to Clients Section -->
    <div class="jss-card">
        <div class="jss-card-header">
            <h2><span class="dashicons dashicons-update"></span> <?php _e('Sync to Clients', 'job-solutions-system'); ?></h2>
            <?php 
            $last_sync = get_option('jss_last_sync', '');
            if ($last_sync): 
                $sync_ago = human_time_diff(strtotime($last_sync)) . ' ' . __('ago', 'job-solutions-system');
            ?>
                <span class="jss-sync-time"><?php _e('Last synced:', 'job-solutions-system'); ?> <?php echo esc_html($sync_ago); ?></span>
            <?php endif; ?>
        </div>
        <div class="jss-card-body">
            <div class="jss-sync-status">
                <div class="jss-sync-indicator">
                    <span class="jss-sync-count" id="jss-pending-sync-count"><?php echo esc_html($pending_sync_count); ?></span>
                    <span class="jss-sync-label"><?php _e('Questions pending sync', 'job-solutions-system'); ?></span>
                </div>
                <p class="jss-sync-desc"><?php _e('New questions are visible on your parent site immediately. Click "Sync to Clients" to make them available via API to client sites.', 'job-solutions-system'); ?></p>
            </div>
            <button type="button" class="jss-btn jss-btn-primary" id="jss-sync-clients">
                <span class="dashicons dashicons-update"></span>
                <?php _e('Sync to Clients', 'job-solutions-system'); ?>
            </button>
        </div>
    </div>

    
    <!-- Add New Client -->
    <div class="jss-card">
        <div class="jss-card-header jss-card-header-green">
            <h2><span class="dashicons dashicons-plus-alt"></span> <?php _e('Add New Client', 'job-solutions-system'); ?></h2>
        </div>
        <div class="jss-card-body">
            <form id="jss-add-client-form">
                <?php wp_nonce_field('jss_api_nonce', 'jss_api_nonce'); ?>
                
                <div class="jss-form-grid">
                    <div class="jss-form-field">
                        <label for="jss-client-name"><?php _e('Client Name', 'job-solutions-system'); ?> <span class="required">*</span></label>
                        <input type="text" id="jss-client-name" name="name" required placeholder="<?php _e('e.g., My Partner Site', 'job-solutions-system'); ?>">
                    </div>
                    
                    <div class="jss-form-field">
                        <label for="jss-client-domain"><?php _e('Domain URL', 'job-solutions-system'); ?> <span class="required">*</span></label>
                        <input type="url" id="jss-client-domain" name="domain" required placeholder="https://example.com">
                    </div>
                    
                    <div class="jss-form-field">
                        <label><?php _e('Access Level', 'job-solutions-system'); ?></label>
                        <div class="jss-access-toggle">
                            <label class="jss-toggle-option" data-value="full">
                                <input type="radio" name="access_level" value="full" checked>
                                <span class="jss-toggle-btn">
                                    <span class="dashicons dashicons-unlock"></span>
                                    <?php _e('Full Access', 'job-solutions-system'); ?>
                                </span>
                            </label>
                            <label class="jss-toggle-option" data-value="limited">
                                <input type="radio" name="access_level" value="limited">
                                <span class="jss-toggle-btn">
                                    <span class="dashicons dashicons-lock"></span>
                                    <?php _e('Limited', 'job-solutions-system'); ?>
                                </span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="jss-form-field">
                        <label for="jss-client-rate"><?php _e('Custom Rate Limit', 'job-solutions-system'); ?></label>
                        <div class="jss-input-group">
                            <input type="number" id="jss-client-rate" name="rate_limit" placeholder="<?php echo esc_attr($rate_limit); ?>" min="1" max="1000">
                            <span class="jss-input-suffix"><?php _e('req/min', 'job-solutions-system'); ?></span>
                        </div>
                        <p class="jss-field-hint"><?php _e('Leave empty to use default', 'job-solutions-system'); ?></p>
                    </div>
                    
                    <div class="jss-form-field jss-exam-selection jss-form-field-full" style="display:none;">
                        <label><?php _e('Allowed Exams', 'job-solutions-system'); ?></label>
                        <div class="jss-exam-toggles">
                            <?php foreach ($exam_hierarchy as $parent_id => $data): ?>
                                <div class="jss-exam-toggle">
                                    <span class="jss-exam-name"><?php echo esc_html($data['term']->name); ?></span>
                                    <label class="jss-mini-switch">
                                        <input type="checkbox" name="allowed_exams[]" value="<?php echo esc_attr($parent_id); ?>">
                                        <span class="jss-mini-switch-slider"></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="jss-exam-actions">
                            <button type="button" class="jss-btn jss-btn-sm jss-btn-link" id="jss-select-all-exams"><?php _e('Select All', 'job-solutions-system'); ?></button>
                            <button type="button" class="jss-btn jss-btn-sm jss-btn-link" id="jss-deselect-all-exams"><?php _e('Deselect All', 'job-solutions-system'); ?></button>
                        </div>
                    </div>
                    
                    <div class="jss-form-field jss-form-field-full">
                        <label for="jss-client-notes"><?php _e('Notes', 'job-solutions-system'); ?></label>
                        <textarea id="jss-client-notes" name="notes" rows="2" placeholder="<?php _e('Optional notes about this client...', 'job-solutions-system'); ?>"></textarea>
                    </div>
                </div>
                
                <div class="jss-form-actions">
                    <button type="submit" class="jss-btn jss-btn-success">
                        <span class="dashicons dashicons-plus-alt"></span>
                        <?php _e('Generate API Key', 'job-solutions-system'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- API Key Modal -->
    <div class="jss-modal" id="jss-api-key-modal" style="display:none;">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-success">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <h3><?php _e('API Key Generated!', 'job-solutions-system'); ?></h3>
            <p><?php _e('Copy this key now. It will only be shown once!', 'job-solutions-system'); ?></p>
            
            <div class="jss-key-display-container">
                <div class="jss-key-display">
                    <input type="text" id="jss-new-api-key" readonly>
                </div>
                <button type="button" class="jss-key-copy-btn" id="jss-copy-new-key">
                    <span class="dashicons dashicons-clipboard"></span>
                </button>
            </div>
            
            <div class="jss-modal-buttons jss-modal-buttons-center">
                <button type="button" class="jss-btn jss-btn-primary jss-btn-lg" id="jss-close-api-key-modal">
                    <?php _e('Done', 'job-solutions-system'); ?>
                </button>
            </div>
        </div>
    </div>

    
    <!-- Client List -->
    <div class="jss-card">
        <div class="jss-card-header">
            <h2><span class="dashicons dashicons-groups"></span> <?php _e('Connected Clients', 'job-solutions-system'); ?></h2>
            <span class="jss-badge jss-badge-info" id="jss-clients-count"><?php echo count($clients); ?> <?php _e('clients', 'job-solutions-system'); ?></span>
        </div>
        <div class="jss-card-body jss-card-body-table">
            <?php if (empty($clients)): ?>
                <div class="jss-empty-state">
                    <span class="dashicons dashicons-groups"></span>
                    <p><?php _e('No clients yet. Add your first client above.', 'job-solutions-system'); ?></p>
                </div>
            <?php else: ?>
                <table class="jss-table jss-clients-table">
                    <thead>
                        <tr>
                            <th><?php _e('Client', 'job-solutions-system'); ?></th>
                            <th><?php _e('API Key', 'job-solutions-system'); ?></th>
                            <th><?php _e('Access', 'job-solutions-system'); ?></th>
                            <th><?php _e('Status', 'job-solutions-system'); ?></th>
                            <th><?php _e('Requests', 'job-solutions-system'); ?></th>
                            <th><?php _e('Last Access', 'job-solutions-system'); ?></th>
                            <th><?php _e('Actions', 'job-solutions-system'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="jss-clients-tbody">
                        <?php foreach ($clients as $client): ?>
                            <?php echo jss_render_client_row($client); ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Edit Client Modal -->
    <div class="jss-modal" id="jss-edit-client-modal" style="display:none;">
        <div class="jss-modal-content jss-modal-lg">
            <div class="jss-modal-header">
                <h3><?php _e('Edit Client', 'job-solutions-system'); ?></h3>
                <button type="button" class="jss-modal-close" id="jss-close-edit-modal">&times;</button>
            </div>
            <form id="jss-edit-client-form">
                <input type="hidden" name="client_id" id="jss-edit-client-id">
                <?php wp_nonce_field('jss_api_nonce', 'jss_edit_nonce'); ?>
                
                <div class="jss-form-grid">
                    <div class="jss-form-field">
                        <label for="jss-edit-name"><?php _e('Client Name', 'job-solutions-system'); ?></label>
                        <input type="text" id="jss-edit-name" name="name" required>
                    </div>
                    
                    <div class="jss-form-field">
                        <label for="jss-edit-domain"><?php _e('Domain URL', 'job-solutions-system'); ?></label>
                        <input type="url" id="jss-edit-domain" name="domain" required>
                    </div>
                    
                    <div class="jss-form-field">
                        <label><?php _e('Access Level', 'job-solutions-system'); ?></label>
                        <div class="jss-access-toggle">
                            <label class="jss-toggle-option" data-value="full">
                                <input type="radio" name="edit_access_level" value="full">
                                <span class="jss-toggle-btn">
                                    <span class="dashicons dashicons-unlock"></span>
                                    <?php _e('Full Access', 'job-solutions-system'); ?>
                                </span>
                            </label>
                            <label class="jss-toggle-option" data-value="limited">
                                <input type="radio" name="edit_access_level" value="limited">
                                <span class="jss-toggle-btn">
                                    <span class="dashicons dashicons-lock"></span>
                                    <?php _e('Limited', 'job-solutions-system'); ?>
                                </span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="jss-form-field jss-edit-exam-selection" style="display:none;">
                        <label><?php _e('Allowed Exams', 'job-solutions-system'); ?></label>
                        <p class="jss-field-hint"><?php _e('Select which exams this client can access:', 'job-solutions-system'); ?></p>
                        <div class="jss-exam-grid">
                            <?php foreach ($exam_hierarchy as $parent_id => $data): ?>
                                <label class="jss-exam-card">
                                    <input type="checkbox" name="edit_allowed_exams[]" value="<?php echo esc_attr($parent_id); ?>">
                                    <span class="jss-exam-card-content">
                                        <span class="jss-exam-icon">
                                            <span class="dashicons dashicons-media-text"></span>
                                        </span>
                                        <span class="jss-exam-name"><?php echo esc_html($data['term']->name); ?></span>
                                        <span class="jss-exam-check">
                                            <span class="dashicons dashicons-yes"></span>
                                        </span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="jss-form-field">
                        <label for="jss-edit-rate"><?php _e('Custom Rate Limit', 'job-solutions-system'); ?></label>
                        <input type="number" id="jss-edit-rate" name="rate_limit" min="1" max="1000">
                    </div>
                    
                    <div class="jss-form-field jss-form-field-full">
                        <label for="jss-edit-notes"><?php _e('Notes', 'job-solutions-system'); ?></label>
                        <textarea id="jss-edit-notes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                
                <div class="jss-modal-footer">
                    <button type="button" class="jss-btn jss-btn-secondary" id="jss-cancel-edit"><?php _e('Cancel', 'job-solutions-system'); ?></button>
                    <button type="submit" class="jss-btn jss-btn-primary"><?php _e('Save Changes', 'job-solutions-system'); ?></button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirm Modal -->
    <div class="jss-modal" id="jss-delete-client-modal" style="display:none;">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-warning">
                <span class="dashicons dashicons-warning"></span>
            </div>
            <h3><?php _e('Delete Client?', 'job-solutions-system'); ?></h3>
            <p><?php _e('This will permanently revoke API access for this client.', 'job-solutions-system'); ?></p>
            <div class="jss-modal-buttons">
                <button type="button" class="jss-btn jss-btn-secondary" id="jss-cancel-delete-client"><?php _e('Cancel', 'job-solutions-system'); ?></button>
                <button type="button" class="jss-btn jss-btn-danger" id="jss-confirm-delete-client"><?php _e('Delete', 'job-solutions-system'); ?></button>
            </div>
        </div>
    </div>
    
    <!-- Regenerate Key Confirm Modal -->
    <div class="jss-modal" id="jss-regenerate-key-modal" style="display:none;">
        <div class="jss-modal-content">
            <div class="jss-modal-icon jss-modal-icon-warning">
                <span class="dashicons dashicons-update"></span>
            </div>
            <h3><?php _e('Regenerate API Key?', 'job-solutions-system'); ?></h3>
            <p><?php _e('The old key will stop working immediately. This action cannot be undone.', 'job-solutions-system'); ?></p>
            <input type="hidden" id="jss-regenerate-client-id" value="">
            <div class="jss-modal-buttons">
                <button type="button" class="jss-btn jss-btn-secondary" id="jss-cancel-regenerate"><?php _e('Cancel', 'job-solutions-system'); ?></button>
                <button type="button" class="jss-btn jss-btn-primary" id="jss-confirm-regenerate"><?php _e('Regenerate', 'job-solutions-system'); ?></button>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Render single client row
 */
function jss_render_client_row($client) {
    $permissions = jss_get_client_permissions($client->id);
    $access_text = $client->access_level === 'full' ? __('Full', 'job-solutions-system') : sprintf(__('Limited (%d exams)', 'job-solutions-system'), count($permissions));
    
    $status_class = $client->status === 'active' ? 'success' : ($client->status === 'revoked' ? 'danger' : 'secondary');
    $status_text = ucfirst($client->status);
    
    // Properly validate last_access timestamp before calculating time diff
    $last_access = __('Never', 'job-solutions-system');
    if (!empty($client->last_access) && $client->last_access !== '0000-00-00 00:00:00') {
        $timestamp = strtotime($client->last_access);
        if ($timestamp && $timestamp > 0) {
            $last_access = human_time_diff($timestamp, current_time('timestamp')) . ' ' . __('ago', 'job-solutions-system');
        }
    }
    
    ob_start();
    ?>
    <tr data-client-id="<?php echo esc_attr($client->id); ?>">
        <td>
            <div class="jss-client-info">
                <strong><?php echo esc_html($client->name); ?></strong>
                <span class="jss-client-domain"><?php echo esc_html($client->domain); ?></span>
            </div>
        </td>
        <td>
            <code class="jss-api-key-preview"><?php echo esc_html($client->api_key_prefix); ?>****</code>
        </td>
        <td>
            <span class="jss-badge jss-badge-<?php echo $client->access_level === 'full' ? 'success' : 'warning'; ?>">
                <?php echo esc_html($access_text); ?>
            </span>
        </td>
        <td>
            <span class="jss-badge jss-badge-<?php echo esc_attr($status_class); ?>">
                <?php echo esc_html($status_text); ?>
            </span>
        </td>
        <td><?php echo number_format_i18n($client->request_count); ?></td>
        <td><?php echo esc_html($last_access); ?></td>
        <td>
            <div class="jss-actions">
                <button type="button" class="jss-btn jss-btn-sm jss-btn-icon jss-edit-client" data-id="<?php echo esc_attr($client->id); ?>">
                    <span class="dashicons dashicons-edit"></span>
                </button>
                <button type="button" class="jss-btn jss-btn-sm jss-btn-icon jss-regenerate-key" data-id="<?php echo esc_attr($client->id); ?>">
                    <span class="dashicons dashicons-update"></span>
                </button>
                <?php if ($client->status === 'active'): ?>
                    <button type="button" class="jss-btn jss-btn-sm jss-btn-icon jss-toggle-client" data-id="<?php echo esc_attr($client->id); ?>" data-action="deactivate">
                        <span class="dashicons dashicons-hidden"></span>
                    </button>
                <?php else: ?>
                    <button type="button" class="jss-btn jss-btn-sm jss-btn-icon jss-toggle-client" data-id="<?php echo esc_attr($client->id); ?>" data-action="activate">
                        <span class="dashicons dashicons-visibility"></span>
                    </button>
                <?php endif; ?>
                <button type="button" class="jss-btn jss-btn-sm jss-btn-icon jss-btn-danger jss-delete-client" data-id="<?php echo esc_attr($client->id); ?>">
                    <span class="dashicons dashicons-trash"></span>
                </button>
            </div>
        </td>
    </tr>

    <?php
    return ob_get_clean();
}

// AJAX Handlers
add_action('wp_ajax_jss_add_client', 'jss_ajax_add_client');
function jss_ajax_add_client() {
    check_ajax_referer('jss_api_nonce', 'jss_api_nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    $data = [
        'name' => sanitize_text_field($_POST['name'] ?? ''),
        'domain' => esc_url_raw($_POST['domain'] ?? ''),
        'access_level' => sanitize_text_field($_POST['access_level'] ?? 'full'),
        'rate_limit' => absint($_POST['rate_limit'] ?? 0),
        'notes' => sanitize_textarea_field($_POST['notes'] ?? ''),
        'allowed_exams' => isset($_POST['allowed_exams']) ? array_map('absint', $_POST['allowed_exams']) : [],
    ];
    
    if (empty($data['name']) || empty($data['domain'])) {
        wp_send_json_error(['message' => __('Name and domain are required', 'job-solutions-system')]);
    }
    
    $result = jss_create_client($data);
    
    if (is_wp_error($result)) {
        wp_send_json_error(['message' => $result->get_error_message()]);
    }
    
    $client = jss_get_client($result['client_id']);
    
    wp_send_json_success([
        'api_key' => $result['api_key'],
        'client_html' => jss_render_client_row($client),
    ]);
}

add_action('wp_ajax_jss_update_client', 'jss_ajax_update_client');
function jss_ajax_update_client() {
    check_ajax_referer('jss_api_nonce', 'jss_edit_nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    $client_id = absint($_POST['client_id'] ?? 0);
    
    $data = [
        'name' => sanitize_text_field($_POST['name'] ?? ''),
        'domain' => esc_url_raw($_POST['domain'] ?? ''),
        'access_level' => sanitize_text_field($_POST['edit_access_level'] ?? 'full'),
        'rate_limit' => absint($_POST['rate_limit'] ?? 0),
        'notes' => sanitize_textarea_field($_POST['notes'] ?? ''),
        'allowed_exams' => isset($_POST['edit_allowed_exams']) ? array_map('absint', $_POST['edit_allowed_exams']) : [],
    ];
    
    $result = jss_update_client($client_id, $data);
    
    if (!$result) {
        wp_send_json_error(['message' => __('Failed to update client', 'job-solutions-system')]);
    }
    
    $client = jss_get_client($client_id);
    
    wp_send_json_success([
        'client_html' => jss_render_client_row($client),
    ]);
}

add_action('wp_ajax_jss_get_client', 'jss_ajax_get_client');
function jss_ajax_get_client() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    $client_id = absint($_POST['client_id'] ?? 0);
    $client = jss_get_client($client_id);
    
    if (!$client) {
        wp_send_json_error(['message' => __('Client not found', 'job-solutions-system')]);
    }
    
    $permissions = jss_get_client_permissions($client_id);
    
    wp_send_json_success([
        'id' => $client->id,
        'name' => $client->name,
        'domain' => $client->domain,
        'access_level' => $client->access_level,
        'rate_limit' => $client->rate_limit,
        'notes' => $client->notes,
        'allowed_exams' => $permissions,
    ]);
}

add_action('wp_ajax_jss_delete_client', 'jss_ajax_delete_client');
function jss_ajax_delete_client() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    $client_id = absint($_POST['client_id'] ?? 0);
    $result = jss_delete_client($client_id);
    
    if (!$result) {
        wp_send_json_error(['message' => __('Failed to delete client', 'job-solutions-system')]);
    }
    
    wp_send_json_success();
}

add_action('wp_ajax_jss_toggle_client', 'jss_ajax_toggle_client');
function jss_ajax_toggle_client() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    $client_id = absint($_POST['client_id'] ?? 0);
    $action = sanitize_text_field($_POST['toggle_action'] ?? '');
    
    $status = $action === 'activate' ? 'active' : 'inactive';
    $result = jss_update_client($client_id, ['status' => $status]);
    
    if (!$result) {
        wp_send_json_error(['message' => __('Failed to update client', 'job-solutions-system')]);
    }
    
    $client = jss_get_client($client_id);
    
    wp_send_json_success([
        'client_html' => jss_render_client_row($client),
    ]);
}

add_action('wp_ajax_jss_regenerate_key', 'jss_ajax_regenerate_key');
function jss_ajax_regenerate_key() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    $client_id = absint($_POST['client_id'] ?? 0);
    $api_key = jss_regenerate_api_key($client_id);
    
    if (is_wp_error($api_key)) {
        wp_send_json_error(['message' => $api_key->get_error_message()]);
    }
    
    $client = jss_get_client($client_id);
    
    wp_send_json_success([
        'api_key' => $api_key,
        'client_html' => jss_render_client_row($client),
    ]);
}

// Sync Clients Handler
add_action('wp_ajax_jss_sync_clients', 'jss_ajax_sync_clients');
function jss_ajax_sync_clients() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    // Get all unsynced posts
    $args = [
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'posts_per_page' => 50, // Process in batches
        'fields' => 'ids',
        'meta_query' => [
            'relation' => 'OR',
            [
                'key' => '_jss_synced',
                'compare' => 'NOT EXISTS',
            ],
            [
                'key' => '_jss_synced',
                'value' => '1',
                'compare' => '!=',
            ]
        ]
    ];
    
    $query = new WP_Query($args);
    $updated = 0;
    
    if ($query->have_posts()) {
        foreach ($query->posts as $post_id) {
            update_post_meta($post_id, '_jss_synced', '1');
            $updated++;
        }
    }
    
    $remaining = $query->found_posts - $updated;
    update_option('jss_last_sync', current_time('mysql'));
    
    wp_send_json_success([
        'synced' => $updated,
        'remaining' => $remaining,
        'message' => $updated > 0 ? sprintf(__('Synced %d questions.', 'job-solutions-system'), $updated) : __('All questions are already synced.', 'job-solutions-system')
    ]);
}
