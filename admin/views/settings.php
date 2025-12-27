<?php
/**
 * Страница настроек
 */

if (!defined('ABSPATH')) {
    exit;
}

// Сохранение настроек
if (isset($_POST['wp_max_save_settings']) && check_admin_referer('wp_max_settings')) {
    update_option('wp_max_bot_token', sanitize_text_field($_POST['wp_max_bot_token']));
    update_option('wp_max_api_url', esc_url_raw($_POST['wp_max_api_url']));
    update_option('wp_max_admin_user_id', sanitize_text_field($_POST['wp_max_admin_user_id']));
    update_option('wp_max_auto_publish', isset($_POST['wp_max_auto_publish']) ? '1' : '0');
    update_option('wp_max_message_format', sanitize_text_field($_POST['wp_max_message_format']));
    update_option('wp_max_link_preview', isset($_POST['wp_max_link_preview']) ? '1' : '0');
    update_option('wp_max_polling_interval', intval($_POST['wp_max_polling_interval']));
    
    // PRO: Метод получения обновлений
    if (isset($_POST['wp_max_update_method'])) {
        $method = sanitize_text_field($_POST['wp_max_update_method']);
        update_option('wp_max_update_method', $method);
        
        // Если выбран webhook, но он не настроен - переключаем на polling
        if ($method === 'webhook' && !WP_MAX_Pro_Features::is_feature_available('webhook_support')) {
            update_option('wp_max_update_method', 'polling');
        }
    }
    
    // PRO: Шаблон сообщения
    if (WP_MAX_Pro_Features::is_feature_available('message_templates') && isset($_POST['wp_max_message_template'])) {
        update_option('wp_max_message_template', sanitize_textarea_field($_POST['wp_max_message_template']));
    }
    
    // PRO: Интеграция wp_mail
    if (WP_MAX_Pro_Features::is_feature_available('wp_mail_integration')) {
        update_option('wp_max_wp_mail_enabled', isset($_POST['wp_max_wp_mail_enabled']) ? '1' : '0');
        if (isset($_POST['wp_max_wp_mail_target'])) {
            update_option('wp_max_wp_mail_target', sanitize_text_field($_POST['wp_max_wp_mail_target']));
        }
    }
    update_option('wp_max_default_chat_id', sanitize_text_field($_POST['wp_max_default_chat_id']));
    update_option('wp_max_default_channel_id', sanitize_text_field($_POST['wp_max_default_channel_id']));
    
    // Пересоздание cron задачи с новым интервалом (только для Long Polling)
    $update_method = get_option('wp_max_update_method', 'polling');
    wp_clear_scheduled_hook('wp_max_process_updates');
    if ($update_method === 'polling' || empty($update_method)) {
        if (!wp_next_scheduled('wp_max_process_updates')) {
            wp_schedule_event(time(), 'wp_max_polling', 'wp_max_process_updates');
        }
    }
    
    echo '<div class="notice notice-success"><p>' . __('Настройки сохранены', 'wp-max') . '</p></div>';
}

