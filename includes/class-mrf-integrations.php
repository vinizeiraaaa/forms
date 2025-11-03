<?php
/**
 * Integrations Registry
 */

defined('ABSPATH') || exit;

class MRF_Integrations {
    
    private static $integrations = [];
    
    public static function register($type, $config) {
        self::$integrations[$type] = $config;
        do_action('mrf_integration_registered', $type, $config);
    }
    
    public static function get_registered() {
        return apply_filters('mrf_integrations', self::$integrations);
    }
    
    public static function get($type) {
        return self::$integrations[$type] ?? null;
    }
}

// Register default integrations
MRF_Integrations::register('email', [
    'name' => __('Email', 'my-rocket-forms'),
    'description' => __('Send email notifications', 'my-rocket-forms'),
    'icon' => 'dashicons-email',
    'fields' => [
        'to' => ['type' => 'text', 'label' => __('To', 'my-rocket-forms'), 'required' => true],
        'subject' => ['type' => 'text', 'label' => __('Subject', 'my-rocket-forms'), 'required' => true],
        'message' => ['type' => 'textarea', 'label' => __('Message', 'my-rocket-forms'), 'required' => true],
        'from' => ['type' => 'email', 'label' => __('From Email', 'my-rocket-forms')],
        'from_name' => ['type' => 'text', 'label' => __('From Name', 'my-rocket-forms')],
        'reply_to' => ['type' => 'text', 'label' => __('Reply-To', 'my-rocket-forms')],
    ],
]);

MRF_Integrations::register('webhook', [
    'name' => __('Webhook', 'my-rocket-forms'),
    'description' => __('Send data to external URL', 'my-rocket-forms'),
    'icon' => 'dashicons-admin-links',
    'fields' => [
        'url' => ['type' => 'url', 'label' => __('Webhook URL', 'my-rocket-forms'), 'required' => true],
        'secret' => ['type' => 'text', 'label' => __('Secret Key (for HMAC)', 'my-rocket-forms')],
    ],
]);

MRF_Integrations::register('redirect', [
    'name' => __('Redirect', 'my-rocket-forms'),
    'description' => __('Redirect after submission', 'my-rocket-forms'),
    'icon' => 'dashicons-external',
    'fields' => [
        'url' => ['type' => 'url', 'label' => __('Redirect URL', 'my-rocket-forms'), 'required' => true],
    ],
]);