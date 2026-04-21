<?php
/**
 * CSV/Paste Import - PHP-based parsing with proper UTF-8 handling
 * @package JobSolutionsSystem
 * @version 3.5.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Allowed HTML tags for import
 */
function jss_import_allowed_html(): array {
    return [
        'img' => [
            'src' => [],
            'alt' => [],
            'width' => [],
            'height' => [],
            'class' => [],
            'style' => [],
            'title' => [],
            'loading' => [],
        ],
        'br' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        'sub' => [],
        'sup' => [],
        'span' => ['style' => [], 'class' => []],
        'p' => ['style' => [], 'class' => []],
        'a' => ['href' => [], 'title' => [], 'target' => [], 'rel' => []],
        'div' => ['style' => [], 'class' => []],
    ];
}

/**
 * Generate a proper UTF-8 slug for taxonomy terms.
 * WordPress's sanitize_title() URL-encodes Bengali characters, causing each
 * character to become ~9 chars (e.g. ১ → %E0%A7%A7). This makes slugs exceed
 * the 200-char DB limit and get truncated, causing different categories to merge.
 * This function creates clean UTF-8 slugs without URL-encoding.
 */
function jss_generate_term_slug($name) {
    $slug = mb_strtolower($name, 'UTF-8');
    // Remove characters that aren't letters, numbers, hyphens, or whitespace
    $slug = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', $slug);
    // Replace whitespace with hyphens
    $slug = preg_replace('/[\s]+/u', '-', $slug);
    // Remove consecutive hyphens
    $slug = preg_replace('/-+/', '-', $slug);
    // Trim hyphens from edges
    $slug = trim($slug, '-');
    return $slug;
}

/**
 * Insert a taxonomy term and force-set a proper UTF-8 slug directly in the DB.
 *
 * WordPress's wp_insert_term() internally calls sanitize_title() which URL-encodes
 * non-Latin characters. Even passing an explicit 'slug' argument doesn't help because
 * WP re-sanitizes it. This function:
 *   1. Inserts the term normally via wp_insert_term()
 *   2. Directly updates the slug in wp_terms via $wpdb->update(), bypassing sanitize_title()
 *   3. Ensures slug uniqueness within the taxonomy
 *   4. Cleans the term cache so WP picks up the new slug
 */
function jss_insert_term_utf8($name, $taxonomy, $args = []) {
    $result = wp_insert_term($name, $taxonomy, $args);

    if (is_wp_error($result)) {
        return $result;
    }

    $term_id = (int) $result['term_id'];
    $desired_slug = jss_generate_term_slug($name);

    if (empty($desired_slug)) {
        return $result;
    }

    global $wpdb;

    // Check if this exact slug already exists for a DIFFERENT term in this taxonomy
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT t.term_id FROM {$wpdb->terms} t
         INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
         WHERE t.slug = %s AND tt.taxonomy = %s AND t.term_id != %d",
        $desired_slug, $taxonomy, $term_id
    ));

    if ($existing) {
        // Append term_id to make it unique
        $desired_slug .= '-' . $term_id;
    }

    // Directly update the slug in the database, bypassing sanitize_title()
    $wpdb->update(
        $wpdb->terms,
        ['slug' => $desired_slug],
        ['term_id' => $term_id]
    );

    // Clear WP's cached version of this term so it picks up the new slug
    clean_term_cache($term_id, $taxonomy);

    return $result;
}

/**
 * Import a single row - used by batch processor
 * Now supports 'slug' column
 */
