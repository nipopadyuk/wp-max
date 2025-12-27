<?php
/**
 * Парсер шаблонов сообщений с макросами (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_MAX_Template_Parser {
    
    /**
     * Пост для парсинга
     */
    private $post;
    
    /**
     * Конструктор
     */
    public function __construct($post) {
        $this->post = get_post($post);
    }
    
    /**
     * Парсинг шаблона
     * 
     * @param string $template Шаблон с макросами
     * @return string Обработанный текст
     */
    public function parse($template) {
        if (empty($template)) {
            return '';
        }
        
        // Получаем все доступные переменные
        $variables = $this->get_variables();
        
        // Заменяем макросы
        $text = $template;
        foreach ($variables as $macro => $value) {
            $text = str_replace('{' . $macro . '}', $value, $text);
        }
        
        // Обработка условных блоков {if_has_category}...{/if_has_category}
        $text = $this->parse_conditionals($text);
        
        return $text;
    }
    
    /**
     * Получить все доступные переменные
     */
    private function get_variables() {
        $post = $this->post;
        
        $variables = array(
            // Основная информация
            'title' => get_the_title($post->ID),
            'post_title' => get_the_title($post->ID),
            'excerpt' => get_the_excerpt($post->ID),
            'post_excerpt' => get_the_excerpt($post->ID),
            'content' => wp_strip_all_tags(get_post_field('post_content', $post->ID)),
            'post_content' => wp_strip_all_tags(get_post_field('post_content', $post->ID)),
            'url' => get_permalink($post->ID),
            'full_url' => get_permalink($post->ID),
            'post_url' => get_permalink($post->ID),
            'slug' => $post->post_name,
            'post_slug' => $post->post_name,
            
            // Автор
            'author' => get_the_author_meta('display_name', $post->post_author),
            'author_name' => get_the_author_meta('display_name', $post->post_author),
            'author_url' => get_author_posts_url($post->post_author),
            
            // Даты
            'date' => get_the_date('', $post->ID),
            'post_date' => get_the_date('', $post->ID),
            'date_gmt' => get_the_date('', $post->ID),
            'time' => get_the_time('', $post->ID),
            'post_time' => get_the_time('', $post->ID),
            'modified_date' => get_the_modified_date('', $post->ID),
            'modified_time' => get_the_modified_time('', $post->ID),
            
            // Категории
            'categories' => $this->get_categories(),
            'category' => $this->get_categories(),
            
            // Теги
            'tags' => $this->get_tags(),
            'tag' => $this->get_tags(),
            
            // ID
            'id' => $post->ID,
            'post_id' => $post->ID,
            
            // Сайт
            'site_name' => get_bloginfo('name'),
            'site_url' => home_url(),
        );
        
        // WooCommerce поддержка (если доступна)
        if (class_exists('WooCommerce') && $post->post_type === 'product') {
            $product = wc_get_product($post->ID);
            if ($product) {
                $variables['price'] = $product->get_price_html();
                $variables['regular_price'] = $product->get_regular_price();
                $variables['sale_price'] = $product->get_sale_price();
                $variables['sku'] = $product->get_sku();
            }
        }
        
        return apply_filters('wp_max_template_variables', $variables, $post);
    }
    
    /**
     * Получить категории поста
     */
    private function get_categories() {
        $categories = get_the_category($this->post->ID);
        if (empty($categories)) {
            return '';
        }
        
        $names = array_map(function($cat) {
            return $cat->name;
        }, $categories);
        
        return implode(', ', $names);
    }
    
    /**
     * Получить теги поста
     */
    private function get_tags() {
        $tags = get_the_tags($this->post->ID);
        if (empty($tags)) {
            return '';
        }
        
        $names = array_map(function($tag) {
            return $tag->name;
        }, $tags);
        
        return implode(', ', $names);
    }
    
    /**
     * Парсинг условных блоков
     * 
     * Поддерживает: {if_has_category}...{/if_has_category}
     */
    private function parse_conditionals($text) {
        // {if_has_category}...{/if_has_category}
        $text = preg_replace_callback(
            '/\{if_has_category\}(.*?)\{\/if_has_category\}/s',
            array($this, 'check_has_category'),
            $text
        );
        
        // {if_has_tag}...{/if_has_tag}
        $text = preg_replace_callback(
            '/\{if_has_tag\}(.*?)\{\/if_has_tag\}/s',
            array($this, 'check_has_tag'),
            $text
        );
        
        // {if_has_excerpt}...{/if_has_excerpt}
        $text = preg_replace_callback(
            '/\{if_has_excerpt\}(.*?)\{\/if_has_excerpt\}/s',
            array($this, 'check_has_excerpt'),
            $text
        );
        
        // {if_has_image}...{/if_has_image}
        $text = preg_replace_callback(
            '/\{if_has_image\}(.*?)\{\/if_has_image\}/s',
            array($this, 'check_has_image'),
            $text
        );
        
        return $text;
    }
    
    /**
     * Проверка наличия категорий
     */
    private function check_has_category($matches) {
        $categories = get_the_category($this->post->ID);
        return !empty($categories) ? $matches[1] : '';
    }
    
    /**
     * Проверка наличия тегов
     */
    private function check_has_tag($matches) {
        $tags = get_the_tags($this->post->ID);
        return !empty($tags) ? $matches[1] : '';
    }
    
    /**
     * Проверка наличия excerpt
     */
    private function check_has_excerpt($matches) {
        $excerpt = get_the_excerpt($this->post->ID);
        return !empty($excerpt) ? $matches[1] : '';
    }
    
    /**
     * Проверка наличия изображения
     */
    private function check_has_image($matches) {
        $image = get_the_post_thumbnail_url($this->post->ID);
        return !empty($image) ? $matches[1] : '';
    }
    
    /**
     * Получить список всех доступных макросов
     */
    public static function get_available_macros() {
        return array(
            'Основная информация' => array(
                '{title}' => 'Заголовок поста',
                '{excerpt}' => 'Краткое описание',
                '{content}' => 'Полный текст поста',
                '{url}' => 'Ссылка на пост',
                '{slug}' => 'Slug поста',
                '{id}' => 'ID поста'
            ),
            'Автор' => array(
                '{author}' => 'Имя автора',
                '{author_url}' => 'Ссылка на автора'
            ),
            'Даты' => array(
                '{date}' => 'Дата публикации',
                '{time}' => 'Время публикации',
                '{modified_date}' => 'Дата изменения',
                '{modified_time}' => 'Время изменения'
            ),
            'Таксономии' => array(
                '{categories}' => 'Список категорий',
                '{tags}' => 'Список тегов'
            ),
            'Сайт' => array(
                '{site_name}' => 'Название сайта',
                '{site_url}' => 'URL сайта'
            ),
            'Условные блоки' => array(
                '{if_has_category}...{/if_has_category}' => 'Показать если есть категории',
                '{if_has_tag}...{/if_has_tag}' => 'Показать если есть теги',
                '{if_has_excerpt}...{/if_has_excerpt}' => 'Показать если есть excerpt',
                '{if_has_image}...{/if_has_image}' => 'Показать если есть изображение'
            )
        );
    }
}

