/**
 * Node.js сервис для MAX бота
 * Обрабатывает long polling и отправку сообщений
 */

const http = require('http');
const https = require('https');
const url = require('url');
const querystring = require('querystring');

// Конфигурация
const CONFIG = {
    port: process.env.PORT || 3000,
    maxApiUrl: process.env.MAX_API_URL || 'https://api.max.com',
    botToken: process.env.MAX_BOT_TOKEN || '',
    pollingTimeout: 30,
    pollingLimit: 100
};

// Хранение маркера для long polling
let lastMarker = null;

/**
 * HTTP клиент для запросов к MAX API
 */
function makeRequest(options, data = null) {
    return new Promise((resolve, reject) => {
        const protocol = options.protocol === 'https:' ? https : http;
        
        const req = protocol.request(options, (res) => {
            let body = '';
            
            res.on('data', (chunk) => {
                body += chunk;
            });
            
            res.on('end', () => {
                try {
                    const parsed = JSON.parse(body);
                    resolve({ status: res.statusCode, data: parsed });
                } catch (e) {
                    resolve({ status: res.statusCode, data: body });
                }
            });
        });
        
        req.on('error', (error) => {
            reject(error);
        });
        
        if (data) {
            req.write(JSON.stringify(data));
        }
        
        req.end();
    });
}

/**
 * Получение обновлений через long polling
 */
async function getUpdates() {
    const params = {
        timeout: CONFIG.pollingTimeout,
        limit: CONFIG.pollingLimit,
        types: 'message_created,message_callback,bot_started'
    };
    
    if (lastMarker) {
        params.marker = lastMarker;
    }
    
    const queryString = querystring.stringify(params);
    const apiUrl = new URL(`${CONFIG.maxApiUrl}/updates?${queryString}`);
    
    const options = {
        protocol: apiUrl.protocol,
        hostname: apiUrl.hostname,
        port: apiUrl.port,
        path: apiUrl.pathname + apiUrl.search,
        method: 'GET',
        headers: {
            'Authorization': `Bearer ${CONFIG.botToken}`,
            'Content-Type': 'application/json'
        }
    };
    
    try {
        const response = await makeRequest(options);
        
        if (response.status === 200 && response.data.updates) {
            return response.data;
        }
        
        return { updates: [], marker: lastMarker };
    } catch (error) {
        console.error('Error getting updates:', error);
        return { updates: [], marker: lastMarker };
    }
}

/**
 * Отправка сообщения
 */
async function sendMessage(messageData) {
    const apiUrl = new URL(`${CONFIG.maxApiUrl}/messages`);
    
    const options = {
        protocol: apiUrl.protocol,
        hostname: apiUrl.hostname,
        port: apiUrl.port,
        path: apiUrl.pathname,
        method: 'POST',
        headers: {
            'Authorization': `Bearer ${CONFIG.botToken}`,
            'Content-Type': 'application/json'
        }
    };
    
    const payload = {
        text: messageData.text,
        format: messageData.format || 'plain'
    };
    
    // Добавление получателя
    if (messageData.user_id) {
        payload.user_id = messageData.user_id;
    } else if (messageData.chat_id) {
        payload.chat_id = messageData.chat_id;
    } else if (messageData.channel_id) {
        payload.channel_id = messageData.channel_id;
    }
    
    // Изображение
    if (messageData.image_url) {
        payload.image_url = messageData.image_url;
    }
    
    // Превью ссылок
    if (messageData.link_preview !== undefined) {
        payload.link_preview = messageData.link_preview;
    }
    
    // Клавиатура
    if (messageData.keyboard) {
        payload.keyboard = messageData.keyboard;
    }
    
    try {
        const response = await makeRequest(options, payload);
        
        if (response.status === 200 || response.status === 201) {
            return { success: true, data: response.data };
        } else {
            return { success: false, error: response.data };
        }
    } catch (error) {
        console.error('Error sending message:', error);
        return { success: false, error: error.message };
    }
}

/**
 * Отправка callback ответа
 */
