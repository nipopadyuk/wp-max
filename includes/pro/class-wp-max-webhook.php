<?php
/**
 * Класс для работы с Webhook (PRO)
 * Альтернатива Long Polling для получения обновлений от MAX API
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Webhook {
    
    const WEBHOOK_ACTION = 'wp_max_webhook';
    
    /**
     * Инициализация
     */
    public static function init() {
        if (!WP_MAX_Pro_Features::is_feature_available('webhook_support')) {
            return;
        }
        
        // Обработчик webhook
        add_action('init', array(__CLASS__, 'handle_webhook_request'));
        
        // AJAX для настройки webhook
        add_action('wp_ajax_wp_max_setup_webhook', array(__CLASS__, 'ajax_setup_webhook'));
    }
    
    /**
     * Обработка webhook запроса от MAX API
     */
    public static function handle_webhook_request() {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
        
        if ($action !== self::WEBHOOK_ACTION) {
            return;
        }
        
        // Проверка токена
        $token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
        $bot_token = get_option('wp_max_bot_token', '');
        
        if (empty($token) || $token !== $bot_token) {
            http_response_code(403);
            exit('Invalid token');
        }
        
        // Получение данных
        $json = file_get_contents('php://input');
        $update = json_decode($json, true);
        
        if (empty($update)) {
            http_response_code(400);
            exit('Invalid data');
        }
        
        // Обработка обновления
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-poller.php';
        WP_MAX_Poller::handle_update($update);
        
        // Ответ MAX API
        http_response_code(200);
        echo json_encode(array('ok' => true));
        exit;
    }
    
    /**
     * Получить URL webhook
     */
    public static function get_webhook_url($bot_token = null) {
        if (!$bot_token) {
            $bot_token = get_option('wp_max_bot_token', '');
        }
        
        $url = add_query_arg(array(
            'action' => self::WEBHOOK_ACTION,
            'token' => $bot_token
        ), home_url('/'));
        
        return $url;
    }
    
    /**
     * Настроить webhook в MAX API
     */
    public static function setup_webhook($webhook_url = null) {
        if (!$webhook_url) {
            $webhook_url = self::get_webhook_url();
        }
        
        $api = new WP_MAX_API();
        $api_url = get_option('wp_max_api_url', 'https://api.max.com');
        $bot_token = get_option('wp_max_bot_token', '');
        
        if (empty($bot_token)) {
            return array(
                'success' => false,
                'message' => __('Bot token не настроен', 'wp-max')
            );
        }
        
        // Согласно документации MAX API, настройка webhook через POST /webhook
        $url = rtrim($api_url, '/') . '/webhook';
        
        $response = wp_remote_post($url, array(
            'timeout' => 15,
            'body' => json_encode(array(
                'url' => $webhook_url
            ), JSON_UNESCAPED_UNICODE),
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $bot_token,
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message()
            );
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($code === 200 || $code === 201) {
            update_option('wp_max_webhook_url', $webhook_url);
            update_option('wp_max_update_method', 'webhook');
            
            return array(
                'success' => true,
                'message' => __('Webhook успешно настроен', 'wp-max'),
                'url' => $webhook_url
            );
        } else {
            return array(
                'success' => false,
                'message' => sprintf(__('Ошибка настройки webhook: HTTP %d - %s', 'wp-max'), $code, $body)
            );
        }
    }
    
    /**
     * Удалить webhook
     */
    public static function remove_webhook() {
        $api = new WP_MAX_API();
        $api_url = get_option('wp_max_api_url', 'https://api.max.com');
        $bot_token = get_option('wp_max_bot_token', '');
        
        if (empty($bot_token)) {
            return array(
                'success' => false,
                'message' => __('Bot token не настроен', 'wp-max')
            );
        }
        
        $url = rtrim($api_url, '/') . '/webhook';
        
        $response = wp_remote_request($url, array(
            'method' => 'DELETE',
            'timeout' => 15,
            'headers' => array(
                'Authorization' => 'Bearer ' . $bot_token,
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message()
            );
        }
        
        $code = wp_remote_retrieve_response_code($response);
        
        if ($code === 200 || $code === 204) {
            delete_option('wp_max_webhook_url');
            update_option('wp_max_update_method', 'polling');
            
            return array(
                'success' => true,
                'message' => __('Webhook удален', 'wp-max')
            );
        } else {
            return array(
                'success' => false,
                'message' => sprintf(__('Ошибка удаления webhook: HTTP %d', 'wp-max'), $code)
            );
        }
    }
    
    /**
     * AJAX обработчик для настройки webhook
     */
    public static function ajax_setup_webhook() {
        check_ajax_referer('wp_max_webhook', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Недостаточно прав', 'wp-max')));
        }
        
        $action = isset($_POST['webhook_action']) ? sanitize_text_field($_POST['webhook_action']) : 'setup';
        
        if ($action === 'setup') {
            $result = self::setup_webhook();
        } else {
            $result = self::remove_webhook();
        }
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Проверить статус webhook
     */
    public static function check_webhook_status() {
        $api = new WP_MAX_API();
        $api_url = get_option('wp_max_api_url', 'https://api.max.com');
        $bot_token = get_option('wp_max_bot_token', '');
        
        if (empty($bot_token)) {
            return array(
                'success' => false,
                'message' => __('Bot token не настроен', 'wp-max')
            );
        }
        
        $url = rtrim($api_url, '/') . '/webhook';
        
        $response = wp_remote_get($url, array(
            'timeout' => 15,
            'headers' => array(
                'Authorization' => 'Bearer ' . $bot_token,
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message()
            );
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($code === 200) {
            $data = json_decode($body, true);
            return array(
                'success' => true,
                'data' => $data
            );
        } else {
            return array(
                'success' => false,
                'message' => sprintf(__('Ошибка проверки: HTTP %d', 'wp-max'), $code)
            );
        }
    }
}

// Инициализация
WP_MAX_Webhook::init();

