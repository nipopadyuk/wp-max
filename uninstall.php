<?php
/**
 * Удаление плагина
 * 
 * Этот файл выполняется при удалении плагина через админ-панель WordPress
 */

// Если файл вызывается напрямую, прерываем выполнение
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Удаление таблиц базы данных
$table_users = $wpdb->prefix . 'max_users';
$table_subscriptions = $wpdb->prefix . 'max_subscriptions';
$table_logs = $wpdb->prefix . 'max_logs';

$wpdb->query("DROP TABLE IF EXISTS {$table_subscriptions}");
$wpdb->query("DROP TABLE IF EXISTS {$table_users}");
$wpdb->query("DROP TABLE IF EXISTS {$table_logs}");

// Удаление опций
delete_option('wp_max_bot_token');
delete_option('wp_max_api_url');
delete_option('wp_max_admin_user_id');
delete_option('wp_max_auto_publish');
delete_option('wp_max_message_format');
delete_option('wp_max_link_preview');
delete_option('wp_max_polling_interval');
delete_option('wp_max_default_chat_id');
delete_option('wp_max_default_channel_id');
delete_option('wp_max_last_marker');


// Очистка cron задач
wp_clear_scheduled_hook('wp_max_check_bot_status');

