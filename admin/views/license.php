<?php
/**
 * Страница активации лицензии PRO
 */

if (!defined('ABSPATH')) {
    exit;
}

// Подключаем классы лицензирования
if (!class_exists('WP_MAX_License')) {
    require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-license.php';
}
if (!class_exists('WP_MAX_Pro_Features')) {
    require_once WP_MAX_PLUGIN_DIR . 'includes/class-wp-max-pro-features.php';
}

// Обработка активации/деактивации
if (isset($_POST['wp_max_activate_license']) && check_admin_referer('wp_max_license')) {
    $license_key = sanitize_text_field($_POST['wp_max_license_key']);
    
    if (!empty($license_key)) {
        $result = WP_MAX_License::activate_license($license_key);
        
        if ($result['success']) {
            echo '<div class="notice notice-success"><p>' . esc_html($result['message']) . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html($result['message']) . '</p></div>';
        }
    }
}

if (isset($_POST['wp_max_deactivate_license']) && check_admin_referer('wp_max_license')) {
    $result = WP_MAX_License::deactivate_license();
    
    if ($result['success']) {
        echo '<div class="notice notice-success"><p>' . esc_html($result['message']) . '</p></div>';
    } else {
        echo '<div class="notice notice-error"><p>' . esc_html($result['message']) . '</p></div>';
    }
}

if (isset($_POST['wp_max_check_license']) && check_admin_referer('wp_max_license')) {
    $status = WP_MAX_License::check_license_status(true);
    $messages = array(
        'valid' => __('Лицензия активна', 'wp-max'),
        'invalid' => __('Лицензия недействительна', 'wp-max'),
        'expired' => __('Лицензия истекла', 'wp-max'),
        'inactive' => __('Лицензия неактивна', 'wp-max'),
        'site_inactive' => __('Лицензия неактивна для этого сайта', 'wp-max')
    );
    
    $message = $messages[$status] ?? __('Неизвестный статус', 'wp-max');
    $notice_class = $status === 'valid' ? 'notice-success' : 'notice-warning';
    
    echo '<div class="notice ' . $notice_class . '"><p>' . esc_html($message) . '</p></div>';
}

