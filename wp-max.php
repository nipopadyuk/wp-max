<?php
/**
 * Plugin Name: WP MAX
 * Plugin URI: https://github.com/yourusername/wp-max
 * Description: Интеграция WordPress с мессенджером MAX для автоматической отправки уведомлений, публикации постов и управления подписками.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://github.com/yourusername
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-max
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

// Если файл вызывается напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

// Константы плагина
define('WP_MAX_VERSION', '1.0.0');
define('WP_MAX_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_MAX_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_MAX_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Основной класс плагина
 */
class WP_MAX {
    
    /**
     * Единственный экземпляр класса
     */
    private static $instance = null;
    
    /**
     * Получить экземпляр класса
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Конструктор
     */
    private function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Инициализация хуков
     */
    private function init_hooks() {
        // Активация и деактивация
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Инициализация плагина
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'init'));
        
        // Админ-панель
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // Хуки для отправки постов
        add_action('publish_post', array($this, 'on_post_published'), 10, 2);
        add_action('transition_post_status', array($this, 'on_post_status_changed'), 10, 3);
        
        // Хуки для уведомлений о комментариях
        add_action('wp_insert_comment', array($this, 'on_comment_inserted'), 10, 2);
        add_action('comment_post', array($this, 'on_comment_posted'), 10, 3);
        
        // AJAX для ручной отправки
        add_action('wp_ajax_wp_max_send_post', array($this, 'ajax_send_post'));
        add_action('wp_ajax_wp_max_check_status', array($this, 'ajax_check_status'));
        
        // Метабокс для ручной отправки
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        
        // Регистрация кастомного интервала для cron
        add_filter('cron_schedules', array($this, 'add_cron_intervals'));
    }
    
    /**
     * Активация плагина
     */
    public function activate() {
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-database.php';
        WP_MAX_Database::create_tables();
        
        // Установка опций по умолчанию
        add_option('wp_max_bot_token', '');
        add_option('wp_max_api_url', 'https://api.max.com');
        add_option('wp_max_admin_user_id', '');
        add_option('wp_max_auto_publish', '1');
        add_option('wp_max_message_format', 'markdown');
        add_option('wp_max_link_preview', '1');
        add_option('wp_max_polling_interval', '1'); // минуты
        
        // Создание cron задачи для обработки обновлений
        // Интервал будет установлен после первой загрузки плагина
        if (!wp_next_scheduled('wp_max_process_updates')) {
            // Используем временный интервал, будет обновлен при сохранении настроек
            wp_schedule_event(time(), 'wp_max_polling', 'wp_max_process_updates');
        }
    }
    
    /**
     * Деактивация плагина
     */
    public function deactivate() {
        wp_clear_scheduled_hook('wp_max_process_updates');
        
        // Удаление webhook при деактивации
        if (class_exists('WP_MAX_Webhook')) {
            WP_MAX_Webhook::remove_webhook();
        }
    }
    
    /**
     * Загрузка текстовых доменов
     */
    public function load_textdomain() {
        load_plugin_textdomain('wp-max', false, dirname(WP_MAX_PLUGIN_BASENAME) . '/languages');
    }
    
    /**
     * Инициализация плагина
     */
    public function init() {
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-api.php';
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-subscriber.php';
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-logger.php';
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-poller.php';
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-rest-api.php';
        require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-pro-features.php';
        
        // PRO функции (загружаются только если доступны)
        if (class_exists('WP_MAX_Pro_Features')) {
            // Шаблоны с макросами
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-template-parser.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-template-parser.php';
            }
            
            // Множественные инстансы
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-instance.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-instance.php';
            }
            
            // Inline клавиатуры
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-keyboard-builder.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-keyboard-builder.php';
            }
            
            // Задержка отправки
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-delayed-sending.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-delayed-sending.php';
            }
            
            // Дополнительные медиа
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-additional-media.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-additional-media.php';
            }
            
            // Webhook поддержка
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-webhook.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-webhook.php';
            }
            
            // Instant Post
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-instant-post.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-instant-post.php';
            }
            
            // Интеграция wp_mail
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-wp-mail-integration.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-wp-mail-integration.php';
            }
            
            // Множественные боты
            if (file_exists(WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-multiple-bots.php')) {
                require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-multiple-bots.php';
            }
        }
        
    }
    
    /**
     * Добавление меню в админ-панель
     */
    public function add_admin_menu() {
        add_menu_page(
            __('WP MAX', 'wp-max'),
            __('MAX', 'wp-max'),
            'manage_options',
            'wp-max',
            array($this, 'render_settings_page'),
            'dashicons-format-chat',
            30
        );
        
        add_submenu_page(
            'wp-max',
            __('Настройки', 'wp-max'),
            __('Настройки', 'wp-max'),
            'manage_options',
            'wp-max',
            array($this, 'render_settings_page')
        );
        
        add_submenu_page(
            'wp-max',
            __('Подписчики', 'wp-max'),
            __('Подписчики', 'wp-max'),
            'manage_options',
            'wp-max-subscribers',
            array($this, 'render_subscribers_page')
        );
        
        add_submenu_page(
            'wp-max',
            __('Журналы', 'wp-max'),
            __('Журналы', 'wp-max'),
            'manage_options',
            'wp-max-logs',
            array($this, 'render_logs_page')
        );
        
        add_submenu_page(
            'wp-max',
            __('Тестирование', 'wp-max'),
            __('Тестирование', 'wp-max'),
            'manage_options',
            'wp-max-test',
            array($this, 'render_test_page')
        );
        
        add_submenu_page(
            'wp-max',
            __('Инструкции', 'wp-max'),
            __('Инструкции', 'wp-max'),
            'manage_options',
            'wp-max-instructions',
            array($this, 'render_instructions_page')
        );
        
    }
    
    /**
     * Регистрация настроек
     */
    public function register_settings() {
        register_setting('wp_max_settings', 'wp_max_bot_token');
        register_setting('wp_max_settings', 'wp_max_api_url');
        register_setting('wp_max_settings', 'wp_max_admin_user_id');
        register_setting('wp_max_settings', 'wp_max_auto_publish');
        register_setting('wp_max_settings', 'wp_max_message_format');
        register_setting('wp_max_settings', 'wp_max_link_preview');
        register_setting('wp_max_settings', 'wp_max_polling_interval');
        register_setting('wp_max_settings', 'wp_max_default_chat_id');
        register_setting('wp_max_settings', 'wp_max_default_channel_id');
    }
    
    /**
     * Отображение страницы настроек
     */
    public function render_settings_page() {
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/settings.php';
    }
    
    /**
     * Отображение страницы подписчиков
     */
    public function render_subscribers_page() {
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/subscribers.php';
    }
    
    /**
     * Отображение страницы логов
     */
    public function render_logs_page() {
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/logs.php';
    }
    
    /**
     * Отображение страницы тестирования
     */
    public function render_test_page() {
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/test.php';
    }
    
    /**
     * Отображение страницы инструкций
     */
    public function render_instructions_page() {
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/instructions.php';
    }
    
    /**
     * Добавление метабокса для ручной отправки
     */
    public function add_meta_box() {
        add_meta_box(
            'wp_max_send_box',
            __('Отправить в MAX', 'wp-max'),
            array($this, 'render_meta_box'),
            'post',
            'side',
            'high'
        );
    }
    
    /**
     * Отображение метабокса
     */
    public function render_meta_box($post) {
        require_once WP_MAX_PLUGIN_DIR . 'admin/views/meta-box.php';
    }
    
    /**
     * Сохранение метабокса
     */
    public function save_meta_box($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // PRO: Сохранение задержки отправки
        if (WP_MAX_Pro_Features::is_feature_available('delayed_sending') && class_exists('WP_MAX_Delayed_Sending')) {
            if (isset($_POST['wp_max_delay'])) {
                $delay = intval($_POST['wp_max_delay']);
                if ($delay > 0) {
                    WP_MAX_Delayed_Sending::set_delay($post_id, $delay);
                } else {
                    delete_post_meta($post_id, '_wp_max_delayed_delay');
                    WP_MAX_Delayed_Sending::cancel_delayed_send($post_id);
                }
            }
        }
    }
    
    /**
     * Обработка публикации поста
     */
    public function on_post_published($post_id, $post) {
        if (get_option('wp_max_auto_publish') !== '1') {
            return;
        }
        
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        
        // Отправка в чат/канал по умолчанию
        $this->send_post_to_max($post_id);
        
        // Отправка уведомлений подписчикам
        WP_MAX_Subscriber::notify_subscribers($post_id);
    }
    
    /**
     * Обработка изменения статуса поста
     */
    public function on_post_status_changed($new_status, $old_status, $post) {
        if ($new_status === 'publish' && $old_status !== 'publish') {
            if (get_option('wp_max_auto_publish') === '1') {
                $this->send_post_to_max($post->ID);
            }
        }
    }
    
    /**
     * Отправка поста в MAX
     */
    public function send_post_to_max($post_id, $chat_id = null, $channel_id = null, $override_template = null, $override_keyboard = null) {
        $post = get_post($post_id);
        if (!$post) {
            return false;
        }
        
        $api = new WP_MAX_API();
        
        // Формирование сообщения
        $message = $this->format_post_message($post, $override_template);
        
        // PRO: Override клавиатуры
        if ($override_keyboard && WP_MAX_Pro_Features::is_feature_available('inline_keyboards') && class_exists('WP_MAX_Keyboard_Builder')) {
            $keyboard = WP_MAX_Keyboard_Builder::build_from_json($override_keyboard);
            if ($keyboard) {
                $message['keyboard'] = $keyboard;
            }
        }
        
        // Определение получателя
        if ($channel_id) {
            return $api->send_to_channel($channel_id, $message);
        } elseif ($chat_id) {
            return $api->send_to_chat($chat_id, $message);
        } else {
            // Использование настроек по умолчанию
            $default_channel = get_option('wp_max_default_channel_id');
            $default_chat = get_option('wp_max_default_chat_id');
            
            if ($default_channel) {
                return $api->send_to_channel($default_channel, $message);
            } elseif ($default_chat) {
                return $api->send_to_chat($default_chat, $message);
            }
        }
        
        return false;
    }
    
    /**
     * Форматирование сообщения поста
     */
    public function format_post_message($post, $override_template = null) {
        $format = get_option('wp_max_message_format', 'markdown');
        
        // PRO: Использование шаблона с макросами (override или из настроек)
        $template = $override_template ?: get_option('wp_max_message_template', '');
        
        if (!empty($template) && WP_MAX_Pro_Features::is_feature_available('message_templates') && class_exists('WP_MAX_Template_Parser')) {
            $parser = new WP_MAX_Template_Parser($post);
            $message_text = $parser->parse($template);
        } else {
            // Стандартное форматирование
            $title = $post->post_title;
            $excerpt = get_the_excerpt($post->ID);
            $url = get_permalink($post->ID);
            
            if ($format === 'markdown') {
                $message_text = "*{$title}*\n\n";
                if ($excerpt) {
                    $message_text .= "_{$excerpt}_\n\n";
                }
                $message_text .= "[Читать далее →]({$url})";
            } else {
                $message_text = "{$title}\n\n";
                if ($excerpt) {
                    $message_text .= "{$excerpt}\n\n";
                }
                $message_text .= $url;
            }
        }
        
        // Получение изображения
        $image_url = get_the_post_thumbnail_url($post->ID, 'large');
        
        return array(
            'text' => $message_text,
            'format' => $format,
            'image_url' => $image_url,
            'link_preview' => get_option('wp_max_link_preview', '1') === '1'
        );
    }
    
    /**
     * Обработка нового комментария
     */
    public function on_comment_inserted($comment_id, $comment) {
        // Здесь можно добавить логику уведомлений о комментариях
        WP_MAX_Logger::info('Comment', 'New comment inserted', array('comment_id' => $comment_id));
    }
    
    /**
     * Обработка опубликованного комментария
     */
    public function on_comment_posted($comment_id, $comment_approved, $commentdata) {
        if ($comment_approved == 1) {
            // Уведомление администратора о новом комментарии
            $admin_user_id = get_option('wp_max_admin_user_id');
            if ($admin_user_id) {
                $post = get_post($commentdata['comment_post_ID']);
                $message = sprintf(
                    __('Новый комментарий к посту "%s" от %s', 'wp-max'),
                    $post->post_title,
                    $commentdata['comment_author']
                );
                
                $api = new WP_MAX_API();
                $api->send_to_user($admin_user_id, array(
                    'text' => $message,
                    'format' => 'plain'
                ));
            }
        }
    }
    
    /**
     * Добавление кастомных интервалов для cron
     */
    public function add_cron_intervals($schedules) {
        $interval = get_option('wp_max_polling_interval', 1);
        $schedules['wp_max_polling'] = array(
            'interval' => $interval * 60,
            'display' => sprintf(__('Каждые %d минут', 'wp-max'), $interval)
        );
        return $schedules;
    }
    
    /**
     * AJAX обработчик для проверки статуса
     */
    public function ajax_check_status() {
        check_ajax_referer('wp_max_check_status', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Недостаточно прав', 'wp-max')));
        }
        
        $api = new WP_MAX_API();
        $status = $api->check_status();
        
        wp_send_json_success($status);
    }
    
    /**
     * AJAX обработчик для отправки поста
     */
    public function ajax_send_post() {
        check_ajax_referer('wp_max_send_post', 'nonce');
        
        if (!current_user_can('publish_posts')) {
            wp_send_json_error(array('message' => __('Недостаточно прав', 'wp-max')));
        }
        
        $post_id = intval($_POST['post_id']);
        $send_type = isset($_POST['send_type']) ? sanitize_text_field($_POST['send_type']) : 'default';
        
        // PRO: Override настройки
        $override_template = isset($_POST['override_template']) && !empty($_POST['override_template']) 
            ? sanitize_textarea_field($_POST['override_template']) : null;
        $override_keyboard = isset($_POST['override_keyboard']) && !empty($_POST['override_keyboard'])
            ? sanitize_text_field($_POST['override_keyboard']) : null;
        
        // PRO: Задержка отправки
        if (WP_MAX_Pro_Features::is_feature_available('delayed_sending') && class_exists('WP_MAX_Delayed_Sending')) {
            if (isset($_POST['delay']) && intval($_POST['delay']) > 0) {
                $delay = intval($_POST['delay']);
                WP_MAX_Delayed_Sending::set_delay($post_id, $delay);
                // Планируем отправку
                $send_time = time() + ($delay * MINUTE_IN_SECONDS);
                wp_schedule_single_event($send_time, 'wp_max_send_delayed_post', array($post_id, null));
                
                wp_send_json_success(array('message' => sprintf(__('Сообщение запланировано на отправку через %d минут', 'wp-max'), $delay)));
                return;
            }
        }
        
        $result = false;
        
        // PRO: Отправка через инстанс
        if ($send_type === 'instance' && WP_MAX_Pro_Features::is_feature_available('multiple_instances') && class_exists('WP_MAX_Instance')) {
            $instance_id = isset($_POST['instance_id']) ? intval($_POST['instance_id']) : 0;
            if ($instance_id) {
                $result = WP_MAX_Instance::send_post_via_instance($post_id, $instance_id);
            }
        } else {
            // Стандартная отправка с возможными override настройками
            $chat_id = isset($_POST['chat_id']) ? sanitize_text_field($_POST['chat_id']) : null;
            $channel_id = isset($_POST['channel_id']) ? sanitize_text_field($_POST['channel_id']) : null;
            $result = $this->send_post_to_max($post_id, $chat_id, $channel_id, $override_template, $override_keyboard);
        }
        
        if ($result) {
            wp_send_json_success(array('message' => __('Сообщение отправлено', 'wp-max')));
        } else {
            wp_send_json_error(array('message' => __('Ошибка отправки', 'wp-max')));
        }
    }
}

// Инициализация плагина
WP_MAX::get_instance();

