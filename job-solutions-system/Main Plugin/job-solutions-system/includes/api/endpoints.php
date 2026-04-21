<?php
/**
 * REST API Endpoints
 * @package JobSolutionsSystem
 * @version 4.0.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Register REST API routes
 */
function jss_register_api_routes() {
    $namespace = 'jss/v1';
    
    // Health check (no auth required)
    register_rest_route($namespace, '/health', [
        'methods' => 'GET',
        'callback' => 'jss_api_health',
        'permission_callback' => '__return_true',
    ]);
    
    // Verify API key
    register_rest_route($namespace, '/verify', [
        'methods' => 'GET',
        'callback' => 'jss_api_verify',
        'permission_callback' => 'jss_check_api_permission',
    ]);
    
    // Questions list
    register_rest_route($namespace, '/questions', [
        'methods' => 'GET',
        'callback' => 'jss_api_questions',
        'permission_callback' => 'jss_check_api_permission',
    ]);
    
    // Single question
    register_rest_route($namespace, '/questions/(?P<id>\d+)', [
        'methods' => 'GET',
        'callback' => 'jss_api_single_question',
        'permission_callback' => 'jss_check_api_permission',
    ]);
    
    // Exams list
    register_rest_route($namespace, '/exams', [
        'methods' => 'GET',
        'callback' => 'jss_api_exams',
        'permission_callback' => 'jss_check_api_permission',
    ]);
    
    // Single exam
    register_rest_route($namespace, '/exams/(?P<slug>[a-zA-Z0-9-]+)', [
        'methods' => 'GET',
        'callback' => 'jss_api_single_exam',
        'permission_callback' => 'jss_check_api_permission',
    ]);
    
    // Subjects list
    register_rest_route($namespace, '/subjects', [
        'methods' => 'GET',
        'callback' => 'jss_api_subjects',
        'permission_callback' => 'jss_check_api_permission',
    ]);
    
    // Settings
    register_rest_route($namespace, '/settings', [
        'methods' => 'GET',
        'callback' => 'jss_api_settings',
        'permission_callback' => 'jss_check_api_permission',
    ]);
    
    // Statistics
    register_rest_route($namespace, '/stats', [
        'methods' => 'GET',
        'callback' => 'jss_api_stats',
        'permission_callback' => 'jss_check_api_permission',
    ]);
}
add_action('rest_api_init', 'jss_register_api_routes');

/**
 * Health check endpoint
 */
function jss_api_health($request) {
    return new WP_REST_Response([
        'status' => 'ok',
        'version' => JSS_VERSION,
        'timestamp' => current_time('c'),
    ], 200);
}

/**
 * Verify API key endpoint
 */
function jss_api_verify($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/verify', $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    jss_add_rate_limit_headers($client);
    
    $allowed_exams = jss_get_client_allowed_exams($client);
    $exam_names = [];
    
    if ($allowed_exams !== null) {
        foreach ($allowed_exams as $exam_id) {
            $term = get_term($exam_id, 'job_exam');
            if ($term && !is_wp_error($term)) {
                $exam_names[] = $term->name;
            }
        }
    }
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/verify', 200, $response_time);
    jss_update_client_access($client->id);
    
    return new WP_REST_Response([
        'success' => true,
        'data' => [
            'client_name' => $client->name,
            'access_level' => $client->access_level,
            'allowed_exams' => $exam_names,
            'rate_limit' => $client->rate_limit ?: get_option('jss_api_rate_limit', 100),
        ],
    ], 200);
}

/**
 * Questions list endpoint
 */