async function sendCallbackAnswer(callbackId, text = null) {
    const apiUrl = new URL(`${CONFIG.maxApiUrl}/answers`);
    
    const options = {
        protocol: apiUrl.protocol,
        hostname: apiUrl.hostname,
        port: apiUrl.port,
        path: apiUrl.pathname,
        method: 'POST',
        headers: {
            'Authorization': `Bearer ${CONFIG.botToken}`,
            'Content-Type': 'application/json'
        }
    };
    
    const payload = {
        callback_id: callbackId
    };
    
    if (text) {
        payload.text = text;
    }
    
    try {
        const response = await makeRequest(options, payload);
        return response.status === 200 || response.status === 201;
    } catch (error) {
        console.error('Error sending callback answer:', error);
        return false;
    }
}

/**
 * Обработка обновлений
 */
async function processUpdates(updates) {
    for (const update of updates) {
        // Обновление маркера
        if (update.marker) {
            lastMarker = update.marker;
        }
        
        // Обработка сообщений
        if (update.type === 'message_created') {
            await handleMessage(update.message);
        }
        
        // Обработка callback
        if (update.type === 'message_callback') {
            await handleCallback(update.callback);
        }
        
        // Обработка старта бота
        if (update.type === 'bot_started') {
            await handleBotStarted(update.user);
        }
    }
}

/**
 * Обработка входящего сообщения
 */
async function handleMessage(message) {
    if (!message.text) {
        return;
    }
    
    const text = message.text.trim();
    const userId = message.user_id;
    const chatId = message.chat_id;
    
    // Обработка команд
    if (text.startsWith('/')) {
        const parts = text.split(' ');
        const command = parts[0].toLowerCase();
        const args = parts.slice(1);
        
        let responseText = '';
        
        switch (command) {
            case '/start':
                responseText = await handleCommandStart(userId, message.user);
                break;
            case '/subscribe':
                responseText = await handleCommandSubscribe(userId, args);
                break;
            case '/unsubscribe':
                responseText = await handleCommandUnsubscribe(userId, args);
                break;
            case '/status':
                responseText = await handleCommandStatus(userId);
                break;
            case '/help':
                responseText = await handleCommandHelp();
                break;
            default:
                responseText = 'Неизвестная команда. Используйте /help для справки.';
        }
        
        if (responseText) {
            await sendMessage({
                text: responseText,
                format: 'plain',
                user_id: userId,
                chat_id: chatId
            });
        }
    }
}

/**
 * Обработка callback
 */
async function handleCallback(callback) {
    const callbackId = callback.callback_id;
    const data = callback.data;
    const userId = callback.user_id;
    
    // Здесь можно обработать различные callback
    // Например, кнопки подписки/отписки
    
    await sendCallbackAnswer(callbackId, 'Обработано');
}

/**
 * Обработка старта бота
 */
async function handleBotStarted(user) {
    // Уведомление WordPress о новом пользователе
    // Можно отправить webhook в WordPress
    console.log('Bot started by user:', user.id);
}

/**
 * Обработка команды /start
 */
async function handleCommandStart(userId, userData) {
    // Отправка запроса в WordPress для обработки
    const wpResponse = await notifyWordPress('command', {
        command: 'start',
        user_id: userId,
        user_data: userData
    });
    
    return wpResponse.message || 'Добро пожаловать!';
}

/**
 * Обработка команды /subscribe
 */
async function handleCommandSubscribe(userId, args) {
    const wpResponse = await notifyWordPress('command', {
        command: 'subscribe',
        user_id: userId,
        args: args
    });
    
    return wpResponse.message || 'Подписка оформлена.';
}

/**
 * Обработка команды /unsubscribe
 */
async function handleCommandUnsubscribe(userId, args) {
    const wpResponse = await notifyWordPress('command', {
        command: 'unsubscribe',
        user_id: userId,
        args: args
    });
    
    return wpResponse.message || 'Подписка отменена.';
}

/**
 * Обработка команды /status
 */
async function handleCommandStatus(userId) {
    const wpResponse = await notifyWordPress('command', {
        command: 'status',
        user_id: userId
    });
    
    return wpResponse.message || 'Статус подписки.';
}

/**
 * Обработка команды /help
 */
async function handleCommandHelp() {
    return `Доступные команды:

/start - Регистрация и подписка
/subscribe - Подписаться на уведомления
/unsubscribe - Отписаться от уведомлений
/status - Показать текущие подписки
/help - Показать эту справку`;
}

/**
 * Уведомление WordPress о событии
 */
