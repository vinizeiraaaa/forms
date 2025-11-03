<?php
/**
 * Anti-spam Protection
 */

defined('ABSPATH') || exit;

class MRF_Antispam {
    
    public function verify($request) {
        // Honeypot check
        $honeypot = $request->get_param('mrf_honeypot');
        if (!empty($honeypot)) {
            return false;
        }
        
        // Time check (minimum fill time)
        $start_time = $request->get_param('mrf_start_time');
        if ($start_time) {
            $elapsed = time() - intval($start_time);
            if ($elapsed < 3) { // Less than 3 seconds
                return false;
            }
        }
        
        // Turnstile/hCaptcha verification
        $captcha_token = $request->get_param('captcha_token');
        if ($captcha_token) {
            if (!$this->verify_captcha($captcha_token)) {
                return false;
            }
        }
        
        return apply_filters('mrf_antispam_verify', true, $request);
    }
    
    private function verify_captcha($token) {
        $secret = get_option('mrf_captcha_secret');
        if (!$secret) {
            return true; // Skip if not configured
        }
        
        $provider = get_option('mrf_captcha_provider', 'turnstile');
        
        if ($provider === 'turnstile') {
            $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        } else {
            $url = 'https://hcaptcha.com/siteverify';
        }
        
        $response = wp_remote_post($url, [
            'body' => [
                'secret' => $secret,
                'response' => $token,
            ],
        ]);
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        return !empty($body['success']);
    }
}