function jss_api_questions($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/questions', $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    jss_add_rate_limit_headers($client);
    
    // Query parameters
    $page = absint($request->get_param('page')) ?: 1;
    $per_page = min(500, absint($request->get_param('per_page')) ?: 50);
    $exam = sanitize_text_field($request->get_param('exam'));
    $edition = sanitize_text_field($request->get_param('edition'));
    $subject = sanitize_text_field($request->get_param('subject'));
    $search = sanitize_text_field($request->get_param('search'));
    $orderby = sanitize_text_field($request->get_param('orderby')) ?: 'number';
    $order = strtoupper($request->get_param('order')) === 'DESC' ? 'DESC' : 'ASC';
    
    // Build query
    $args = [
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'posts_per_page' => $per_page,
        'paged' => $page,
        'meta_key' => 'number',
        'orderby' => $orderby === 'number' ? 'meta_value_num' : $orderby,
        'order' => $order,
        'meta_query' => [
            [
                'key' => '_jss_synced',
                'value' => '1',
                'compare' => '=',
            ]
        ]
    ];
    
    $tax_query = [];
    
    // Apply selective data sharing
    $allowed_exams = jss_get_client_allowed_exams($client);
    if ($allowed_exams !== null) {
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'term_id',
            'terms' => $allowed_exams,
            'include_children' => true,
        ];
    }
    
    // Exam filter
    if ($exam) {
        $exam_term = get_term_by('slug', $exam, 'job_exam');
        if ($exam_term) {
            // Check permission
            if ($allowed_exams !== null && !in_array($exam_term->term_id, $allowed_exams)) {
                return new WP_Error('access_denied', __('Access denied to this exam', 'job-solutions-system'), ['status' => 403]);
            }
            
            $tax_query[] = [
                'taxonomy' => 'job_exam',
                'field' => 'slug',
                'terms' => $exam,
                'include_children' => true,
            ];
        }
    }
    
    // Edition filter
    if ($edition) {
        $tax_query[] = [
            'taxonomy' => 'job_exam',
            'field' => 'slug',
            'terms' => $edition,
            'include_children' => false,
        ];
    }
    
    // Subject filter
    if ($subject) {
        $tax_query[] = [
            'taxonomy' => 'job_subject',
            'field' => 'slug',
            'terms' => $subject,
        ];
    }
    
    if (!empty($tax_query)) {
        if (count($tax_query) > 1) {
            $tax_query['relation'] = 'AND';
        }
        $args['tax_query'] = $tax_query;
    }
    
    // Search
    if ($search) {
        $args['meta_query'] = [
            [
                'key' => 'question',
                'value' => $search,
                'compare' => 'LIKE',
            ],
        ];
    }
    
    $query = new WP_Query($args);
    $questions = [];
    
    foreach ($query->posts as $post) {
        $questions[] = jss_format_question_for_api($post->ID);
    }
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/questions', 200, $response_time);
    jss_update_client_access($client->id);
    
    $response = new WP_REST_Response([
        'success' => true,
        'data' => [
            'questions' => $questions,
            'pagination' => [
                'total' => $query->found_posts,
                'total_pages' => $query->max_num_pages,
                'current_page' => $page,
                'per_page' => $per_page,
            ],
            'filters' => [
                'exam' => $exam,
                'edition' => $edition,
                'subject' => $subject,
            ],
        ],
    ], 200);
    
    // Add ETag
    $etag = md5(serialize($questions) . $query->found_posts);
    $response->header('ETag', '"' . $etag . '"');
    $response->header('Cache-Control', 'max-age=300, must-revalidate');
    
    return $response;
}

/**
 * Single question endpoint
 */
function jss_api_single_question($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/questions/' . $request['id'], $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    
    $post_id = absint($request['id']);
    $post = get_post($post_id);
    
    if (!$post || $post->post_type !== jss_cpt_key() || $post->post_status !== 'publish') {
        jss_log_api_request($client->id, '/questions/' . $post_id, 404);
        return new WP_Error('not_found', __('Question not found', 'job-solutions-system'), ['status' => 404]);
    }
    
    // Check exam access
    $exam_terms = wp_get_post_terms($post_id, 'job_exam', ['fields' => 'ids']);
    $allowed_exams = jss_get_client_allowed_exams($client);
    
    if ($allowed_exams !== null) {
        $has_access = false;
        foreach ($exam_terms as $term_id) {
            if (in_array($term_id, $allowed_exams)) {
                $has_access = true;
                break;
            }
            // Check parent
            $term = get_term($term_id, 'job_exam');
            if ($term && $term->parent && in_array($term->parent, $allowed_exams)) {
                $has_access = true;
                break;
            }
        }
        
        if (!$has_access) {
            jss_log_api_request($client->id, '/questions/' . $post_id, 403);
            return new WP_Error('access_denied', __('Access denied to this question', 'job-solutions-system'), ['status' => 403]);
        }
    }
    
    $question = jss_format_question_for_api($post_id);
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/questions/' . $post_id, 200, $response_time);
    jss_update_client_access($client->id);
    
    return new WP_REST_Response([
        'success' => true,
        'data' => $question,
    ], 200);
}

