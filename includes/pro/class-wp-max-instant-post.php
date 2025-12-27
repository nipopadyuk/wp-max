<?php
/**
 * Класс для быстрой отправки постов (Instant Post) (PRO)
 * Отправка прямо со страницы списка постов
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Instant_Post {
    
    /**
     * Инициализация
     */
    public static function init() {
        if (!WP_MAX_Pro_Features::is_feature_available('instant_post')) {
            return;
        }
        
        // Добавляем колонку в список постов
        add_filter('manage_post_posts_columns', array(__CLASS__, 'add_instant_post_column'));
        add_action('manage_post_posts_custom_column', array(__CLASS__, 'render_instant_post_column'), 10, 2);
        
        // AJAX для быстрой отправки
        add_action('wp_ajax_wp_max_instant_send', array(__CLASS__, 'ajax_instant_send'));
        
        // Подключение скриптов и стилей
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
    }
    
    /**
     * Добавление колонки в список постов
     */
    public static function add_instant_post_column($columns) {
        $columns['wp_max_instant'] = __('MAX', 'wp-max');
        return $columns;
    }
    
    /**
     * Отображение колонки
     */
    public static function render_instant_post_column($column, $post_id) {
        if ($column !== 'wp_max_instant') {
            return;
        }
        
        $post = get_post($post_id);
        if (!$post || $post->post_status !== 'publish') {
            echo '<span class="wp-max-instant-disabled">—</span>';
            return;
        }
        
        // Проверяем, был ли уже отправлен
        $sent = get_post_meta($post_id, '_wp_max_instant_sent', true);
        
        if ($sent) {
            echo '<span class="wp-max-instant-sent" title="' . esc_attr__('Уже отправлен', 'wp-max') . '">✓</span>';
        } else {
            echo '<button type="button" ';
            echo 'class="button button-small wp-max-instant-send" ';
            echo 'data-post-id="' . esc_attr($post_id) . '" ';
            echo 'title="' . esc_attr__('Отправить в MAX', 'wp-max') . '">';
            echo __('Отправить', 'wp-max');
            echo '</button>';
        }
    }
    
    /**
     * Подключение скриптов и стилей
     */
    public static function enqueue_assets($hook) {
        if ($hook !== 'edit.php') {
            return;
        }
        
        $screen = get_current_screen();
        if ($screen && $screen->post_type === 'post') {
            wp_enqueue_script(
                'wp-max-instant-post',
                WP_MAX_PLUGIN_URL . 'assets/js/instant-post.js',
                array('jquery'),
                WP_MAX_VERSION,
                true
            );
            
            wp_localize_script('wp-max-instant-post', 'wpMaxInstant', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wp_max_instant_send'),
                'strings' => array(
                    'sending' => __('Отправка...', 'wp-max'),
                    'success' => __('Отправлено', 'wp-max'),
                    'error' => __('Ошибка', 'wp-max')
                )
            ));
            
            wp_enqueue_style(
                'wp-max-instant-post',
                WP_MAX_PLUGIN_URL . 'assets/css/instant-post.css',
                array(),
                WP_MAX_VERSION
            );
        }
    }
    
    /**
     * AJAX обработчик для быстрой отправки
     */
    public static function ajax_instant_send() {
        check_ajax_referer('wp_max_instant_send', 'nonce');
        
        if (!current_user_can('publish_posts')) {
            wp_send_json_error(array('message' => __('Недостаточно прав', 'wp-max')));
        }
        
        $post_id = intval($_POST['post_id']);
        $post = get_post($post_id);
        
        if (!$post || $post->post_status !== 'publish') {
            wp_send_json_error(array('message' => __('Пост не опубликован', 'wp-max')));
        }
        
        // PRO: Отправка через инстансы или стандартным способом
        $result = false;
        
        if (WP_MAX_Pro_Features::is_feature_available('multiple_instances') && class_exists('WP_MAX_Instance')) {
            $instances = WP_MAX_Instance::get_active_instances();
            
            if (!empty($instances)) {
                foreach ($instances as $instance) {
                    if (WP_MAX_Instance::post_matches_rules($post_id, WP_MAX_Instance::get_instance_settings($instance->ID)['rules'])) {
                        $result = WP_MAX_Instance::send_post_via_instance($post_id, $instance->ID);
                        break; // Отправляем через первый подходящий инстанс
                    }
                }
            }
        }
        
        // Если не отправили через инстанс, используем стандартный способ
        if (!$result) {
            $plugin = WP_MAX::get_instance();
            $result = $plugin->send_post_to_max($post_id);
        }
        
        if ($result) {
            // Помечаем как отправленный
            update_post_meta($post_id, '_wp_max_instant_sent', current_time('mysql'));
            
            wp_send_json_success(array('message' => __('Сообщение отправлено', 'wp-max')));
        } else {
            wp_send_json_error(array('message' => __('Ошибка отправки', 'wp-max')));
        }
    }
}

// Инициализация
WP_MAX_Instant_Post::init();

