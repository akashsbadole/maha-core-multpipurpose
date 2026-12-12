<?php

return [
    // Name + language of the approved Meta template used for payment reminders.
    'template' => env('WHATSAPP_TEMPLATE', 'payment_reminder'),
    'language' => env('WHATSAPP_TEMPLATE_LANG', 'mr'),
];
