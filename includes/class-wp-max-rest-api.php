<?php
/**
 * REST API для связи с Node.js ботом
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_REST_API {
    
    /**
     * Инициализация REST API
     */
    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }
    
    /**
     * Регистрация маршрутов
     */
    public static function register_routes() {
        register_rest_route('wp-max/v1', '/webhook', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'handle_webhook'),
            'permission_callback' => array(__CLASS__, 'check_permission')
        ));
    }
    
    /**
     * Проверка прав доступа
     */
    public static function check_permission($request) {
        // Проверка токена из заголовка или параметра
        $token = $request->get_header('X-MAX-Token');
        if (!$token) {
            $token = $request->get_param('token');
        }
        
        $bot_token = get_option('wp_max_bot_token', '');
        
        return !empty($bot_token) && $token === $bot_token;
    }
    
    /**
     * Обработка webhook от бота
     */
    public static function handle_webhook($request) {
        $event_type = $request->get_header('X-MAX-Event');
        $data = $request->get_json_params();
        
        if (!$event_type || !$data) {
            return new WP_Error('invalid_request', 'Invalid request', array('status' => 400));
        }
        
        switch ($event_type) {
            case 'command':
                return self::handle_command($data);
                
            case 'message':
                return self::handle_message($data);
                
            default:
                return new WP_Error('unknown_event', 'Unknown event type', array('status' => 400));
        }
    }
    
    /**
     * Обработка команды
     */
    private static function handle_command($data) {
        $command = $data['command'] ?? '';
        $user_id = $data['user_id'] ?? '';
        $args = $data['args'] ?? array();
        $user_data = $data['user_data'] ?? array();
        
        if (empty($user_id)) {
            return new WP_Error('missing_user_id', 'User ID is required', array('status' => 400));
        }
        
        $message = '';
        
        switch ($command) {
            case 'start':
                $message = WP_MAX_Subscriber::handle_start($user_id, $user_data);
                break;
                
            case 'subscribe':
                $message = WP_MAX_Subscriber::handle_subscribe($user_id, $args);
                break;
                
            case 'unsubscribe':
                $message = WP_MAX_Subscriber::handle_unsubscribe($user_id, $args);
                break;
                
            case 'status':
                $message = WP_MAX_Subscriber::handle_status($user_id);
                break;
                
            case 'help':
                $message = WP_MAX_Subscriber::handle_help();
                break;
                
            default:
                return new WP_Error('unknown_command', 'Unknown command', array('status' => 400));
        }
        
        WP_MAX_Logger::info('Command', "Command: {$command}, User: {$user_id}");
        
        return rest_ensure_response(array(
            'success' => true,
            'message' => $message
        ));
    }
    
    /**
     * Обработка сообщения
     */
    private static function handle_message($data) {
        // Здесь можно обработать входящие сообщения от пользователей
        WP_MAX_Logger::info('Message', 'Incoming message', $data);
        
        return rest_ensure_response(array(
            'success' => true
        ));
    }
}

// Инициализация
WP_MAX_REST_API::init();

