<?php
/**
 * API Client - Communicates with parent site
 * @package JobSolutionsClient
 * @version 1.0.0
 */

if (!defined('ABSPATH')) exit;

class JSSC_API_Client {
    
    private $api_url;
    private $api_key;
    private $cache_duration;
    
    public function __construct() {
        $this->api_url = rtrim(get_option('jssc_api_url', ''), '/');
        $this->api_key = get_option('jssc_api_key', '');
        $this->cache_duration = get_option('jssc_cache_duration', 900);
    }
    
    /**
     * Check if client is configured
     */
    public function is_configured() {
        return !empty($this->api_url) && !empty($this->api_key);
    }
    
    /**
     * Check if client is enabled
     */
    public function is_enabled() {
        return get_option('jssc_enabled', false) && $this->is_configured();
    }
    
    /**
     * Make API request
     */
    public function request($endpoint, $params = [], $use_cache = true) {
        if (!$this->is_enabled()) {
            return new WP_Error('not_enabled', __('API client is not enabled', 'job-solutions-client'));
        }
        
        // Build cache key
        $cache_key = 'jssc_v3_' . md5($endpoint . serialize($params));
        
        // Check cache
        if ($use_cache && $this->cache_duration > 0) {
            $cached = get_transient($cache_key);
            if ($cached !== false) {
                return $cached;
            }
        }
        
        // Build URL
        $url = $this->api_url . '/' . ltrim($endpoint, '/');
        
        if (!empty($params)) {
            $url = add_query_arg($params, $url);
        }
        
        // Force timeout via filter (since direct arg seems to be ignored/overridden)
        $force_timeout_filter = function($r) {
            $r['timeout'] = 120;
            $r['user-agent'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'; // Mimic browser
            return $r;
        };
        add_filter('http_request_args', $force_timeout_filter, PHP_INT_MAX);

        // Force cURL options directly
        // Force cURL options directly
        $force_curl_action = function($handle) {
            curl_setopt($handle, CURLOPT_TIMEOUT, 120);
            curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 120);
            // curl_setopt($handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // Reverted: caused connection failure
        };
        add_action('http_api_curl', $force_curl_action, PHP_INT_MAX);

        // Make request
        $response = wp_remote_get($url, [
            'headers' => [
                'X-JSS-API-Key' => $this->api_key,
                'X-Client-Domain' => home_url(),
                'Content-Type' => 'application/json',
            ],
            'timeout' => 120, // Keep this as backup
            'sslverify' => false,
        ]);

        // Remove filters immediately
        remove_filter('http_request_args', $force_timeout_filter, PHP_INT_MAX);
        remove_action('http_api_curl', $force_curl_action, PHP_INT_MAX);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code !== 200) {
            $message = isset($data['message']) ? $data['message'] : __('API request failed: ' . $status_code, 'job-solutions-client');
            // If 403/401, it's a good sign connection worked but auth failed.
            return new WP_Error('api_error', $message, ['status' => $status_code]);
        }
        
        // Cache response
        if ($use_cache && $this->cache_duration > 0 && isset($data['success']) && $data['success']) {
            set_transient($cache_key, $data, $this->cache_duration);
        }
        
        return $data;
    }
    
    /**
     * Verify connection
     */
    public function verify() {
        return $this->request('verify', [], false);
    }
    
    /**
     * Get questions
     */
    public function get_questions($args = []) {
        $params = [];
        
        if (!empty($args['page'])) {
            $params['page'] = absint($args['page']);
        }
        
        if (!empty($args['per_page'])) {
            $params['per_page'] = absint($args['per_page']);
        }
        
        if (!empty($args['exam'])) {
            $params['exam'] = sanitize_text_field($args['exam']);
        }
        
        if (!empty($args['edition'])) {
            $params['edition'] = sanitize_text_field($args['edition']);
        }
        
        if (!empty($args['subject'])) {
            $params['subject'] = sanitize_text_field($args['subject']);
        }
        
        if (!empty($args['search'])) {
            $params['search'] = sanitize_text_field($args['search']);
        }
        
        return $this->request('questions', $params);
    }
    
    /**
     * Get single question
     */
    public function get_question($id) {
        return $this->request('questions/' . absint($id));
    }
    
    /**
     * Get exams
     */
    public function get_exams() {
        return $this->request('exams');
    }
    
    /**
     * Get single exam
     */
    public function get_exam($slug) {
        return $this->request('exams/' . sanitize_text_field($slug));
    }
    
    /**
     * Get subjects
     */
    public function get_subjects() {
        return $this->request('subjects');
    }
    
    /**
     * Get settings from parent
     */
    public function get_settings() {
        return $this->request('settings');
    }
    
    /**
     * Get statistics
     */
    public function get_stats() {
        return $this->request('stats');
    }
    
    /**
     * Clear all cache
     */
    public function clear_cache() {
        global $wpdb;
        
        $wpdb->query(
            "DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_jssc_%' OR option_name LIKE '_transient_timeout_jssc_%'"
        );
        
        return true;
    }
}

