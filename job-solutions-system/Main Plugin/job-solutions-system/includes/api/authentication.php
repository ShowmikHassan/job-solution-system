<?php
/**
 * API Authentication
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Generate new API key
 */
function jss_generate_api_key() {
    $random = bin2hex(random_bytes(16));
    $timestamp = dechex(time());
    return 'jss_' . $random . '_' . substr($timestamp, -8);
}

/**
 * Hash API key for storage
 */
function jss_hash_api_key($api_key) {
    return hash('sha256', $api_key);
}

/**
 * Get API key prefix for display
 */
function jss_get_api_key_prefix($api_key) {
    return substr($api_key, 0, 12);
}

/**
 * Validate API key from request
 */
function jss_validate_api_key($api_key) {
    global $wpdb;
    static $cache = [];
    
    if (empty($api_key)) {
        return false;
    }

    if (isset($cache[$api_key])) {
        return $cache[$api_key];
    }
    
    $hash = jss_hash_api_key($api_key);
    $table = jss_get_clients_table();
    
    $client = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE api_key_hash = %s AND status = 'active'",
        $hash
    ));
    
    if ($client) {
        $cache[$api_key] = $client;
    }
    
    return $client ? $client : false;
}

/**
 * Validate domain from request
 */
function jss_validate_domain($client, $request) {
    $origin = $request->get_header('Origin');
    $referer = $request->get_header('Referer');
    $client_domain_header = $request->get_header('X-Client-Domain'); // For server-to-server calls
    
    $request_domain = '';
    
    if ($origin) {
        $request_domain = parse_url($origin, PHP_URL_HOST);
    } elseif ($referer) {
        $request_domain = parse_url($referer, PHP_URL_HOST);
    } elseif ($client_domain_header) {
        // Server-to-server call with X-Client-Domain header
        $request_domain = parse_url($client_domain_header, PHP_URL_HOST);
        if (!$request_domain) {
            // Try without scheme
            $request_domain = rtrim($client_domain_header, '/');
        }
    }
    
    if (empty($request_domain)) {
        // Allow server-to-server calls if configured
        $allow_server = get_option('jss_api_allow_server_calls', true); // Default to true
        if ($allow_server) {
            return true;
        }
        return false;
    }
    
    $client_domain = parse_url($client->domain, PHP_URL_HOST);
    if (!$client_domain) {
        $client_domain = rtrim($client->domain, '/');
    }
    
    // Normalize domains - remove www. prefix for comparison
    $request_domain = preg_replace('/^www\./', '', strtolower($request_domain));
    $client_domain = preg_replace('/^www\./', '', strtolower($client_domain));
    
    // Exact match
    if ($request_domain === $client_domain) {
        return true;
    }
    
    // Allow subdomains if configured
    $allow_subdomains = get_option('jss_api_allow_subdomains', true);
    if ($allow_subdomains) {
        if (str_ends_with($request_domain, '.' . $client_domain)) {
            return true;
        }
        // Also check if registered domain is subdomain of request (handle both directions)
        if (str_ends_with($client_domain, '.' . $request_domain)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Check API permission (validation only, no rate limit increment)
 */
function jss_check_api_permission($request) {
    // Check if API is enabled
    $api_enabled = get_option('jss_api_enabled', false);
    if (!$api_enabled) {
        return new WP_Error('api_disabled', __('API is disabled', 'job-solutions-system'), ['status' => 503]);
    }
    
    // Get API key from header
    $api_key = $request->get_header('X-JSS-API-Key');
    
    if (empty($api_key)) {
        return new WP_Error('missing_api_key', __('API key is required', 'job-solutions-system'), ['status' => 401]);
    }
    
    // Validate API key
    $client = jss_validate_api_key($api_key);
    
    if (!$client) {
        return new WP_Error('invalid_api_key', __('Invalid or inactive API key', 'job-solutions-system'), ['status' => 401]);
    }
    
    // Validate domain
    if (!jss_validate_domain($client, $request)) {
        return new WP_Error('domain_mismatch', __('Domain not authorized', 'job-solutions-system'), ['status' => 403]);
    }
    
    return true;
}

/**
 * Authenticate API request
 */
function jss_authenticate_request($request) {
    // Check if API is enabled
    $api_enabled = get_option('jss_api_enabled', false);
    if (!$api_enabled) {
        return new WP_Error('api_disabled', __('API is disabled', 'job-solutions-system'), ['status' => 503]);
    }
    
    // Get API key from header
    $api_key = $request->get_header('X-JSS-API-Key');
    
    if (empty($api_key)) {
        return new WP_Error('missing_api_key', __('API key is required', 'job-solutions-system'), ['status' => 401]);
    }
    
    // Validate API key
    $client = jss_validate_api_key($api_key);
    
    if (!$client) {
        return new WP_Error('invalid_api_key', __('Invalid or inactive API key', 'job-solutions-system'), ['status' => 401]);
    }
    
    // Validate domain
    if (!jss_validate_domain($client, $request)) {
        return new WP_Error('domain_mismatch', __('Domain not authorized', 'job-solutions-system'), ['status' => 403]);
    }
    
    // Check rate limit
    $rate_limit_result = jss_check_rate_limit($client);
    if (is_wp_error($rate_limit_result)) {
        return $rate_limit_result;
    }
    
    return $client;
}

/**
 * Update client last access
 */
function jss_update_client_access($client_id) {
    global $wpdb;
    $table = jss_get_clients_table();
    
    // Use raw query for increment because wpdb->update cannot handle 'field = field + 1'
    $wpdb->query($wpdb->prepare(
        "UPDATE $table SET request_count = request_count + 1, last_access = %s WHERE id = %d",
        current_time('mysql'),
        $client_id
    ));
}

/**
 * Log API request
 */
function jss_log_api_request($client_id, $endpoint, $status_code, $response_time = null) {
    global $wpdb;
    
    $table = jss_get_logs_table();
    
    $wpdb->insert($table, [
        'client_id' => $client_id,
        'endpoint' => $endpoint,
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        'status_code' => $status_code,
        'response_time' => $response_time,
        'ip_address' => jss_get_client_ip(),
        'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        'created_at' => current_time('mysql'),
    ], ['%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s']);
}

/**
 * Get client IP address
 */
function jss_get_client_ip() {
    $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return '0.0.0.0';
}

/**
 * Add CORS headers
 */
function jss_add_cors_headers($client = null) {
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    
    if ($client && $origin) {
        header("Access-Control-Allow-Origin: $origin");
    }
    
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: X-JSS-API-Key, Content-Type');
    header('Access-Control-Max-Age: 86400');
}