function jss_import_single_row(array $header, array $row): bool {
    $header_count = count($header);
    
    // Normalize header
    $header = array_map(function($col) {
        $col = strtolower(trim($col));
        $mappings = [
            'subjects' => 'subject',
            'বিষয়' => 'subject',
            'প্রশ্ন' => 'question',
            'উত্তর' => 'answer',
            'নম্বর' => 'number',
        ];
        return $mappings[$col] ?? $col;
    }, $header);
    
    // Build data array
    $data = [];
    for ($i = 0; $i < $header_count; $i++) {
        $header_name = $header[$i];
        $cell = isset($row[$i]) ? (string) $row[$i] : '';
        
        // Convert line breaks for non-HTML content
        if (!preg_match('/<img[^>]*>/i', $cell)) {
            $cell = str_replace(["\r\n", "\r", "\n"], '<br>', $cell);
        }
        $cell = trim($cell);
        
        $data[$header_name] = $cell;
    }
    
    // Required: question
    $question_value = $data['question'] ?? '';
    
    // Check if question has content
    $has_text = !empty(trim(strip_tags($question_value)));
    $has_image = preg_match('/<img[^>]*>/i', $question_value);
    
    if (!$has_text && !$has_image) {
        return false;
    }
    
    // Create post title
    $post_title = jss_truncate_text(strip_tags($question_value), 12);
    if (empty($post_title)) {
        $post_title = __('Question with Image', 'job-solutions-system');
    }
    
    // Prepare post args
    $post_args = [
        'post_type' => jss_cpt_key(),
        'post_title' => $post_title,
        'post_status' => 'publish',
    ];
    
    // Check for slug column - use provided slug instead of auto-generating
    $custom_slug = $data['slug'] ?? '';
    if (!empty($custom_slug)) {
        // Sanitize the slug
        $custom_slug = sanitize_title($custom_slug);
        if (!empty($custom_slug)) {
            $post_args['post_name'] = $custom_slug;
        }
    }
    
    $post_id = wp_insert_post($post_args);
    
    if (is_wp_error($post_id)) {
        return false;
    }
    
    $allowed_html = jss_import_allowed_html();
    $meta_fields = ['number', 'question', 'option1', 'option2', 'option3', 'option4', 'option5', 'answer'];
    
    // Save meta fields
    foreach ($meta_fields as $field) {
        $value = $data[$field] ?? '';
        
        if ($field === 'number') {
            if (!empty($value) && !is_numeric($value)) {
                preg_match('/\d+/', $value, $matches);
                $value = $matches[0] ?? '';
            }
            $value = sanitize_text_field($value);
        } elseif ($field === 'answer') {
            $value = (int) $value;
            if ($value < 0 || $value > 5) $value = 0;
        } else {
            $value = wp_kses($value, $allowed_html);
        }
        
        update_post_meta($post_id, $field, $value);
    }
    
    // Handle subject
    $subject_value = $data['subject'] ?? '';
    if (!empty($subject_value)) {
        if (!preg_match('/বিসিএস|bcs|preliminary|প্রিলি/i', $subject_value)) {
            $term = term_exists($subject_value, jss_tax_subject());
            if (!$term) {
                $term = jss_insert_term_utf8($subject_value, jss_tax_subject());
            }
            if (!is_wp_error($term)) {
                wp_set_object_terms($post_id, (int) $term['term_id'], jss_tax_subject(), false);
            }
        }
    }
    
    // Handle exam/edition columns - skip slug column
    $skip_columns = array_merge($meta_fields, ['subject', 'id', 'slug']);
    
    foreach ($data as $col => $value) {
        if (in_array($col, $skip_columns, true) || empty($value)) continue;
        
        $parent_name = ucfirst(str_replace(['_', '-'], ' ', $col));
        $child_name = trim(strip_tags($value));
        
        if (empty($child_name)) continue;
        
        $parent = term_exists($parent_name, jss_tax_exam());
        if (!$parent) {
            $parent = jss_insert_term_utf8($parent_name, jss_tax_exam());
        }
        if (is_wp_error($parent)) continue;
        
        $parent_id = (int) $parent['term_id'];
        
        $child = term_exists($child_name, jss_tax_exam(), $parent_id);
        if (!$child) {
            $child = jss_insert_term_utf8($child_name, jss_tax_exam(), ['parent' => $parent_id]);
        }
        
        if (!is_wp_error($child)) {
            wp_set_object_terms($post_id, (int) $child['term_id'], jss_tax_exam(), true);
        }
    }
    
    return true;
}

/**
 * Parse pasted TSV data - PHP-based for proper UTF-8 handling
 * Keep this as-is for Google Sheets copy/paste
 */
function jss_parse_pasted_data($data): array {
    $result = ['header' => [], 'rows' => []];
    
    if (empty($data)) return $result;
    
    // Remove UTF-8 BOM if present
    $data = preg_replace('/^\xEF\xBB\xBF/', '', $data);
    
    // Parse using two-pass TSV parser
    $rows = jss_parse_tsv_string($data);
    
    if (count($rows) < 2) return $result;
    
    // First row is header
    $result['header'] = array_shift($rows);
    $result['rows'] = $rows;
    
    return $result;
}

/**
 * Parse TSV string - Two-pass approach for reliable parsing
 * 
 * Pass 1: Protect newlines inside quoted fields with placeholder
 * Pass 2: Split by real newlines, then tabs, then clean up
 * 
 * Handles: embedded newlines, escaped quotes "", Bengali UTF-8
 */
