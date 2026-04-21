<?php
/**
 * API Analytics
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Get analytics overview
 */
function jss_get_analytics_overview() {
    global $wpdb;
    $logs_table = jss_get_logs_table();
    $clients_table = jss_get_clients_table();
    
    $total_clients = $wpdb->get_var("SELECT COUNT(*) FROM $clients_table");
    $active_clients = $wpdb->get_var("SELECT COUNT(*) FROM $clients_table WHERE status = 'active'");
    
    $today = current_time('Y-m-d');
    $week_ago = date('Y-m-d', strtotime('-7 days'));
    
    $requests_today = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $logs_table WHERE DATE(created_at) = %s",
        $today
    ));
    
    $requests_week = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $logs_table WHERE created_at >= %s",
        $week_ago . ' 00:00:00'
    ));
    
    $avg_response = $wpdb->get_var($wpdb->prepare(
        "SELECT AVG(response_time) FROM $logs_table WHERE created_at >= %s AND response_time IS NOT NULL",
        date('Y-m-d H:i:s', strtotime('-24 hours'))
    ));
    
    $error_count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $logs_table WHERE created_at >= %s AND status_code >= 400",
        date('Y-m-d H:i:s', strtotime('-24 hours'))
    ));
    
    $total_24h = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $logs_table WHERE created_at >= %s",
        date('Y-m-d H:i:s', strtotime('-24 hours'))
    ));
    
    $error_rate = $total_24h > 0 ? round(($error_count / $total_24h) * 100, 1) : 0;
    
    return [
        'total_clients' => (int) $total_clients,
        'active_clients' => (int) $active_clients,
        'requests_today' => (int) $requests_today,
        'requests_week' => (int) $requests_week,
        'avg_response_time' => round($avg_response ?: 0),
        'error_rate' => $error_rate,
    ];
}

/**
 * Get chart data for requests over time
 */
function jss_get_requests_chart_data($period = 'week') {
    global $wpdb;
    $logs_table = jss_get_logs_table();
    
    $data = [];
    
    switch ($period) {
        case 'day':
            // Last 24 hours by hour
            for ($i = 23; $i >= 0; $i--) {
                $hour = date('Y-m-d H:00:00', strtotime("-$i hours"));
                $hour_end = date('Y-m-d H:59:59', strtotime("-$i hours"));
                
                $count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $logs_table WHERE created_at >= %s AND created_at <= %s",
                    $hour,
                    $hour_end
                ));
                
                $data[] = [
                    'label' => date('H:i', strtotime($hour)),
                    'value' => (int) $count,
                ];
            }
            break;
            
        case 'week':
            // Last 7 days
            for ($i = 6; $i >= 0; $i--) {
                $day = date('Y-m-d', strtotime("-$i days"));
                
                $count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $logs_table WHERE DATE(created_at) = %s",
                    $day
                ));
                
                $data[] = [
                    'label' => date('M j', strtotime($day)),
                    'value' => (int) $count,
                ];
            }
            break;
            
        case 'month':
            // Last 30 days
            for ($i = 29; $i >= 0; $i--) {
                $day = date('Y-m-d', strtotime("-$i days"));
                
                $count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $logs_table WHERE DATE(created_at) = %s",
                    $day
                ));
                
                $data[] = [
                    'label' => date('M j', strtotime($day)),
                    'value' => (int) $count,
                ];
            }
            break;
    }
    
    return $data;
}

/**
 * Get top clients data
 */