/**
 * Exams list endpoint
 */
function jss_api_exams($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/exams', $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    
    $allowed_exams = jss_get_client_allowed_exams($client);
    $hierarchy = jss_get_exam_hierarchy();
    $exams = [];
    
    foreach ($hierarchy as $parent_id => $data) {
        // Check permission
        if ($allowed_exams !== null && !in_array($parent_id, $allowed_exams)) {
            continue;
        }
        
        $editions = [];
        foreach ($data['children'] as $child) {
            $editions[] = [
                'slug' => $child->slug,
                'name' => $child->name,
                'count' => $child->count,
            ];
        }
        
        $exams[] = [
            'slug' => $data['term']->slug,
            'name' => $data['term']->name,
            'count' => $data['term']->count,
            'editions' => $editions,
        ];
    }
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/exams', 200, $response_time);
    jss_update_client_access($client->id);
    
    return new WP_REST_Response([
        'success' => true,
        'data' => $exams,
    ], 200);
}

/**
 * Single exam endpoint
 */
function jss_api_single_exam($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/exams/' . $request['slug'], $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    
    $slug = sanitize_text_field($request['slug']);
    $term = get_term_by('slug', $slug, 'job_exam');
    
    if (!$term) {
        jss_log_api_request($client->id, '/exams/' . $slug, 404);
        return new WP_Error('not_found', __('Exam not found', 'job-solutions-system'), ['status' => 404]);
    }
    
    // Check permission
    $allowed_exams = jss_get_client_allowed_exams($client);
    $term_to_check = $term->parent ? $term->parent : $term->term_id;
    
    if ($allowed_exams !== null && !in_array($term_to_check, $allowed_exams)) {
        jss_log_api_request($client->id, '/exams/' . $slug, 403);
        return new WP_Error('access_denied', __('Access denied to this exam', 'job-solutions-system'), ['status' => 403]);
    }
    
    $editions = [];
    if ($term->parent === 0) {
        $children = get_terms([
            'taxonomy' => 'job_exam',
            'parent' => $term->term_id,
            'hide_empty' => false,
        ]);
        
        foreach ($children as $child) {
            $editions[] = [
                'slug' => $child->slug,
                'name' => $child->name,
                'description' => $child->description,
                'count' => $child->count,
            ];
        }
    }
    
    $parent_name = null;
    if ($term->parent) {
        $parent = get_term($term->parent, 'job_exam');
        if ($parent) {
            $parent_name = $parent->name;
        }
    }
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/exams/' . $slug, 200, $response_time);
    jss_update_client_access($client->id);
    
    return new WP_REST_Response([
        'success' => true,
        'data' => [
            'slug' => $term->slug,
            'name' => $term->name,
            'description' => $term->description,
            'count' => $term->count,
            'parent_name' => $parent_name,
            'editions' => $editions,
        ],
    ], 200);
}

/**
 * Subjects list endpoint
 */
function jss_api_subjects($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/subjects', $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    
    $terms = jss_get_subjects();
    $subjects = [];
    
    foreach ($terms as $term) {
        $subjects[] = [
            'slug' => $term->slug,
            'name' => $term->name,
            'count' => $term->count,
        ];
    }
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/subjects', 200, $response_time);
    jss_update_client_access($client->id);
    
    return new WP_REST_Response([
        'success' => true,
        'data' => $subjects,
    ], 200);
}

/**
 * Settings endpoint
 */
