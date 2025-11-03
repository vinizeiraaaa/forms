<?php
/**
 * Rate Limiting
 */

defined('ABSPATH') || exit;

class MRF_Rate_Limit {
    
    private $limit = 5; // Max submissions
    private $window = 300; // Time window in seconds (5 minutes)
    
    public function check($form_id) {
        $key = $this->get_key($form_id);
        $count = get_transient($key);
        
        if ($count === false) {
            $count = 0;
        }
        
        if ($count >= $this->limit) {
            return false;
        }
        
        set_transient($key, $count + 1, $this->window);
        return true;
    }
    
    private function get_key($form_id) {
        $ip = $this->get_client_ip();
        return 'mrf_rate_limit_' . md5($form_id . $ip);
    }
    
    private function get_client_ip() {
        $ip = '';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }
        return sanitize_text_field($ip);
    }
}