/**
 * Get API client instance
 */
function jssc_get_api_client() {
    static $client = null;
    
    if ($client === null) {
        $client = new JSSC_API_Client();
    }
    
    return $client;
}

/**
 * Get connection status
 */
function jssc_get_connection_status($force_check = false) {
    $enabled = get_option('jssc_enabled', false);
    $api_url = get_option('jssc_api_url', '');
    $api_key = get_option('jssc_api_key', '');
    
    if (!$enabled) {
        return ['status' => 'disabled', 'message' => ''];
    }
    
    if (empty($api_url) || empty($api_key)) {
        return ['status' => 'not_configured', 'message' => __('API URL and Key are required', 'job-solutions-client')];
    }
    
    // Check cached status (using option for persistence now)
    $cached_status = get_option('jssc_connection_status', false);
    
    // If we have a stored status and not forcing check, return it.
    // This allows "Blocked" or "Error" statuses to persist until re-checked.
    if ($cached_status !== false && !$force_check) {
        // If it's an old transient format or scalar, reset it
        if (!is_array($cached_status)) {
             return ['status' => 'unknown', 'message' => ''];
        }
        return $cached_status;
    }
    
    // If not forcing check, and no cache, return unknown (don't block page load)
    if (!$force_check) {
        return ['status' => 'unknown', 'message' => ''];
    }
    
    // Test connection (Blocking)
    $client = jssc_get_api_client();
    $result = $client->verify();
    
    if (is_wp_error($result)) {
        $status = [
            'status' => 'error',
            'message' => $result->get_error_message(),
        ];
    } else {
        // If connected, ALSO fetch stats to populate the dashboard immediately
        $stats = $client->get_stats();
        $data = isset($result['data']) ? $result['data'] : [];
        
        if (!is_wp_error($stats) && isset($stats['data'])) {
             $data = array_merge($data, $stats['data']);
        }
        
        // Ensure defaults exist if API didn't return them
        $defaults = [
            'total_questions' => 0,
            'total_exams' => 0,
            'total_subjects' => 0,
            'access_level' => 'unknown',
        ];
        $data = wp_parse_args($data, $defaults);

        $status = [
            'status' => 'connected',
            'message' => '',
            'data' => $data,
        ];
    }
    
    // Save persistently so user always sees last check result
    update_option('jssc_connection_status', $status);
    
    return $status;
}

/**
 * Get API stats
 */
function jssc_get_api_stats() {
    $client = jssc_get_api_client();
    
    // Stats also make blocking calls! We should cache these or fetch via AJAX too.
    // For now, let's just return cached or zeros if not forced.
    // Actually, get_stats() inside client might be blocking.
    // Let's rely on api-client caching for now, but really this should also be non-blocking.
    
    if (!$client->is_enabled()) {
        return [
            'total_questions' => 0,
            'total_exams' => 0,
            'total_subjects' => 0,
            'access_level' => 'none',
        ];
    }
    
    // Basic fix: if connection status is unknown or error, don't try to fetch stats
    // Use get_option to match the new storage method
    $conn_status = get_option('jssc_connection_status', false);
    
    if (!$conn_status || !is_array($conn_status) || $conn_status['status'] !== 'connected') {
         return [
            'total_questions' => 0,
            'total_exams' => 0,
            'total_subjects' => 0,
            'access_level' => 'unknown',
        ];
    }

    // Defaults
    $defaults = [
        'total_questions' => 0,
        'total_exams' => 0,
        'total_subjects' => 0,
        'access_level' => 'unknown',
    ];

    // If we have cached data, use it! No need to call API again.
    if (isset($conn_status['data']) && is_array($conn_status['data'])) {
        return wp_parse_args($conn_status['data'], $defaults);
    }

    // Fallback if data is missing for some reason (rare)
    $result = $client->get_stats();
    
    if (is_wp_error($result) || !isset($result['data'])) {
        return [
            'total_questions' => 0,
            'total_exams' => 0,
            'total_subjects' => 0,
            'access_level' => 'unknown',
        ];
    }
    
    return $result['data'];
}

