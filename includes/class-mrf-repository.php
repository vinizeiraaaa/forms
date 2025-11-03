<?php
/**
 * Database Repository - CRUD operations
 */

defined('ABSPATH') || exit;

class MRF_Repository {
    
    private $wpdb;
    private $forms_table;
    private $schema_table;
    private $entries_table;
    private $entry_meta_table;
    private $actions_table;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->forms_table = $wpdb->prefix . 'mrf_forms';
        $this->schema_table = $wpdb->prefix . 'mrf_form_schema';
        $this->entries_table = $wpdb->prefix . 'mrf_entries';
        $this->entry_meta_table = $wpdb->prefix . 'mrf_entry_meta';
        $this->actions_table = $wpdb->prefix . 'mrf_actions';
    }
    
    // Forms
    public function get_forms($page = 1, $per_page = 20, $search = '') {
        $offset = ($page - 1) * $per_page;
        
        $where = '';
        if ($search) {
            $where = $this->wpdb->prepare(' WHERE title LIKE %s', '%' . $this->wpdb->esc_like($search) . '%');
        }
        
        $total = $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->forms_table}{$where}");
        
        $forms = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->forms_table}{$where} ORDER BY updated_at DESC LIMIT %d OFFSET %d",
                $per_page,
                $offset
            ),
            ARRAY_A
        );
        
        return [
            'items' => $forms,
            'total' => (int) $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => ceil($total / $per_page),
        ];
    }
    
    public function get_form($id) {
        $form = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM {$this->forms_table} WHERE id = %d", $id),
            ARRAY_A
        );
        
        if (!$form) {
            return null;
        }
        
        // Get latest schema
        $schema = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->schema_table} WHERE form_id = %d ORDER BY version DESC LIMIT 1",
                $id
            ),
            ARRAY_A
        );
        
        $form['schema'] = $schema ? json_decode($schema['schema'], true) : [];
        $form['schema_version'] = $schema ? (int) $schema['version'] : 0;
        
        return $form;
    }
    
    public function create_form($title, $status = 'draft') {
        $result = $this->wpdb->insert(
            $this->forms_table,
            [
                'title' => $title,
                'status' => $status,
                'created_by' => get_current_user_id(),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql'),
            ],
            ['%s', '%s', '%d', '%s', '%s']
        );
        
        return $result ? $this->wpdb->insert_id : false;
    }
    
    public function update_form($id, $data) {
        $data['updated_at'] = current_time('mysql');
        
        return $this->wpdb->update(
            $this->forms_table,
            $data,
            ['id' => $id],
            ['%s'],
            ['%d']
        );
    }
    
    public function delete_form($id) {
        // Delete schema
        $this->wpdb->delete($this->schema_table, ['form_id' => $id], ['%d']);
        
        // Delete entries and meta
        $entries = $this->wpdb->get_col(
            $this->wpdb->prepare("SELECT id FROM {$this->entries_table} WHERE form_id = %d", $id)
        );
        
        if ($entries) {
            $placeholders = implode(',', array_fill(0, count($entries), '%d'));
            $this->wpdb->query(
                $this->wpdb->prepare("DELETE FROM {$this->entry_meta_table} WHERE entry_id IN ($placeholders)", ...$entries)
            );
        }
        
        $this->wpdb->delete($this->entries_table, ['form_id' => $id], ['%d']);
        
        // Delete actions
        $this->wpdb->delete($this->actions_table, ['form_id' => $id], ['%d']);
        
        // Delete form
        return $this->wpdb->delete($this->forms_table, ['id' => $id], ['%d']);
    }
    
    // Schema
    public function save_schema($form_id, $schema) {
        // Get current version
        $current_version = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT MAX(version) FROM {$this->schema_table} WHERE form_id = %d",
                $form_id
            )
        );
        
        $new_version = $current_version ? $current_version + 1 : 1;
        
        $result = $this->wpdb->insert(
            $this->schema_table,
            [
                'form_id' => $form_id,
                'version' => $new_version,
                'schema' => wp_json_encode($schema),
                'created_at' => current_time('mysql'),
            ],
            ['%d', '%d', '%s', '%s']
        );
        
        return $result ? $new_version : false;
    }
    
    // Entries
    public function save_entry($form_id, $data) {
        $ip = $this->get_client_ip();
        $user_id = get_current_user_id();
        
        $result = $this->wpdb->insert(
            $this->entries_table,
            [
                'form_id' => $form_id,
                'user_id' => $user_id ?: null,
                'ip' => $ip,
                'status' => 'completed',
                'created_at' => current_time('mysql'),
            ],
            ['%d', '%d', '%s', '%s', '%s']
        );
        
        if (!$result) {
            return false;
        }
        
        $entry_id = $this->wpdb->insert_id;
        
        // Save entry meta
        foreach ($data as $key => $value) {
            $this->wpdb->insert(
                $this->entry_meta_table,
                [
                    'entry_id' => $entry_id,
                    'field_key' => sanitize_key($key),
                    'value' => is_array($value) ? wp_json_encode($value) : sanitize_textarea_field($value),
                ],
                ['%d', '%s', '%s']
            );
        }
        
        return $entry_id;
    }
    
    public function get_entries($form_id, $page = 1, $per_page = 20) {
        $offset = ($page - 1) * $per_page;
        
        $total = $this->wpdb->get_var(
            $this->wpdb->prepare("SELECT COUNT(*) FROM {$this->entries_table} WHERE form_id = %d", $form_id)
        );
        
        $entries = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->entries_table} WHERE form_id = %d ORDER BY created_at DESC LIMIT %d OFFSET %d",
                $form_id,
                $per_page,
                $offset
            ),
            ARRAY_A
        );
        
        // Load meta for each entry
        foreach ($entries as &$entry) {
            $meta = $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "SELECT field_key, value FROM {$this->entry_meta_table} WHERE entry_id = %d",
                    $entry['id']
                ),
                ARRAY_A
            );
            
            $entry['data'] = [];
            foreach ($meta as $m) {
                $entry['data'][$m['field_key']] = $m['value'];
            }
        }
        
        return [
            'items' => $entries,
            'total' => (int) $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => ceil($total / $per_page),
        ];
    }
    
    public function get_entry($id) {
        $entry = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM {$this->entries_table} WHERE id = %d", $id),
            ARRAY_A
        );
        
        if (!$entry) {
            return null;
        }
        
        $meta = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT field_key, value FROM {$this->entry_meta_table} WHERE entry_id = %d",
                $id
            ),
            ARRAY_A
        );
        
        $entry['data'] = [];
        foreach ($meta as $m) {
            $entry['data'][$m['field_key']] = $m['value'];
        }
        
        return $entry;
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