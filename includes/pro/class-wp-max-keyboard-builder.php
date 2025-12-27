<?php
/**
 * Построитель inline клавиатур для MAX (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Keyboard_Builder {
    
    /**
     * Построить inline клавиатуру из массива
     * 
     * @param array $buttons Массив кнопок
     * @return array Структура клавиатуры для MAX API
     */
    public static function build($buttons) {
        if (empty($buttons) || !is_array($buttons)) {
            return null;
        }
        
        $keyboard = array();
        
        foreach ($buttons as $row) {
            if (!is_array($row)) {
                continue;
            }
            
            $keyboard_row = array();
            
            foreach ($row as $button) {
                if (is_string($button)) {
                    // Простая кнопка с текстом
                    $keyboard_row[] = array(
                        'text' => $button,
                        'callback_data' => self::generate_callback_data($button)
                    );
                } elseif (is_array($button)) {
                    // Кнопка с настройками
                    $keyboard_row[] = self::build_button($button);
                }
            }
            
            if (!empty($keyboard_row)) {
                $keyboard[] = $keyboard_row;
            }
        }
        
        return !empty($keyboard) ? $keyboard : null;
    }
    
    /**
     * Построить одну кнопку
     */
    private static function build_button($button) {
        $btn = array(
            'text' => isset($button['text']) ? $button['text'] : ''
        );
        
        // URL кнопка
        if (isset($button['url'])) {
            $btn['url'] = esc_url_raw($button['url']);
        }
        
        // Callback кнопка
        if (isset($button['callback_data'])) {
            $btn['callback_data'] = sanitize_text_field($button['callback_data']);
        } elseif (isset($button['callback'])) {
            // Генерируем callback_data из callback
            $btn['callback_data'] = self::generate_callback_data($button['callback']);
        }
        
        // Если нет ни url, ни callback_data - генерируем из текста
        if (!isset($btn['url']) && !isset($btn['callback_data'])) {
            $btn['callback_data'] = self::generate_callback_data($btn['text']);
        }
        
        return $btn;
    }
    
    /**
     * Генерация callback_data из текста
     */
    private static function generate_callback_data($text) {
        // Максимальная длина callback_data в MAX API обычно 64 байта
        $data = sanitize_text_field($text);
        $data = substr($data, 0, 60); // Оставляем запас
        
        // Если пусто, используем хеш
        if (empty($data)) {
            $data = 'btn_' . substr(md5($text), 0, 10);
        }
        
        return $data;
    }
    
    /**
     * Построить клавиатуру для поста (стандартные кнопки)
     * 
     * @param int $post_id ID поста
     * @param array $custom_buttons Дополнительные кнопки
     * @return array
     */
    public static function build_for_post($post_id, $custom_buttons = array()) {
        $buttons = array();
        
        $post = get_post($post_id);
        if (!$post) {
            return null;
        }
        
        // Стандартные кнопки
        $standard_buttons = array(
            array(
                array(
                    'text' => __('Читать далее', 'wp-max'),
                    'url' => get_permalink($post_id)
                )
            )
        );
        
        // Добавляем кастомные кнопки
        if (!empty($custom_buttons)) {
            $standard_buttons = array_merge($standard_buttons, $custom_buttons);
        }
        
        return self::build($standard_buttons);
    }
    
    /**
     * Построить клавиатуру из JSON строки
     * 
     * @param string $json JSON строка с кнопками
     * @return array|null
     */
    public static function build_from_json($json) {
        if (empty($json)) {
            return null;
        }
        
        $buttons = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }
        
        return self::build($buttons);
    }
    
    /**
     * Валидация структуры кнопок
     */
    public static function validate($buttons) {
        if (empty($buttons) || !is_array($buttons)) {
            return false;
        }
        
        foreach ($buttons as $row) {
            if (!is_array($row)) {
                return false;
            }
            
            foreach ($row as $button) {
                if (is_string($button)) {
                    continue; // Простая кнопка
                }
                
                if (!is_array($button)) {
                    return false;
                }
                
                // Должен быть текст
                if (empty($button['text'])) {
                    return false;
                }
                
                // Должен быть либо url, либо callback_data
                if (empty($button['url']) && empty($button['callback_data'])) {
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * Получить пример структуры для документации
     */
    public static function get_example() {
        return array(
            array(
                array(
                    'text' => 'Кнопка 1',
                    'callback_data' => 'action_1'
                ),
                array(
                    'text' => 'Кнопка 2',
                    'url' => 'https://example.com'
                )
            ),
            array(
                array(
                    'text' => 'Кнопка 3',
                    'callback_data' => 'action_3'
                )
            )
        );
    }
}

