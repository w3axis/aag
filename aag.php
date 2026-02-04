<?php
/**
 * Plugin Name: AAG Content Summarizer
 * Plugin URI:  https://w3axis.com/product/aag-content-summarizer-for-llms/
 * Description: Generate AI-powered summaries for pages and posts with LLM visibility control. Powered by OpenRouter.
 * Version:     1.1.0
 * Author:      w3axis
 * Author URI:  https://w3axis.com
 * Text Domain: aag-summarizer
 * Domain Path: /languages
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin file constant
define('AAG_PLUGIN_FILE', __FILE__);

// Load all plugin classes
require_once plugin_dir_path(__FILE__) . 'includes/class-aag-settings.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-aag-logger.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-aag-ai-service.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-aag-summarizer.php';
require_once plugin_dir_path(__FILE__) . 'admin/settings-page.php';

// Add Settings link to plugins page
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'aag_add_settings_link');
function aag_add_settings_link($links) {
    $settings_link = '<a href="admin.php?page=aag-summarizer-settings">' . __('Settings') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}

// Initialize plugin
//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
new AAG_Content_Summarizer();