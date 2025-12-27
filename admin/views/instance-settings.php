<?php
/**
 * Настройки инстанса (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

// Проверка PRO доступа
if (!WP_MAX_Pro_Features::is_feature_available('multiple_instances')) {
    echo WP_MAX_Pro_Features::get_pro_locked_html('multiple_instances');
    return;
}

$default_bot_token = get_option('wp_max_bot_token', '');
$default_api_url = get_option('wp_max_api_url', 'https://api.max.com');
?>

<div class="wp-max-instance-settings">
    
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="instance_bot_token"><?php _e('Bot Token', 'wp-max'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="instance_bot_token" 
                       name="instance_bot_token" 
                       value="<?php echo esc_attr($settings['bot_token'] ?: $default_bot_token); ?>" 
                       class="regular-text">
                <p class="description">
                    <?php _e('Оставьте пустым для использования токена из основных настроек', 'wp-max'); ?>
                </p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="instance_api_url"><?php _e('API URL', 'wp-max'); ?></label>
            </th>
            <td>
                <input type="url" 
                       id="instance_api_url" 
                       name="instance_api_url" 
                       value="<?php echo esc_attr($settings['api_url'] ?: $default_api_url); ?>" 
                       class="regular-text">
                <p class="description">
                    <?php _e('Оставьте пустым для использования URL из основных настроек', 'wp-max'); ?>
                </p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="instance_channel_id"><?php _e('Channel ID', 'wp-max'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="instance_channel_id" 
                       name="instance_channel_id" 
                       value="<?php echo esc_attr($settings['channel_id']); ?>" 
                       class="regular-text">
                <p class="description">
                    <?php _e('ID канала для отправки (приоритет над чатом)', 'wp-max'); ?>
                </p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="instance_chat_id"><?php _e('Chat ID', 'wp-max'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="instance_chat_id" 
                       name="instance_chat_id" 
                       value="<?php echo esc_attr($settings['chat_id']); ?>" 
                       class="regular-text">
                <p class="description">
                    <?php _e('ID чата для отправки (если не указан канал)', 'wp-max'); ?>
                </p>
            </td>
        </tr>
        
        <?php if (WP_MAX_Pro_Features::is_feature_available('message_templates')): ?>
        <tr>
            <th scope="row">
                <label for="instance_message_template"><?php _e('Шаблон сообщения', 'wp-max'); ?></label>
            </th>
            <td>
                <textarea id="instance_message_template" 
                          name="instance_message_template" 
                          rows="8" 
                          class="large-text"><?php echo esc_textarea($settings['message_template']); ?></textarea>
                <p class="description">
                    <?php _e('Используйте макросы:', 'wp-max'); ?>
                    <code>{title}</code>, <code>{excerpt}</code>, <code>{url}</code>, <code>{author}</code>, 
                    <code>{date}</code>, <code>{categories}</code>, <code>{tags}</code>
                    <a href="<?php echo admin_url('admin.php?page=wp-max-instructions#templates'); ?>" target="_blank">
                        <?php _e('📖 Подробнее о макросах', 'wp-max'); ?>
                    </a>
                </p>
            </td>
        </tr>
        <?php else: ?>
        <tr>
            <td colspan="2">
                <?php echo WP_MAX_Pro_Features::get_pro_locked_html('message_templates', ''); ?>
            </td>
        </tr>
        <?php endif; ?>
        
        <tr>
            <th scope="row">
                <label for="instance_message_format"><?php _e('Формат сообщения', 'wp-max'); ?></label>
            </th>
            <td>
                <select id="instance_message_format" name="instance_message_format">
                    <option value="markdown" <?php selected($settings['message_format'], 'markdown'); ?>>
                        <?php _e('Markdown', 'wp-max'); ?>
                    </option>
                    <option value="plain" <?php selected($settings['message_format'], 'plain'); ?>>
                        <?php _e('Plain Text', 'wp-max'); ?>
                    </option>
                </select>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="instance_send_featured_image"><?php _e('Отправлять изображение', 'wp-max'); ?></label>
            </th>
            <td>
                <label>
                    <input type="checkbox" 
                           id="instance_send_featured_image" 
                           name="instance_send_featured_image" 
                           value="1" 
                           <?php checked($settings['send_featured_image'], '1'); ?>>
                    <?php _e('Отправлять featured image поста', 'wp-max'); ?>
                </label>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="instance_link_preview"><?php _e('Превью ссылок', 'wp-max'); ?></label>
            </th>
            <td>
                <label>
                    <input type="checkbox" 
                           id="instance_link_preview" 
                           name="instance_link_preview" 
                           value="1" 
                           <?php checked($settings['link_preview'], '1'); ?>>
                    <?php _e('Включить превью ссылок', 'wp-max'); ?>
                </label>
            </td>
        </tr>
        
            <?php if (WP_MAX_Pro_Features::is_feature_available('delayed_sending')): ?>
            <tr>
                <th scope="row">
                    <label for="instance_delay"><?php _e('Задержка отправки', 'wp-max'); ?></label>
            </th>
            <td>
                <input type="number" 
                       id="instance_delay" 
                       name="instance_delay" 
                       value="<?php echo esc_attr($settings['delay'] ?? 0); ?>" 
                       class="small-text" 
                       min="0" 
                       step="1">
                <span class="description"><?php _e('минут (0 = сразу)', 'wp-max'); ?></span>
                <p class="description">
                    <?php _e('Отложить отправку постов через этот инстанс на указанное количество минут', 'wp-max'); ?>
                </p>
            </td>
        </tr>
        <?php endif; ?>
            
            <?php if (WP_MAX_Pro_Features::is_feature_available('inline_keyboards')): ?>
            <tr>
                <th scope="row">
                    <label for="instance_keyboard"><?php _e('Inline клавиатура', 'wp-max'); ?></label>
                </th>
                <td>
                    <textarea id="instance_keyboard" 
                              name="instance_keyboard" 
                              rows="5" 
                              class="large-text code"><?php 
                        $keyboard = $settings['keyboard'] ?? '';
                        if (is_array($keyboard)) {
                            echo esc_textarea(json_encode($keyboard, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                        } elseif (!empty($keyboard)) {
                            echo esc_textarea($keyboard);
                        }
                    ?></textarea>
                    <p class="description">
                        <?php _e('JSON массив кнопок. Пример:', 'wp-max'); ?>
                        <code>[["Кнопка 1", "Кнопка 2"], ["Кнопка 3"]]</code>
                        <br>
                        <?php _e('Или с URL:', 'wp-max'); ?>
                        <code>[{"text": "Открыть", "url": "https://example.com"}]</code>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if (WP_MAX_Pro_Features::is_feature_available('additional_media')): ?>
            <tr>
                <th scope="row">
                    <label><?php _e('Дополнительные медиа', 'wp-max'); ?></label>
                </th>
                <td>
                    <div id="wp-max-additional-media-list">
                        <?php
                        $media_items = $settings['additional_media'] ?? array();
                        if (empty($media_items)) {
                            $media_items = array(array('type' => 'featured_image', 'source' => '', 'caption' => ''));
                        }
                        
                        foreach ($media_items as $index => $item):
                        ?>
                        <div class="wp-max-media-item" style="border: 1px solid #ddd; padding: 15px; margin: 10px 0; background: #f9f9f9;">
                            <table class="form-table" style="margin: 0;">
                                <tr>
                                    <td style="width: 150px;">
                                        <select name="instance_additional_media[<?php echo $index; ?>][type]" class="wp-max-media-type">
                                            <option value="featured_image" <?php selected($item['type'] ?? '', 'featured_image'); ?>>
                                                <?php _e('Featured Image', 'wp-max'); ?>
                                            </option>
                                            <option value="gallery" <?php selected($item['type'] ?? '', 'gallery'); ?>>
                                                <?php _e('Gallery', 'wp-max'); ?>
                                            </option>
                                            <option value="attachment" <?php selected($item['type'] ?? '', 'attachment'); ?>>
                                                <?php _e('Attachment ID', 'wp-max'); ?>
                                            </option>
                                            <option value="custom_field" <?php selected($item['type'] ?? '', 'custom_field'); ?>>
                                                <?php _e('Custom Field', 'wp-max'); ?>
                                            </option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" 
                                               name="instance_additional_media[<?php echo $index; ?>][source]" 
                                               value="<?php echo esc_attr($item['source'] ?? ''); ?>" 
                                               class="regular-text wp-max-media-source"
                                               placeholder="<?php _e('ID или имя поля', 'wp-max'); ?>">
                                    </td>
                                    <td style="width: 100px;">
                                        <button type="button" class="button wp-max-remove-media"><?php _e('Удалить', 'wp-max'); ?></button>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <input type="text" 
                                               name="instance_additional_media[<?php echo $index; ?>][caption]" 
                                               value="<?php echo esc_attr($item['caption'] ?? ''); ?>" 
                                               class="large-text"
                                               placeholder="<?php _e('Подпись (опционально, можно использовать макросы)', 'wp-max'); ?>">
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button type="button" class="button" id="wp-max-add-media">
                        <?php _e('+ Добавить медиа', 'wp-max'); ?>
                    </button>
                    
                    <p class="description">
                        <?php _e('Добавьте дополнительные изображения, видео или документы для отправки вместе с постом.', 'wp-max'); ?>
                    </p>
                </td>
            </tr>
            <?php endif; ?>
    </table>
    
    <script>
    jQuery(document).ready(function($) {
        var mediaIndex = <?php echo count($media_items); ?>;
        
        $('#wp-max-add-media').on('click', function() {
            var html = '<div class="wp-max-media-item" style="border: 1px solid #ddd; padding: 15px; margin: 10px 0; background: #f9f9f9;">';
            html += '<table class="form-table" style="margin: 0;">';
            html += '<tr>';
            html += '<td style="width: 150px;">';
            html += '<select name="instance_additional_media[' + mediaIndex + '][type]" class="wp-max-media-type">';
            html += '<option value="featured_image"><?php _e('Featured Image', 'wp-max'); ?></option>';
            html += '<option value="gallery"><?php _e('Gallery', 'wp-max'); ?></option>';
            html += '<option value="attachment"><?php _e('Attachment ID', 'wp-max'); ?></option>';
            html += '<option value="custom_field"><?php _e('Custom Field', 'wp-max'); ?></option>';
            html += '</select>';
            html += '</td>';
            html += '<td>';
            html += '<input type="text" name="instance_additional_media[' + mediaIndex + '][source]" class="regular-text wp-max-media-source" placeholder="<?php _e('ID или имя поля', 'wp-max'); ?>">';
            html += '</td>';
            html += '<td style="width: 100px;">';
            html += '<button type="button" class="button wp-max-remove-media"><?php _e('Удалить', 'wp-max'); ?></button>';
            html += '</td>';
            html += '</tr>';
            html += '<tr>';
            html += '<td colspan="2">';
            html += '<input type="text" name="instance_additional_media[' + mediaIndex + '][caption]" class="large-text" placeholder="<?php _e('Подпись (опционально)', 'wp-max'); ?>">';
            html += '</td>';
            html += '</tr>';
            html += '</table>';
            html += '</div>';
            
            $('#wp-max-additional-media-list').append(html);
            mediaIndex++;
        });
        
        $(document).on('click', '.wp-max-remove-media', function() {
            $(this).closest('.wp-max-media-item').remove();
        });
    });
    </script>
    
    <?php if (WP_MAX_Pro_Features::is_feature_available('filter_rules')): ?>
    <h3><?php _e('Правила фильтрации (PRO)', 'wp-max'); ?></h3>
    <div id="wp-max-instance-rules">
        <p class="description">
            <?php _e('Настройте правила для автоматической отправки постов. Пост будет отправлен только если соответствует всем правилам.', 'wp-max'); ?>
        </p>
        
        <div id="wp-max-rules-list">
            <?php
            $rules = $settings['rules'] ?? array();
            if (empty($rules)) {
                $rules = array(array('type' => '', 'operator' => 'include', 'value' => ''));
            }
            
            foreach ($rules as $index => $rule):
            ?>
            <div class="wp-max-rule-item" style="border: 1px solid #ddd; padding: 15px; margin: 10px 0; background: #f9f9f9;">
                <table class="form-table" style="margin: 0;">
                    <tr>
                        <td style="width: 150px;">
                            <select name="instance_rules[<?php echo $index; ?>][type]" class="wp-max-rule-type">
                                <option value=""><?php _e('-- Выберите тип --', 'wp-max'); ?></option>
                                <option value="category" <?php selected($rule['type'], 'category'); ?>>
                                    <?php _e('Категория', 'wp-max'); ?>
                                </option>
                                <option value="tag" <?php selected($rule['type'], 'tag'); ?>>
                                    <?php _e('Тег', 'wp-max'); ?>
                                </option>
                                <option value="author" <?php selected($rule['type'], 'author'); ?>>
                                    <?php _e('Автор', 'wp-max'); ?>
                                </option>
                                <option value="post_type" <?php selected($rule['type'], 'post_type'); ?>>
                                    <?php _e('Тип поста', 'wp-max'); ?>
                                </option>
                            </select>
                        </td>
                        <td style="width: 150px;">
                            <select name="instance_rules[<?php echo $index; ?>][operator]">
                                <option value="include" <?php selected($rule['operator'], 'include'); ?>>
                                    <?php _e('Включить', 'wp-max'); ?>
                                </option>
                                <option value="exclude" <?php selected($rule['operator'], 'exclude'); ?>>
                                    <?php _e('Исключить', 'wp-max'); ?>
                                </option>
                            </select>
                        </td>
                        <td>
                            <input type="text" 
                                   name="instance_rules[<?php echo $index; ?>][value]" 
                                   value="<?php echo esc_attr($rule['value'] ?? ''); ?>" 
                                   class="regular-text wp-max-rule-value"
                                   placeholder="<?php _e('ID или значение', 'wp-max'); ?>">
                        </td>
                        <td style="width: 100px;">
                            <button type="button" class="button wp-max-remove-rule"><?php _e('Удалить', 'wp-max'); ?></button>
                        </td>
                    </tr>
                </table>
            </div>
            <?php endforeach; ?>
        </div>
        
        <button type="button" class="button" id="wp-max-add-rule">
            <?php _e('+ Добавить правило', 'wp-max'); ?>
        </button>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        var ruleIndex = <?php echo count($rules); ?>;
        
        $('#wp-max-add-rule').on('click', function() {
            var html = '<div class="wp-max-rule-item" style="border: 1px solid #ddd; padding: 15px; margin: 10px 0; background: #f9f9f9;">';
            html += '<table class="form-table" style="margin: 0;">';
            html += '<tr>';
            html += '<td style="width: 150px;">';
            html += '<select name="instance_rules[' + ruleIndex + '][type]" class="wp-max-rule-type">';
            html += '<option value=""><?php _e('-- Выберите тип --', 'wp-max'); ?></option>';
            html += '<option value="category"><?php _e('Категория', 'wp-max'); ?></option>';
            html += '<option value="tag"><?php _e('Тег', 'wp-max'); ?></option>';
            html += '<option value="author"><?php _e('Автор', 'wp-max'); ?></option>';
            html += '<option value="post_type"><?php _e('Тип поста', 'wp-max'); ?></option>';
            html += '</select>';
            html += '</td>';
            html += '<td style="width: 150px;">';
            html += '<select name="instance_rules[' + ruleIndex + '][operator]">';
            html += '<option value="include"><?php _e('Включить', 'wp-max'); ?></option>';
            html += '<option value="exclude"><?php _e('Исключить', 'wp-max'); ?></option>';
            html += '</select>';
            html += '</td>';
            html += '<td>';
            html += '<input type="text" name="instance_rules[' + ruleIndex + '][value]" class="regular-text wp-max-rule-value" placeholder="<?php _e('ID или значение', 'wp-max'); ?>">';
            html += '</td>';
            html += '<td style="width: 100px;">';
            html += '<button type="button" class="button wp-max-remove-rule"><?php _e('Удалить', 'wp-max'); ?></button>';
            html += '</td>';
            html += '</tr>';
            html += '</table>';
            html += '</div>';
            
            $('#wp-max-rules-list').append(html);
            ruleIndex++;
        });
        
        $(document).on('click', '.wp-max-remove-rule', function() {
            $(this).closest('.wp-max-rule-item').remove();
        });
    });
    </script>
    <?php else: ?>
    <h3><?php _e('Правила фильтрации', 'wp-max'); ?></h3>
    <?php echo WP_MAX_Pro_Features::get_pro_locked_html('filter_rules', ''); ?>
    <?php endif; ?>
    
</div>

