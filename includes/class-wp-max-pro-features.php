<?php
/**
 * Класс для управления функциями
 * Все функции доступны бесплатно
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Pro_Features {
    
    /**
     * Список функций
     */
    private static $pro_features = array(
        'multiple_instances' => 'Множественные инстансы отправки',
        'filter_rules' => 'Правила фильтрации постов',
        'message_templates' => 'Шаблоны сообщений с макросами',
        'inline_keyboards' => 'Inline клавиатуры',
        'override_settings' => 'Override настройки для поста',
        'delayed_sending' => 'Задержка отправки',
        'additional_media' => 'Дополнительные медиа файлы',
        'webhook_support' => 'Webhook поддержка',
        'instant_post' => 'Instant Post',
        'wp_mail_integration' => 'Интеграция wp_mail',
        'multiple_bots' => 'Множественные боты'
    );
    
    /**
     * Проверить доступность функции
     * Все функции доступны бесплатно
     * 
     * @param string $feature_name Имя функции
     * @return bool
     */
    public static function is_feature_available($feature_name) {
        // Все функции доступны бесплатно
        return isset(self::$pro_features[$feature_name]) || true;
    }
    
    /**
     * Получить сообщение о функции (все функции бесплатные)
     * 
     * @param string $feature_name Имя функции
     * @return string
     */
    public static function get_pro_message($feature_name = '') {
        // Все функции бесплатные
        return '';
    }
    
    /**
     * Показать уведомление (не используется, все функции бесплатные)
     * 
     * @param string $feature_name Имя функции
     */
    public static function show_pro_notice($feature_name = '') {
        // Все функции бесплатные, уведомления не нужны
    }
    
    /**
     * Получить список всех функций
     * 
     * @return array
     */
    public static function get_all_pro_features() {
        return self::$pro_features;
    }
    
    /**
     * Проверить и выполнить действие
     * 
     * @param string $feature_name Имя функции
     * @param callable $callback Функция для выполнения
     * @param mixed $default_value Значение по умолчанию если функция недоступна
     * @return mixed
     */
    public static function execute_if_pro($feature_name, $callback, $default_value = false) {
        if (self::is_feature_available($feature_name)) {
            return call_user_func($callback);
        }
        
        return $default_value;
    }
    
    /**
     * Получить HTML для блокировки функции (все функции бесплатные, возвращает контент)
     * 
     * @param string $feature_name Имя функции
     * @param string $content Контент для блокировки
     * @return string
     */
    public static function get_pro_locked_html($feature_name, $content = '') {
        // Все функции бесплатные, возвращаем контент как есть
        return $content;
    }
}
