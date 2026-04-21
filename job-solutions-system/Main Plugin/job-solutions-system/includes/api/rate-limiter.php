<?php
/**
 * API Rate Limiter
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Check rate limit for client
 */
function jss_check_rate_limit($client) {
    $limit = $client->rate_limit ?: get_option('jss_api_rate_limit', 100);
    $window = 60; // 1 minute window
    
    $cache_key = 'jss_rate_' . $client->id;
    $current = get_transient($cache_key);
    
    if ($current === false) {
        set_transient($cache_key, 1, $window);
        return true;
    }
    
    if ($current >= $limit) {
        $ttl = jss_get_transient_ttl($cache_key);
        
        return new WP_Error(
            'rate_limit_exceeded',
            __('Rate limit exceeded. Please try again later.', 'job-solutions-system'),
            [
                'status' => 429,
                'retry_after' => $ttl,
            ]
        );
    }
    
    set_transient($cache_key, $current + 1, $window);
    return true;
}

/**
 * Get remaining rate limit
 */
function jss_get_rate_limit_remaining($client) {
    $limit = $client->rate_limit ?: get_option('jss_api_rate_limit', 100);
    $cache_key = 'jss_rate_' . $client->id;
    $current = get_transient($cache_key);
    
    if ($current === false) {
        return $limit;
    }
    
    return max(0, $limit - $current);
}

/**
 * Get transient TTL (time to live)
 */
function jss_get_transient_ttl($transient_key) {
    global $wpdb;
    
    $transient_timeout = $wpdb->get_var($wpdb->prepare(
        "SELECT option_value FROM $wpdb->options WHERE option_name = %s",
        '_transient_timeout_' . $transient_key
    ));
    
    if ($transient_timeout) {
        return max(0, $transient_timeout - time());
    }
    
    return 60;
}

/**
 * Add rate limit headers to response
 */
function jss_add_rate_limit_headers($client) {
    $limit = $client->rate_limit ?: get_option('jss_api_rate_limit', 100);
    $remaining = jss_get_rate_limit_remaining($client);
    $cache_key = 'jss_rate_' . $client->id;
    $reset = time() + jss_get_transient_ttl($cache_key);
    
    header("X-RateLimit-Limit: $limit");
    header("X-RateLimit-Remaining: $remaining");
    header("X-RateLimit-Reset: $reset");
}

/**
 * Reset rate limit for client
 */
function jss_reset_rate_limit($client_id) {
    delete_transient('jss_rate_' . $client_id);
}