function jss_get_top_clients_data() {
    global $wpdb;
    $logs_table = jss_get_logs_table();
    $clients_table = jss_get_clients_table();
    
    $results = $wpdb->get_results("
        SELECT c.name, COUNT(l.id) as request_count 
        FROM $logs_table l 
        JOIN $clients_table c ON l.client_id = c.id 
        WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY l.client_id 
        ORDER BY request_count DESC 
        LIMIT 5
    ");
    
    $data = [];
    foreach ($results as $row) {
        $data[] = [
            'label' => $row->name,
            'value' => (int) $row->request_count,
        ];
    }
    
    return $data;
}

/**
 * Get requests by endpoint data
 */
function jss_get_endpoints_data() {
    global $wpdb;
    $logs_table = jss_get_logs_table();
    
    $results = $wpdb->get_results("
        SELECT endpoint, COUNT(*) as count 
        FROM $logs_table 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY endpoint 
        ORDER BY count DESC 
        LIMIT 10
    ");
    
    $data = [];
    foreach ($results as $row) {
        $data[] = [
            'label' => $row->endpoint,
            'value' => (int) $row->count,
        ];
    }
    
    return $data;
}

/**
 * Get logs with pagination
 */
function jss_get_logs($args = []) {
    global $wpdb;
    $logs_table = jss_get_logs_table();
    $clients_table = jss_get_clients_table();
    
    $defaults = [
        'client_id' => 0,
        'status' => '',
        'date_from' => '',
        'date_to' => '',
        'limit' => 50,
        'offset' => 0,
    ];
    
    $args = wp_parse_args($args, $defaults);
    
    $where = '1=1';
    $params = [];
    
    if ($args['client_id']) {
        $where .= ' AND l.client_id = %d';
        $params[] = $args['client_id'];
    }
    
    if ($args['status'] === 'success') {
        $where .= ' AND l.status_code < 400';
    } elseif ($args['status'] === 'error') {
        $where .= ' AND l.status_code >= 400';
    }
    
    if ($args['date_from']) {
        $where .= ' AND l.created_at >= %s';
        $params[] = $args['date_from'] . ' 00:00:00';
    }
    
    if ($args['date_to']) {
        $where .= ' AND l.created_at <= %s';
        $params[] = $args['date_to'] . ' 23:59:59';
    }
    
    $params[] = $args['limit'];
    $params[] = $args['offset'];
    
    $sql = "SELECT l.*, c.name as client_name 
            FROM $logs_table l 
            LEFT JOIN $clients_table c ON l.client_id = c.id 
            WHERE $where 
            ORDER BY l.created_at DESC 
            LIMIT %d OFFSET %d";
    
    $logs = $wpdb->get_results($wpdb->prepare($sql, $params));
    
    // Get total count
    $count_sql = "SELECT COUNT(*) FROM $logs_table l WHERE $where";
    array_pop($params); // Remove offset
    array_pop($params); // Remove limit
    
    if (!empty($params)) {
        $total = $wpdb->get_var($wpdb->prepare(str_replace('%d OFFSET %d', '', $count_sql), $params));
    } else {
        $total = $wpdb->get_var($count_sql);
    }
    
    return [
        'logs' => $logs,
        'total' => (int) $total,
    ];
}

/**
 * Clear old logs (or all logs if clear_all is true)
 */
function jss_clear_old_logs($clear_all = false) {
    global $wpdb;
    $logs_table = jss_get_logs_table();
    
    if ($clear_all) {
        // Delete ALL logs
        return $wpdb->query("DELETE FROM $logs_table");
    }
    
    // Delete only logs older than retention period
    $retention = get_option('jss_api_log_retention', 30);
    $cutoff = date('Y-m-d H:i:s', strtotime("-$retention days"));
    
    return $wpdb->query($wpdb->prepare(
        "DELETE FROM $logs_table WHERE created_at < %s",
        $cutoff
    ));
}

/**
 * Render Analytics tab
 */
function jss_render_analytics_tab() {
    $overview = jss_get_analytics_overview();
    $clients = jss_get_clients();
    ?>
    
    <!-- Overview Cards -->
    <div class="jss-analytics-overview">
        <div class="jss-stat-card">
            <div class="jss-stat-icon jss-stat-icon-blue">
                <span class="dashicons dashicons-groups"></span>
            </div>
            <div class="jss-stat-content">
                <span class="jss-stat-number"><?php echo number_format_i18n($overview['total_clients']); ?></span>
                <span class="jss-stat-label"><?php _e('Total Clients', 'job-solutions-system'); ?></span>
                <span class="jss-stat-sub"><?php echo sprintf(__('%d active', 'job-solutions-system'), $overview['active_clients']); ?></span>
            </div>
        </div>
        
        <div class="jss-stat-card">
            <div class="jss-stat-icon jss-stat-icon-green">
                <span class="dashicons dashicons-chart-bar"></span>
            </div>
            <div class="jss-stat-content">
                <span class="jss-stat-number"><?php echo number_format_i18n($overview['requests_today']); ?></span>
                <span class="jss-stat-label"><?php _e('Requests Today', 'job-solutions-system'); ?></span>
                <span class="jss-stat-sub"><?php echo sprintf(__('%s this week', 'job-solutions-system'), number_format_i18n($overview['requests_week'])); ?></span>
            </div>
        </div>
        
        <div class="jss-stat-card">
            <div class="jss-stat-icon jss-stat-icon-purple">
                <span class="dashicons dashicons-performance"></span>
            </div>
            <div class="jss-stat-content">
                <span class="jss-stat-number"><?php echo $overview['avg_response_time']; ?>ms</span>
                <span class="jss-stat-label"><?php _e('Avg Response Time', 'job-solutions-system'); ?></span>
                <span class="jss-stat-sub"><?php _e('Last 24 hours', 'job-solutions-system'); ?></span>
            </div>
        </div>
        
        <div class="jss-stat-card">
            <div class="jss-stat-icon jss-stat-icon-<?php echo $overview['error_rate'] > 5 ? 'red' : 'green'; ?>">
                <span class="dashicons dashicons-warning"></span>
            </div>
            <div class="jss-stat-content">
                <span class="jss-stat-number"><?php echo $overview['error_rate']; ?>%</span>
                <span class="jss-stat-label"><?php _e('Error Rate', 'job-solutions-system'); ?></span>
                <span class="jss-stat-sub"><?php _e('Last 24 hours', 'job-solutions-system'); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Charts -->
    <div class="jss-charts-grid">
        <div class="jss-card">
            <div class="jss-card-header">
                <h2><?php _e('Requests Over Time', 'job-solutions-system'); ?></h2>
                <select id="jss-chart-period" class="jss-select-sm">
                    <option value="day"><?php _e('Last 24 Hours', 'job-solutions-system'); ?></option>
                    <option value="week" selected><?php _e('Last 7 Days', 'job-solutions-system'); ?></option>
                    <option value="month"><?php _e('Last 30 Days', 'job-solutions-system'); ?></option>
                </select>
            </div>
            <div class="jss-card-body">
                <canvas id="jss-requests-chart" height="250"></canvas>
            </div>
        </div>
        
        <div class="jss-card">
            <div class="jss-card-header">
                <h2><?php _e('Top Clients', 'job-solutions-system'); ?></h2>
            </div>
            <div class="jss-card-body">
                <canvas id="jss-clients-chart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Logs -->
    <div class="jss-card">
        <div class="jss-card-header">
            <h2><span class="dashicons dashicons-list-view"></span> <?php _e('Access Logs', 'job-solutions-system'); ?></h2>
            <div class="jss-card-actions">
                <button type="button" class="jss-btn jss-btn-danger jss-btn-sm" id="jss-clear-logs-btn">
                    <span class="dashicons dashicons-trash"></span>
                    <?php _e('Clear Old Logs', 'job-solutions-system'); ?>
                </button>
            </div>
        </div>
        <div class="jss-card-body">
            <div class="jss-logs-filters">
                <select id="jss-logs-client" class="jss-select-sm">
                    <option value=""><?php _e('All Clients', 'job-solutions-system'); ?></option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?php echo esc_attr($client->id); ?>"><?php echo esc_html($client->name); ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="jss-logs-status" class="jss-select-sm">
                    <option value=""><?php _e('All Status', 'job-solutions-system'); ?></option>
                    <option value="success"><?php _e('Success (2xx)', 'job-solutions-system'); ?></option>
                    <option value="error"><?php _e('Errors (4xx/5xx)', 'job-solutions-system'); ?></option>
                </select>
                
                <input type="date" id="jss-logs-date-from" class="jss-input-sm">
                <input type="date" id="jss-logs-date-to" class="jss-input-sm">
                
                <button type="button" class="jss-btn jss-btn-primary jss-btn-sm" id="jss-filter-logs">
                    <?php _e('Filter', 'job-solutions-system'); ?>
                </button>
            </div>
            
            <div class="jss-logs-table-wrap">
                <table class="jss-table" id="jss-logs-table">
                    <thead>
                        <tr>
                            <th><?php _e('Time', 'job-solutions-system'); ?></th>
                            <th><?php _e('Client', 'job-solutions-system'); ?></th>
                            <th><?php _e('Endpoint', 'job-solutions-system'); ?></th>
                            <th><?php _e('Status', 'job-solutions-system'); ?></th>
                            <th><?php _e('Response', 'job-solutions-system'); ?></th>
                            <th><?php _e('IP', 'job-solutions-system'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="jss-logs-tbody">
                        <!-- Loaded via AJAX -->
                    </tbody>
                </table>
            </div>
            
            <div class="jss-logs-pagination">
                <button type="button" class="jss-btn jss-btn-secondary jss-btn-sm" id="jss-logs-prev" disabled><?php _e('Previous', 'job-solutions-system'); ?></button>
                <span id="jss-logs-page-info"></span>
                <button type="button" class="jss-btn jss-btn-secondary jss-btn-sm" id="jss-logs-next"><?php _e('Next', 'job-solutions-system'); ?></button>
            </div>
        </div>
    </div>
    
    <script>
    var jssChartData = {
        requests: <?php echo json_encode(jss_get_requests_chart_data('week')); ?>,
        clients: <?php echo json_encode(jss_get_top_clients_data()); ?>,
        endpoints: <?php echo json_encode(jss_get_endpoints_data()); ?>
    };
    </script>
    <?php
}

// AJAX handler for chart data
add_action('wp_ajax_jss_get_chart_data', 'jss_ajax_get_chart_data');
function jss_ajax_get_chart_data() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    $period = sanitize_text_field($_POST['period'] ?? 'week');
    $data = jss_get_requests_chart_data($period);
    
    wp_send_json_success($data);
}

// AJAX handler for logs
add_action('wp_ajax_jss_get_logs', 'jss_ajax_get_logs');
function jss_ajax_get_logs() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    $args = [
        'client_id' => absint($_POST['client_id'] ?? 0),
        'status' => sanitize_text_field($_POST['status'] ?? ''),
        'date_from' => sanitize_text_field($_POST['date_from'] ?? ''),
        'date_to' => sanitize_text_field($_POST['date_to'] ?? ''),
        'limit' => 50,
        'offset' => absint($_POST['offset'] ?? 0),
    ];
    
    $result = jss_get_logs($args);
    
    $html = '';
    foreach ($result['logs'] as $log) {
        $status_class = $log->status_code < 400 ? 'success' : 'danger';
        $html .= '<tr>';
        $html .= '<td>' . esc_html(date('M j, H:i', strtotime($log->created_at))) . '</td>';
        $html .= '<td>' . esc_html($log->client_name ?: '-') . '</td>';
        $html .= '<td><code>' . esc_html($log->endpoint) . '</code></td>';
        $html .= '<td><span class="jss-badge jss-badge-' . $status_class . '">' . esc_html($log->status_code) . '</span></td>';
        $html .= '<td>' . ($log->response_time ? $log->response_time . 'ms' : '-') . '</td>';
        $html .= '<td>' . esc_html($log->ip_address) . '</td>';
        $html .= '</tr>';
    }
    
    if (empty($html)) {
        $html = '<tr><td colspan="6" class="jss-empty">' . __('No logs found', 'job-solutions-system') . '</td></tr>';
    }
    
    wp_send_json_success([
        'html' => $html,
        'total' => $result['total'],
    ]);
}

// AJAX handler for clearing logs
add_action('wp_ajax_jss_clear_logs', 'jss_ajax_clear_logs');
function jss_ajax_clear_logs() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'job-solutions-system')]);
    }
    
    // Clear ALL logs (not just old ones)
    $deleted = jss_clear_old_logs(true);
    
    wp_send_json_success([
        'deleted' => $deleted,
        'message' => sprintf(__('%d log entries deleted', 'job-solutions-system'), $deleted),
    ]);
}
