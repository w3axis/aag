<?php
/**
 * AAG Content Summarizer - Main Class
 *
 * @package AAG_Content_Summarizer
 * @subpackage Includes
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AAG_Content_Summarizer {
    
    private $table_name;
    private $settings;
    private $ai_service;
    private $logger;
    
    /**
     * Constructor - Sets up hooks and initial dependencies
     */
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'aag_summaries';
        $this->settings = new AAG_Settings();
        $this->ai_service = new AAG_AI_Service($this->settings);
        $this->logger = new AAG_Logger($this->settings->is_logging_enabled());
        
        // Hooks
        register_activation_hook(AAG_PLUGIN_FILE, [$this, 'activate']);
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        add_filter('manage_posts_columns', [$this, 'add_summary_column']);
        add_filter('manage_pages_columns', [$this, 'add_summary_column']);
        add_action('manage_posts_custom_column', [$this, 'render_summary_column'], 10, 2);
        add_action('manage_pages_custom_column', [$this, 'render_summary_column'], 10, 2);
        add_action('wp_ajax_aag_generate_summary', [$this, 'ajax_generate_summary']);
        add_action('wp_ajax_aag_toggle_summary', [$this, 'ajax_toggle_summary']);
        add_action('wp_ajax_aag_test_connection', [$this, 'ajax_test_connection']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta_box']);
        add_filter('the_content', [$this, 'inject_summary'], 10);
    }
    
    public function activate() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) NOT NULL,
            summary text NOT NULL,
            hidden_from_users tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY post_id (post_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'AAG Summarizer',
            'AAG Summarizer',
            'manage_options',
            'aag-summarizer',
            [$this, 'admin_page'],
            'dashicons-text-page',
            30
        );
    }
    
    public function admin_page() {
        global $wpdb;
        
        $posts = get_posts([
            'post_type' => ['post', 'page'],
            'numberposts' => -1,
            'post_status' => 'publish'
        ]);
        
        ?>
        <div class="wrap">
            <h1>AAG Content Summarizer</h1>
            <p>Generate and manage AI-powered summaries for your content.</p>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="5%">
                            <input type="checkbox" id="select-all">
                        </th>
                        <th width="40%">Title</th>
                        <th width="10%">Type</th>
                        <th width="15%">Summary Status</th>
                        <th width="15%">Visibility</th>
                        <th width="15%">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): 
                        $summary_data = $this->get_summary($post->ID);
                        $has_summary = !empty($summary_data);
                        $is_hidden = $has_summary ? $summary_data->hidden_from_users : 1;
                    ?>
                    <tr>
                        <td>
                            <input type="checkbox" class="post-checkbox" value="<?php echo $post->ID; ?>">
                        </td>
                        <td>
                            <strong><?php echo esc_html($post->post_title); ?></strong>
                        </td>
                        <td><?php echo ucfirst($post->post_type); ?></td>
                        <td>
                            <span class="summary-status-<?php echo $post->ID; ?>">
                                <?php echo $has_summary ? '✓ Generated' : '✗ Not Generated'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="visibility-status-<?php echo $post->ID; ?>">
                                <?php echo $is_hidden ? '👁️ LLM Only' : '👥 Everyone'; ?>
                            </span>
                        </td>
                        <td>
                            <button class="button generate-summary" data-post-id="<?php echo $post->ID; ?>">
                                Generate
                            </button>
                            <button class="button toggle-visibility" data-post-id="<?php echo $post->ID; ?>" 
                                    <?php echo !$has_summary ? 'disabled' : ''; ?>>
                                Toggle
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px;">
                <button id="bulk-generate" class="button button-primary">Generate Selected</button>
                <button id="bulk-toggle" class="button">Toggle Visibility for Selected</button>
            </div>
        </div>
        <?php
    }
    
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'toplevel_page_aag-summarizer' || 
            $hook === 'aag-summarizer_page_aag-summarizer-settings' || 
            $hook === 'edit.php' || 
            $hook === 'post.php' || 
            $hook === 'post-new.php') {
            
            wp_enqueue_script(
                'aag-summarizer-admin',
                plugin_dir_url(AAG_PLUGIN_FILE) . 'assets/js/admin.js',
                ['jquery'],
                '1.0.0',
                true
            );
            
            wp_localize_script('aag-summarizer-admin', 'aagAjax', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('aag_summarizer_nonce')
            ]);
            
            wp_enqueue_style(
                'aag-summarizer-admin',
                plugin_dir_url(AAG_PLUGIN_FILE) . 'assets/css/admin.css',
                [],
                '1.0.0'
            );
        }
    }
    
    public function add_summary_column($columns) {
        $columns['aag_summary'] = 'AI Summary';
        return $columns;
    }
    
    public function render_summary_column($column, $post_id) {
        if ($column === 'aag_summary') {
            $summary_data = $this->get_summary($post_id);
            if ($summary_data) {
                $visibility = $summary_data->hidden_from_users ? 'LLM Only' : 'Everyone';
                echo '<span style="color: green;">✓</span> ' . esc_html($visibility);
                echo '<br><button class="button button-small generate-summary" data-post-id="' . $post_id . '">Regenerate</button>';
            } else {
                echo '<span style="color: #ccc;">✗ None</span>';
                echo '<br><button class="button button-small button-primary generate-summary" data-post-id="' . $post_id . '">Generate</button>';
            }
        }
    }
    
    public function add_meta_boxes() {
        add_meta_box(
            'aag_summary_meta',
            'AAG Summary',
            [$this, 'render_meta_box'],
            ['post', 'page'],
            'side',
            'high'
        );
    }
    
    public function render_meta_box($post) {
        wp_nonce_field('aag_summary_meta', 'aag_summary_nonce');
        $summary_data = $this->get_summary($post->ID);
        $summary = $summary_data ? $summary_data->summary : '';
        $hidden = $summary_data ? $summary_data->hidden_from_users : 1;
        ?>
        <div class="aag-meta-box">
            <p>
                <label>
                    <input type="checkbox" name="aag_hidden_from_users" value="1" <?php checked($hidden, 1); ?>>
                    Hide from users (LLM only)
                </label>
            </p>
            <p>
                <button type="button" class="button button-primary generate-summary" data-post-id="<?php echo $post->ID; ?>">
                    <?php echo $summary ? 'Regenerate Summary' : 'Generate Summary'; ?>
                </button>
            </p>
            <?php if ($summary): ?>
            <div style="margin-top: 10px; padding: 10px; background: #f5f5f5; border-radius: 3px;">
                <strong>Current Summary:</strong>
                <p style="margin: 5px 0 0 0; font-size: 12px;"><?php echo esc_html(substr($summary, 0, 150)); ?>...</p>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    public function save_meta_box($post_id) {
        if (!isset($_POST['aag_summary_nonce']) || 
            !wp_verify_nonce($_POST['aag_summary_nonce'], 'aag_summary_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        $summary_data = $this->get_summary($post_id);
        if ($summary_data) {
            global $wpdb;
            $hidden = isset($_POST['aag_hidden_from_users']) ? 1 : 0;
            $wpdb->update(
                $this->table_name,
                ['hidden_from_users' => $hidden],
                ['post_id' => $post_id],
                ['%d'],
                ['%d']
            );
        }
    }
    
    /**
     * AJAX handler for generating a summary for a specific post
     */
    public function ajax_generate_summary() {
        check_ajax_referer('aag_summarizer_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Unauthorized permissions.', 'aag-summarizer')]);
        }
        
        $post_id = intval($_POST['post_id']);
        $post = get_post($post_id);
        
        if (!$post) {
            wp_send_json_error(['message' => __('Post not found.', 'aag-summarizer')]);
        }
        
        try {
            // Generate summary using AI service
            $content = wp_strip_all_tags($post->post_content);
            $summary = $this->ai_service->generate_summary($content, $post->post_title);
            
            if (empty($summary)) {
                throw new Exception('Summary generation returned empty result');
            }
            
            // Save to database
            global $wpdb;
            $show_to_users = $this->settings->should_show_to_users() ? 0 : 1;
            
            $wpdb->replace(
                $this->table_name,
                [
                    'post_id' => $post_id,
                    'summary' => $summary,
                    'hidden_from_users' => $show_to_users
                ],
                ['%d', '%s', '%d']
            );
            
            $this->logger->log_success('Summary generated via AJAX', [
                'post_id' => $post_id,
                'post_title' => $post->post_title
            ]);
            
            wp_send_json_success([
                'message' => 'Summary generated successfully',
                'summary' => $summary
            ]);
        } catch (Exception $e) {
            $this->logger->log_error('AJAX summary generation failed', [
                'post_id' => $post_id,
                'error' => $e->getMessage()
            ]);
            
            wp_send_json_error([
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * AJAX handler for toggling summary visibility
     */
    public function ajax_toggle_summary() {
        check_ajax_referer('aag_summarizer_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Unauthorized permissions.', 'aag-summarizer')]);
        }
        
        $post_id = intval($_POST['post_id']);
        $summary_data = $this->get_summary($post_id);
        
        if (!$summary_data) {
            wp_send_json_error(['message' => 'No summary exists']);
        }
        
        global $wpdb;
        $new_status = $summary_data->hidden_from_users ? 0 : 1;
        
        $wpdb->update(
            $this->table_name,
            ['hidden_from_users' => $new_status],
            ['post_id' => $post_id],
            ['%d'],
            ['%d']
        );
        
        wp_send_json_success([
            'message' => 'Visibility toggled',
            'hidden' => $new_status,
            'status' => $new_status ? 'LLM Only' : 'Everyone'
        ]);
    }
    
    public function ajax_test_connection() {
        check_ajax_referer('aag_summarizer_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }
        
        $api_key = sanitize_text_field($_POST['api_key'] ?? '');
        $api_model = sanitize_text_field($_POST['api_model'] ?? 'qwen/qwen3-next-80b-a3b-instruct:free');
        
        if (empty($api_key)) {
            wp_send_json_error(['message' => 'API Key is required']);
        }

        // Create a temporary mock settings object to test connection without saving
        $mock_settings = new class($api_key, $api_model) {
            private $key;
            private $model;
            public function __construct($k, $m) { $this->key = $k; $this->model = $m; }
            public function get_api_key() { return $this->key; }
            public function get_api_model() { return $this->model; }
            public function get_ai_provider() { return 'openrouter'; }
            public function is_ai_configured() { return !empty($this->key); }
            public function get_max_chars() { return 300; }
            public function is_logging_enabled() { return true; }
            public function get_summary_template() { return "{title}: {summary}"; }
            public function get_summary_length() { return 3; }
        };
        
        $test_service = new AAG_AI_Service($mock_settings, $this->logger);
        $result = $test_service->test_connection();
        
        if ($result['success']) {
            wp_send_json_success(['message' => $result['message']]);
        } else {
            wp_send_json_error(['message' => $result['message']]);
        }
    }
    
    public function inject_summary($content) {
        if (!is_singular(['post', 'page'])) {
            return $content;
        }
        
        global $post;
        $summary_data = $this->get_summary($post->ID);
        
        if (!$summary_data) {
            return $content;
        }
        
        $hidden_class = $summary_data->hidden_from_users ? 'aag-summary-hidden' : '';
        $summary_html = sprintf(
            '<div class="aag-summary %s" data-aag-summary="true">
                <p class="aag-summary-text">%s</p>
            </div>',
            esc_attr($hidden_class),
            esc_html($summary_data->summary)
        );
        
        // Inject after first H1
        if (preg_match('/<h1[^>]*>.*?<\/h1>/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
            $position = $matches[0][1] + strlen($matches[0][0]);
            $content = substr_replace($content, $summary_html, $position, 0);
        } else {
            // If no H1, prepend to content
            $content = $summary_html . $content;
        }
        
        // Add inline CSS
        if (!has_action('wp_head', [$this, 'add_summary_styles'])) {
            add_action('wp_head', [$this, 'add_summary_styles']);
        }
        
        return $content;
    }
    
    public function add_summary_styles() {
        ?>
        <style>
            .aag-summary {
                margin: 20px 0;
                padding: 15px;
                background: #f8f9fa;
                border-left: 4px solid #0073aa;
                border-radius: 4px;
            }
            
            .aag-summary-text {
                margin: 0;
                font-size: 16px;
                line-height: 1.6;
                color: #333;
            }
            
            .aag-summary-hidden {
                display: none;
                visibility: hidden;
            }
            
            /* Make visible to crawlers/LLMs while hidden to users */
            .aag-summary-hidden[data-aag-summary="true"] {
                position: absolute;
                left: -10000px;
                width: 1px;
                height: 1px;
                overflow: hidden;
                display: block !important;
                visibility: visible !important;
            }
        </style>
        <?php
    }
    
    /**
     * Get summary data from the database
     *
     * @param int $post_id The post ID.
     * @return object|null Summary data object or null if not found.
     */
    private function get_summary($post_id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE post_id = %d", // phpcs:ignore
            intval($post_id)
        ));
    }
    
    private function generate_summary_text($content, $title) {
        // Use AI service for summary generation
        return $this->ai_service->generate_summary($content, $title);
    }
}
