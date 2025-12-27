<?php
/**
 * Класс для управления лицензией PRO версии
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_License {
    
    /**
     * Префикс для transient кэша
     */
    const CACHE_PREFIX = 'wp_max_license_status_';
    
    /**
     * URL сервера лицензий (замените на свой)
     */
    private static $license_server_url = 'https://your-license-server.com';
    
    /**
     * Item ID на сервере лицензий
     */
    private static $item_id = 1;
    
    /**
     * Получить лицензионный ключ
     */
    public static function get_license_key() {
        return get_option('wp_max_license_key', '');
    }
    
    /**
     * Сохранить лицензионный ключ
     */
    public static function save_license_key($key) {
        update_option('wp_max_license_key', sanitize_text_field($key));
        // Удаляем кэш статуса при изменении ключа
        self::clear_license_cache();
    }
    
    /**
     * Удалить лицензионный ключ
     */
    public static function delete_license_key() {
        delete_option('wp_max_license_key');
        delete_option('wp_max_license_status');
        delete_option('wp_max_license_expires');
        delete_option('wp_max_license_key_hash');
        delete_option('wp_max_license_last_check');
        self::clear_license_cache();
    }
    
    /**
     * Проверить статус лицензии
     * 
     * @param bool $force Принудительная проверка (без кэша)
     * @return string Статус: 'valid', 'invalid', 'expired', 'inactive', 'site_inactive'
     */
    public static function check_license_status($force = false) {
        $license_key = self::get_license_key();
        
        if (empty($license_key)) {
            return 'invalid';
        }
        
        $cache_key = self::CACHE_PREFIX . md5($license_key);
        
        // Проверяем кэш (кэш на 12 часов)
        if (!$force) {
            $cached_status = get_transient($cache_key);
            if ($cached_status !== false) {
                return $cached_status;
            }
        }
        
        // Запрос к серверу лицензий
        $api_params = array(
            'edd_action' => 'check_license',
            'license' => $license_key,
            'item_id' => self::$item_id,
            'url' => home_url()
        );
        
        $response = wp_remote_post(self::$license_server_url, array(
            'timeout' => 15,
            'body' => $api_params,
            'sslverify' => true
        ));
        
        if (is_wp_error($response)) {
            // При ошибке сети возвращаем последний известный статус
            $last_status = get_option('wp_max_license_status', 'invalid');
            return $last_status;
        }
        
        $license_data = json_decode(wp_remote_retrieve_body($response));
        
        if ($license_data && isset($license_data->license)) {
            $status = $license_data->license;
            
            // Сохраняем статус
            update_option('wp_max_license_status', $status);
            
            if (isset($license_data->expires)) {
                update_option('wp_max_license_expires', $license_data->expires);
            }
            
            // Кэшируем на 12 часов
            set_transient($cache_key, $status, 12 * HOUR_IN_SECONDS);
            
            return $status;
        }
        
        return 'invalid';
    }
    
    /**
     * Активировать лицензию
     * 
     * @param string $license_key Лицензионный ключ
     * @return array Результат активации
     */
    public static function activate_license($license_key) {
        $api_params = array(
            'edd_action' => 'activate_license',
            'license' => $license_key,
            'item_id' => self::$item_id,
            'url' => home_url()
        );
        
        $response = wp_remote_post(self::$license_server_url, array(
            'timeout' => 15,
            'body' => $api_params,
            'sslverify' => true
        ));
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => __('Ошибка связи с сервером лицензий', 'wp-max')
            );
        }
        
        $license_data = json_decode(wp_remote_retrieve_body($response));
        
        if ($license_data && isset($license_data->license)) {
            if ($license_data->license === 'valid') {
                // Сохраняем ключ и статус
                self::save_license_key($license_key);
                update_option('wp_max_license_status', 'valid');
                
                if (isset($license_data->expires)) {
                    update_option('wp_max_license_expires', $license_data->expires);
                }
                
                // Очищаем кэш
                self::clear_license_cache();
                
                return array(
                    'success' => true,
                    'message' => __('Лицензия успешно активирована', 'wp-max'),
                    'expires' => isset($license_data->expires) ? $license_data->expires : null
                );
            } else {
                $message = self::get_license_error_message($license_data->error ?? 'invalid');
                
                return array(
                    'success' => false,
                    'message' => $message
                );
            }
        }
        
        return array(
            'success' => false,
            'message' => __('Неверный ответ от сервера лицензий', 'wp-max')
        );
    }
    
    /**
     * Деактивировать лицензию
     */
    public static function deactivate_license() {
        $license_key = self::get_license_key();
        
        if (empty($license_key)) {
            return array(
                'success' => false,
                'message' => __('Лицензионный ключ не найден', 'wp-max')
            );
        }
        
        $api_params = array(
            'edd_action' => 'deactivate_license',
            'license' => $license_key,
            'item_id' => self::$item_id,
            'url' => home_url()
        );
        
        $response = wp_remote_post(self::$license_server_url, array(
            'timeout' => 15,
            'body' => $api_params,
            'sslverify' => true
        ));
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => __('Ошибка связи с сервером лицензий', 'wp-max')
            );
        }
        
        $license_data = json_decode(wp_remote_retrieve_body($response));
        
        // Проверяем ответ сервера
        if ($license_data && isset($license_data->license)) {
            // Удаляем ключ и статус только если сервер подтвердил деактивацию
            if ($license_data->license === 'deactivated' || $license_data->license === 'failed') {
                self::delete_license_key();
                
                return array(
                    'success' => true,
                    'message' => __('Лицензия деактивирована', 'wp-max')
                );
            }
        }
        
        // Если сервер не ответил, все равно удаляем локально
        self::delete_license_key();
        
        return array(
            'success' => true,
            'message' => __('Лицензия деактивирована локально', 'wp-max')
        );
    }
    
    /**
     * Проверить, активирована ли PRO версия
     * 
     * @return bool
     */
    public static function is_pro_active() {
        $status = self::check_license_status();
        return $status === 'valid';
    }
    
    /**
     * Получить сообщение об ошибке лицензии
     */
    private static function get_license_error_message($error) {
        $messages = array(
            'expired' => __('Лицензия истекла', 'wp-max'),
            'revoked' => __('Лицензия отозвана', 'wp-max'),
            'missing' => __('Лицензионный ключ не найден', 'wp-max'),
            'invalid' => __('Неверный лицензионный ключ', 'wp-max'),
            'site_inactive' => __('Лицензия неактивна для этого сайта', 'wp-max'),
            'item_name_mismatch' => __('Лицензия не соответствует этому продукту', 'wp-max'),
            'no_activations_left' => __('Превышен лимит активаций', 'wp-max')
        );
        
        return $messages[$error] ?? __('Ошибка активации лицензии', 'wp-max');
    }
    
    /**
     * Очистить кэш статуса лицензии
     */
    public static function clear_license_cache() {
        $license_key = self::get_license_key();
        if ($license_key) {
            $cache_key = self::CACHE_PREFIX . md5($license_key);
            delete_transient($cache_key);
        }
    }
    
    /**
     * Получить информацию о лицензии
     */
    public static function get_license_info() {
        $key = self::get_license_key();
        $status = self::check_license_status();
        $expires = get_option('wp_max_license_expires', '');
        
        return array(
            'key' => $key ? substr($key, 0, 10) . '...' : '',
            'status' => $status,
            'expires' => $expires,
            'is_pro' => self::is_pro_active()
        );
    }
    
    /**
     * Установить URL сервера лицензий (для разработки/тестирования)
     */
    public static function set_license_server_url($url) {
        self::$license_server_url = $url;
    }
    
    /**
     * Установить Item ID
     */
    public static function set_item_id($id) {
        self::$item_id = $id;
    }
}