$bot_token = get_option('wp_max_bot_token', '');
$api_url = get_option('wp_max_api_url', 'https://api.max.com');
$admin_user_id = get_option('wp_max_admin_user_id', '');
$auto_publish = get_option('wp_max_auto_publish', '1');
$message_format = get_option('wp_max_message_format', 'markdown');
$link_preview = get_option('wp_max_link_preview', '1');
$polling_interval = get_option('wp_max_polling_interval', '1');
$default_chat_id = get_option('wp_max_default_chat_id', '');
$default_channel_id = get_option('wp_max_default_channel_id', '');
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    
    <div class="notice notice-info" style="margin: 20px 0;">
        <p>
            <strong><?php _e('Нужна помощь с настройкой?', 'wp-max'); ?></strong>
            <?php _e('Подробные инструкции по получению токена, ID чатов и каналов доступны в разделе', 'wp-max'); ?>
            <a href="<?php echo admin_url('admin.php?page=wp-max-instructions'); ?>"><?php _e('MAX → Инструкции', 'wp-max'); ?></a>
        </p>
    </div>
    
    <form method="post" action="">
        <?php wp_nonce_field('wp_max_settings'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="wp_max_bot_token"><?php _e('MAX Bot Token', 'wp-max'); ?></label>
                </th>
                <td>
                    <input type="text" 
                           id="wp_max_bot_token" 
                           name="wp_max_bot_token" 
                           value="<?php echo esc_attr($bot_token); ?>" 
                           class="regular-text" 
                           required>
                    <p class="description">
                        <?php _e('Токен бота MAX. Получите его в настройках бота в MAX.', 'wp-max'); ?>
                        <a href="<?php echo admin_url('admin.php?page=wp-max-instructions#token'); ?>" target="_blank" style="margin-left: 10px;">
                            <?php _e('📖 Подробная инструкция', 'wp-max'); ?>
                        </a>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="wp_max_admin_user_id"><?php _e('Admin User ID', 'wp-max'); ?></label>
                </th>
                <td>
                    <input type="text" 
                           id="wp_max_admin_user_id" 
                           name="wp_max_admin_user_id" 
                           value="<?php echo esc_attr($admin_user_id); ?>" 
                           class="regular-text">
                    <p class="description">
                        <?php _e('Ваш User ID в MAX для получения уведомлений об ошибках.', 'wp-max'); ?>
                        <a href="<?php echo admin_url('admin.php?page=wp-max-instructions#user-id'); ?>" target="_blank" style="margin-left: 10px;">
                            <?php _e('📖 Как получить User ID?', 'wp-max'); ?>
                        </a>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="wp_max_api_url"><?php _e('MAX API URL', 'wp-max'); ?></label>
                </th>
                <td>
                    <input type="url" 
                           id="wp_max_api_url" 
                           name="wp_max_api_url" 
                           value="<?php echo esc_attr($api_url); ?>" 
                           class="regular-text" 
                           required>
                    <p class="description">
                        <?php _e('URL API MAX (обычно: https://api.max.com)', 'wp-max'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="wp_max_polling_interval"><?php _e('Интервал опроса (минуты)', 'wp-max'); ?></label>
                </th>
                <td>
                    <input type="number" 
                           id="wp_max_polling_interval" 
                           name="wp_max_polling_interval" 
                           value="<?php echo esc_attr($polling_interval); ?>" 
                           class="small-text" 
                           min="1" 
                           max="60"
                           required>
                    <p class="description">
                        <?php _e('Как часто проверять новые сообщения и команды (рекомендуется: 1-5 минут)', 'wp-max'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="wp_max_auto_publish"><?php _e('Автопубликация', 'wp-max'); ?></label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" 
                               id="wp_max_auto_publish" 
                               name="wp_max_auto_publish" 
                               value="1" 
                               <?php checked($auto_publish, '1'); ?>>
                        <?php _e('Автоматически отправлять посты в MAX при публикации', 'wp-max'); ?>
                    </label>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="wp_max_message_format"><?php _e('Формат сообщений', 'wp-max'); ?></label>
                </th>
                <td>
                    <select id="wp_max_message_format" name="wp_max_message_format">
                        <option value="markdown" <?php selected($message_format, 'markdown'); ?>>
                            <?php _e('Markdown', 'wp-max'); ?>
                        </option>
                        <option value="plain" <?php selected($message_format, 'plain'); ?>>
                            <?php _e('Plain Text', 'wp-max'); ?>
                        </option>
                    </select>
                </td>
            </tr>
            
            <?php if (WP_MAX_Pro_Features::is_feature_available('message_templates')): ?>
            <tr>
                <th scope="row">
                    <label for="wp_max_message_template"><?php _e('Шаблон сообщения', 'wp-max'); ?></label>
                </th>
                <td>
                    <?php
                    $template = get_option('wp_max_message_template', '');
                    if (empty($template)) {
                        $template = '{title}' . "\n\n" . '{excerpt}' . "\n\n" . '{url}';
                    }
                    ?>
                    <textarea id="wp_max_message_template" 
                              name="wp_max_message_template" 
                              rows="8" 
                              class="large-text"><?php echo esc_textarea($template); ?></textarea>
                    <p class="description">
                        <?php _e('Используйте макросы:', 'wp-max'); ?>
                        <code>{title}</code>, <code>{excerpt}</code>, <code>{url}</code>, <code>{author}</code>, 
                        <code>{date}</code>, <code>{categories}</code>, <code>{tags}</code>
                        <br>
                        <?php _e('Условные блоки:', 'wp-max'); ?>
                        <code>{if_has_category}...{/if_has_category}</code>
                        <a href="<?php echo admin_url('admin.php?page=wp-max-instructions#templates'); ?>" target="_blank">
                            <?php _e('📖 Подробнее', 'wp-max'); ?>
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
                    <label for="wp_max_link_preview"><?php _e('Превью ссылок', 'wp-max'); ?></label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" 
                               id="wp_max_link_preview" 
                               name="wp_max_link_preview" 
                               value="1" 
                               <?php checked($link_preview, '1'); ?>>
                        <?php _e('Включить превью ссылок в сообщениях', 'wp-max'); ?>
                    </label>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="wp_max_default_chat_id"><?php _e('ID чата по умолчанию', 'wp-max'); ?></label>
                </th>
                <td>
                    <input type="text" 
                           id="wp_max_default_chat_id" 
                           name="wp_max_default_chat_id" 
                           value="<?php echo esc_attr($default_chat_id); ?>" 
                           class="regular-text">
                    <p class="description">
                        <?php _e('ID чата для автоматической отправки постов (если не указан канал)', 'wp-max'); ?>
                        <a href="<?php echo admin_url('admin.php?page=wp-max-instructions#chat-id'); ?>" target="_blank" style="margin-left: 10px;">
                            <?php _e('📖 Как получить Chat ID?', 'wp-max'); ?>
                        </a>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="wp_max_default_channel_id"><?php _e('ID канала по умолчанию', 'wp-max'); ?></label>
                </th>
                <td>
                    <input type="text" 
                           id="wp_max_default_channel_id" 
                           name="wp_max_default_channel_id" 
                           value="<?php echo esc_attr($default_channel_id); ?>" 
                           class="regular-text">
                    <p class="description">
                        <?php _e('ID канала для автоматической отправки постов (приоритет над чатом)', 'wp-max'); ?>
                        <a href="<?php echo admin_url('admin.php?page=wp-max-instructions#channel-id'); ?>" target="_blank" style="margin-left: 10px;">
                            <?php _e('📖 Как получить Channel ID?', 'wp-max'); ?>
                        </a>
                    </p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(__('Сохранить настройки', 'wp-max'), 'primary', 'wp_max_save_settings'); ?>
    </form>
    
    <hr>
    
    <h2><?php _e('Статус бота', 'wp-max'); ?></h2>
    <div id="wp-max-status">
        <p><?php _e('Проверка...', 'wp-max'); ?></p>
    </div>
    <button type="button" class="button" id="wp-max-check-status">
        <?php _e('Проверить статус', 'wp-max'); ?>
    </button>
</div>

<script>
jQuery(document).ready(function($) {
    function checkStatus() {
        $('#wp-max-status').html('<p><?php _e('Проверка...', 'wp-max'); ?></p>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wp_max_check_status',
                nonce: '<?php echo wp_create_nonce('wp_max_check_status'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var html = '<div class="notice notice-' + (data.status === 'running' ? 'success' : 'error') + '">';
                    html += '<p><strong>' + data.message + '</strong></p>';
                    if (data.info) {
                        html += '<p>' + JSON.stringify(data.info, null, 2) + '</p>';
                    }
                    html += '</div>';
                    $('#wp-max-status').html(html);
                } else {
                    $('#wp-max-status').html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
                }
            },
            error: function() {
                $('#wp-max-status').html('<div class="notice notice-error"><p><?php _e('Ошибка запроса', 'wp-max'); ?></p></div>');
            }
        });
    }
    
    $('#wp-max-check-status').on('click', checkStatus);
    checkStatus();
});
</script>

