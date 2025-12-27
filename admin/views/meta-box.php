<?php
/**
 * Метабокс для отправки поста в MAX
 */

if (!defined('ABSPATH')) {
    exit;
}

$default_chat_id = get_option('wp_max_default_chat_id', '');
$default_channel_id = get_option('wp_max_default_channel_id', '');
?>

<div id="wp-max-send-box">
    <?php
    // PRO: Выбор инстанса
    if (WP_MAX_Pro_Features::is_feature_available('multiple_instances') && class_exists('WP_MAX_Instance')) {
        $instances = WP_MAX_Instance::get_active_instances();
        if (!empty($instances)):
    ?>
    <p>
        <label>
            <input type="radio" name="wp_max_send_type" value="instance">
            <?php _e('Отправить через инстанс', 'wp-max'); ?>
        </label>
    </p>
    <div id="wp-max-instance-select" style="display: none; margin-left: 20px; margin-top: 10px;">
        <select name="wp_max_instance_id" class="regular-text">
            <option value=""><?php _e('-- Выберите инстанс --', 'wp-max'); ?></option>
            <?php foreach ($instances as $instance): ?>
                <option value="<?php echo esc_attr($instance->ID); ?>">
                    <?php echo esc_html($instance->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php
        endif;
    }
    ?>
    
    <p>
        <label>
            <input type="radio" name="wp_max_send_type" value="default" checked>
            <?php _e('Использовать настройки по умолчанию', 'wp-max'); ?>
        </label>
    </p>
    
    <p>
        <label>
            <input type="radio" name="wp_max_send_type" value="custom">
            <?php _e('Указать получателя', 'wp-max'); ?>
        </label>
    </p>
    
    <div id="wp-max-custom-targets" style="display: none; margin-top: 10px;">
        <p>
            <label>
                <?php _e('Chat ID:', 'wp-max'); ?><br>
                <input type="text" name="wp_max_custom_chat_id" class="regular-text" placeholder="<?php _e('Оставьте пустым для использования канала', 'wp-max'); ?>">
            </label>
        </p>
        
        <p>
            <label>
                <?php _e('Channel ID:', 'wp-max'); ?><br>
                <input type="text" name="wp_max_custom_channel_id" class="regular-text" placeholder="<?php _e('Приоритет над чатом', 'wp-max'); ?>">
            </label>
        </p>
    </div>
    
    <?php if (WP_MAX_Pro_Features::is_feature_available('override_settings')): ?>
    <div id="wp-max-override-settings" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
        <h4><?php _e('Override настройки', 'wp-max'); ?></h4>
        
        <?php if (WP_MAX_Pro_Features::is_feature_available('delayed_sending')): ?>
        <p>
            <label>
                <?php _e('Задержка отправки (минут):', 'wp-max'); ?><br>
                <input type="number" 
                       id="wp_max_delay" 
                       name="wp_max_delay" 
                       value="<?php echo esc_attr(get_post_meta(get_the_ID(), '_wp_max_delayed_delay', true)); ?>" 
                       class="small-text" 
                       min="0" 
                       step="1"
                       placeholder="0">
            </label>
            <span class="description" style="display: block; margin-top: 5px;">
                <?php _e('0 = отправить сразу. Укажите количество минут для отложенной отправки.', 'wp-max'); ?>
            </span>
        </p>
        <?php endif; ?>
        
        <p>
            <label>
                <input type="checkbox" id="wp_max_override_template" name="wp_max_override_template">
                <?php _e('Использовать свой шаблон сообщения', 'wp-max'); ?>
            </label>
        </p>
        
        <div id="wp-max-custom-template" style="display: none; margin-top: 10px;">
            <textarea id="wp_max_custom_message_template" 
                      name="wp_max_custom_message_template" 
                      rows="5" 
                      class="large-text"
                      placeholder="<?php _e('Введите шаблон с макросами...', 'wp-max'); ?>"></textarea>
            <p class="description">
                <?php _e('Макросы:', 'wp-max'); ?> <code>{title}</code>, <code>{excerpt}</code>, <code>{url}</code>, <code>{author}</code>
            </p>
        </div>
        
        <p>
            <label>
                <input type="checkbox" id="wp_max_override_keyboard" name="wp_max_override_keyboard">
                <?php _e('Добавить inline клавиатуру', 'wp-max'); ?>
            </label>
        </p>
        
        <div id="wp-max-custom-keyboard" style="display: none; margin-top: 10px;">
            <textarea id="wp_max_custom_keyboard" 
                      name="wp_max_custom_keyboard" 
                      rows="5" 
                      class="large-text code"
                      placeholder='[["Кнопка 1", "Кнопка 2"], ["Кнопка 3"]]'></textarea>
            <p class="description">
                <?php _e('JSON массив кнопок. Пример:', 'wp-max'); ?>
                <code>[["Кнопка 1", "Кнопка 2"], ["Кнопка 3"]]</code>
            </p>
        </div>
    </div>
    <?php else: ?>
    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
        <?php echo WP_MAX_Pro_Features::get_pro_locked_html('override_settings', ''); ?>
    </div>
    <?php endif; ?>
    
    <p>
        <button type="button" class="button button-primary" id="wp-max-send-now">
            <?php _e('Отправить в MAX', 'wp-max'); ?>
        </button>
        <span id="wp-max-send-status" style="margin-left: 10px;"></span>
    </p>
</div>

<script>
jQuery(document).ready(function($) {
    $('input[name="wp_max_send_type"]').on('change', function() {
        var sendType = $(this).val();
        
        if (sendType === 'custom') {
            $('#wp-max-custom-targets').show();
            $('#wp-max-instance-select').hide();
        } else if (sendType === 'instance') {
            $('#wp-max-instance-select').show();
            $('#wp-max-custom-targets').hide();
        } else {
            $('#wp-max-custom-targets').hide();
            $('#wp-max-instance-select').hide();
        }
    });
    
    // PRO: Override настройки
    $('#wp_max_override_template').on('change', function() {
        if ($(this).is(':checked')) {
            $('#wp-max-custom-template').show();
        } else {
            $('#wp-max-custom-template').hide();
        }
    });
    
    $('#wp_max_override_keyboard').on('change', function() {
        if ($(this).is(':checked')) {
            $('#wp-max-custom-keyboard').show();
        } else {
            $('#wp-max-custom-keyboard').hide();
        }
    });
    
    $('#wp-max-send-now').on('click', function() {
        var $button = $(this);
        var $status = $('#wp-max-send-status');
        var sendType = $('input[name="wp_max_send_type"]:checked').val();
        
        $button.prop('disabled', true);
        $status.html('<span class="spinner is-active" style="float: none; margin: 0;"></span> <?php _e('Отправка...', 'wp-max'); ?>');
        
        var data = {
            action: 'wp_max_send_post',
            nonce: '<?php echo wp_create_nonce('wp_max_send_post'); ?>',
            post_id: <?php echo get_the_ID(); ?>,
            send_type: sendType,
            instance_id: sendType === 'instance' ? $('select[name="wp_max_instance_id"]').val() : null,
            chat_id: sendType === 'custom' ? $('input[name="wp_max_custom_chat_id"]').val() : null,
            channel_id: sendType === 'custom' ? $('input[name="wp_max_custom_channel_id"]').val() : null,
            override_template: $('#wp_max_override_template').is(':checked') ? $('#wp_max_custom_message_template').val() : null,
            override_keyboard: $('#wp_max_override_keyboard').is(':checked') ? $('#wp_max_custom_keyboard').val() : null
        };
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: data,
            success: function(response) {
                $button.prop('disabled', false);
                if (response.success) {
                    $status.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
                } else {
                    $status.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                }
            },
            error: function() {
                $button.prop('disabled', false);
                $status.html('<span style="color: red;"><?php _e('Ошибка запроса', 'wp-max'); ?></span>');
            }
        });
    });
});
</script>