function jss_parse_tsv_string($data): array {
    // Normalize line endings to \n
    $data = str_replace("\r\n", "\n", $data);
    $data = str_replace("\r", "\n", $data);
    
    // Unique placeholder for embedded newlines
    $placeholder = "\x00NL\x00";
    
    // PASS 1: Protect newlines inside quoted fields
    $protected = '';
    $inQuotes = false;
    $len = strlen($data);
    
    for ($i = 0; $i < $len; $i++) {
        $char = $data[$i];
        $next = isset($data[$i + 1]) ? $data[$i + 1] : '';
        
        if ($char === '"') {
            if ($inQuotes && $next === '"') {
                // Escaped quote "" - keep both for now
                $protected .= '""';
                $i++;
            } else {
                // Toggle quote mode
                $inQuotes = !$inQuotes;
                $protected .= $char;
            }
        } elseif ($char === "\n" && $inQuotes) {
            // Replace newline inside quotes with placeholder
            $protected .= $placeholder;
        } else {
            $protected .= $char;
        }
    }
    
    // PASS 2: Split by actual newlines (row separators)
    $lines = explode("\n", $protected);
    
    $rows = [];
    foreach ($lines as $line) {
        // Skip empty lines
        if (trim($line) === '') {
            continue;
        }
        
        // Split by tabs (cell separators)
        $cells = explode("\t", $line);
        
        // Process each cell
        $processedCells = [];
        foreach ($cells as $cell) {
            // Restore embedded newlines
            $cell = str_replace($placeholder, "\n", $cell);
            
            // Trim whitespace
            $trimmed = trim($cell);
            
            // Remove surrounding quotes and unescape "" to "
            if (strlen($trimmed) >= 2 && $trimmed[0] === '"' && $trimmed[strlen($trimmed) - 1] === '"') {
                $cell = substr($trimmed, 1, -1);
                $cell = str_replace('""', '"', $cell);
            }
            
            $processedCells[] = $cell;
        }
        
        // Only add rows that have at least one non-empty cell
        if (!empty(array_filter($processedCells, fn($v) => trim($v) !== ''))) {
            $rows[] = $processedCells;
        }
    }
    
    return $rows;
}

/**
 * Parse CSV file with simple fgetcsv() - no complex parsing
 * Just upload data as-is from the CSV file
 */
function jss_parse_csv_file($file_path): array {
    $result = ['header' => [], 'rows' => []];
    
    if (!file_exists($file_path) || !is_readable($file_path)) {
        return $result;
    }
    
    // Open file for reading
    $handle = fopen($file_path, 'r');
    if (!$handle) {
        return $result;
    }
    
    // Read header
    $header = fgetcsv($handle);
    if (!$header) {
        fclose($handle);
        return $result;
    }
    
    // Clean header - just trim, no encoding conversion
    $result['header'] = array_map('trim', $header);
    
    // Read all rows
    while (($row = fgetcsv($handle)) !== false) {
        // Only add non-empty rows
        if (!empty(array_filter($row, fn($v) => trim($v) !== ''))) {
            $result['rows'][] = $row;
        }
    }
    
    fclose($handle);
    
    return $result;
}

/**
 * AJAX handler: Parse pasted data and return preview
 */
add_action('wp_ajax_jss_parse_paste', function() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }
    
    $raw_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : '';
    
    if (empty($raw_data)) {
        wp_send_json_error(['message' => 'No data provided']);
    }
    
    $parsed = jss_parse_pasted_data($raw_data);
    
    if (empty($parsed['header']) || empty($parsed['rows'])) {
        wp_send_json_error(['message' => 'Invalid data format. Please include header row.']);
    }
    
    wp_send_json_success([
        'header' => $parsed['header'],
        'rows' => $parsed['rows'],
        'count' => count($parsed['rows']),
    ]);
});

/**
 * AJAX handler: Parse CSV file and return preview
 * Uses simple fgetcsv() - no complex parsing
 */
add_action('wp_ajax_jss_parse_csv', function() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }
    
    if (empty($_FILES['csv_file']['tmp_name'])) {
        wp_send_json_error(['message' => 'No file uploaded']);
    }
    
    $parsed = jss_parse_csv_file($_FILES['csv_file']['tmp_name']);
    
    if (empty($parsed['header']) || empty($parsed['rows'])) {
        wp_send_json_error(['message' => 'Invalid CSV file or no data found.']);
    }
    
    wp_send_json_success([
        'header' => $parsed['header'],
        'rows' => $parsed['rows'],
        'count' => count($parsed['rows']),
    ]);
});

/**
 * AJAX handler: Batch import questions
 * Processes rows in batches to prevent timeout
 */
add_action('wp_ajax_jss_batch_import', function() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }
    
    $header = isset($_POST['header']) ? json_decode(stripslashes($_POST['header']), true) : [];
    $rows = isset($_POST['rows']) ? json_decode(stripslashes($_POST['rows']), true) : [];
    $batch_index = isset($_POST['batch_index']) ? absint($_POST['batch_index']) : 0;
    
    if (empty($header) || empty($rows)) {
        wp_send_json_error(['message' => 'Invalid data']);
    }
    
    $batch_size = 20;
    $total_rows = count($rows);
    $start = $batch_index * $batch_size;
    $end = min($start + $batch_size, $total_rows);
    
    $imported = 0;
    $failed = 0;
    
    for ($i = $start; $i < $end; $i++) {
        if (isset($rows[$i])) {
            $result = jss_import_single_row($header, $rows[$i]);
            if ($result) {
                $imported++;
            } else {
                $failed++;
            }
        }
    }
    
    wp_send_json_success([
        'imported' => $imported,
        'failed' => $failed,
        'processed' => $end,
        'complete' => ($end >= $total_rows),
    ]);
});

