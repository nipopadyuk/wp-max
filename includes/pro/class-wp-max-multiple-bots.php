<?php
/**
 * Класс для работы с множественными ботами (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Multiple_Bots {
    
    const OPTION_PREFIX = 'wp_max_bot_';
    
    /**
     * Инициализация
     */
    public static function init() {
        if (!WP_MAX_Pro_Features::is_feature_available('multiple_bots')) {
            return;
        }
        
        // Добавляем страницу управления ботами
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
        
        // AJAX для управления ботами
        add_action('wp_ajax_wp_max_save_bot', array(__CLASS__, 'ajax_save_bot'));
        add_action('wp_ajax_wp_max_delete_bot', array(__CLASS__, 'ajax_delete_bot'));
        add_action('wp_ajax_wp_max_set_default_bot', array(__CLASS__, 'ajax_set_default_bot'));
    }
    
    /**
     * Добавление пункта меню
     */
    public static function add_admin_menu() {
        add_submenu_page(
            'wp-max',
            __('Боты', 'wp-max'),
            __('Боты (PRO)', 'wp-max'),
            'manage_options',
            'wp-max-bots',
            array(__CLASS__, 'render_bots_page')
        );
    }
    
    /**
     * Получить список всех ботов
     */
    public static function get_all_bots() {
        global $wpdb;
        
        $bots = array();
        $options = $wpdb->get_results(
            "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '" . self::OPTION_PREFIX . "%_token'",
            ARRAY_A
        );
        
        foreach ($options as $option) {
            $bot_id = str_replace(self::OPTION_PREFIX, '', str_replace('_token', '', $option['option_name']));
            
            $bots[$bot_id] = array(
                'id' => $bot_id,
                'token' => $option['option_value'],
                'name' => get_option(self::OPTION_PREFIX . $bot_id . '_name', 'Bot ' . $bot_id),
                'api_url' => get_option(self::OPTION_PREFIX . $bot_id . '_api_url', 'https://api.max.com'),
                'is_default' => get_option('wp_max_default_bot_id', '') === $bot_id
            );
        }
        
        return $bots;
    }
    
    /**
     * Сохранить бота
     */
    public static function save_bot($bot_id, $data) {
        update_option(self::OPTION_PREFIX . $bot_id . '_token', sanitize_text_field($data['token']));
        update_option(self::OPTION_PREFIX . $bot_id . '_name', sanitize_text_field($data['name']));
        update_option(self::OPTION_PREFIX . $bot_id . '_api_url', esc_url_raw($data['api_url']));
        
        return true;
    }
    
    /**
     * Удалить бота
     */
    public static function delete_bot($bot_id) {
        delete_option(self::OPTION_PREFIX . $bot_id . '_token');
        delete_option(self::OPTION_PREFIX . $bot_id . '_name');
        delete_option(self::OPTION_PREFIX . $bot_id . '_api_url');
        
        // Если это был бот по умолчанию, сбрасываем
        if (get_option('wp_max_default_bot_id', '') === $bot_id) {
            delete_option('wp_max_default_bot_id');
        }
        
        return true;
    }
    
    /**
     * Установить бота по умолчанию
     */
    public static function set_default_bot($bot_id) {
        update_option('wp_max_default_bot_id', $bot_id);
        
        // Обновляем основные настройки
        $bot = self::get_bot($bot_id);
        if ($bot) {
            update_option('wp_max_bot_token', $bot['token']);
            update_option('wp_max_api_url', $bot['api_url']);
        }
        
        return true;
    }
    
    /**
     * Получить бота
     */
    public static function get_bot($bot_id) {
        $bots = self::get_all_bots();
        return isset($bots[$bot_id]) ? $bots[$bot_id] : null;
    }
    
    /**
     * Получить API для конкретного бота
     */
    public static function get_bot_api($bot_id) {
        $bot = self::get_bot($bot_id);
        
        if (!$bot) {
            return null;
        }
        
        // Временно переопределяем настройки
        $original_token = get_option('wp_max_bot_token');
        $original_url = get_option('wp_max_api_url');
        
        update_option('wp_max_bot_token', $bot['token']);
        update_option('wp_max_api_url', $bot['api_url']);
        
        $api = new WP_MAX_API();
        
        // Восстанавливаем
        update_option('wp_max_bot_token', $original_token);
        update_option('wp_max_api_url', $original_url);
        
        return $api;
    }
    
    /**
     * AJAX сохранение бота
     */
    public static function ajax_save_bot() {
        check_ajax_referer('wp_max_bots', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Недостаточно прав', 'wp-max')));
        }
        
        $bot_id = isset($_POST['bot_id']) ? sanitize_text_field($_POST['bot_id']) : '';
        $data = array(
            'token' => sanitize_text_field($_POST['token'] ?? ''),
            'name' => sanitize_text_field($_POST['name'] ?? ''),
            'api_url' => esc_url_raw($_POST['api_url'] ?? 'https://api.max.com')
        );
        
        if (empty($bot_id)) {
            $bot_id = 'bot_' . time();
        }
        
        self::save_bot($bot_id, $data);
        
        wp_send_json_success(array('message' => __('Бот сохранен', 'wp-max'), 'bot_id' => $bot_id));
    }
    
    /**
     * AJAX удаление бота
     */
    public static function ajax_delete_bot() {
        check_ajax_referer('wp_max_bots', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Недостаточно прав', 'wp-max')));
        }
        
        $bot_id = sanitize_text_field($_POST['bot_id'] ?? '');
        
        if (empty($bot_id)) {
            wp_send_json_error(array('message' => __('ID бота не указан', 'wp-max')));
        }
        
        self::delete_bot($bot_id);
        
        wp_send_json_success(array('message' => __('Бот удален', 'wp-max')));
    }
    
    /**
     * AJAX установка бота по умолчанию
     */
    public static function ajax_set_default_bot() {
        check_ajax_referer('wp_max_bots', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Недостаточно прав', 'wp-max')));
        }
        
        $bot_id = sanitize_text_field($_POST['bot_id'] ?? '');
        
        if (empty($bot_id)) {
            wp_send_json_error(array('message' => __('ID бота не указан', 'wp-max')));
        }
        
        self::set_default_bot($bot_id);
        
        wp_send_json_success(array('message' => __('Бот установлен по умолчанию', 'wp-max')));
    }
    
    /**
     * Отображение страницы ботов
     */
    public static function render_bots_page() {
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/bots.php';
    }
}

// Инициализация
WP_MAX_Multiple_Bots::init();

