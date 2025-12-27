<?php
/**
 * Класс для работы с дополнительными медиа файлами (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Additional_Media {
    
    /**
     * Получить дополнительные медиа файлы для поста
     * 
     * @param int $post_id ID поста
     * @param array $media_config Конфигурация медиа из настроек
     * @return array Массив URL медиа файлов
     */
    public static function get_media_files($post_id, $media_config = array()) {
        if (!WP_MAX_Pro_Features::is_feature_available('additional_media')) {
            return array();
        }
        
        $media_files = array();
        
        if (empty($media_config)) {
            return $media_files;
        }
        
        foreach ($media_config as $item) {
            $type = isset($item['type']) ? $item['type'] : 'image';
            $source = isset($item['source']) ? $item['source'] : '';
            
            if (empty($source)) {
                continue;
            }
            
            switch ($type) {
                case 'featured_image':
                    $url = get_the_post_thumbnail_url($post_id, 'large');
                    if ($url) {
                        $media_files[] = array(
                            'type' => 'image',
                            'url' => $url,
                            'caption' => isset($item['caption']) ? self::parse_caption($item['caption'], $post_id) : ''
                        );
                    }
                    break;
                    
                case 'gallery':
                    $gallery_ids = self::get_gallery_ids($post_id);
                    foreach ($gallery_ids as $attachment_id) {
                        $url = wp_get_attachment_image_url($attachment_id, 'large');
                        if ($url) {
                            $media_files[] = array(
                                'type' => 'image',
                                'url' => $url,
                                'caption' => isset($item['caption']) ? self::parse_caption($item['caption'], $post_id, $attachment_id) : ''
                            );
                        }
                    }
                    break;
                    
                case 'attachment':
                    $attachment_id = intval($source);
                    $url = wp_get_attachment_url($attachment_id);
                    if ($url) {
                        $mime_type = get_post_mime_type($attachment_id);
                        $media_type = self::get_media_type_from_mime($mime_type);
                        
                        $media_files[] = array(
                            'type' => $media_type,
                            'url' => $url,
                            'caption' => isset($item['caption']) ? self::parse_caption($item['caption'], $post_id, $attachment_id) : ''
                        );
                    }
                    break;
                    
                case 'custom_field':
                    $meta_value = get_post_meta($post_id, $source, true);
                    if (is_numeric($meta_value)) {
                        // Если это ID вложения
                        $url = wp_get_attachment_url($meta_value);
                        if ($url) {
                            $mime_type = get_post_mime_type($meta_value);
                            $media_type = self::get_media_type_from_mime($mime_type);
                            
                            $media_files[] = array(
                                'type' => $media_type,
                                'url' => $url,
                                'caption' => isset($item['caption']) ? self::parse_caption($item['caption'], $post_id, $meta_value) : ''
                            );
                        }
                    } elseif (filter_var($meta_value, FILTER_VALIDATE_URL)) {
                        // Если это URL
                        $media_files[] = array(
                            'type' => 'image',
                            'url' => esc_url_raw($meta_value),
                            'caption' => isset($item['caption']) ? self::parse_caption($item['caption'], $post_id) : ''
                        );
                    }
                    break;
            }
        }
        
        return $media_files;
    }
    
    /**
     * Получить ID изображений из галереи поста
     */
    private static function get_gallery_ids($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return array();
        }
        
        // Ищем шорткод галереи
        if (has_shortcode($post->post_content, 'gallery')) {
            $pattern = get_shortcode_regex(array('gallery'));
            if (preg_match_all('/' . $pattern . '/s', $post->post_content, $matches)) {
                foreach ($matches[3] as $atts_string) {
                    $atts = shortcode_parse_atts($atts_string);
                    if (isset($atts['ids'])) {
                        return explode(',', $atts['ids']);
                    }
                }
            }
        }
        
        // Ищем через мета поле
        $gallery = get_post_meta($post_id, '_product_image_gallery', true);
        if ($gallery) {
            return explode(',', $gallery);
        }
        
        return array();
    }
    
    /**
     * Определить тип медиа по MIME типу
     */
    private static function get_media_type_from_mime($mime_type) {
        if (strpos($mime_type, 'image/') === 0) {
            return 'image';
        } elseif (strpos($mime_type, 'video/') === 0) {
            return 'video';
        } elseif (strpos($mime_type, 'audio/') === 0) {
            return 'audio';
        } else {
            return 'document';
        }
    }
    
    /**
     * Парсинг подписи с макросами
     */
    private static function parse_caption($caption, $post_id, $attachment_id = null) {
        if (empty($caption)) {
            return '';
        }
        
        if (WP_MAX_Pro_Features::is_feature_available('message_templates') && class_exists('WP_MAX_Template_Parser')) {
            $post = get_post($post_id);
            $parser = new WP_MAX_Template_Parser($post);
            $caption = $parser->parse($caption);
        }
        
        // Замена макросов для вложения
        if ($attachment_id) {
            $attachment = get_post($attachment_id);
            if ($attachment) {
                $caption = str_replace('{attachment_title}', $attachment->post_title, $caption);
                $caption = str_replace('{attachment_caption}', $attachment->post_excerpt, $caption);
                $caption = str_replace('{attachment_alt}', get_post_meta($attachment_id, '_wp_attachment_image_alt', true), $caption);
            }
        }
        
        return $caption;
    }
    
    /**
     * Отправить сообщение с дополнительными медиа
     * 
     * @param WP_MAX_API $api Экземпляр API
     * @param string $chat_id ID чата
     * @param string $channel_id ID канала
     * @param string $text Текст сообщения
     * @param array $media_files Массив медиа файлов
     * @param array $options Дополнительные опции
     * @return bool
     */
    public static function send_with_media($api, $chat_id, $channel_id, $text, $media_files, $options = array()) {
        if (empty($media_files)) {
            // Если нет медиа, отправляем обычное сообщение
            $message_data = array(
                'text' => $text,
                'format' => $options['format'] ?? 'plain',
                'link_preview' => $options['link_preview'] ?? true
            );
            
            if ($channel_id) {
                return $api->send_to_channel($channel_id, $message_data);
            } elseif ($chat_id) {
                return $api->send_to_chat($chat_id, $message_data);
            }
            return false;
        }
        
        // Отправляем первое сообщение с текстом
        $first_media = array_shift($media_files);
        $message_data = array(
            'text' => $text,
            'format' => $options['format'] ?? 'plain',
            'image_url' => $first_media['type'] === 'image' ? $first_media['url'] : null,
            'link_preview' => $options['link_preview'] ?? true
        );
        
        $result = false;
        if ($channel_id) {
            $result = $api->send_to_channel($channel_id, $message_data);
        } elseif ($chat_id) {
            $result = $api->send_to_chat($chat_id, $message_data);
        }
        
        // Отправляем остальные медиа файлы
        foreach ($media_files as $media) {
            $media_message = array(
                'text' => !empty($media['caption']) ? $media['caption'] : '',
                'format' => $options['format'] ?? 'plain'
            );
            
            if ($media['type'] === 'image') {
                $media_message['image_url'] = $media['url'];
            } elseif ($media['type'] === 'video') {
                $media_message['video_url'] = $media['url'];
            } elseif ($media['type'] === 'audio') {
                $media_message['audio_url'] = $media['url'];
            } else {
                $media_message['document_url'] = $media['url'];
            }
            
            if ($channel_id) {
                $api->send_to_channel($channel_id, $media_message);
            } elseif ($chat_id) {
                $api->send_to_chat($chat_id, $media_message);
            }
            
            // Небольшая задержка между отправками
            sleep(1);
        }
        
        return $result;
    }
}