function jss_api_settings($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/settings', $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/settings', 200, $response_time);
    jss_update_client_access($client->id);
    
    return new WP_REST_Response([
        'success' => true,
        'data' => [
            'answer_mode' => get_option('jss_answer_mode', 'highlight'),
            'per_page' => get_option('jss_items_per_page', 200),
        ],
    ], 200);
}

/**
 * Statistics endpoint
 */
function jss_api_stats($request) {
    $start_time = microtime(true);
    
    $client = jss_authenticate_request($request);
    
    if (is_wp_error($client)) {
        jss_log_api_request(null, '/stats', $client->get_error_data()['status'] ?? 401);
        return $client;
    }
    
    jss_add_cors_headers($client);
    
    $allowed_exams = jss_get_client_allowed_exams($client);
    
    // Count questions
    $args = [
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_query' => [
            [
                'key' => '_jss_synced',
                'value' => '1',
                'compare' => '='
            ]
        ]
    ];

    if ($allowed_exams !== null) {
        $args['tax_query'] = [
            [
                'taxonomy' => 'job_exam',
                'field' => 'term_id',
                'terms' => $allowed_exams,
                'include_children' => true,
            ],
        ];
    }

    $query = new WP_Query($args);
    $total_questions = $query->found_posts;
    
    // Count exams
    $exam_count = 0;
    if ($allowed_exams === null) {
        $exams = get_terms(['taxonomy' => 'job_exam', 'parent' => 0, 'hide_empty' => false]);
        $exam_count = is_array($exams) ? count($exams) : 0;
    } else {
        $exam_count = count($allowed_exams);
    }
    
    // Count subjects
    $subjects = jss_get_subjects();
    $subject_count = count($subjects);
    
    $response_time = round((microtime(true) - $start_time) * 1000);
    jss_log_api_request($client->id, '/stats', 200, $response_time);
    jss_update_client_access($client->id);
    
    return new WP_REST_Response([
        'success' => true,
        'data' => [
            'total_questions' => $total_questions,
            'total_exams' => $exam_count,
            'total_subjects' => $subject_count,
            'access_level' => $client->access_level,
        ],
    ], 200);
}

/**
 * Format question for API response
 */
function jss_format_question_for_api($post_id) {
    $meta = jss_get_question_meta($post_id);
    $labels = jss_get_option_labels();
    
    $options = [];
    for ($i = 1; $i <= 4; $i++) {
        $options[] = [
            'index' => $i,
            'label' => $labels[$i - 1],
            'text' => $meta["option{$i}"],
        ];
    }
    
    // Option 5 only if has value
    if (!empty($meta['option5']) && trim(strip_tags($meta['option5'])) !== '' && $meta['option5'] !== '0') {
        $options[] = [
            'index' => 5,
            'label' => $labels[4],
            'text' => $meta['option5'],
        ];
    }
    
    // Get exam info
    $exam_terms = wp_get_post_terms($post_id, 'job_exam');
    $exam_info = null;
    
    if (!empty($exam_terms)) {
        $term = $exam_terms[0];
        $parent_name = null;
        $parent_slug = null;
        
        if ($term->parent) {
            $parent = get_term($term->parent, 'job_exam');
            if ($parent) {
                $parent_name = $parent->name;
                $parent_slug = $parent->slug;
            }
        }
        
        $exam_info = [
            'slug' => $term->slug,
            'name' => $term->name,
            'parent_slug' => $parent_slug,
            'parent_name' => $parent_name,
        ];
    }
    
    // Get subject info
    $subject_terms = wp_get_post_terms($post_id, 'job_subject');
    $subject_info = null;
    
    if (!empty($subject_terms)) {
        $subject_info = [
            'slug' => $subject_terms[0]->slug,
            'name' => $subject_terms[0]->name,
        ];
    }
    
    return [
        'id' => $post_id,
        'number' => $meta['number'],
        'question' => $meta['question'],
        'options' => $options,
        'answer' => $meta['answer'],
        'exam' => $exam_info,
        'subject' => $subject_info,
    ];
}
