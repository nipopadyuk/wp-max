<?php
/**
 * Класс для работы с подписчиками
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Subscriber {
    
    /**
     * Обработка команды /start
     */
    public static function handle_start($user_id, $user_data) {
        // Сохранение пользователя
        WP_MAX_Database::save_user($user_id, array(
            'username' => isset($user_data['username']) ? $user_data['username'] : null,
            'first_name' => isset($user_data['first_name']) ? $user_data['first_name'] : null,
            'last_name' => isset($user_data['last_name']) ? $user_data['last_name'] : null,
            'is_active' => 1
        ));
        
        // Добавление подписки на все посты
        WP_MAX_Database::add_subscription($user_id, 'all');
        
        $message = __("Добро пожаловать! Вы подписаны на все новые посты.", 'wp-max');
        $message .= "\n\n" . __("Используйте команды:", 'wp-max');
        $message .= "\n/subscribe - подписаться";
        $message .= "\n/unsubscribe - отписаться";
        $message .= "\n/status - статус подписки";
        $message .= "\n/help - справка";
        
        return $message;
    }
    
    /**
     * Обработка команды /subscribe
     */
    public static function handle_subscribe($user_id, $args = array()) {
        if (empty($args)) {
            // Подписка на все
            WP_MAX_Database::add_subscription($user_id, 'all');
            return __("Вы подписаны на все новые посты.", 'wp-max');
        }
        
        $type = $args[0] ?? 'all';
        
        switch ($type) {
            case 'category':
                $category_id = $args[1] ?? null;
                if ($category_id) {
                    $category = get_category($category_id);
                    if ($category) {
                        WP_MAX_Database::add_subscription($user_id, 'category', $category_id);
                        return sprintf(__("Вы подписаны на категорию: %s", 'wp-max'), $category->name);
                    }
                }
                break;
                
            case 'tag':
                $tag_id = $args[1] ?? null;
                if ($tag_id) {
                    $tag = get_tag($tag_id);
                    if ($tag) {
                        WP_MAX_Database::add_subscription($user_id, 'tag', $tag_id);
                        return sprintf(__("Вы подписаны на тег: %s", 'wp-max'), $tag->name);
                    }
                }
                break;
        }
        
        return __("Ошибка подписки. Используйте /help для справки.", 'wp-max');
    }
    
    /**
     * Обработка команды /unsubscribe
     */
    public static function handle_unsubscribe($user_id, $args = array()) {
        if (empty($args)) {
            // Отписка от всех
            WP_MAX_Database::remove_subscription($user_id);
            return __("Вы отписаны от всех уведомлений.", 'wp-max');
        }
        
        $type = $args[0] ?? null;
        $value = $args[1] ?? null;
        
        WP_MAX_Database::remove_subscription($user_id, $type, $value);
        
        return __("Подписка отменена.", 'wp-max');
    }
    
    /**
     * Обработка команды /status
     */
    public static function handle_status($user_id) {
        $subscriptions = WP_MAX_Database::get_user_subscriptions($user_id);
        
        if (empty($subscriptions)) {
            return __("У вас нет активных подписок.", 'wp-max');
        }
        
        $message = __("Ваши подписки:", 'wp-max') . "\n\n";
        
        foreach ($subscriptions as $sub) {
            switch ($sub->subscription_type) {
                case 'all':
                    $message .= "• " . __("Все посты", 'wp-max') . "\n";
                    break;
                case 'category':
                    $category = get_category($sub->subscription_value);
                    $message .= "• " . sprintf(__("Категория: %s", 'wp-max'), $category ? $category->name : $sub->subscription_value) . "\n";
                    break;
                case 'tag':
                    $tag = get_tag($sub->subscription_value);
                    $message .= "• " . sprintf(__("Тег: %s", 'wp-max'), $tag ? $tag->name : $sub->subscription_value) . "\n";
                    break;
            }
        }
        
        return $message;
    }
    
    /**
     * Обработка команды /help
     */
    public static function handle_help() {
        $message = __("Доступные команды:", 'wp-max') . "\n\n";
        $message .= "/start - " . __("Регистрация и подписка", 'wp-max') . "\n";
        $message .= "/subscribe - " . __("Подписаться на уведомления", 'wp-max') . "\n";
        $message .= "/unsubscribe - " . __("Отписаться от уведомлений", 'wp-max') . "\n";
        $message .= "/status - " . __("Показать текущие подписки", 'wp-max') . "\n";
        $message .= "/help - " . __("Показать эту справку", 'wp-max') . "\n";
        
        return $message;
    }
    
    /**
     * Отправка уведомлений подписчикам
     */
    public static function notify_subscribers($post_id) {
        $post = get_post($post_id);
        if (!$post || $post->post_status !== 'publish') {
            return;
        }
        
        // Получение категорий и тегов поста
        $categories = wp_get_post_categories($post_id);
        $tags = wp_get_post_tags($post_id, array('fields' => 'ids'));
        
        // Получение подписчиков
        $subscribers = array();
        
        // Подписчики на все посты
        $all_subscribers = WP_MAX_Database::get_all_subscribers('all');
        foreach ($all_subscribers as $sub) {
            $subscribers[$sub->user_id] = $sub;
        }
        
        // Подписчики на категории
        foreach ($categories as $cat_id) {
            $cat_subscribers = WP_MAX_Database::get_all_subscribers('category', $cat_id);
            foreach ($cat_subscribers as $sub) {
                $subscribers[$sub->user_id] = $sub;
            }
        }
        
        // Подписчики на теги
        foreach ($tags as $tag_id) {
            $tag_subscribers = WP_MAX_Database::get_all_subscribers('tag', $tag_id);
            foreach ($tag_subscribers as $sub) {
                $subscribers[$sub->user_id] = $sub;
            }
        }
        
        // Формирование сообщения
        $api = new WP_MAX_API();
        $message_data = self::format_post_message($post);
        
        // Отправка каждому подписчику
        $sent = 0;
        foreach ($subscribers as $subscriber) {
            if ($api->send_to_user($subscriber->user_id, $message_data)) {
                $sent++;
            }
        }
        
        WP_MAX_Logger::info('Notifications Sent', array(
            'post_id' => $post_id,
            'total' => count($subscribers),
            'sent' => $sent
        ));
        
        return $sent;
    }
    
    /**
     * Форматирование сообщения поста
     */
    private static function format_post_message($post) {
        $format = get_option('wp_max_message_format', 'markdown');
        
        $title = $post->post_title;
        $excerpt = get_the_excerpt($post->ID);
        $url = get_permalink($post->ID);
        
        // Получение изображения
        $image_url = get_the_post_thumbnail_url($post->ID, 'large');
        
        if ($format === 'markdown') {
            $message = "*{$title}*\n\n";
            if ($excerpt) {
                $message .= "_{$excerpt}_\n\n";
            }
            $message .= "[Читать далее →]({$url})";
        } else {
            $message = "{$title}\n\n";
            if ($excerpt) {
                $message .= "{$excerpt}\n\n";
            }
            $message .= $url;
        }
        
        return array(
            'text' => $message,
            'format' => $format,
            'image_url' => $image_url,
            'link_preview' => get_option('wp_max_link_preview', '1') === '1'
        );
    }
}

