<?php

namespace OzkanOzcan\LaravelTelegram\Webhook;

/**
 * Names which optional field of an Update is set. Unknown is an update type
 * this package does not model (the full payload is still available as Update::$raw).
 */
enum UpdateKind: string
{
    case Unknown           = '';
    case Message           = 'message';
    case EditedMessage     = 'edited_message';
    case ChannelPost       = 'channel_post';
    case EditedChannelPost = 'edited_channel_post';
    case CallbackQuery     = 'callback_query';
    case MyChatMember      = 'my_chat_member';
}
