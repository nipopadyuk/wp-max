<?php
/**
 * Класс для работы с инстансами отправки (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Instance {
    
    const CPT_NAME = 'wp_max_instance';
    const META_PREFIX = '_wp_max_instance_';
    
    /**
     * Инициализация
     */
    public static function init() {
        // Регистрация Custom Post Type только для PRO
        if (WP_MAX_Pro_Features::is_feature_available('multiple_instances')) {
            add_action('init', array(__CLASS__, 'register_post_type'));
            add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
            add_action('save_post', array(__CLASS__, 'save_instance'), 10, 2);
        }
    }
    
    /**
     * Регистрация Custom Post Type для инстансов
     */
    public static function register_post_type() {
        $labels = array(
            'name' => __('Инстансы отправки', 'wp-max'),
            'singular_name' => __('Инстанс', 'wp-max'),
            'add_new' => __('Добавить инстанс', 'wp-max'),
            'add_new_item' => __('Новый инстанс', 'wp-max'),
            'edit_item' => __('Редактировать инстанс', 'wp-max'),
            'new_item' => __('Новый инстанс', 'wp-max'),
            'view_item' => __('Просмотр инстанса', 'wp-max'),
            'search_items' => __('Поиск инстансов', 'wp-max'),
            'not_found' => __('Инстансы не найдены', 'wp-max'),
            'not_found_in_trash' => __('В корзине нет инстансов', 'wp-max')
        );
        
        $args = array(
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'wp-max',
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => 'manage_options'
            ),
            'map_meta_cap' => true,
            'supports' => array('title'),
            'has_archive' => false,
            'rewrite' => false
        );
        
        register_post_type(self::CPT_NAME, $args);
    }
    
    /**
     * Добавление метабоксов
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'wp_max_instance_settings',
            __('Настройки инстанса', 'wp-max'),
            array(__CLASS__, 'render_settings_meta_box'),
            self::CPT_NAME,
            'normal',
            'high'
        );
    }
    
    /**
     * Отображение метабокса настроек
     */
    public static function render_settings_meta_box($post) {
        wp_nonce_field('wp_max_instance_save', 'wp_max_instance_nonce');
        
        $settings = self::get_instance_settings($post->ID);
        
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/instance-settings.php';
    }
    
    /**
     * Сохранение инстанса
     */
    public static function save_instance($post_id, $post) {
        if ($post->post_type !== self::CPT_NAME) {
            return;
        }
        
        if (!isset($_POST['wp_max_instance_nonce']) || 
            !wp_verify_nonce($_POST['wp_max_instance_nonce'], 'wp_max_instance_save')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Сохранение настроек
        $settings = array(
            'bot_token' => sanitize_text_field($_POST['instance_bot_token'] ?? ''),
            'api_url' => esc_url_raw($_POST['instance_api_url'] ?? 'https://api.max.com'),
            'chat_id' => sanitize_text_field($_POST['instance_chat_id'] ?? ''),
            'channel_id' => sanitize_text_field($_POST['instance_channel_id'] ?? ''),
            'message_template' => sanitize_textarea_field($_POST['instance_message_template'] ?? ''),
            'message_format' => sanitize_text_field($_POST['instance_message_format'] ?? 'markdown'),
            'send_featured_image' => isset($_POST['instance_send_featured_image']) ? '1' : '0',
            'link_preview' => isset($_POST['instance_link_preview']) ? '1' : '0',
            'rules' => isset($_POST['instance_rules']) ? self::sanitize_rules($_POST['instance_rules']) : array()
        );
        
        // PRO: Задержка отправки
        if (WP_MAX_Pro_Features::is_feature_available('delayed_sending') && isset($_POST['instance_delay'])) {
            $settings['delay'] = intval($_POST['instance_delay']);
        }
        
        // PRO: Inline клавиатура
        if (WP_MAX_Pro_Features::is_feature_available('inline_keyboards') && isset($_POST['instance_keyboard'])) {
            $keyboard_json = sanitize_textarea_field($_POST['instance_keyboard']);
            if (!empty($keyboard_json)) {
                $keyboard = json_decode($keyboard_json, true);
                if (json_last_error() === JSON_ERROR_NONE && class_exists('WP_MAX_Keyboard_Builder') && WP_MAX_Keyboard_Builder::validate($keyboard)) {
                    $settings['keyboard'] = $keyboard;
                }
            }
        }
        
        // PRO: Дополнительные медиа
        if (WP_MAX_Pro_Features::is_feature_available('additional_media') && isset($_POST['instance_additional_media'])) {
            $media_items = array();
            foreach ($_POST['instance_additional_media'] as $item) {
                if (!empty($item['type'])) {
                    $media_items[] = array(
                        'type' => sanitize_text_field($item['type']),
                        'source' => sanitize_text_field($item['source'] ?? ''),
                        'caption' => sanitize_textarea_field($item['caption'] ?? '')
                    );
                }
            }
            $settings['additional_media'] = $media_items;
        }
        
        update_post_meta($post_id, self::META_PREFIX . 'settings', $settings);
    }
    
    /**
     * Получить настройки инстанса
     */
    public static function get_instance_settings($instance_id) {
        $defaults = array(
            'bot_token' => get_option('wp_max_bot_token', ''),
            'api_url' => get_option('wp_max_api_url', 'https://api.max.com'),
            'chat_id' => '',
            'channel_id' => '',
            'message_template' => '{title}' . "\n\n" . '{excerpt}' . "\n\n" . '{url}',
            'message_format' => 'markdown',
            'send_featured_image' => '1',
            'link_preview' => '1',
            'rules' => array(),
            'keyboard' => null,
            'delay' => 0,
            'additional_media' => array()
        );
        
        $settings = get_post_meta($instance_id, self::META_PREFIX . 'settings', true);
        
        return wp_parse_args($settings ?: array(), $defaults);
    }
    
    /**
     * Получить все активные инстансы
     */
    public static function get_active_instances() {
        $instances = get_posts(array(
            'post_type' => self::CPT_NAME,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        return $instances;
    }
    
    /**
     * Проверить, подходит ли пост под правила инстанса
     */
    public static function post_matches_rules($post_id, $rules) {
        if (empty($rules)) {
            return true; // Нет правил = подходит всем
        }
        
        $post = get_post($post_id);
        
        foreach ($rules as $rule) {
            $match = self::check_rule($post, $rule);
            
            // Если правило требует совпадения и не совпало - пост не подходит
            if ($rule['operator'] === 'include' && !$match) {
                return false;
            }
            
            // Если правило требует исключения и совпало - пост не подходит
            if ($rule['operator'] === 'exclude' && $match) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Проверка одного правила
     */
    private static function check_rule($post, $rule) {
        switch ($rule['type']) {
            case 'category':
                $categories = wp_get_post_categories($post->ID);
                return in_array($rule['value'], $categories);
                
            case 'tag':
                $tags = wp_get_post_tags($post->ID, array('fields' => 'ids'));
                return in_array($rule['value'], $tags);
                
            case 'author':
                return $post->post_author == $rule['value'];
                
            case 'post_type':
                return $post->post_type === $rule['value'];
                
            case 'post_format':
                $format = get_post_format($post->ID);
                return $format === $rule['value'];
                
            default:
                return true;
        }
    }
    
    /**
     * Санитизация правил
     */
    private static function sanitize_rules($rules) {
        if (!is_array($rules)) {
            return array();
        }
        
        $sanitized = array();
        
        foreach ($rules as $rule) {
            if (!isset($rule['type']) || !isset($rule['operator'])) {
                continue;
            }
            
            $sanitized[] = array(
                'type' => sanitize_text_field($rule['type']),
                'operator' => sanitize_text_field($rule['operator']),
                'value' => sanitize_text_field($rule['value'] ?? '')
            );
        }
        
        return $sanitized;
    }
    
    /**
     * Отправить пост через инстанс
     */
    public static function send_post_via_instance($post_id, $instance_id) {
        if (!WP_MAX_Pro_Features::is_feature_available('multiple_instances')) {
            return false;
        }
        
        $instance = get_post($instance_id);
        if (!$instance || $instance->post_type !== self::CPT_NAME) {
            return false;
        }
        
        $settings = self::get_instance_settings($instance_id);
        
        // Проверка правил
        if (!self::post_matches_rules($post_id, $settings['rules'])) {
            return false;
        }
        
        $post = get_post($post_id);
        
        // Формирование сообщения
        if (!empty($settings['message_template'])) {
            require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-template-parser.php';
            $parser = new WP_MAX_Template_Parser($post);
            $message_text = $parser->parse($settings['message_template']);
        } else {
            $message_text = get_the_title($post_id) . "\n\n" . get_the_excerpt($post_id) . "\n\n" . get_permalink($post_id);
        }
        
        // Получение изображения
        $image_url = null;
        if ($settings['send_featured_image'] === '1') {
            $image_url = get_the_post_thumbnail_url($post_id, 'large');
        }
        
        // Создание API с настройками инстанса
        $api = new WP_MAX_API();
        
        // Временно переопределяем настройки API для этого инстанса
        $original_token = get_option('wp_max_bot_token');
        $original_url = get_option('wp_max_api_url');
        
        if (!empty($settings['bot_token'])) {
            update_option('wp_max_bot_token', $settings['bot_token']);
        }
        if (!empty($settings['api_url'])) {
            update_option('wp_max_api_url', $settings['api_url']);
        }
        
        // Отправка через API
        $message_data = array(
            'text' => $message_text,
            'format' => $settings['message_format'],
            'image_url' => $image_url,
            'link_preview' => $settings['link_preview'] === '1'
        );
        
        // PRO: Inline клавиатура
        if (WP_MAX_Pro_Features::is_feature_available('inline_keyboards') && 
            class_exists('WP_MAX_Keyboard_Builder') && 
            !empty($settings['keyboard'])) {
            $message_data['keyboard'] = $settings['keyboard'];
        }
        
        $result = false;
        if (!empty($settings['channel_id'])) {
            $result = $api->send_to_channel($settings['channel_id'], $message_data);
        } elseif (!empty($settings['chat_id'])) {
            $result = $api->send_to_chat($settings['chat_id'], $message_data);
        }
        
        // Восстанавливаем оригинальные настройки
        update_option('wp_max_bot_token', $original_token);
        update_option('wp_max_api_url', $original_url);
        
        return $result;
    }
}

// Инициализация
WP_MAX_Instance::init();

