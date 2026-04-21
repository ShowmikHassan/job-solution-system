<?php
/**
 * API Client Manager
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Get all clients
 */
function jss_get_clients($args = []) {
    global $wpdb;
    
    $defaults = [
        'status' => '',
        'orderby' => 'created_at',
        'order' => 'DESC',
        'limit' => 100,
        'offset' => 0,
    ];
    
    $args = wp_parse_args($args, $defaults);
    $table = jss_get_clients_table();
    
    $where = '1=1';
    $params = [];
    
    if (!empty($args['status'])) {
        $where .= ' AND status = %s';
        $params[] = $args['status'];
    }
    
    $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
    if (!$orderby) {
        $orderby = 'created_at DESC';
    }
    
    $sql = "SELECT * FROM $table WHERE $where ORDER BY $orderby LIMIT %d OFFSET %d";
    $params[] = $args['limit'];
    $params[] = $args['offset'];
    
    if (!empty($params)) {
        $sql = $wpdb->prepare($sql, $params);
    }
    
    return $wpdb->get_results($sql);
}

/**
 * Get single client by ID
 */
function jss_get_client($client_id) {
    global $wpdb;
    $table = jss_get_clients_table();
    
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE id = %d",
        $client_id
    ));
}

/**
 * Get client by domain
 */
function jss_get_client_by_domain($domain) {
    global $wpdb;
    $table = jss_get_clients_table();
    
    $parsed = parse_url($domain);
    $host = isset($parsed['host']) ? $parsed['host'] : $domain;
    
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE domain LIKE %s",
        '%' . $wpdb->esc_like($host) . '%'
    ));
}

/**
 * Create new client
 */
function jss_create_client($data) {
    global $wpdb;
    $table = jss_get_clients_table();
    
    // Generate API key
    $api_key = jss_generate_api_key();
    
    $result = $wpdb->insert($table, [
        'name' => sanitize_text_field($data['name']),
        'domain' => esc_url_raw($data['domain']),
        'api_key_hash' => jss_hash_api_key($api_key),
        'api_key_prefix' => jss_get_api_key_prefix($api_key),
        'status' => 'active',
        'access_level' => isset($data['access_level']) ? $data['access_level'] : 'full',
        'rate_limit' => isset($data['rate_limit']) ? absint($data['rate_limit']) : null,
        'notes' => isset($data['notes']) ? sanitize_textarea_field($data['notes']) : '',
        'created_at' => current_time('mysql'),
        'updated_at' => current_time('mysql'),
    ], ['%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s']);
    
    if ($result === false) {
        return new WP_Error('db_error', __('Failed to create client', 'job-solutions-system'));
    }
    
    $client_id = $wpdb->insert_id;
    
    // Save exam permissions if limited access
    if (isset($data['access_level']) && $data['access_level'] === 'limited' && !empty($data['allowed_exams'])) {
        jss_save_client_permissions($client_id, $data['allowed_exams']);
    }
    
    return [
        'client_id' => $client_id,
        'api_key' => $api_key, // Return full key only on creation
    ];
}

/**
 * Update client
 */
function jss_update_client($client_id, $data) {
    global $wpdb;
    $table = jss_get_clients_table();
    
    $update_data = [];
    $format = [];
    
    if (isset($data['name'])) {
        $update_data['name'] = sanitize_text_field($data['name']);
        $format[] = '%s';
    }
    
    if (isset($data['domain'])) {
        $update_data['domain'] = esc_url_raw($data['domain']);
        $format[] = '%s';
    }
    
    if (isset($data['status'])) {
        $update_data['status'] = $data['status'];
        $format[] = '%s';
    }
    
    if (isset($data['access_level'])) {
        $update_data['access_level'] = $data['access_level'];
        $format[] = '%s';
    }
    
    if (isset($data['rate_limit'])) {
        $update_data['rate_limit'] = $data['rate_limit'] ? absint($data['rate_limit']) : null;
        $format[] = '%d';
    }
    
    if (isset($data['notes'])) {
        $update_data['notes'] = sanitize_textarea_field($data['notes']);
        $format[] = '%s';
    }
    
    $update_data['updated_at'] = current_time('mysql');
    $format[] = '%s';
    
    $result = $wpdb->update($table, $update_data, ['id' => $client_id], $format, ['%d']);
    
    // Update exam permissions
    if (isset($data['allowed_exams'])) {
        jss_save_client_permissions($client_id, $data['allowed_exams']);
    }
    
    return $result !== false;
}

/**
 * Delete client
 */
function jss_delete_client($client_id) {
    global $wpdb;
    
    // Delete permissions first
    $wpdb->delete(jss_get_permissions_table(), ['client_id' => $client_id], ['%d']);
    
    // Delete client
    return $wpdb->delete(jss_get_clients_table(), ['id' => $client_id], ['%d']);
}

/**
 * Regenerate API key for client
 */
function jss_regenerate_api_key($client_id) {
    global $wpdb;
    $table = jss_get_clients_table();
    
    $api_key = jss_generate_api_key();
    
    $result = $wpdb->update($table, [
        'api_key_hash' => jss_hash_api_key($api_key),
        'api_key_prefix' => jss_get_api_key_prefix($api_key),
        'updated_at' => current_time('mysql'),
    ], ['id' => $client_id], ['%s', '%s', '%s'], ['%d']);
    
    if ($result === false) {
        return new WP_Error('db_error', __('Failed to regenerate API key', 'job-solutions-system'));
    }
    
    return $api_key;
}

/**
 * Save client exam permissions
 */
function jss_save_client_permissions($client_id, $exam_ids) {
    global $wpdb;
    $table = jss_get_permissions_table();
    
    // Delete existing permissions
    $wpdb->delete($table, ['client_id' => $client_id], ['%d']);
    
    // Insert new permissions
    foreach ($exam_ids as $exam_id) {
        $wpdb->insert($table, [
            'client_id' => $client_id,
            'exam_id' => absint($exam_id),
            'created_at' => current_time('mysql'),
        ], ['%d', '%d', '%s']);
    }
}

/**
 * Get client exam permissions
 */
function jss_get_client_permissions($client_id) {
    global $wpdb;
    $table = jss_get_permissions_table();
    
    return $wpdb->get_col($wpdb->prepare(
        "SELECT exam_id FROM $table WHERE client_id = %d",
        $client_id
    ));
}

/**
 * Check if client has access to exam
 */
function jss_client_has_exam_access($client, $exam_id) {
    if ($client->access_level === 'full') {
        return true;
    }
    
    $permissions = jss_get_client_permissions($client->id);
    return in_array($exam_id, $permissions);
}

/**
 * Get allowed exam IDs for client
 */
function jss_get_client_allowed_exams($client) {
    if ($client->access_level === 'full') {
        return null; // null means all exams
    }
    
    return jss_get_client_permissions($client->id);
}

/**
 * Get clients count
 */
function jss_get_clients_count($status = '') {
    global $wpdb;
    $table = jss_get_clients_table();
    
    if ($status) {
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE status = %s",
            $status
        ));
    }
    
    return $wpdb->get_var("SELECT COUNT(*) FROM $table");
}

/**
 * Get pending sync count (placeholder for future feature)
 */
function jss_get_pending_sync_count() {
    return 0;
}
