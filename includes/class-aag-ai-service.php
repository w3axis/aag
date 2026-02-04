<?php
/**
 * AAG AI Service - Handles API Integration
 *
 * @package AAG_Content_Summarizer
 * @subpackage Includes
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAG_AI_Service {
    
    private $settings;
    private $logger;
    
    public function __construct($settings = null, $logger = null) {
        $this->settings = $settings ?: new AAG_Settings();
        $this->logger = $logger ?: new AAG_Logger($this->settings->is_logging_enabled());
    }
    
    /**
     * Generate summary using configured AI service
     */
    public function generate_summary($content, $title) {
        $provider = $this->settings->get_ai_provider();
        
        if ($provider === 'none' || !$this->settings->is_ai_configured()) {
            return $this->generate_fallback_summary($content, $title);
        }
        
        try {
            switch ($provider) {
                case 'openrouter':
                    return $this->generate_openrouter_summary($content, $title);
                default:
                    return $this->generate_fallback_summary($content, $title);
            }
        } catch (Exception $e) {
            $this->logger->log_error('Summary generation failed', [
                'provider' => $provider,
                'error' => $e->getMessage()
            ]);
            return $this->generate_fallback_summary($content, $title);
        }
    }
    
    /**
     * Generate summary using OpenRouter API
     */
    private function generate_openrouter_summary($content, $title) {
        $api_key = $this->settings->get_api_key();
        $model = $this->settings->get_api_model() ?: 'qwen/qwen3-next-80b-a3b-instruct:free';
        $max_chars = $this->settings->get_max_chars();
        
        $content = wp_strip_all_tags($content);
        $content = substr($content, 0, 4000); // Increased limit for better context
        
        $prompt = sprintf(
            "Provide a concise summary of the following content in %d characters or less. Focus on the key information and maintain a professional tone.\n\nTitle: %s\n\nContent:\n%s",
            $max_chars,
            $title,
            $content
        );
        
        $response = wp_remote_post('https://openrouter.ai/api/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
                'HTTP-Referer'  => get_site_url(),
                'X-Title'       => get_bloginfo('name'),
            ],
            'body'    => wp_json_encode([
                'model'             => $model,
                'messages'          => [
                    [
                        'role'    => 'system',
                        'content' => 'You are an expert summarizer. Your goal is to provide highly informative and concise summaries.'
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature'       => 0.3, // Lower temperature for more consistent summaries
                'max_tokens'        => 500,
                'top_p'             => 1,
                'frequency_penalty' => 0,
                'presence_penalty'  => 0,
            ]),
            'timeout' => 45, // Increased timeout for slower models
        ]);
        
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if ($response_code !== 200) {
            $error_msg = $this->extract_openrouter_error($body, $response_code);
            
            // Log full error for debugging
            $this->logger->log_error('OpenRouter API Failure', [
                'code' => $response_code,
                'error' => $body['error'] ?? 'Unknown error',
                'model' => $model
            ]);

            throw new Exception($error_msg);
        }
        
        $summary = $body['choices'][0]['message']['content'] ?? '';
        
        if (empty($summary)) {
            throw new Exception('OpenRouter returned an empty summary.');
        }
        
        $this->logger->log_success('OpenRouter summary generated', [
            'title'  => $title,
            'model'  => $model,
            'length' => strlen($summary)
        ]);
        
        return trim($summary);
    }
    
    /**
     * Fallback summary generator (no API)
     */
    private function generate_fallback_summary($content, $title) {
        $template = $this->settings->get_summary_template();
        $max_length = $this->settings->get_max_chars();
        $num_sentences = $this->settings->get_summary_length();
        
        // Extract sentences
        $content = wp_strip_all_tags($content);
        $sentences = preg_split('/(?<=[.!?])\s+/', $content, -1, PREG_SPLIT_NO_EMPTY);
        $summary_sentences = array_slice($sentences, 0, $num_sentences);
        $summary = implode(' ', $summary_sentences);
        
        // Truncate if needed
        if (strlen($summary) > $max_length) {
            $summary = substr($summary, 0, $max_length - 3) . '...';
        }
        
        $this->logger->log_success('Fallback summary generated', [
            'title' => $title,
            'length' => strlen($summary)
        ]);
        
        // Apply template
        return str_replace(
            ['{title}', '{summary}'],
            [$title, $summary],
            $template
        );
    }
    
    /**
     * Test API connection
     */
    public function test_connection() {
        $provider = $this->settings->get_ai_provider();
        
        if ($provider === 'none') {
            return ['success' => true, 'message' => 'Using fallback summary generation'];
        }
        
        try {
            if ($provider === 'openrouter') {
                $api_key = $this->settings->get_api_key();
                $model = $this->settings->get_api_model() ?: 'qwen/qwen3-next-80b-a3b-instruct:free';
                return $this->test_openrouter_connection($api_key, $model);
            } else {
                $test_content = 'This is a test. It contains multiple sentences. Please summarize this.';
                $test_summary = $this->generate_fallback_summary($test_content, 'Test');
                if (!empty($test_summary)) {
                    return ['success' => true, 'message' => 'API connection successful'];
                }
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
        
        return ['success' => false, 'message' => 'Unknown error occurred'];
    }

    /**
     * Specifically test OpenRouter connection with a simple message
     */
    private function test_openrouter_connection($api_key, $model) {
        $response = wp_remote_post('https://openrouter.ai/api/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
                'HTTP-Referer'  => get_site_url(),
                'X-Title'       => get_bloginfo('name'),
            ],
            'body'    => wp_json_encode([
                'model'    => $model,
                'messages' => [
                    ['role' => 'user', 'content' => 'Hello, just testing if this works.']
                ],
            ]),
            'timeout' => 20,
        ]);

        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($response_code !== 200) {
            $error_msg = $this->extract_openrouter_error($body, $response_code);
            
            $this->logger->log_error('OpenRouter Test Connection Failed', [
                'code' => $response_code,
                'error' => $body['error'] ?? 'Unknown error',
                'model' => $model
            ]);

            throw new Exception($error_msg);
        }

        return ['success' => true, 'message' => 'OpenRouter connection successful!'];
    }

    /**
     * Extract a meaningful error message from OpenRouter response
     */
    private function extract_openrouter_error($body, $response_code) {
        $error_data = $body['error'] ?? [];
        $message = $error_data['message'] ?? '';

        // If it's a generic "Provider returned error", try to look into metadata
        if (($message === 'Provider returned error' || empty($message)) && !empty($error_data['metadata']['raw'])) {
            $raw_error = $error_data['metadata']['raw'];
            
            // Sometimes raw error is a JSON string
            if (is_string($raw_error) && strpos($raw_error, '{') === 0) {
                $decoded_raw = json_decode($raw_error, true);
                if (!empty($decoded_raw['error'])) {
                    return $decoded_raw['error'];
                }
            }
            
            return $raw_error;
        }

        return !empty($message) ? $message : 'OpenRouter API error (' . $response_code . ')';
    }
}
