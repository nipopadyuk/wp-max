<?php
/**
 * Страница подписчиков
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Обработка действий
if (isset($_GET['action']) && isset($_GET['user_id']) && check_admin_referer('wp_max_subscriber_action')) {
    $user_id = sanitize_text_field($_GET['user_id']);
    $action = sanitize_text_field($_GET['action']);
    
    switch ($action) {
        case 'deactivate':
            $wpdb->update(
                $wpdb->prefix . 'max_users',
                array('is_active' => 0),
                array('user_id' => $user_id),
                array('%d'),
                array('%s')
            );
            echo '<div class="notice notice-success"><p>' . __('Пользователь деактивирован', 'wp-max') . '</p></div>';
            break;
            
        case 'activate':
            $wpdb->update(
                $wpdb->prefix . 'max_users',
                array('is_active' => 1),
                array('user_id' => $user_id),
                array('%d'),
                array('%s')
            );
            echo '<div class="notice notice-success"><p>' . __('Пользователь активирован', 'wp-max') . '</p></div>';
            break;
            
        case 'delete':
            $wpdb->delete($wpdb->prefix . 'max_users', array('user_id' => $user_id), array('%s'));
            $wpdb->delete($wpdb->prefix . 'max_subscriptions', array('user_id' => $user_id), array('%s'));
            echo '<div class="notice notice-success"><p>' . __('Пользователь удален', 'wp-max') . '</p></div>';
            break;
    }
}

// Получение подписчиков
$table_users = $wpdb->prefix . 'max_users';
$table_subscriptions = $wpdb->prefix . 'max_subscriptions';

$subscribers = $wpdb->get_results("
    SELECT u.*, 
           GROUP_CONCAT(CONCAT(s.subscription_type, ':', s.subscription_value) SEPARATOR ', ') as subscriptions
    FROM {$table_users} u
    LEFT JOIN {$table_subscriptions} s ON u.user_id = s.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col"><?php _e('User ID', 'wp-max'); ?></th>
                <th scope="col"><?php _e('Имя', 'wp-max'); ?></th>
                <th scope="col"><?php _e('Username', 'wp-max'); ?></th>
                <th scope="col"><?php _e('Подписки', 'wp-max'); ?></th>
                <th scope="col"><?php _e('Статус', 'wp-max'); ?></th>
                <th scope="col"><?php _e('Дата регистрации', 'wp-max'); ?></th>
                <th scope="col"><?php _e('Действия', 'wp-max'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($subscribers)): ?>
                <tr>
                    <td colspan="7"><?php _e('Подписчиков пока нет', 'wp-max'); ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($subscribers as $subscriber): ?>
                    <tr>
                        <td><code><?php echo esc_html($subscriber->user_id); ?></code></td>
                        <td>
                            <?php 
                            $name = trim(($subscriber->first_name ?? '') . ' ' . ($subscriber->last_name ?? ''));
                            echo esc_html($name ?: '-'); 
                            ?>
                        </td>
                        <td><?php echo esc_html($subscriber->username ?: '-'); ?></td>
                        <td>
                            <?php 
                            if ($subscriber->subscriptions) {
                                $subs = explode(', ', $subscriber->subscriptions);
                                foreach ($subs as $sub) {
                                    list($type, $value) = explode(':', $sub);
                                    echo '<span class="dashicons dashicons-yes-alt"></span> ';
                                    echo esc_html($type);
                                    if ($value) {
                                        echo ' (' . esc_html($value) . ')';
                                    }
                                    echo '<br>';
                                }
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($subscriber->is_active): ?>
                                <span class="dashicons dashicons-yes" style="color: green;"></span>
                                <?php _e('Активен', 'wp-max'); ?>
                            <?php else: ?>
                                <span class="dashicons dashicons-no" style="color: red;"></span>
                                <?php _e('Неактивен', 'wp-max'); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($subscriber->created_at); ?></td>
                        <td>
                            <?php if ($subscriber->is_active): ?>
                                <a href="<?php echo wp_nonce_url(
                                    admin_url('admin.php?page=wp-max-subscribers&action=deactivate&user_id=' . $subscriber->user_id),
                                    'wp_max_subscriber_action'
                                ); ?>" class="button button-small">
                                    <?php _e('Деактивировать', 'wp-max'); ?>
                                </a>
                            <?php else: ?>
                                <a href="<?php echo wp_nonce_url(
                                    admin_url('admin.php?page=wp-max-subscribers&action=activate&user_id=' . $subscriber->user_id),
                                    'wp_max_subscriber_action'
                                ); ?>" class="button button-small">
                                    <?php _e('Активировать', 'wp-max'); ?>
                                </a>
                            <?php endif; ?>
                            <a href="<?php echo wp_nonce_url(
                                admin_url('admin.php?page=wp-max-subscribers&action=delete&user_id=' . $subscriber->user_id),
                                'wp_max_subscriber_action'
                            ); ?>" 
                               class="button button-small button-link-delete"
                               onclick="return confirm('<?php _e('Вы уверены?', 'wp-max'); ?>');">
                                <?php _e('Удалить', 'wp-max'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