/**
 * AJAX handler: Get question count for delete tab
 */
add_action('wp_ajax_jss_get_count', function() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    $exam = isset($_POST['exam']) ? sanitize_text_field($_POST['exam']) : '';
    $edition = isset($_POST['edition']) ? sanitize_text_field($_POST['edition']) : '';
    $subject = isset($_POST['subject']) ? sanitize_text_field($_POST['subject']) : '';
    
    $args = [
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'fields' => 'ids',
        'posts_per_page' => -1,
    ];
    
    $tax_query = [];
    
    // Handle exam/edition filtering
    if (!empty($edition)) {
        $tax_query[] = [
            'taxonomy' => jss_tax_exam(),
            'field' => 'slug',
            'terms' => $edition,
        ];
    } elseif (!empty($exam)) {
        // Get parent and all children
        $parent = get_term_by('slug', $exam, jss_tax_exam());
        if ($parent) {
            $children = get_term_children($parent->term_id, jss_tax_exam());
            $terms = array_merge([$parent->term_id], $children);
            $tax_query[] = [
                'taxonomy' => jss_tax_exam(),
                'field' => 'term_id',
                'terms' => $terms,
            ];
        }
    }
    
    // Handle subject filtering
    if (!empty($subject)) {
        $tax_query[] = [
            'taxonomy' => jss_tax_subject(),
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
    
    $query = new WP_Query($args);
    
    wp_send_json_success([
        'count' => $query->found_posts,
    ]);
});

/**
 * AJAX handler: Get post IDs for deletion
 */
add_action('wp_ajax_jss_get_delete_ids', function() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('delete_posts')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }
    
    $exam = isset($_POST['exam']) ? sanitize_text_field($_POST['exam']) : '';
    $edition = isset($_POST['edition']) ? sanitize_text_field($_POST['edition']) : '';
    $subject = isset($_POST['subject']) ? sanitize_text_field($_POST['subject']) : '';
    
    $args = [
        'post_type' => jss_cpt_key(),
        'post_status' => 'publish',
        'fields' => 'ids',
        'posts_per_page' => -1,
    ];
    
    $tax_query = [];
    
    // Handle exam/edition filtering
    if (!empty($edition)) {
        $tax_query[] = [
            'taxonomy' => jss_tax_exam(),
            'field' => 'slug',
            'terms' => $edition,
        ];
    } elseif (!empty($exam)) {
        $parent = get_term_by('slug', $exam, jss_tax_exam());
        if ($parent) {
            $children = get_term_children($parent->term_id, jss_tax_exam());
            $terms = array_merge([$parent->term_id], $children);
            $tax_query[] = [
                'taxonomy' => jss_tax_exam(),
                'field' => 'term_id',
                'terms' => $terms,
            ];
        }
    }
    
    // Handle subject filtering
    if (!empty($subject)) {
        $tax_query[] = [
            'taxonomy' => jss_tax_subject(),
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
    
    $query = new WP_Query($args);
    
    wp_send_json_success([
        'post_ids' => $query->posts,
    ]);
});

/**
 * AJAX handler: Batch delete posts
 */
add_action('wp_ajax_jss_batch_delete', function() {
    check_ajax_referer('jss_ajax_nonce', 'nonce');
    
    if (!current_user_can('delete_posts')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }
    
    $post_ids = isset($_POST['post_ids']) ? json_decode(stripslashes($_POST['post_ids']), true) : [];
    $batch_index = isset($_POST['batch_index']) ? absint($_POST['batch_index']) : 0;
    $total_count = isset($_POST['total_count']) ? absint($_POST['total_count']) : 0;
    
    if (empty($post_ids)) {
        wp_send_json_error(['message' => 'No posts to delete']);
    }
    
    $batch_size = 20;
    $start = $batch_index * $batch_size;
    $end = min($start + $batch_size, count($post_ids));
    
    $deleted = 0;
    
    for ($i = $start; $i < $end; $i++) {
        if (isset($post_ids[$i])) {
            $result = wp_delete_post($post_ids[$i], true);
            if ($result) {
                $deleted++;
            }
        }
    }
    
    wp_send_json_success([
        'deleted' => $deleted,
        'processed' => $end,
        'complete' => ($end >= count($post_ids)),
    ]);
});
