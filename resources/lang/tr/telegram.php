<?php

return [
    'missing_token'    => 'Telegram bot token\'u yapılandırılmamış. .env dosyanıza TELEGRAM_BOT_TOKEN ekleyin.',
    'missing_chat_id'  => 'Telegram chat_id belirtilmedi. Notifiable modelinizde routeNotificationForTelegram() metodunu uygulayın veya .env dosyanıza TELEGRAM_CHAT_ID ekleyin.',
    'api_error'        => 'Telegram API Hatası [:code]: :description',
    'rate_limited'     => 'Telegram hız sınırına ulaşıldı. :seconds saniye sonra tekrar deneniyor.',
    'max_retries'      => 'Telegram API çağrısında maksimum yeniden deneme sayısına ulaşıldı.',
    'send_success'     => 'Mesaj chat_id [:chat_id] adresine başarıyla gönderildi.',
    'bot_blocked'      => 'Bot kullanıcı tarafından engellendi.',
];
