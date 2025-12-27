<?php
/**
 * Страница тестирования
 */

if (!defined('ABSPATH')) {
    exit;
}

// Обработка тестовой отправки
if (isset($_POST['wp_max_test_send']) && check_admin_referer('wp_max_test')) {
    $test_type = sanitize_text_field($_POST['test_type']);
    $test_target = sanitize_text_field($_POST['test_target']);
    $test_message = sanitize_textarea_field($_POST['test_message']);
    
    $api = new WP_MAX_API();
    
    $message_data = array(
        'text' => $test_message ?: __('Тестовое сообщение из WP MAX', 'wp-max'),
        'format' => 'plain'
    );
    
    $result = false;
    switch ($test_type) {
        case 'user':
            $result = $api->send_to_user($test_target, $message_data);
            break;
        case 'chat':
            $result = $api->send_to_chat($test_target, $message_data);
            break;
        case 'channel':
            $result = $api->send_to_channel($test_target, $message_data);
            break;
    }
    
    if ($result) {
        echo '<div class="notice notice-success"><p>' . __('Сообщение отправлено успешно', 'wp-max') . '</p></div>';
    } else {
        echo '<div class="notice notice-error"><p>' . __('Ошибка отправки сообщения', 'wp-max') . '</p></div>';
    }
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="card">
        <h2><?php _e('Тестовая отправка сообщения', 'wp-max'); ?></h2>
        
        <form method="post" action="">
            <?php wp_nonce_field('wp_max_test'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="test_type"><?php _e('Тип получателя', 'wp-max'); ?></label>
                    </th>
                    <td>
                        <select id="test_type" name="test_type" required>
                            <option value="user"><?php _e('Пользователь (User ID)', 'wp-max'); ?></option>
                            <option value="chat"><?php _e('Чат (Chat ID)', 'wp-max'); ?></option>
                            <option value="channel"><?php _e('Канал (Channel ID)', 'wp-max'); ?></option>
                        </select>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="test_target"><?php _e('ID получателя', 'wp-max'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="test_target" 
                               name="test_target" 
                               class="regular-text" 
                               required
                               placeholder="<?php _e('Введите ID', 'wp-max'); ?>">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="test_message"><?php _e('Сообщение', 'wp-max'); ?></label>
                    </th>
                    <td>
                        <textarea id="test_message" 
                                  name="test_message" 
                                  rows="5" 
                                  class="large-text"
                                  placeholder="<?php _e('Введите текст сообщения или оставьте пустым для тестового', 'wp-max'); ?>"></textarea>
                    </td>
                </tr>
            </table>
            
            <?php submit_button(__('Отправить тестовое сообщение', 'wp-max'), 'primary', 'wp_max_test_send'); ?>
        </form>
    </div>
    
    <div class="card" style="margin-top: 20px;">
        <h2><?php _e('Информация о конфигурации', 'wp-max'); ?></h2>
        
        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('Bot Token', 'wp-max'); ?></th>
                <td>
                    <code><?php echo esc_html(get_option('wp_max_bot_token', '') ? 'Установлен' : 'Не установлен'); ?></code>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php _e('MAX API URL', 'wp-max'); ?></th>
                <td>
                    <code><?php echo esc_html(get_option('wp_max_api_url', 'https://api.max.com')); ?></code>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php _e('Интервал опроса', 'wp-max'); ?></th>
                <td>
                    <code><?php echo esc_html(get_option('wp_max_polling_interval', '1')); ?> <?php _e('минут', 'wp-max'); ?></code>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php _e('Автопубликация', 'wp-max'); ?></th>
                <td>
                    <?php echo get_option('wp_max_auto_publish', '1') === '1' ? 
                        '<span style="color: green;">✓ Включена</span>' : 
                        '<span style="color: red;">✗ Выключена</span>'; ?>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php _e('Формат сообщений', 'wp-max'); ?></th>
                <td>
                    <code><?php echo esc_html(get_option('wp_max_message_format', 'markdown')); ?></code>
                </td>
            </tr>
        </table>
    </div>
</div>

