<?php
/**
 * REST API Controller
 */

defined('ABSPATH') || exit;

class MRF_REST {
    
    private $namespace = 'mrf/v1';
    
    public function register_routes() {
        // Forms
        register_rest_route($this->namespace, '/forms', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'get_forms'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [$this, 'create_form'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
        ]);
        
        register_rest_route($this->namespace, '/forms/(?P<id>\d+)', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'get_form'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
            [
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_form'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
            [
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => [$this, 'delete_form'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
        ]);
        
        register_rest_route($this->namespace, '/forms/(?P<id>\d+)/schema', [
            'methods' => WP_REST_Server::EDITABLE,
            'callback' => [$this, 'update_schema'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);
        
        // Public submission endpoint
        register_rest_route($this->namespace, '/forms/(?P<id>\d+)/submit', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$this, 'submit_form'],
            'permission_callback' => '__return_true',
        ]);
        
        // Entries
        register_rest_route($this->namespace, '/forms/(?P<id>\d+)/entries', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$this, 'get_entries'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);
        
        register_rest_route($this->namespace, '/entries/(?P<id>\d+)', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$this, 'get_entry'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);
        
        // Integrations
        register_rest_route($this->namespace, '/integrations', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$this, 'get_integrations'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);
    }
    
    public function check_admin_permission() {
        return current_user_can('manage_options');
    }
    
    public function get_forms(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $page = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 20;
        $search = $request->get_param('search') ?: '';
        
        $repository = new MRF_Repository();
        $result = $repository->get_forms($page, $per_page, $search);
        
        return rest_ensure_response($result);
    }
    
    public function get_form(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $id = (int) $request->get_param('id');
        $repository = new MRF_Repository();
        $form = $repository->get_form($id);
        
        if (!$form) {
            return new WP_Error('not_found', __('Form not found', 'my-rocket-forms'), ['status' => 404]);
        }
        
        return rest_ensure_response($form);
    }
    
    public function create_form(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $title = sanitize_text_field($request->get_param('title'));
        $status = sanitize_text_field($request->get_param('status')) ?: 'draft';
        
        $repository = new MRF_Repository();
        $form_id = $repository->create_form($title, $status);
        
        if (!$form_id) {
            return new WP_Error('create_failed', __('Failed to create form', 'my-rocket-forms'), ['status' => 500]);
        }
        
        $form = $repository->get_form($form_id);
        return rest_ensure_response($form);
    }
    
    public function update_form(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $id = (int) $request->get_param('id');
        $data = [
            'title' => sanitize_text_field($request->get_param('title')),
            'status' => sanitize_text_field($request->get_param('status')),
        ];
        
        $repository = new MRF_Repository();
        $result = $repository->update_form($id, $data);
        
        if (!$result) {
            return new WP_Error('update_failed', __('Failed to update form', 'my-rocket-forms'), ['status' => 500]);
        }
        
        $form = $repository->get_form($id);
        return rest_ensure_response($form);
    }
    
    public function delete_form(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $id = (int) $request->get_param('id');
        $repository = new MRF_Repository();
        $result = $repository->delete_form($id);
        
        if (!$result) {
            return new WP_Error('delete_failed', __('Failed to delete form', 'my-rocket-forms'), ['status' => 500]);
        }
        
        return rest_ensure_response(['success' => true]);
    }
    
    public function update_schema(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $id = (int) $request->get_param('id');
        $schema = $request->get_param('schema');
        
        if (!is_array($schema)) {
            return new WP_Error('invalid_schema', __('Invalid schema format', 'my-rocket-forms'), ['status' => 400]);
        }
        
        $repository = new MRF_Repository();
        $result = $repository->save_schema($id, $schema);
        
        if (!$result) {
            return new WP_Error('save_failed', __('Failed to save schema', 'my-rocket-forms'), ['status' => 500]);
        }
        
        return rest_ensure_response(['success' => true, 'version' => $result]);
    }
    
    public function submit_form(WP_REST_Request $request) {
        $id = (int) $request->get_param('id');
        $data = $request->get_param('data');
        $nonce = $request->get_header('X-WP-Nonce');
        
        // Verify nonce
        if (!wp_verify_nonce($nonce, 'mrf_submit_' . $id)) {
            return new WP_Error('invalid_nonce', __('Invalid security token', 'my-rocket-forms'), ['status' => 403]);
        }
        
        // Anti-spam checks
        require_once MRF_PLUGIN_DIR . 'includes/security/class-mrf-antispam.php';
        require_once MRF_PLUGIN_DIR . 'includes/security/class-mrf-rate-limit.php';
        
        $antispam = new MRF_Antispam();
        if (!$antispam->verify($request)) {
            return new WP_Error('spam_detected', __('Spam detected', 'my-rocket-forms'), ['status' => 403]);
        }
        
        $rate_limit = new MRF_Rate_Limit();
        if (!$rate_limit->check($id)) {
            return new WP_Error('rate_limit', __('Too many submissions', 'my-rocket-forms'), ['status' => 429]);
        }
        
        // Process submission
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-actions.php';
        
        $repository = new MRF_Repository();
        $form = $repository->get_form($id);
        
        if (!$form || $form['status'] !== 'published') {
            return new WP_Error('form_not_available', __('Form not available', 'my-rocket-forms'), ['status' => 404]);
        }
        
        // Validate and save entry
        $entry_id = $repository->save_entry($id, $data);
        
        if (!$entry_id) {
            return new WP_Error('save_failed', __('Failed to save submission', 'my-rocket-forms'), ['status' => 500]);
        }
        
        // Run actions
        $actions = new MRF_Actions();
        $actions->run($id, $entry_id, $data);
        
        return rest_ensure_response([
            'success' => true,
            'entry_id' => $entry_id,
            'message' => __('Form submitted successfully', 'my-rocket-forms'),
        ]);
    }
    
    public function get_entries(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $id = (int) $request->get_param('id');
        $page = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 20;
        
        $repository = new MRF_Repository();
        $result = $repository->get_entries($id, $page, $per_page);
        
        return rest_ensure_response($result);
    }
    
    public function get_entry(WP_REST_Request $request) {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        
        $id = (int) $request->get_param('id');
        $repository = new MRF_Repository();
        $entry = $repository->get_entry($id);
        
        if (!$entry) {
            return new WP_Error('not_found', __('Entry not found', 'my-rocket-forms'), ['status' => 404]);
        }
        
        return rest_ensure_response($entry);
    }
    
    public function get_integrations() {
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-integrations.php';
        
        $integrations = MRF_Integrations::get_registered();
        return rest_ensure_response($integrations);
    }
}