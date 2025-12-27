<?php
/**
 * Интеграция с wp_mail для отправки уведомлений в MAX (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_WP_Mail_Integration {
    
    /**
     * Инициализация
     */
    public static function init() {
        if (!WP_MAX_Pro_Features::is_feature_available('wp_mail_integration')) {
            return;
        }
        
        // Перехват wp_mail
        add_filter('wp_mail', array(__CLASS__, 'intercept_wp_mail'), 10, 1);
    }
    
    /**
     * Перехват wp_mail
     */
    public static function intercept_wp_mail($args) {
        $enabled = get_option('wp_max_wp_mail_enabled', '0');
        
        if ($enabled !== '1') {
            return $args;
        }
        
        $to = isset($args['to']) ? $args['to'] : '';
        $subject = isset($args['subject']) ? $args['subject'] : '';
        $message = isset($args['message']) ? $args['message'] : '';
        $headers = isset($args['headers']) ? $args['headers'] : '';
        
        // Получаем настройки
        $target_type = get_option('wp_max_wp_mail_target', 'admin');
        $target_id = '';
        
        switch ($target_type) {
            case 'admin':
                $target_id = get_option('wp_max_admin_user_id', '');
                break;
            case 'chat':
                $target_id = get_option('wp_max_default_chat_id', '');
                break;
            case 'channel':
                $target_id = get_option('wp_max_default_channel_id', '');
                break;
        }
        
        if (empty($target_id)) {
            return $args; // Если не настроен получатель, отправляем обычным способом
        }
        
        // Формируем сообщение для MAX
        $max_message = "*{$subject}*\n\n";
        
        // Конвертируем HTML в текст, если нужно
        if (strpos($message, '<') !== false) {
            $message = wp_strip_all_tags($message);
        }
        
        $max_message .= $message;
        
        // Добавляем информацию о получателе email
        if (!empty($to)) {
            $max_message .= "\n\n" . __('Получатель email:', 'wp-max') . ' ' . (is_array($to) ? implode(', ', $to) : $to);
        }
        
        // Отправка в MAX
        $api = new WP_MAX_API();
        $message_data = array(
            'text' => $max_message,
            'format' => 'markdown'
        );
        
        if ($target_type === 'channel') {
            $api->send_to_channel($target_id, $message_data);
        } elseif ($target_type === 'chat') {
            $api->send_to_chat($target_id, $message_data);
        } else {
            $api->send_to_user($target_id, $message_data);
        }
        
        // Логирование
        WP_MAX_Logger::info('WP Mail Integration', 'Email intercepted and sent to MAX', array(
            'to' => $to,
            'subject' => $subject,
            'target' => $target_type . ':' . $target_id
        ));
        
        // Возвращаем оригинальные аргументы (email все равно отправится)
        return $args;
    }
}

// Инициализация
WP_MAX_WP_Mail_Integration::init();