$license_info = WP_MAX_License::get_license_info();
$is_pro = WP_MAX_License::is_pro_active();
$pro_features = WP_MAX_Pro_Features::get_all_pro_features();
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="wp-max-license-page">
        
        <!-- Статус лицензии -->
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('Статус лицензии', 'wp-max'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('Версия', 'wp-max'); ?></th>
                    <td>
                        <?php if ($is_pro): ?>
                            <span class="wp-max-badge wp-max-badge-pro">PRO</span>
                            <span style="color: green;"><?php _e('Активирована', 'wp-max'); ?></span>
                        <?php else: ?>
                            <span class="wp-max-badge wp-max-badge-free">FREE</span>
                            <span style="color: #d63638;"><?php _e('Не активирована', 'wp-max'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                
                <?php if (!empty($license_info['key'])): ?>
                <tr>
                    <th scope="row"><?php _e('Лицензионный ключ', 'wp-max'); ?></th>
                    <td>
                        <code><?php echo esc_html($license_info['key']); ?></code>
                    </td>
                </tr>
                <?php endif; ?>
                
                <tr>
                    <th scope="row"><?php _e('Статус', 'wp-max'); ?></th>
                    <td>
                        <strong><?php echo esc_html(ucfirst($license_info['status'])); ?></strong>
                    </td>
                </tr>
                
                <?php if (!empty($license_info['expires']) && $license_info['expires'] !== 'lifetime'): ?>
                <tr>
                    <th scope="row"><?php _e('Истекает', 'wp-max'); ?></th>
                    <td>
                        <?php 
                        $expires = strtotime($license_info['expires']);
                        echo date_i18n(get_option('date_format'), $expires);
                        ?>
                    </td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
        
        <!-- Активация лицензии -->
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('Активация лицензии', 'wp-max'); ?></h2>
            
            <form method="post" action="">
                <?php wp_nonce_field('wp_max_license'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="wp_max_license_key"><?php _e('Лицензионный ключ', 'wp-max'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="wp_max_license_key" 
                                   name="wp_max_license_key" 
                                   value="<?php echo esc_attr(WP_MAX_License::get_license_key()); ?>" 
                                   class="regular-text" 
                                   placeholder="<?php _e('Введите лицензионный ключ', 'wp-max'); ?>">
                            <p class="description">
                                <?php _e('Введите лицензионный ключ, полученный при покупке PRO версии.', 'wp-max'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" name="wp_max_activate_license" class="button button-primary">
                        <?php _e('Активировать лицензию', 'wp-max'); ?>
                    </button>
                    
                    <?php if (!empty($license_info['key'])): ?>
                    <button type="submit" name="wp_max_deactivate_license" class="button">
                        <?php _e('Деактивировать', 'wp-max'); ?>
                    </button>
                    
                    <button type="submit" name="wp_max_check_license" class="button">
                        <?php _e('Проверить статус', 'wp-max'); ?>
                    </button>
                    <?php endif; ?>
                </p>
            </form>
        </div>
        
        <!-- PRO функции -->
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('PRO функции', 'wp-max'); ?></h2>
            
            <p><?php _e('PRO версия включает следующие дополнительные функции:', 'wp-max'); ?></p>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col" style="width: 60px;"><?php _e('Статус', 'wp-max'); ?></th>
                        <th scope="col"><?php _e('Функция', 'wp-max'); ?></th>
                        <th scope="col"><?php _e('Описание', 'wp-max'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $feature_descriptions = array(
                        'multiple_instances' => __('Создание нескольких конфигураций отправки постов', 'wp-max'),
                        'filter_rules' => __('Отправка только для определенных категорий, тегов, авторов', 'wp-max'),
                        'message_templates' => __('Шаблоны сообщений с переменными {title}, {excerpt}, {author} и др.', 'wp-max'),
                        'inline_keyboards' => __('Кнопки под сообщениями для навигации и действий', 'wp-max'),
                        'override_settings' => __('Индивидуальные настройки отправки для каждого поста', 'wp-max'),
                        'delayed_sending' => __('Отложенная отправка постов', 'wp-max'),
                        'additional_media' => __('Отправка нескольких изображений, аудио, документов', 'wp-max'),
                        'webhook_support' => __('Поддержка Webhook вместо Long Polling', 'wp-max'),
                        'instant_post' => __('Быстрая отправка прямо со страницы списка постов', 'wp-max'),
                        'wp_mail_integration' => __('Перехват всех email уведомлений и отправка в MAX', 'wp-max'),
                        'multiple_bots' => __('Поддержка нескольких ботов одновременно', 'wp-max')
                    );
                    
                    foreach ($pro_features as $feature_key => $feature_name):
                        $available = WP_MAX_Pro_Features::is_feature_available($feature_key);
                    ?>
                    <tr>
                        <td>
                            <?php if ($available): ?>
                                <span class="dashicons dashicons-yes" style="color: green;"></span>
                            <?php else: ?>
                                <span class="dashicons dashicons-lock" style="color: #d63638;"></span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo esc_html($feature_name); ?></strong></td>
                        <td><?php echo esc_html($feature_descriptions[$feature_key] ?? ''); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Информация о покупке -->
        <?php if (!$is_pro): ?>
        <div class="card" style="max-width: 1200px; margin: 20px 0; background: #fff3cd; border-left: 4px solid #ffc107;">
            <h2><?php _e('Как получить PRO версию?', 'wp-max'); ?></h2>
            <p>
                <?php _e('PRO версия доступна для покупки на нашем сайте. После покупки вы получите лицензионный ключ для активации всех PRO функций.', 'wp-max'); ?>
            </p>
            <p>
                <a href="#" class="button button-primary" target="_blank">
                    <?php _e('Купить PRO версию', 'wp-max'); ?>
                </a>
            </p>
        </div>
        <?php endif; ?>
        
    </div>
</div>

<style>
.wp-max-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 3px;
    font-weight: bold;
    font-size: 11px;
    text-transform: uppercase;
    margin-right: 10px;
}

.wp-max-badge-pro {
    background: #2271b1;
    color: #fff;
}

.wp-max-badge-free {
    background: #646970;
    color: #fff;
}

.wp-max-pro-locked {
    position: relative;
}

.wp-max-pro-locked-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.9);
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
}

.wp-max-pro-locked-content {
    text-align: center;
    padding: 20px;
}

.wp-max-pro-locked-content .dashicons {
    font-size: 48px;
    width: 48px;
    height: 48px;
    color: #d63638;
    margin-bottom: 10px;
}

.wp-max-pro-locked-content h3 {
    margin: 10px 0;
}

.wp-max-pro-notice {
    border-left-color: #2271b1;
}
</style>

