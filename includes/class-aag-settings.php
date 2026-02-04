<?php
/**
 * AAG Settings Management
 *
 * @package AAG_Content_Summarizer
 * @subpackage Includes
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAG_Settings {
    
    private $option_key = 'aag_summarizer_settings';
    
    public function __construct() {
        add_action('admin_init', [$this, 'register_settings']);
    }
    
    public function register_settings() {
        register_setting('aag_summarizer_group', $this->option_key, [
            'type' => 'object',
            'sanitize_callback' => [$this, 'sanitize_settings'],
            'show_in_rest' => false
        ]);
    }
    
    public function sanitize_settings($settings) {
        if (!is_array($settings)) {
            $settings = [];
        }
        
        return [
            'ai_provider' => sanitize_text_field($settings['ai_provider'] ?? 'openrouter'),
            'api_key' => sanitize_text_field($settings['api_key'] ?? ''),
            'api_model' => sanitize_text_field($settings['api_model'] ?? 'qwen/qwen3-next-80b-a3b-instruct:free'),
            'summary_length' => intval($settings['summary_length'] ?? 3),
            'max_chars' => intval($settings['max_chars'] ?? 300),
            'auto_generate' => isset($settings['auto_generate']) ? 1 : 0,
            'show_to_users' => isset($settings['show_to_users']) ? 1 : 0,
            'enable_logging' => isset($settings['enable_logging']) ? 1 : 0,
            'custom_template' => sanitize_textarea_field($settings['custom_template'] ?? "This page about '{title}' covers: {summary}"),
        ];
    }
    
    public function get_all_settings() {
        $defaults = [
            'ai_provider' => 'openrouter',
            'api_key' => '',
            'api_model' => 'google/gemini-2.0-flash-exp:free',
            'summary_length' => 3,
            'max_chars' => 300,
            'auto_generate' => 0,
            'show_to_users' => 0,
            'enable_logging' => 0,
            'custom_template' => "This page about '{title}' covers: {summary}",
        ];
        
        $settings = get_option($this->option_key, []);
        return wp_parse_args($settings, $defaults);
    }
    
    public function get_setting($key, $default = null) {
        $settings = $this->get_all_settings();
        return $settings[$key] ?? $default;
    }
    
    public function update_setting($key, $value) {
        $settings = $this->get_all_settings();
        $settings[$key] = $value;
        return update_option($this->option_key, $settings);
    }
    
    public function get_ai_provider() {
        return $this->get_setting('ai_provider', 'none');
    }
    
    public function get_api_key() {
        $key = $this->get_setting('api_key', '');
        return !empty($key) ? $key : null;
    }
    
    public function get_api_model() {
        return $this->get_setting('api_model', '');
    }
    
    public function is_ai_configured() {
        return !empty($this->get_api_key()) && $this->get_ai_provider() !== 'none';
    }
    
    public function get_summary_length() {
        return intval($this->get_setting('summary_length', 3));
    }
    
    public function get_max_chars() {
        return intval($this->get_setting('max_chars', 300));
    }
    
    public function should_auto_generate() {
        return (bool) $this->get_setting('auto_generate', 0);
    }
    
    public function should_show_to_users() {
        return (bool) $this->get_setting('show_to_users', 0);
    }
    
    public function is_logging_enabled() {
        return (bool) $this->get_setting('enable_logging', 0);
    }
    
    public function get_summary_template() {
        return $this->get_setting('custom_template', "This page about '{title}' covers: {summary}");
    }
}
