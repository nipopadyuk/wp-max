<?php
/**
 * Класс для логирования
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Logger {
    
    /**
     * Логирование информации
     */
    public static function info($type, $message, $data = null) {
        self::log('info', $type, $message, $data);
    }
    
    /**
     * Логирование предупреждения
     */
    public static function warning($type, $message, $data = null) {
        self::log('warning', $type, $message, $data);
    }
    
    /**
     * Логирование ошибки
     */
    public static function error($type, $message, $data = null) {
        self::log('error', $type, $message, $data);
    }
    
    /**
     * Логирование
     */
    private static function log($level, $type, $message, $data = null) {
        if (is_array($message) || is_object($message)) {
            $data = $message;
            $message = 'Data logged';
        }
        
        WP_MAX_Database::add_log($type, $message, $level, $data);
        
        // Также пишем в WordPress debug log, если включен
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf('[WP MAX] [%s] [%s] %s', strtoupper($level), $type, $message));
        }
    }
}

