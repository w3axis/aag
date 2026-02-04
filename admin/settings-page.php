<?php
/**
 * AAG Settings Admin Page
 *
 * @package AAG_Content_Summarizer
 * @subpackage Admin
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAG_Settings_Page {
    
    private $settings;
    private $ai_service;
    
    public function __construct() {
        $this->settings = new AAG_Settings();
        $this->ai_service = new AAG_AI_Service($this->settings);
        
        add_action('admin_menu', [$this, 'add_settings_menu'], 20);
        add_action('admin_init', [$this, 'register_settings']);
    }
    
    public function add_settings_menu() {
        add_submenu_page(
            'aag-summarizer',
            'Settings',
            'Settings',
            'manage_options',
            'aag-summarizer-settings',
            [$this, 'render_settings_page']
        );
    }
    
    public function register_settings() {
        register_setting('aag_summarizer_group', 'aag_summarizer_settings');
    }
    
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        // Handle test connection
        if (isset($_POST['aag_test_connection'])) {
            if (!check_admin_referer('aag_settings_nonce', 'aag_settings_nonce')) {
                wp_die(__('Security check failed.', 'aag-summarizer'));
            }
            
            $result = $this->ai_service->test_connection();
            $message_type = $result['success'] ? 'success' : 'error';
            add_settings_error('aag_summarizer_messages', 'aag_summarizer_status', $result['message'], $message_type);
        }
        
        $settings = $this->settings->get_all_settings();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <?php settings_errors('aag_summarizer_messages'); ?>
            
            <form method="post" action="options.php">
                <?php settings_fields('aag_summarizer_group'); ?>
                
                <table class="form-table">
                    <!-- AI Provider Selection -->
                    <tr>
                        <th scope="row">
                            <?php esc_html_e('AI Service', 'aag-summarizer'); ?>
                        </th>
                        <td>
                            <span style="background: #e7f3ff; color: #0073aa; padding: 4px 10px; border-radius: 4px; font-weight: 600; border: 1px solid #d2e3ef;">
                                <?php esc_html_e('LLM: OpenRouter', 'aag-summarizer'); ?>
                            </span>
                            <input type="hidden" name="aag_summarizer_settings[ai_provider]" value="openrouter">
                            <p class="description" style="margin-top: 10px;">
                                <?php esc_html_e('Your summaries are powered by OpenRouter. Choose any supported model below.', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- API Key -->
                    <tr>
                        <th scope="row">
                            <label for="api_key"><?php esc_html_e('API Key', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="password" name="aag_summarizer_settings[api_key]" id="api_key" 
                                       value="<?php echo esc_attr($settings['api_key']); ?>" class="regular-text">
                                <button type="button" id="aag-test-api" class="button button-secondary">
                                    <?php esc_html_e('Test', 'aag-summarizer'); ?>
                                </button>
                                <span id="aag-test-status" style="display: flex; align-items: center;"></span>
                            </div>
                            <p class="description">
                                <?php esc_html_e('Your API key from the selected provider. Keep this secret!', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- API Model -->
                    <tr>
                        <th scope="row">
                            <label for="api_model"><?php esc_html_e('AI Model', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="aag_summarizer_settings[api_model]" id="api_model" 
                                   value="<?php echo esc_attr($settings['api_model']); ?>" class="regular-text" 
                                   placeholder="qwen/qwen3-next-80b-a3b-instruct:free">
                            <p class="description">
                                <?php esc_html_e('OpenRouter model identifier. Example: qwen/qwen3-next-80b-a3b-instruct:free or google/gemini-2.0-flash-exp', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Summary Length -->
                    <tr>
                        <th scope="row">
                            <label for="summary_length"><?php esc_html_e('Summary Length (sentences)', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="aag_summarizer_settings[summary_length]" id="summary_length" 
                                   value="<?php echo intval($settings['summary_length']); ?>" min="1" max="10" class="small-text">
                            <p class="description">
                                <?php esc_html_e('Number of sentences in fallback summaries.', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Max Characters -->
                    <tr>
                        <th scope="row">
                            <label for="max_chars"><?php esc_html_e('Maximum Length (characters)', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="aag_summarizer_settings[max_chars]" id="max_chars" 
                                   value="<?php echo intval($settings['max_chars']); ?>" min="100" max="1000" class="small-text">
                            <p class="description">
                                <?php esc_html_e('Maximum character length for summaries.', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Custom Template -->
                    <tr>
                        <th scope="row">
                            <label for="custom_template"><?php esc_html_e('Summary Template', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <textarea name="aag_summarizer_settings[custom_template]" id="custom_template" 
                                      rows="3" class="large-text"><?php echo esc_textarea($settings['custom_template']); ?></textarea>
                            <p class="description">
                                <?php esc_html_e('Use {title} and {summary} as placeholders. Example: "Key points from {title}: {summary}"', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Auto Generate -->
                    <tr>
                        <th scope="row">
                            <label for="auto_generate"><?php esc_html_e('Auto-Generate Summaries', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" name="aag_summarizer_settings[auto_generate]" id="auto_generate" 
                                   value="1" <?php checked($settings['auto_generate'], 1); ?>>
                            <p class="description">
                                <?php esc_html_e('Automatically generate summaries when posts are published or updated.', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Show to Users -->
                    <tr>
                        <th scope="row">
                            <label for="show_to_users"><?php esc_html_e('Show Summaries to Users', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" name="aag_summarizer_settings[show_to_users]" id="show_to_users" 
                                   value="1" <?php checked($settings['show_to_users'], 1); ?>>
                            <p class="description">
                                <?php esc_html_e('If unchecked, summaries are hidden from users but visible to LLMs/crawlers.', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Enable Logging -->
                    <tr>
                        <th scope="row">
                            <label for="enable_logging"><?php esc_html_e('Enable Logging', 'aag-summarizer'); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" name="aag_summarizer_settings[enable_logging]" id="enable_logging" 
                                   value="1" <?php checked($settings['enable_logging'], 1); ?>>
                            <p class="description">
                                <?php esc_html_e('Log all summary generation and API calls for debugging.', 'aag-summarizer'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <?php wp_nonce_field('aag_settings_nonce', 'aag_settings_nonce'); ?>
                <?php submit_button(); ?>
            </form>
            

            

        </div>
        <?php
    }
}

// Initialize settings page
new AAG_Settings_Page();
