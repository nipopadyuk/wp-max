<?php
/**
 * Класс для отложенной отправки постов (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Delayed_Sending {
    
    const META_PREFIX = '_wp_max_delayed_';
    const CRON_HOOK = 'wp_max_send_delayed_post';
    
    /**
     * Инициализация
     */
    public static function init() {
        if (!WP_MAX_Pro_Features::is_feature_available('delayed_sending')) {
            return;
        }
        
        add_action(self::CRON_HOOK, array(__CLASS__, 'send_delayed_post'), 10, 2);
        add_action('wp_max_before_send_post', array(__CLASS__, 'check_delay'), 10, 2);
    }
    
    /**
     * Проверка задержки перед отправкой
     */
    public static function check_delay($post_id, $instance_id = null) {
        if (!WP_MAX_Pro_Features::is_feature_available('delayed_sending')) {
            return;
        }
        
        // Получаем задержку из мета поста или инстанса
        $delay_minutes = self::get_delay($post_id, $instance_id);
        
        if ($delay_minutes > 0) {
            // Планируем отправку через указанное время
            $send_time = time() + ($delay_minutes * MINUTE_IN_SECONDS);
            
            wp_schedule_single_event($send_time, self::CRON_HOOK, array($post_id, $instance_id));
            
            WP_MAX_Logger::info('Delayed Send', "Post {$post_id} scheduled for sending in {$delay_minutes} minutes", array(
                'post_id' => $post_id,
                'instance_id' => $instance_id,
                'delay_minutes' => $delay_minutes,
                'send_time' => date('Y-m-d H:i:s', $send_time)
            ));
            
            // Прерываем текущую отправку
            return false;
        }
        
        return true;
    }
    
    /**
     * Получить задержку отправки
     */
    public static function get_delay($post_id, $instance_id = null) {
        // Сначала проверяем мета поста (override)
        $post_delay = get_post_meta($post_id, self::META_PREFIX . 'delay', true);
        if ($post_delay !== '' && $post_delay !== false) {
            return intval($post_delay);
        }
        
        // Затем проверяем настройки инстанса
        if ($instance_id && class_exists('WP_MAX_Instance')) {
            $settings = WP_MAX_Instance::get_instance_settings($instance_id);
            if (isset($settings['delay']) && $settings['delay'] > 0) {
                return intval($settings['delay']);
            }
        }
        
        // Иначе из общих настроек
        return intval(get_option('wp_max_default_delay', 0));
    }
    
    /**
     * Установить задержку для поста
     */
    public static function set_delay($post_id, $delay_minutes) {
        update_post_meta($post_id, self::META_PREFIX . 'delay', intval($delay_minutes));
    }
    
    /**
     * Отправка отложенного поста
     */
    public static function send_delayed_post($post_id, $instance_id = null) {
        $post = get_post($post_id);
        
        if (!$post || $post->post_status !== 'publish') {
            WP_MAX_Logger::warning('Delayed Send', "Post {$post_id} is not published, skipping delayed send");
            return;
        }
        
        WP_MAX_Logger::info('Delayed Send', "Sending delayed post {$post_id}", array(
            'post_id' => $post_id,
            'instance_id' => $instance_id
        ));
        
        // Отправка через инстанс или стандартным способом
        if ($instance_id && class_exists('WP_MAX_Instance')) {
            WP_MAX_Instance::send_post_via_instance($post_id, $instance_id);
        } else {
            $plugin = WP_MAX::get_instance();
            $plugin->send_post_to_max($post_id);
        }
        
        // Удаляем мета задержки после отправки
        delete_post_meta($post_id, self::META_PREFIX . 'delay');
    }
    
    /**
     * Отменить отложенную отправку
     */
    public static function cancel_delayed_send($post_id) {
        // Находим все запланированные события для этого поста
        $cron = _get_cron_array();
        
        if (empty($cron)) {
            return;
        }
        
        foreach ($cron as $timestamp => $cronhooks) {
            if (isset($cronhooks[self::CRON_HOOK])) {
                foreach ($cronhooks[self::CRON_HOOK] as $key => $event) {
                    if (isset($event['args'][0]) && $event['args'][0] == $post_id) {
                        wp_unschedule_event($timestamp, self::CRON_HOOK, $event['args']);
                    }
                }
            }
        }
        
        delete_post_meta($post_id, self::META_PREFIX . 'delay');
    }
    
    /**
     * Получить время запланированной отправки
     */
    public static function get_scheduled_time($post_id) {
        $cron = _get_cron_array();
        
        if (empty($cron)) {
            return null;
        }
        
        foreach ($cron as $timestamp => $cronhooks) {
            if (isset($cronhooks[self::CRON_HOOK])) {
                foreach ($cronhooks[self::CRON_HOOK] as $key => $event) {
                    if (isset($event['args'][0]) && $event['args'][0] == $post_id) {
                        return $timestamp;
                    }
                }
            }
        }
        
        return null;
    }
}

// Инициализация
WP_MAX_Delayed_Sending::init();

