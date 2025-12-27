<?php
/**
 * Страница управления ботами (PRO)
 */

if (!defined('ABSPATH')) {
    exit;
}

// Проверка доступности функции
if (!WP_MAX_Pro_Features::is_feature_available('multiple_bots')) {
    return;
}

if (!class_exists('WP_MAX_Multiple_Bots')) {
    require_once WP_MAX_PLUGIN_DIR . 'includes/pro/class-wp-max-multiple-bots.php';
}

$bots = WP_MAX_Multiple_Bots::get_all_bots();
$default_bot_id = get_option('wp_max_default_bot_id', '');
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="wp-max-bots-page">
        
        <!-- Форма добавления/редактирования бота -->
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('Добавить/Редактировать бота', 'wp-max'); ?></h2>
            
            <form id="wp-max-bot-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="bot_name"><?php _e('Название', 'wp-max'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="bot_name" 
                                   name="bot_name" 
                                   class="regular-text" 
                                   placeholder="<?php _e('Название бота', 'wp-max'); ?>"
                                   required>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="bot_token"><?php _e('Bot Token', 'wp-max'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="bot_token" 
                                   name="bot_token" 
                                   class="regular-text" 
                                   placeholder="<?php _e('Токен бота', 'wp-max'); ?>"
                                   required>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="bot_api_url"><?php _e('API URL', 'wp-max'); ?></label>
                        </th>
                        <td>
                            <input type="url" 
                                   id="bot_api_url" 
                                   name="bot_api_url" 
                                   class="regular-text" 
                                   value="https://api.max.com"
                                   required>
                        </td>
                    </tr>
                </table>
                
                <input type="hidden" id="bot_id" name="bot_id" value="">
                
                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php _e('Сохранить бота', 'wp-max'); ?>
                    </button>
                    <button type="button" class="button" id="wp-max-bot-cancel" style="display: none;">
                        <?php _e('Отмена', 'wp-max'); ?>
                    </button>
                </p>
            </form>
        </div>
        
        <!-- Список ботов -->
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('Список ботов', 'wp-max'); ?></h2>
            
            <?php if (empty($bots)): ?>
            <p><?php _e('Боты не добавлены', 'wp-max'); ?></p>
            <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col"><?php _e('Название', 'wp-max'); ?></th>
                        <th scope="col"><?php _e('Token', 'wp-max'); ?></th>
                        <th scope="col"><?php _e('API URL', 'wp-max'); ?></th>
                        <th scope="col"><?php _e('Статус', 'wp-max'); ?></th>
                        <th scope="col"><?php _e('Действия', 'wp-max'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bots as $bot): ?>
                    <tr>
                        <td><strong><?php echo esc_html($bot['name']); ?></strong></td>
                        <td><code><?php echo esc_html(substr($bot['token'], 0, 20) . '...'); ?></code></td>
                        <td><?php echo esc_html($bot['api_url']); ?></td>
                        <td>
                            <?php if ($bot['is_default']): ?>
                                <span class="wp-max-badge wp-max-badge-pro"><?php _e('По умолчанию', 'wp-max'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" 
                                    class="button button-small wp-max-edit-bot" 
                                    data-bot-id="<?php echo esc_attr($bot['id']); ?>"
                                    data-bot-name="<?php echo esc_attr($bot['name']); ?>"
                                    data-bot-token="<?php echo esc_attr($bot['token']); ?>"
                                    data-bot-api-url="<?php echo esc_attr($bot['api_url']); ?>">
                                <?php _e('Редактировать', 'wp-max'); ?>
                            </button>
                            
                            <?php if (!$bot['is_default']): ?>
                            <button type="button" 
                                    class="button button-small wp-max-set-default-bot" 
                                    data-bot-id="<?php echo esc_attr($bot['id']); ?>">
                                <?php _e('Установить по умолчанию', 'wp-max'); ?>
                            </button>
                            <?php endif; ?>
                            
                            <button type="button" 
                                    class="button button-small button-link-delete wp-max-delete-bot" 
                                    data-bot-id="<?php echo esc_attr($bot['id']); ?>">
                                <?php _e('Удалить', 'wp-max'); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var currentBotId = '';
    
    // Редактирование бота
    $('.wp-max-edit-bot').on('click', function() {
        currentBotId = $(this).data('bot-id');
        $('#bot_id').val(currentBotId);
        $('#bot_name').val($(this).data('bot-name'));
        $('#bot_token').val($(this).data('bot-token'));
        $('#bot_api_url').val($(this).data('bot-api-url'));
        $('#wp-max-bot-cancel').show();
    });
    
    // Отмена редактирования
    $('#wp-max-bot-cancel').on('click', function() {
        currentBotId = '';
        $('#bot_id').val('');
        $('#bot_name').val('');
        $('#bot_token').val('');
        $('#bot_api_url').val('https://api.max.com');
        $(this).hide();
    });
    
    // Сохранение бота
    $('#wp-max-bot-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wp_max_save_bot',
                nonce: '<?php echo wp_create_nonce('wp_max_bots'); ?>',
                bot_id: $('#bot_id').val(),
                name: $('#bot_name').val(),
                token: $('#bot_token').val(),
                api_url: $('#bot_api_url').val()
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || '<?php _e('Ошибка сохранения', 'wp-max'); ?>');
                }
            }
        });
    });
    
    // Установка бота по умолчанию
    $('.wp-max-set-default-bot').on('click', function() {
        if (!confirm('<?php _e('Установить этого бота по умолчанию?', 'wp-max'); ?>')) {
            return;
        }
        
        var $button = $(this);
        var botId = $button.data('bot-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wp_max_set_default_bot',
                nonce: '<?php echo wp_create_nonce('wp_max_bots'); ?>',
                bot_id: botId
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || '<?php _e('Ошибка', 'wp-max'); ?>');
                }
            }
        });
    });
    
    // Удаление бота
    $('.wp-max-delete-bot').on('click', function() {
        if (!confirm('<?php _e('Удалить этого бота?', 'wp-max'); ?>')) {
            return;
        }
        
        var $button = $(this);
        var botId = $button.data('bot-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wp_max_delete_bot',
                nonce: '<?php echo wp_create_nonce('wp_max_bots'); ?>',
                bot_id: botId
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || '<?php _e('Ошибка удаления', 'wp-max'); ?>');
                }
            }
        });
    });
});
</script>

