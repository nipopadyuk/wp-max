<?php
/**
 * Защита от обхода лицензирования
 * 
 * Множественные проверки и валидация для предотвращения взлома
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_License_Protection {
    
    /**
     * Инициализация защиты
     */
    public static function init() {
        // Проверка при загрузке админки
        add_action('admin_init', array(__CLASS__, 'verify_license_integrity'));
        
        // Проверка перед выполнением PRO функций
        add_action('wp_max_before_pro_feature', array(__CLASS__, 'validate_pro_access'));
        
        // Периодическая проверка (раз в час)
        add_action('wp_max_hourly_license_check', array(__CLASS__, 'hourly_verification'));
        if (!wp_next_scheduled('wp_max_hourly_license_check')) {
            wp_schedule_event(time(), 'hourly', 'wp_max_hourly_license_check');
        }
        
        // Проверка при сохранении настроек
        add_filter('pre_update_option_wp_max_license_key', array(__CLASS__, 'validate_license_key_format'), 10, 2);
    }
    
    /**
     * Проверка целостности лицензии
     */
    public static function verify_license_integrity() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $license_key = WP_MAX_License::get_license_key();
        
        // Если ключ есть, но статус невалидный - проверяем
        if (!empty($license_key)) {
            $status = get_option('wp_max_license_status', 'invalid');
            
            // Если статус валидный, но давно не проверяли - проверяем
            if ($status === 'valid') {
                $last_check = get_option('wp_max_license_last_check', 0);
                // Проверяем раз в 6 часов
                if (time() - $last_check > 6 * HOUR_IN_SECONDS) {
                    $new_status = WP_MAX_License::check_license_status(true);
                    update_option('wp_max_license_last_check', time());
                    
                    // Если статус изменился на невалидный - уведомляем
                    if ($new_status !== 'valid' && $new_status !== 'expired') {
                        self::log_security_event('license_status_changed', array(
                            'old_status' => $status,
                            'new_status' => $new_status
                        ));
                    }
                }
            }
        }
    }
    
    /**
     * Валидация доступа к PRO функциям
     */
    public static function validate_pro_access($feature_name) {
        $license_key = WP_MAX_License::get_license_key();
        
        // Если ключ пустой - точно нет доступа
        if (empty($license_key)) {
            return false;
        }
        
        // Проверяем формат ключа (базовая защита)
        if (!self::is_valid_license_format($license_key)) {
            self::log_security_event('invalid_license_format', array('key_length' => strlen($license_key)));
            return false;
        }
        
        // Проверяем статус
        $status = WP_MAX_License::check_license_status();
        
        // Дополнительная проверка: проверяем хеш ключа
        $stored_hash = get_option('wp_max_license_key_hash', '');
        $current_hash = self::hash_license_key($license_key);
        
        if (!empty($stored_hash) && $stored_hash !== $current_hash) {
            self::log_security_event('license_key_tampered', array());
            // Сбрасываем лицензию при подозрении на взлом
            WP_MAX_License::delete_license_key();
            return false;
        }
        
        // Сохраняем хеш при первом сохранении
        if (empty($stored_hash) && !empty($license_key)) {
            update_option('wp_max_license_key_hash', $current_hash);
        }
        
        return $status === 'valid';
    }
    
    /**
     * Проверка формата лицензионного ключа
     */
    private static function is_valid_license_format($key) {
        // Лицензионный ключ должен быть не менее 20 символов
        // и содержать буквы и цифры
        if (strlen($key) < 20) {
            return false;
        }
        
        // Проверка на наличие только допустимых символов
        if (!preg_match('/^[a-zA-Z0-9\-_]+$/', $key)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Хеширование ключа для проверки целостности
     */
    private static function hash_license_key($key) {
        // Используем соль из wp-config или константу плагина
        $salt = defined('WP_MAX_LICENSE_SALT') ? WP_MAX_LICENSE_SALT : 'wp_max_default_salt_change_me';
        
        return hash('sha256', $key . $salt . home_url());
    }
    
    /**
     * Валидация формата ключа при сохранении
     */
    public static function validate_license_key_format($new_value, $old_value) {
        if (empty($new_value)) {
            return $new_value;
        }
        
        if (!self::is_valid_license_format($new_value)) {
            add_settings_error(
                'wp_max_license_key',
                'invalid_format',
                __('Неверный формат лицензионного ключа', 'wp-max')
            );
            return $old_value;
        }
        
        // Сохраняем хеш нового ключа
        update_option('wp_max_license_key_hash', self::hash_license_key($new_value));
        
        return $new_value;
    }
    
    /**
     * Ежечасная проверка
     */
    public static function hourly_verification() {
        $license_key = WP_MAX_License::get_license_key();
        
        if (!empty($license_key)) {
            // Периодическая проверка статуса
            WP_MAX_License::check_license_status();
            update_option('wp_max_license_last_check', time());
        }
    }
    
    /**
     * Логирование событий безопасности
     */
    private static function log_security_event($event_type, $data = array()) {
        WP_MAX_Logger::warning('Security', "License protection: {$event_type}", array(
            'event' => $event_type,
            'data' => $data,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'timestamp' => current_time('mysql')
        ));
    }
    
    /**
     * Проверка на попытку обхода через изменение опций напрямую
     */
    public static function detect_option_tampering() {
        // Проверяем, что лицензионный ключ не был изменен напрямую в БД
        $license_key = WP_MAX_License::get_license_key();
        $stored_hash = get_option('wp_max_license_key_hash', '');
        
        if (!empty($license_key) && !empty($stored_hash)) {
            $current_hash = self::hash_license_key($license_key);
            
            if ($stored_hash !== $current_hash) {
                // Ключ был изменен - сбрасываем
                self::log_security_event('option_tampering_detected', array());
                WP_MAX_License::delete_license_key();
                return false;
            }
        }
        
        return true;
    }
}

// Инициализация защиты
WP_MAX_License_Protection::init();

