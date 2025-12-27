<?php
/**
 * Класс для работы с MAX API напрямую
 * 
 * Использует REST API MAX для:
 * - Long Polling (GET /updates) - получение обновлений
 * - Отправка сообщений (POST /messages)
 * - Отправка callback ответов (POST /answers)
 * 
 * Токены хранятся в базе данных WordPress через get_option()
 * 
 * @see https://dev.max.ru/docs/chatbots/bots-coding/prepare
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_API {
    
    private $api_url;
    private $bot_token;
    
    /**
     * Конструктор
     * 
     * @param string|null $bot_token Токен бота (если null - используется из настроек)
     * @param string|null $api_url URL API (если null - используется из настроек)
     */
    public function __construct($bot_token = null, $api_url = null) {
        $this->api_url = $api_url ?: get_option('wp_max_api_url', 'https://api.max.com');
        
        // PRO: Поддержка множественных ботов
        if ($bot_token === null && WP_MAX_Pro_Features::is_feature_available('multiple_bots') && class_exists('WP_MAX_Multiple_Bots')) {
            $default_bot_id = get_option('wp_max_default_bot_id', '');
            if (!empty($default_bot_id)) {
                $bot = WP_MAX_Multiple_Bots::get_bot($default_bot_id);
                if ($bot) {
                    $this->bot_token = $bot['token'];
                    $this->api_url = $bot['api_url'];
                    return;
                }
            }
        }
        
        $this->bot_token = $bot_token ?: get_option('wp_max_bot_token', '');
    }
    
    /**
     * Отправка сообщения в чат
     */
    public function send_to_chat($chat_id, $message_data) {
        $payload = array(
            'chat_id' => $chat_id,
            'text' => $message_data['text'],
            'format' => isset($message_data['format']) ? $message_data['format'] : 'plain',
            'image_url' => isset($message_data['image_url']) ? $message_data['image_url'] : null,
            'link_preview' => isset($message_data['link_preview']) ? $message_data['link_preview'] : true
        );
        
        // PRO: Inline клавиатура
        if (isset($message_data['keyboard']) && WP_MAX_Pro_Features::is_feature_available('inline_keyboards')) {
            if (class_exists('WP_MAX_Keyboard_Builder')) {
                // Если передан массив - строим клавиатуру
                if (is_array($message_data['keyboard'])) {
                    $payload['keyboard'] = WP_MAX_Keyboard_Builder::build($message_data['keyboard']);
                } elseif (is_string($message_data['keyboard'])) {
                    // Если строка - пытаемся распарсить JSON
                    $payload['keyboard'] = WP_MAX_Keyboard_Builder::build_from_json($message_data['keyboard']);
                } else {
                    $payload['keyboard'] = $message_data['keyboard'];
                }
            }
        }
        
        return $this->send_message($payload);
    }
    
    /**
     * Отправка сообщения в канал
     */
    public function send_to_channel($channel_id, $message_data) {
        return $this->send_message(array(
            'channel_id' => $channel_id,
            'text' => $message_data['text'],
            'format' => isset($message_data['format']) ? $message_data['format'] : 'plain',
            'image_url' => isset($message_data['image_url']) ? $message_data['image_url'] : null,
            'link_preview' => isset($message_data['link_preview']) ? $message_data['link_preview'] : true
        ));
    }
    
    /**
     * Отправка сообщения пользователю
     */
    public function send_to_user($user_id, $message_data) {
        return $this->send_message(array(
            'user_id' => $user_id,
            'text' => $message_data['text'],
            'format' => isset($message_data['format']) ? $message_data['format'] : 'plain',
            'image_url' => isset($message_data['image_url']) ? $message_data['image_url'] : null,
            'link_preview' => isset($message_data['link_preview']) ? $message_data['link_preview'] : true,
            'keyboard' => isset($message_data['keyboard']) ? $message_data['keyboard'] : null
        ));
    }
    
    /**
     * Отправка сообщения через MAX API
     * 
     * Согласно документации MAX API:
     * POST /messages
     * Body: { text, user_id|chat_id|channel_id, format?, image_url?, link_preview?, keyboard? }
     * 
     * @param array $data Данные сообщения
     * @return bool Успешность отправки
     */
    private function send_message($data) {
        $url = rtrim($this->api_url, '/') . '/messages';
        
        // Обработка клавиатуры (если есть)
        if (isset($data['keyboard']) && is_array($data['keyboard'])) {
            // Преобразуем в JSON для отправки
            $data['keyboard'] = json_encode($data['keyboard'], JSON_UNESCAPED_UNICODE);
        }
        
        // Удаляем null значения перед отправкой
        $payload = array_filter($data, function($value) {
            return $value !== null;
        });
        
        // Проверка обязательных полей
        if (empty($payload['text'])) {
            WP_MAX_Logger::error('API Error', 'Message text is required');
            return false;
        }
        
        // Должен быть указан хотя бы один получатель
        if (empty($payload['user_id']) && empty($payload['chat_id']) && empty($payload['channel_id'])) {
            WP_MAX_Logger::error('API Error', 'Recipient (user_id, chat_id or channel_id) is required');
            return false;
        }
        
        $response = wp_remote_post($url, array(
            'timeout' => 30,
            'body' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->bot_token,
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            WP_MAX_Logger::error('API Error', $response->get_error_message());
            return false;
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($code === 200 || $code === 201) {
            WP_MAX_Logger::info('Message Sent', array(
                'recipient' => $payload['user_id'] ?? $payload['chat_id'] ?? $payload['channel_id'] ?? 'unknown',
                'text_length' => strlen($payload['text'])
            ));
            return true;
        } else {
            WP_MAX_Logger::error('API Error', "HTTP {$code}: {$body}");
            return false;
        }
    }
    
    /**
     * Отправка callback ответа
     * 
     * Согласно документации MAX API:
     * POST /answers
     * Body: { callback_id, text? }
     * 
     * @param string $callback_id ID callback для ответа
     * @param string|null $text Текст ответа (опционально)
     * @return bool Успешность отправки
     */
    public function send_callback_answer($callback_id, $text = null) {
        $url = rtrim($this->api_url, '/') . '/answers';
        
        $payload = array(
            'callback_id' => $callback_id
        );
        
        if ($text !== null) {
            $payload['text'] = $text;
        }
        
        $response = wp_remote_post($url, array(
            'timeout' => 10,
            'body' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->bot_token,
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            WP_MAX_Logger::error('Callback Error', $response->get_error_message());
            return false;
        }
        
        $code = wp_remote_retrieve_response_code($response);
        
        if ($code === 200 || $code === 201) {
            return true;
        } else {
            $body = wp_remote_retrieve_body($response);
            WP_MAX_Logger::error('Callback Error', "HTTP {$code}: {$body}");
            return false;
        }
    }
    
    /**
     * Получение обновлений через Long Polling (REST API MAX)
     * 
     * Согласно документации MAX API:
     * GET /updates?timeout={timeout}&limit={limit}&marker={marker}&types={types}
     * 
     * @param string|null $marker Маркер для получения обновлений с определенной позиции
     * @param int $timeout Таймаут в секундах (максимум 30)
     * @param int $limit Максимальное количество обновлений (максимум 100)
     * @return array Массив с обновлениями и новым маркером
     */
    public function get_updates($marker = null, $timeout = 30, $limit = 100) {
        // Ограничения согласно документации MAX API
        $timeout = min(max($timeout, 1), 30); // От 1 до 30 секунд
        $limit = min(max($limit, 1), 100); // От 1 до 100
        
        $url = rtrim($this->api_url, '/') . '/updates';
        
        // Параметры запроса согласно документации MAX API
        $query_params = array(
            'timeout' => $timeout,
            'limit' => $limit
        );
        
        // Типы событий для получения
        $query_params['types'] = 'message_created,message_callback,bot_started';
        
        // Маркер для продолжения с последней позиции
        if ($marker) {
            $query_params['marker'] = $marker;
        }
        
        $url = add_query_arg($query_params, $url);
        
        // Запрос с увеличенным timeout для WordPress (timeout API + запас)
        $response = wp_remote_get($url, array(
            'timeout' => $timeout + 10, // Запас для обработки
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->bot_token,
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            WP_MAX_Logger::error('Polling Error', $response->get_error_message());
            return array('updates' => array(), 'marker' => $marker);
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($code === 200) {
            $data = json_decode($body, true);
            
            // Проверка структуры ответа согласно документации MAX API
            if (is_array($data)) {
                // Сохраняем маркер из ответа для следующего запроса
                $new_marker = isset($data['marker']) ? $data['marker'] : $marker;
                
                return array(
                    'updates' => isset($data['updates']) ? $data['updates'] : array(),
                    'marker' => $new_marker
                );
            }
            
            return array('updates' => array(), 'marker' => $marker);
        } else {
            WP_MAX_Logger::error('Polling Error', "HTTP {$code}: {$body}");
            return array('updates' => array(), 'marker' => $marker);
        }
    }
    
    /**
     * Проверка статуса бота (проверка токена)
     */
    public function check_status() {
        // Пробуем получить обновления с минимальным timeout для проверки
        $result = $this->get_updates(null, 1, 1);
        
        if (isset($result['updates']) || isset($result['error'])) {
            // Если получили ответ (даже пустой), значит токен валидный
            return array(
                'status' => 'running',
                'message' => __('Бот работает. Токен валиден.', 'wp-max'),
                'info' => array(
                    'api_url' => $this->api_url,
                    'last_check' => current_time('mysql')
                )
            );
        }
        
        return array(
            'status' => 'error',
            'message' => __('Не удалось проверить статус. Проверьте токен и URL API.', 'wp-max')
        );
    }
}
