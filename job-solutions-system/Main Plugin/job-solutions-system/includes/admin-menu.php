<?php
/**
 * Admin Menu Configuration
 * @package JobSolutionsSystem
 * @version 3.0.0
 */

if (!defined('ABSPATH')) exit;

add_action('admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=' . jss_cpt_key(),
        __('Settings', 'job-solutions-system'),
        __('Settings', 'job-solutions-system'),
        'manage_options',
        'jss-settings',
        'jss_render_settings_page'
    );
}, 999);

add_filter('parent_file', function($parent_file) {
    global $current_screen;
    
    if (!$current_screen) return $parent_file;
    
    if ($current_screen->taxonomy === jss_tax_exam() || $current_screen->taxonomy === jss_tax_subject()) {
        return 'edit.php?post_type=' . jss_cpt_key();
    }
    
    return $parent_file;
});

add_filter('plugin_action_links_' . JSS_BASENAME, function($links) {
    $settings_link = sprintf(
        '<a href="%s">%s</a>',
        admin_url('edit.php?post_type=' . jss_cpt_key() . '&page=jss-settings'),
        __('Settings', 'job-solutions-system')
    );
    array_unshift($links, $settings_link);
    return $links;
});
