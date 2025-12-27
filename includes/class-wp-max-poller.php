<?php
/**
 * Класс для обработки обновлений через WordPress cron
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Poller {
    
    /**
     * Инициализация
     */
    public static function init() {
        // Регистрация cron задачи
        add_action('wp_max_process_updates', array(__CLASS__, 'process_updates'));
    }
    
    /**
     * Обработка обновлений через Long Polling
     * 
     * Использует REST API MAX для получения обновлений
     * Согласно документации: GET /updates с параметрами timeout, limit, marker, types
     */
    public static function process_updates() {
        $api = new WP_MAX_API();
        
        // Получаем последний маркер из базы данных
        $last_marker = get_option('wp_max_last_marker', null);
        
        // Получаем обновления через Long Polling
        // timeout: 30 секунд (максимум согласно документации)
        // limit: 100 обновлений (максимум согласно документации)
        $result = $api->get_updates($last_marker, 30, 100);
        
        if (isset($result['updates']) && !empty($result['updates'])) {
            foreach ($result['updates'] as $update) {
                self::handle_update($update);
            }
        }
        
        // Сохраняем новый маркер в базу данных для следующего запроса
        // Это важно для правильной работы Long Polling - не пропускать обновления
        if (isset($result['marker']) && $result['marker'] !== $last_marker) {
            update_option('wp_max_last_marker', $result['marker']);
        }
        
        WP_MAX_Logger::info('Polling', 'Processed updates', array(
            'count' => isset($result['updates']) ? count($result['updates']) : 0,
            'marker' => $result['marker'] ?? null,
            'previous_marker' => $last_marker
        ));
    }
    
    /**
     * Обработка одного обновления
     */
    private static function handle_update($update) {
        $type = $update['type'] ?? '';
        
        switch ($type) {
            case 'message_created':
                if (isset($update['message'])) {
                    self::handle_message($update['message']);
                }
                break;
                
            case 'message_callback':
                if (isset($update['callback'])) {
                    self::handle_callback($update['callback']);
                }
                break;
                
            case 'bot_started':
                if (isset($update['user'])) {
                    self::handle_bot_started($update['user']);
                }
                break;
        }
    }
    
    /**
     * Обработка входящего сообщения
     */
    private static function handle_message($message) {
        if (!isset($message['text']) || empty($message['text'])) {
            return;
        }
        
        $text = trim($message['text']);
        $user_id = $message['user_id'] ?? '';
        $chat_id = $message['chat_id'] ?? null;
        $user_data = $message['user'] ?? array();
        
        // Обработка команд
        if (strpos($text, '/') === 0) {
            $parts = explode(' ', $text);
            $command = strtolower($parts[0]);
            $args = array_slice($parts, 1);
            
            $response_text = '';
            
            switch ($command) {
                case '/start':
                    $response_text = WP_MAX_Subscriber::handle_start($user_id, $user_data);
                    break;
                    
                case '/subscribe':
                    $response_text = WP_MAX_Subscriber::handle_subscribe($user_id, $args);
                    break;
                    
                case '/unsubscribe':
                    $response_text = WP_MAX_Subscriber::handle_unsubscribe($user_id, $args);
                    break;
                    
                case '/status':
                    $response_text = WP_MAX_Subscriber::handle_status($user_id);
                    break;
                    
                case '/help':
                    $response_text = WP_MAX_Subscriber::handle_help();
                    break;
                    
                default:
                    $response_text = __('Неизвестная команда. Используйте /help для справки.', 'wp-max');
            }
            
            if ($response_text) {
                $api = new WP_MAX_API();
                $api->send_to_user($user_id, array(
                    'text' => $response_text,
                    'format' => 'plain'
                ));
            }
        }
    }
    
    /**
     * Обработка callback
     */
    private static function handle_callback($callback) {
        $callback_id = $callback['callback_id'] ?? '';
        $data = $callback['data'] ?? '';
        $user_id = $callback['user_id'] ?? '';
        
        // Здесь можно обработать различные callback
        // Например, кнопки подписки/отписки
        
        $api = new WP_MAX_API();
        $api->send_callback_answer($callback_id, __('Обработано', 'wp-max'));
        
        WP_MAX_Logger::info('Callback', 'Callback processed', array(
            'callback_id' => $callback_id,
            'user_id' => $user_id
        ));
    }
    
    /**
     * Обработка старта бота
     */
    private static function handle_bot_started($user) {
        $user_id = $user['id'] ?? '';
        
        if ($user_id) {
            // Сохраняем пользователя
            WP_MAX_Database::save_user($user_id, array(
                'username' => $user['username'] ?? null,
                'first_name' => $user['first_name'] ?? null,
                'last_name' => $user['last_name'] ?? null,
                'is_active' => 1
            ));
            
            WP_MAX_Logger::info('Bot Started', 'New user started bot', array('user_id' => $user_id));
        }
    }
}

// Инициализация
WP_MAX_Poller::init();

