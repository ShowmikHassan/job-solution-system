<?php
/**
 * API Database Tables
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Create API database tables
 */
function jss_create_api_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Clients table
    $table_clients = $wpdb->prefix . 'jss_api_clients';
    $sql_clients = "CREATE TABLE $table_clients (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        domain varchar(255) NOT NULL,
        api_key_hash varchar(64) NOT NULL,
        api_key_prefix varchar(12) NOT NULL,
        status enum('active','inactive','revoked') DEFAULT 'active',
        access_level enum('full','limited') DEFAULT 'full',
        rate_limit int(10) UNSIGNED DEFAULT NULL,
        request_count bigint(20) UNSIGNED DEFAULT 0,
        last_access datetime DEFAULT NULL,
        notes text,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY domain (domain),
        KEY status (status),
        KEY api_key_prefix (api_key_prefix)
    ) $charset_collate;";
    
    // Client permissions table (for selective data sharing)
    $table_permissions = $wpdb->prefix . 'jss_client_permissions';
    $sql_permissions = "CREATE TABLE $table_permissions (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        client_id bigint(20) UNSIGNED NOT NULL,
        exam_id bigint(20) UNSIGNED NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY client_exam (client_id, exam_id),
        KEY client_id (client_id),
        KEY exam_id (exam_id)
    ) $charset_collate;";
    
    // API logs table
    $table_logs = $wpdb->prefix . 'jss_api_logs';
    $sql_logs = "CREATE TABLE $table_logs (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        client_id bigint(20) UNSIGNED DEFAULT NULL,
        endpoint varchar(255) NOT NULL,
        method varchar(10) DEFAULT 'GET',
        status_code smallint(5) UNSIGNED NOT NULL,
        response_time int(10) UNSIGNED DEFAULT NULL,
        ip_address varchar(45) NOT NULL,
        user_agent varchar(500) DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY client_id (client_id),
        KEY created_at (created_at),
        KEY status_code (status_code)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_clients);
    dbDelta($sql_permissions);
    dbDelta($sql_logs);
    
    update_option('jss_db_version', '1.0.0');
}

/**
 * Get clients table name
 */
function jss_get_clients_table() {
    global $wpdb;
    return $wpdb->prefix . 'jss_api_clients';
}

/**
 * Get permissions table name
 */
function jss_get_permissions_table() {
    global $wpdb;
    return $wpdb->prefix . 'jss_client_permissions';
}

/**
 * Get logs table name
 */
function jss_get_logs_table() {
    global $wpdb;
    return $wpdb->prefix . 'jss_api_logs';
}

/**
 * Check if tables exist
 */
function jss_tables_exist() {
    global $wpdb;
    $table = jss_get_clients_table();
    return $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table)) === $table;
}