async function notifyWordPress(eventType, data) {
    // URL WordPress webhook (если настроен)
    const wpWebhookUrl = process.env.WP_WEBHOOK_URL;
    const botToken = CONFIG.botToken;
    
    if (!wpWebhookUrl) {
        // Если webhook не настроен, возвращаем дефолтный ответ
        return { message: 'Команда обработана' };
    }
    
    try {
        const webhookUrl = new URL(wpWebhookUrl);
        
        const options = {
            protocol: webhookUrl.protocol,
            hostname: webhookUrl.hostname,
            port: webhookUrl.port,
            path: webhookUrl.pathname,
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-MAX-Event': eventType,
                'X-MAX-Token': botToken
            }
        };
        
        const response = await makeRequest(options, data);
        
        if (response.status === 200) {
            return response.data;
        }
        
        return { message: 'Ошибка связи с WordPress' };
    } catch (error) {
        console.error('Error notifying WordPress:', error);
        return { message: 'Ошибка связи с WordPress' };
    }
}

/**
 * Основной цикл long polling
 */
async function pollingLoop() {
    console.log('Starting polling loop...');
    
    while (true) {
        try {
            const result = await getUpdates();
            
            if (result.updates && result.updates.length > 0) {
                await processUpdates(result.updates);
            }
            
            if (result.marker) {
                lastMarker = result.marker;
            }
        } catch (error) {
            console.error('Polling error:', error);
            // Пауза перед повтором
            await new Promise(resolve => setTimeout(resolve, 5000));
        }
    }
}

/**
 * HTTP сервер для API
 */
const server = http.createServer(async (req, res) => {
    const parsedUrl = url.parse(req.url, true);
    const path = parsedUrl.pathname;
    const method = req.method;
    
    // CORS заголовки
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    
    if (method === 'OPTIONS') {
        res.writeHead(200);
        res.end();
        return;
    }
    
    // Парсинг тела запроса
    let body = '';
    req.on('data', chunk => {
        body += chunk.toString();
    });
    
    req.on('end', async () => {
        try {
            // API: Отправка сообщения
            if (path === '/api/send' && method === 'POST') {
                const data = JSON.parse(body);
                
                // Проверка токена
                if (data.token !== CONFIG.botToken) {
                    res.writeHead(401, { 'Content-Type': 'application/json' });
                    res.end(JSON.stringify({ success: false, error: 'Invalid token' }));
                    return;
                }
                
                const result = await sendMessage(data);
                
                res.writeHead(200, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify(result));
                return;
            }
            
            // API: Callback ответ
            if (path === '/api/callback' && method === 'POST') {
                const data = JSON.parse(body);
                
                if (data.token !== CONFIG.botToken) {
                    res.writeHead(401, { 'Content-Type': 'application/json' });
                    res.end(JSON.stringify({ success: false, error: 'Invalid token' }));
                    return;
                }
                
                const result = await sendCallbackAnswer(data.callback_id, data.text);
                
                res.writeHead(200, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({ success: result }));
                return;
            }
            
            // API: Статус
            if (path === '/api/status' && method === 'GET') {
                const authHeader = req.headers.authorization;
                const token = authHeader ? authHeader.replace('Bearer ', '') : '';
                
                if (token !== CONFIG.botToken) {
                    res.writeHead(401, { 'Content-Type': 'application/json' });
                    res.end(JSON.stringify({ status: 'error', message: 'Invalid token' }));
                    return;
                }
                
                res.writeHead(200, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({
                    status: 'running',
                    message: 'Bot service is running',
                    info: {
                        last_marker: lastMarker,
                        polling_timeout: CONFIG.pollingTimeout
                    }
                }));
                return;
            }
            
            // 404
            res.writeHead(404, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify({ error: 'Not found' }));
            
        } catch (error) {
            console.error('Server error:', error);
            res.writeHead(500, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify({ error: error.message }));
        }
    });
});

// Запуск сервера
server.listen(CONFIG.port, () => {
    console.log(`MAX Bot service running on port ${CONFIG.port}`);
    console.log(`Bot Token: ${CONFIG.botToken ? 'Set' : 'Not set'}`);
    
    // Проверка токена
    if (!CONFIG.botToken) {
        console.warn('WARNING: MAX_BOT_TOKEN is not set!');
    }
    
    // Запуск polling
    pollingLoop();
});

// Обработка ошибок
process.on('unhandledRejection', (error) => {
    console.error('Unhandled rejection:', error);
});

process.on('SIGTERM', () => {
    console.log('SIGTERM received, shutting down...');
    server.close(() => {
        process.exit(0);
    });
});

