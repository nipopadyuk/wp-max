<?php
/**
 * Страница с инструкциями
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="wp-max-instructions">
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;" id="token">
            <h2><?php _e('1. Как получить токен бота MAX', 'wp-max'); ?></h2>
            
            <ol>
                <li>
                    <strong><?php _e('Войдите в MAX для партнёров', 'wp-max'); ?></strong>
                    <p><?php _e('Откройте сайт', 'wp-max'); ?> <a href="https://partners.max.ru" target="_blank">partners.max.ru</a> <?php _e('и войдите в свой аккаунт.', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Перейдите в раздел "Чаты" или "Боты"', 'wp-max'); ?></strong>
                    <p><?php _e('В меню найдите раздел для управления ботами.', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Создайте нового бота или выберите существующего', 'wp-max'); ?></strong>
                    <p><?php _e('Если у вас еще нет бота, создайте нового. Укажите название, описание и загрузите аватар.', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Откройте настройки бота', 'wp-max'); ?></strong>
                    <p><?php _e('Нажмите на бота, чтобы открыть его настройки.', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Перейдите в раздел "Интеграция" или "API"', 'wp-max'); ?></strong>
                    <p><?php _e('В настройках бота найдите раздел с интеграцией или API.', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Скопируйте токен бота', 'wp-max'); ?></strong>
                    <p><?php _e('Токен обычно выглядит как длинная строка символов. Скопируйте его полностью.', 'wp-max'); ?></p>
                    <p class="description" style="background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;">
                        <strong><?php _e('Важно:', 'wp-max'); ?></strong> <?php _e('Токен является секретным ключом. Не делитесь им с другими и не публикуйте в открытом доступе.', 'wp-max'); ?>
                    </p>
                </li>
                
                <li>
                    <strong><?php _e('Вставьте токен в настройки плагина', 'wp-max'); ?></strong>
                    <p><?php _e('Вернитесь в WordPress, перейдите в', 'wp-max'); ?> <a href="<?php echo admin_url('admin.php?page=wp-max'); ?>"><?php _e('MAX → Настройки', 'wp-max'); ?></a> <?php _e('и вставьте токен в поле "MAX Bot Token".', 'wp-max'); ?></p>
                </li>
            </ol>
            
            <p>
                <strong><?php _e('Дополнительная информация:', 'wp-max'); ?></strong><br>
                <?php _e('Подробная документация по созданию бота:', 'wp-max'); ?> 
                <a href="https://dev.max.ru/docs/chatbots/bots-coding/prepare" target="_blank">https://dev.max.ru/docs/chatbots/bots-coding/prepare</a>
            </p>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;" id="user-id">
            <h2><?php _e('2. Как получить User ID (ID пользователя)', 'wp-max'); ?></h2>
            
            <h3><?php _e('Способ 1: Через бота', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Напишите вашему боту любое сообщение в MAX.', 'wp-max'); ?></li>
                <li><?php _e('Бот получит ваше сообщение и сохранит ваш User ID.', 'wp-max'); ?></li>
                <li><?php _e('Перейдите в', 'wp-max'); ?> <a href="<?php echo admin_url('admin.php?page=wp-max-subscribers'); ?>"><?php _e('MAX → Подписчики', 'wp-max'); ?></a> <?php _e('в WordPress.', 'wp-max'); ?></li>
                <li><?php _e('Найдите себя в списке подписчиков и скопируйте User ID.', 'wp-max'); ?></li>
            </ol>
            
            <h3><?php _e('Способ 2: Через API MAX', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Откройте MAX и найдите вашего бота.', 'wp-max'); ?></li>
                <li><?php _e('Отправьте команду', 'wp-max'); ?> <code>/start</code> <?php _e('боту.', 'wp-max'); ?></li>
                <li><?php _e('В ответе бота или в настройках профиля может быть указан ваш User ID.', 'wp-max'); ?></li>
            </ol>
            
            <h3><?php _e('Способ 3: Через разработчика MAX', 'wp-max'); ?></h3>
            <p><?php _e('Если у вас есть доступ к API MAX или инструментам разработчика, вы можете получить User ID через запрос к API.', 'wp-max'); ?></p>
            
            <p class="description" style="background: #d1ecf1; padding: 10px; border-left: 4px solid #0c5460;">
                <strong><?php _e('Примечание:', 'wp-max'); ?></strong> <?php _e('User ID нужен для отправки вам уведомлений об ошибках. Это необязательное поле, но рекомендуется его указать.', 'wp-max'); ?>
            </p>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;" id="chat-id">
            <h2><?php _e('3. Как получить Chat ID (ID чата)', 'wp-max'); ?></h2>
            
            <h3><?php _e('Способ 1: Через бота в чате', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Добавьте вашего бота в групповой чат в MAX.', 'wp-max'); ?></li>
                <li><?php _e('Напишите боту любое сообщение в этом чате.', 'wp-max'); ?></li>
                <li><?php _e('Бот получит сообщение с информацией о чате.', 'wp-max'); ?></li>
                <li><?php _e('Проверьте логи в', 'wp-max'); ?> <a href="<?php echo admin_url('admin.php?page=wp-max-logs'); ?>"><?php _e('MAX → Журналы', 'wp-max'); ?></a> <?php _e('— там может быть указан Chat ID.', 'wp-max'); ?></li>
            </ol>
            
            <h3><?php _e('Способ 2: Через API MAX', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Используйте API MAX для получения списка чатов.', 'wp-max'); ?></li>
                <li><?php _e('Chat ID обычно находится в ответе API при получении информации о чате.', 'wp-max'); ?></li>
            </ol>
            
            <h3><?php _e('Способ 3: Через настройки чата', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Откройте настройки группового чата в MAX.', 'wp-max'); ?></li>
                <li><?php _e('В разделе "Информация" или "О чате" может быть указан Chat ID.', 'wp-max'); ?></li>
            </ol>
            
            <p class="description" style="background: #d1ecf1; padding: 10px; border-left: 4px solid #0c5460;">
                <strong><?php _e('Примечание:', 'wp-max'); ?></strong> <?php _e('Chat ID используется для отправки сообщений в групповые чаты. Это необязательное поле, если вы используете каналы.', 'wp-max'); ?>
            </p>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;" id="channel-id">
            <h2><?php _e('4. Как получить Channel ID (ID канала)', 'wp-max'); ?></h2>
            
            <h3><?php _e('Способ 1: Через настройки канала', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Откройте ваш канал в MAX.', 'wp-max'); ?></li>
                <li><?php _e('Перейдите в настройки канала (обычно через меню канала).', 'wp-max'); ?></li>
                <li><?php _e('В разделе "Информация" или "О канале" найдите Channel ID.', 'wp-max'); ?></li>
                <li><?php _e('Скопируйте Channel ID.', 'wp-max'); ?></li>
            </ol>
            
            <h3><?php _e('Способ 2: Через API MAX', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Используйте API MAX для получения списка каналов.', 'wp-max'); ?></li>
                <li><?php _e('Channel ID находится в ответе API при получении информации о канале.', 'wp-max'); ?></li>
            </ol>
            
            <h3><?php _e('Способ 3: Через URL канала', 'wp-max'); ?></h3>
            <ol>
                <li><?php _e('Откройте канал в MAX.', 'wp-max'); ?></li>
                <li><?php _e('Посмотрите на URL в адресной строке браузера.', 'wp-max'); ?></li>
                <li><?php _e('Channel ID может быть частью URL (например: max.ru/channel/12345, где 12345 — это Channel ID).', 'wp-max'); ?></li>
            </ol>
            
            <p class="description" style="background: #d4edda; padding: 10px; border-left: 4px solid #28a745;">
                <strong><?php _e('Рекомендация:', 'wp-max'); ?></strong> <?php _e('Каналы лучше подходят для публикации постов, так как они предназначены для широкой аудитории. Если указан Channel ID, он будет использоваться вместо Chat ID.', 'wp-max'); ?>
            </p>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('5. Настройка API URL', 'wp-max'); ?></h2>
            
            <p><?php _e('По умолчанию используется URL:', 'wp-max'); ?> <code>https://api.max.com</code></p>
            
            <p><?php _e('Обычно менять этот параметр не требуется. Используйте другой URL только если:', 'wp-max'); ?></p>
            <ul>
                <li><?php _e('MAX предоставил вам специальный URL для API', 'wp-max'); ?></li>
                <li><?php _e('Вы используете тестовое окружение', 'wp-max'); ?></li>
                <li><?php _e('У вас есть корпоративная версия MAX с собственным API', 'wp-max'); ?></li>
            </ul>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('6. Настройка интервала опроса', 'wp-max'); ?></h2>
            
            <p><?php _e('Интервал опроса определяет, как часто плагин будет проверять новые сообщения и команды от пользователей MAX.', 'wp-max'); ?></p>
            
            <ul>
                <li><strong><?php _e('1 минута', 'wp-max'); ?></strong> — <?php _e('быстрая обработка команд, но больше нагрузка на сервер', 'wp-max'); ?></li>
                <li><strong><?php _e('3-5 минут', 'wp-max'); ?></strong> — <?php _e('оптимальный баланс между скоростью и нагрузкой (рекомендуется)', 'wp-max'); ?></li>
                <li><strong><?php _e('10-15 минут', 'wp-max'); ?></strong> — <?php _e('меньше нагрузка, но команды обрабатываются с задержкой', 'wp-max'); ?></li>
            </ul>
            
            <p class="description" style="background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;">
                <strong><?php _e('Важно:', 'wp-max'); ?></strong> <?php _e('Интервал опроса влияет на скорость обработки команд. Если пользователи жалуются на медленные ответы бота, уменьшите интервал.', 'wp-max'); ?>
            </p>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('7. Проверка работы плагина', 'wp-max'); ?></h2>
            
            <ol>
                <li>
                    <strong><?php _e('Проверьте статус бота', 'wp-max'); ?></strong>
                    <p><?php _e('Перейдите в', 'wp-max'); ?> <a href="<?php echo admin_url('admin.php?page=wp-max'); ?>"><?php _e('MAX → Настройки', 'wp-max'); ?></a> <?php _e('и нажмите кнопку "Проверить статус". Должно отобразиться "Бот работает. Токен валиден."', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Отправьте тестовое сообщение', 'wp-max'); ?></strong>
                    <p><?php _e('Перейдите в', 'wp-max'); ?> <a href="<?php echo admin_url('admin.php?page=wp-max-test'); ?>"><?php _e('MAX → Тестирование', 'wp-max'); ?></a> <?php _e('и отправьте тестовое сообщение себе или в чат/канал.', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Проверьте команды бота', 'wp-max'); ?></strong>
                    <p><?php _e('Откройте MAX, найдите вашего бота и отправьте команду', 'wp-max'); ?> <code>/start</code>. <?php _e('Бот должен ответить приветственным сообщением.', 'wp-max'); ?></p>
                </li>
                
                <li>
                    <strong><?php _e('Проверьте логи', 'wp-max'); ?></strong>
                    <p><?php _e('Перейдите в', 'wp-max'); ?> <a href="<?php echo admin_url('admin.php?page=wp-max-logs'); ?>"><?php _e('MAX → Журналы', 'wp-max'); ?></a> <?php _e('и убедитесь, что операции логируются без ошибок.', 'wp-max'); ?></p>
                </li>
            </ol>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;" id="templates">
            <h2><?php _e('8. Шаблоны сообщений с макросами (PRO)', 'wp-max'); ?></h2>
            
            <?php if (WP_MAX_Pro_Features::is_feature_available('message_templates')): ?>
            
            <p><?php _e('В PRO версии вы можете использовать шаблоны с макросами для настройки формата сообщений.', 'wp-max'); ?></p>
            
            <h3><?php _e('Доступные макросы:', 'wp-max'); ?></h3>
            <table class="widefat">
                <thead>
                    <tr>
                        <th><?php _e('Макрос', 'wp-max'); ?></th>
                        <th><?php _e('Описание', 'wp-max'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>{title}</code> или <code>{post_title}</code></td>
                        <td><?php _e('Заголовок поста', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{excerpt}</code> или <code>{post_excerpt}</code></td>
                        <td><?php _e('Краткое описание поста', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{url}</code> или <code>{full_url}</code></td>
                        <td><?php _e('Ссылка на пост', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{author}</code> или <code>{author_name}</code></td>
                        <td><?php _e('Имя автора', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{date}</code> или <code>{post_date}</code></td>
                        <td><?php _e('Дата публикации', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{time}</code> или <code>{post_time}</code></td>
                        <td><?php _e('Время публикации', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{categories}</code></td>
                        <td><?php _e('Список категорий через запятую', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{tags}</code></td>
                        <td><?php _e('Список тегов через запятую', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{site_name}</code></td>
                        <td><?php _e('Название сайта', 'wp-max'); ?></td>
                    </tr>
                    <tr>
                        <td><code>{site_url}</code></td>
                        <td><?php _e('URL сайта', 'wp-max'); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <h3><?php _e('Условные блоки:', 'wp-max'); ?></h3>
            <ul>
                <li><code>{if_has_category}...{/if_has_category}</code> - <?php _e('Показать содержимое только если у поста есть категории', 'wp-max'); ?></li>
                <li><code>{if_has_tag}...{/if_has_tag}</code> - <?php _e('Показать содержимое только если у поста есть теги', 'wp-max'); ?></li>
                <li><code>{if_has_excerpt}...{/if_has_excerpt}</code> - <?php _e('Показать содержимое только если есть excerpt', 'wp-max'); ?></li>
                <li><code>{if_has_image}...{/if_has_image}</code> - <?php _e('Показать содержимое только если есть изображение', 'wp-max'); ?></li>
            </ul>
            
            <h3><?php _e('Пример шаблона:', 'wp-max'); ?></h3>
            <pre style="background: #f5f5f5; padding: 15px; border-radius: 4px;">{title}

{if_has_excerpt}{excerpt}
{/if_has_excerpt}

{if_has_category}📁 {categories}
{/if_has_category}

{if_has_tag}🏷️ {tags}
{/if_has_tag}

👤 {author} | 📅 {date}

{url}</pre>
            
            <?php else: ?>
            <p><?php echo WP_MAX_Pro_Features::get_pro_message('message_templates'); ?></p>
            <p>
                <a href="<?php echo admin_url('admin.php?page=wp-max-license'); ?>" class="button button-primary">
                    <?php _e('Активировать PRO', 'wp-max'); ?>
                </a>
            </p>
            <?php endif; ?>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0;">
            <h2><?php _e('9. Полезные ссылки', 'wp-max'); ?></h2>
            
            <ul>
                <li>
                    <a href="https://dev.max.ru/docs/chatbots/bots-coding/prepare" target="_blank">
                        <?php _e('Документация: Подготовка к разработке бота', 'wp-max'); ?>
                    </a>
                </li>
                <li>
                    <a href="https://dev.max.ru/docs/chatbots/bots-coding/hellobot/js" target="_blank">
                        <?php _e('Документация: Пример бота на JavaScript', 'wp-max'); ?>
                    </a>
                </li>
                <li>
                    <a href="https://dev.max.ru/docs/chatbots/bots-coding/library/js" target="_blank">
                        <?php _e('Документация: Библиотека для работы с API (JS)', 'wp-max'); ?>
                    </a>
                </li>
                <li>
                    <a href="https://partners.max.ru" target="_blank">
                        <?php _e('MAX для партнёров', 'wp-max'); ?>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="card" style="max-width: 1200px; margin: 20px 0; background: #f8f9fa;">
            <h2><?php _e('Нужна помощь?', 'wp-max'); ?></h2>
            <p><?php _e('Если у вас возникли проблемы:', 'wp-max'); ?></p>
            <ol>
                <li><?php _e('Проверьте логи в разделе', 'wp-max'); ?> <a href="<?php echo admin_url('admin.php?page=wp-max-logs'); ?>"><?php _e('MAX → Журналы', 'wp-max'); ?></a></li>
                <li><?php _e('Убедитесь, что токен указан правильно', 'wp-max'); ?></li>
                <li><?php _e('Проверьте, что WordPress cron работает (для обработки команд)', 'wp-max'); ?></li>
                <li><?php _e('Обратитесь к документации MAX API', 'wp-max'); ?></li>
            </ol>
        </div>
        
    </div>
</div>

<style>
.wp-max-instructions .card {
    background: #fff;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
    padding: 20px;
}

.wp-max-instructions .card h2 {
    margin-top: 0;
    padding-bottom: 10px;
    border-bottom: 2px solid #2271b1;
}

.wp-max-instructions .card h3 {
    margin-top: 20px;
    color: #2271b1;
}

.wp-max-instructions .card ol,
.wp-max-instructions .card ul {
    margin-left: 20px;
}

.wp-max-instructions .card li {
    margin-bottom: 10px;
}

.wp-max-instructions .card code {
    background: #f0f0f1;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: monospace;
}

.wp-max-instructions .card a {
    color: #2271b1;
    text-decoration: none;
}

.wp-max-instructions .card a:hover {
    text-decoration: underline;
}
</style>