// AJAX handler for testing connection
add_action('wp_ajax_jssc_test_connection', 'jssc_ajax_test_connection');
function jssc_ajax_test_connection() {
    check_ajax_referer('jssc_admin_nonce', 'nonce');
    
    // Clear cached status (both transient and persistent)
    delete_transient('jssc_connection_status');
    delete_option('jssc_connection_status'); // Force fresh start

    // ---------------------------------------------------------
    // STEP 1: Fast Diagnostic Checks (Network Layer)
    // ---------------------------------------------------------
    
    $api_url = get_option('jssc_api_url', '');
    $host = parse_url($api_url, PHP_URL_HOST);
    
    // Test 1: Public IPv4 (Critical for whitelisting)
    $public_ipv4 = wp_remote_retrieve_body(wp_remote_get('https://api.ipify.org'));
    if (is_wp_error($public_ipv4) || empty($public_ipv4)) {
         $public_ipv4 = 'Unknown';
    } else {
         $public_ipv4 = trim($public_ipv4);
    }

    // Test 2: Raw Socket Test (Target API - Port 443) -> Fail fast (5s)
    $port = 443;
    $connection = @fsockopen($host, $port, $errno, $errstr, 5);
    $socket_success = false;
    
    if (is_resource($connection)) {
        fclose($connection);
        $socket_success = true;
    }

    // If Socket Test Failed, return EARLY with "Blocked" status
    if (!$socket_success) {
        // Use plain text for the message to avoid double-escaping issues on frontend
        $msg = sprintf(
            __("Firewall Block Detected\n\nYour server IP (%s) cannot reach the Main Plugin server (%s).\n\nAction Required:\nPlease contact the Main Plugin administrator and ask them to whitelist your IP address: %s", 'job-solutions-client'),
            $public_ipv4,
            $host,
            $public_ipv4
        );

        $status_data = [
            'status' => 'blocked',
            'message' => $msg, // Save plain text
            'ip' => $public_ipv4
        ];

        // SAVE the status so the banner updates!
        update_option('jssc_connection_status', $status_data);

        wp_send_json_error($status_data);
        return;
    }

    // ---------------------------------------------------------
    // STEP 2: Full API Verification (Application Layer)
    // ---------------------------------------------------------
    
    // This might take longer (up to 120s), but we know the door is at least open.
    $status = jssc_get_connection_status(true);
    
    if ($status['status'] === 'connected') {
        wp_send_json_success([
            'message' => __('Connection successful!', 'job-solutions-client'),
            'data' => isset($status['data']) ? $status['data'] : [],
            'status' => 'connected'
        ]);
    } else {
        // Application layer error (e.g. 403 Forbidden, 500 Error, Invalid Key)
        $msg = __('<strong>Connection Error</strong><br>', 'job-solutions-client');
        $msg .= $status['message'] ?: __('Unknown error occurred.', 'job-solutions-client');
        
        if (strpos($status['message'], '403') !== false) {
             $msg .= '<br><br>' . __('Tip: Check if your API Key is correct.', 'job-solutions-client');
        }

        wp_send_json_error([
            'status' => 'error',
            'message' => $msg,
        ]);
    }
}

// AJAX handler for clearing cache
add_action('wp_ajax_jssc_clear_cache', 'jssc_ajax_clear_cache');
function jssc_ajax_clear_cache() {
    check_ajax_referer('jssc_admin_nonce', 'nonce');
    
    $client = jssc_get_api_client();
    $client->clear_cache();
    
    // Also clear connection status
    delete_transient('jssc_connection_status');
    
    wp_send_json_success([
        'message' => __('Cache cleared successfully!', 'job-solutions-client'),
    ]);
}
