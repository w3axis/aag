<?php
/**
 * AAG Logging Class
 *
 * @package AAG_Content_Summarizer
 * @subpackage Includes
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAG_Logger {
    
    private $log_file;
    private $enabled;
    
    public function __construct($enabled = false) {
        $this->enabled = $enabled;
        $upload_dir = wp_upload_dir();
        $log_dir = $upload_dir['basedir'] . '/aag-summarizer-logs';
        
        if (!file_exists($log_dir)) {
            wp_mkdir_p($log_dir);
        }
        
        $this->log_file = $log_dir . '/log.txt';
    }
    
    public function log($message, $type = 'info', $data = []) {
        if (!$this->enabled) {
            return;
        }
        
        $timestamp = current_time('mysql');
        $log_entry = sprintf(
            "[%s] [%s] %s\n",
            $timestamp,
            strtoupper($type),
            $message
        );
        
        if (!empty($data)) {
            $log_entry .= "Data: " . wp_json_encode($data, JSON_PRETTY_PRINT) . "\n";
        }
        
        $log_entry .= str_repeat('-', 80) . "\n";
        
        error_log($log_entry, 3, $this->log_file);
    }
    
    public function log_error($message, $data = []) {
        $this->log($message, 'error', $data);
    }
    
    public function log_success($message, $data = []) {
        $this->log($message, 'success', $data);
    }
    
    public function log_warning($message, $data = []) {
        $this->log($message, 'warning', $data);
    }
    
    public function get_logs($lines = 100) {
        if (!file_exists($this->log_file)) {
            return [];
        }
        
        $file_contents = file_get_contents($this->log_file);
        $log_lines = explode("\n", $file_contents);
        
        return array_filter(array_slice(array_reverse($log_lines), 0, $lines));
    }
    
    public function clear_logs() {
        if (file_exists($this->log_file)) {
            file_put_contents($this->log_file, '');
        }
    }
    
    public function set_enabled($enabled) {
        $this->enabled = (bool) $enabled;
    }
}
