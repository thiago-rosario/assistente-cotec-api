<?php

return [
    'message_sender' => env('WHATSAPP_MESSAGE_SENDER', 'editacodigo'),
    'incoming_idempotency_ttl' => (int) env('WHATSAPP_INCOMING_IDEMPOTENCY_TTL', 86400),
];
