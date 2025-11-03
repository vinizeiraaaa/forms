<?php
/**
 * Initial Database Schema
 */

defined('ABSPATH') || exit;

class MRF_Migration_001 {
    
    public static function run() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        // Forms table
        $sql = "CREATE TABLE {$wpdb->prefix}mrf_forms (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            created_by BIGINT(20) UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY status (status),
            KEY updated_at (updated_at)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Form schema table (versioned)
        $sql = "CREATE TABLE {$wpdb->prefix}mrf_form_schema (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id BIGINT(20) UNSIGNED NOT NULL,
            version INT UNSIGNED NOT NULL DEFAULT 1,
            schema LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY form_version (form_id, version)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Entries table
        $sql = "CREATE TABLE {$wpdb->prefix}mrf_entries (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id BIGINT(20) UNSIGNED NOT NULL,
            user_id BIGINT(20) UNSIGNED NULL,
            ip VARCHAR(45) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'completed',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY created_at (created_at),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Entry meta table (normalized field data)
        $sql = "CREATE TABLE {$wpdb->prefix}mrf_entry_meta (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            entry_id BIGINT(20) UNSIGNED NOT NULL,
            field_key VARCHAR(255) NOT NULL,
            value LONGTEXT,
            PRIMARY KEY (id),
            KEY entry_id (entry_id),
            KEY field_key (field_key)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Actions table
        $sql = "CREATE TABLE {$wpdb->prefix}mrf_actions (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id BIGINT(20) UNSIGNED NOT NULL,
            type VARCHAR(50) NOT NULL,
            config LONGTEXT NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            priority INT NOT NULL DEFAULT 10,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY form_type (form_id, type)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        update_option('mrf_db_version', '1');
    }
}