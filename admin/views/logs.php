<?php
/**
 * Страница логов
 */

if (!defined('ABSPATH')) {
    exit;
}

// Очистка логов
if (isset($_POST['wp_max_clear_logs']) && check_admin_referer('wp_max_clear_logs')) {
    $days = intval($_POST['clear_days'] ?? 30);
    WP_MAX_Database::clean_old_logs($days);
    echo '<div class="notice notice-success"><p>' . sprintf(__('Логи старше %d дней удалены', 'wp-max'), $days) . '</p></div>';
}

// Фильтры
$filter_type = isset($_GET['filter_type']) ? sanitize_text_field($_GET['filter_type']) : '';
$filter_level = isset($_GET['filter_level']) ? sanitize_text_field($_GET['filter_level']) : '';
$filter_date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
$filter_date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';

$args = array(
    'type' => $filter_type ?: null,
    'level' => $filter_level ?: null,
    'date_from' => $filter_date_from ?: null,
    'date_to' => $filter_date_to ?: null,
    'limit' => 100
);

$logs = WP_MAX_Database::get_logs($args);
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="wp-max-logs-filters" style="margin: 20px 0;">
        <form method="get" action="">
            <input type="hidden" name="page" value="wp-max-logs">
            
            <select name="filter_type">
                <option value=""><?php _e('Все типы', 'wp-max'); ?></option>
                <option value="message" <?php selected($filter_type, 'message'); ?>><?php _e('Сообщения', 'wp-max'); ?></option>
                <option value="command" <?php selected($filter_type, 'command'); ?>><?php _e('Команды', 'wp-max'); ?></option>
                <option value="error" <?php selected($filter_type, 'error'); ?>><?php _e('Ошибки', 'wp-max'); ?></option>
                <option value="api" <?php selected($filter_type, 'api'); ?>><?php _e('API', 'wp-max'); ?></option>
            </select>
            
            <select name="filter_level">
                <option value=""><?php _e('Все уровни', 'wp-max'); ?></option>
                <option value="info" <?php selected($filter_level, 'info'); ?>><?php _e('Info', 'wp-max'); ?></option>
                <option value="warning" <?php selected($filter_level, 'warning'); ?>><?php _e('Warning', 'wp-max'); ?></option>
                <option value="error" <?php selected($filter_level, 'error'); ?>><?php _e('Error', 'wp-max'); ?></option>
            </select>
            
            <input type="date" name="date_from" value="<?php echo esc_attr($filter_date_from); ?>" placeholder="<?php _e('От', 'wp-max'); ?>">
            <input type="date" name="date_to" value="<?php echo esc_attr($filter_date_to); ?>" placeholder="<?php _e('До', 'wp-max'); ?>">
            
            <button type="submit" class="button"><?php _e('Фильтровать', 'wp-max'); ?></button>
            <a href="<?php echo admin_url('admin.php?page=wp-max-logs'); ?>" class="button"><?php _e('Сбросить', 'wp-max'); ?></a>
        </form>
    </div>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col" style="width: 150px;"><?php _e('Дата', 'wp-max'); ?></th>
                <th scope="col" style="width: 100px;"><?php _e('Уровень', 'wp-max'); ?></th>
                <th scope="col" style="width: 150px;"><?php _e('Тип', 'wp-max'); ?></th>
                <th scope="col"><?php _e('Сообщение', 'wp-max'); ?></th>
                <th scope="col" style="width: 100px;"><?php _e('Данные', 'wp-max'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="5"><?php _e('Логов нет', 'wp-max'); ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo esc_html($log->created_at); ?></td>
                        <td>
                            <span class="dashicons dashicons-<?php 
                                echo $log->log_level === 'error' ? 'warning' : 
                                    ($log->log_level === 'warning' ? 'info' : 'yes-alt'); 
                            ?>" style="color: <?php 
                                echo $log->log_level === 'error' ? 'red' : 
                                    ($log->log_level === 'warning' ? 'orange' : 'green'); 
                            ?>;"></span>
                            <?php echo esc_html(strtoupper($log->log_level)); ?>
                        </td>
                        <td><?php echo esc_html($log->log_type); ?></td>
                        <td><?php echo esc_html($log->message); ?></td>
                        <td>
                            <?php if ($log->data): ?>
                                <button type="button" class="button button-small wp-max-view-data" 
                                        data-data="<?php echo esc_attr($log->data); ?>">
                                    <?php _e('Показать', 'wp-max'); ?>
                                </button>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <hr>
    
    <h2><?php _e('Очистка логов', 'wp-max'); ?></h2>
    <form method="post" action="" onsubmit="return confirm('<?php _e('Вы уверены?', 'wp-max'); ?>');">
        <?php wp_nonce_field('wp_max_clear_logs'); ?>
        <p>
            <label>
                <?php _e('Удалить логи старше', 'wp-max'); ?>
                <input type="number" name="clear_days" value="30" min="1" style="width: 80px;">
                <?php _e('дней', 'wp-max'); ?>
            </label>
        </p>
        <button type="submit" name="wp_max_clear_logs" class="button button-secondary">
            <?php _e('Очистить', 'wp-max'); ?>
        </button>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    $('.wp-max-view-data').on('click', function() {
        var data = $(this).data('data');
        try {
            var parsed = JSON.parse(data);
            alert(JSON.stringify(parsed, null, 2));
        } catch(e) {
            alert(data);
        }
    });
});
</script>

