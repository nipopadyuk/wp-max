<?php
/**
 * Класс для работы с базой данных
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Database {
    
    /**
     * Создание таблиц
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Таблица пользователей MAX
        $table_users = $wpdb->prefix . 'max_users';
        $sql_users = "CREATE TABLE IF NOT EXISTS {$table_users} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id varchar(100) NOT NULL,
            username varchar(255) DEFAULT NULL,
            first_name varchar(255) DEFAULT NULL,
            last_name varchar(255) DEFAULT NULL,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id),
            KEY is_active (is_active)
        ) {$charset_collate};";
        
        // Таблица подписок
        $table_subscriptions = $wpdb->prefix . 'max_subscriptions';
        $sql_subscriptions = "CREATE TABLE IF NOT EXISTS {$table_subscriptions} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id varchar(100) NOT NULL,
            subscription_type varchar(50) NOT NULL DEFAULT 'all',
            subscription_value varchar(255) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY subscription_type (subscription_type)
        ) {$charset_collate};";
        
        // Таблица логов
        $table_logs = $wpdb->prefix . 'max_logs';
        $sql_logs = "CREATE TABLE IF NOT EXISTS {$table_logs} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            log_type varchar(50) NOT NULL,
            log_level varchar(20) NOT NULL DEFAULT 'info',
            message text NOT NULL,
            data longtext DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY log_type (log_type),
            KEY log_level (log_level),
            KEY created_at (created_at)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_users);
        dbDelta($sql_subscriptions);
        dbDelta($sql_logs);
    }
    
    /**
     * Получить пользователя по user_id
     */
    public static function get_user($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_users';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %s",
            $user_id
        ));
    }
    
    /**
     * Добавить или обновить пользователя
     */
    public static function save_user($user_id, $data = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_users';
        
        $defaults = array(
            'username' => null,
            'first_name' => null,
            'last_name' => null,
            'is_active' => 1
        );
        
        $data = wp_parse_args($data, $defaults);
        
        $existing = self::get_user($user_id);
        
        if ($existing) {
            $wpdb->update(
                $table,
                $data,
                array('user_id' => $user_id),
                array('%s', '%s', '%s', '%d'),
                array('%s')
            );
            return $existing->id;
        } else {
            $wpdb->insert(
                $table,
                array_merge(array('user_id' => $user_id), $data),
                array('%s', '%s', '%s', '%s', '%d')
            );
            return $wpdb->insert_id;
        }
    }
    
    /**
     * Получить подписки пользователя
     */
    public static function get_user_subscriptions($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_subscriptions';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %s",
            $user_id
        ));
    }
    
    /**
     * Добавить подписку
     */
    public static function add_subscription($user_id, $type = 'all', $value = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_subscriptions';
        
        // Проверка на дубликат
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %s AND subscription_type = %s AND subscription_value = %s",
            $user_id,
            $type,
            $value
        ));
        
        if ($existing) {
            return $existing;
        }
        
        $wpdb->insert(
            $table,
            array(
                'user_id' => $user_id,
                'subscription_type' => $type,
                'subscription_value' => $value
            ),
            array('%s', '%s', '%s')
        );
        
        return $wpdb->insert_id;
    }
    
    /**
     * Удалить подписку
     */
    public static function remove_subscription($user_id, $type = 'all', $value = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_subscriptions';
        
        $where = array('user_id' => $user_id);
        $where_format = array('%s');
        
        if ($type) {
            $where['subscription_type'] = $type;
            $where_format[] = '%s';
        }
        
        if ($value !== null) {
            $where['subscription_value'] = $value;
            $where_format[] = '%s';
        }
        
        return $wpdb->delete($table, $where, $where_format);
    }
    
    /**
     * Получить всех подписчиков
     */
    public static function get_all_subscribers($type = null, $value = null) {
        global $wpdb;
        $table_subscriptions = $wpdb->prefix . 'max_subscriptions';
        $table_users = $wpdb->prefix . 'max_users';
        
        $sql = "SELECT DISTINCT s.user_id, u.username, u.first_name, u.last_name, u.is_active
                FROM {$table_subscriptions} s
                INNER JOIN {$table_users} u ON s.user_id = u.user_id
                WHERE u.is_active = 1";
        
        if ($type) {
            $sql .= $wpdb->prepare(" AND s.subscription_type = %s", $type);
        }
        
        if ($value !== null) {
            $sql .= $wpdb->prepare(" AND s.subscription_value = %s", $value);
        }
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Добавить лог
     */
    public static function add_log($type, $message, $level = 'info', $data = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_logs';
        
        $wpdb->insert(
            $table,
            array(
                'log_type' => $type,
                'log_level' => $level,
                'message' => $message,
                'data' => $data ? json_encode($data) : null
            ),
            array('%s', '%s', '%s', '%s')
        );
        
        return $wpdb->insert_id;
    }
    
    /**
     * Получить логи
     */
    public static function get_logs($args = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_logs';
        
        $defaults = array(
            'type' => null,
            'level' => null,
            'limit' => 100,
            'offset' => 0,
            'date_from' => null,
            'date_to' => null
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $sql = "SELECT * FROM {$table} WHERE 1=1";
        
        if ($args['type']) {
            $sql .= $wpdb->prepare(" AND log_type = %s", $args['type']);
        }
        
        if ($args['level']) {
            $sql .= $wpdb->prepare(" AND log_level = %s", $args['level']);
        }
        
        if ($args['date_from']) {
            $sql .= $wpdb->prepare(" AND created_at >= %s", $args['date_from']);
        }
        
        if ($args['date_to']) {
            $sql .= $wpdb->prepare(" AND created_at <= %s", $args['date_to']);
        }
        
        $sql .= " ORDER BY created_at DESC";
        $sql .= $wpdb->prepare(" LIMIT %d OFFSET %d", $args['limit'], $args['offset']);
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Очистить старые логи
     */
    public static function clean_old_logs($days = 30) {
        global $wpdb;
        $table = $wpdb->prefix . 'max_logs';
        
        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        return $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table} WHERE created_at < %s",
            $date
        ));
    }
}

