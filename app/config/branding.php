<?php

return [
    'name' => env('BRAND_NAME', env('APP_NAME', 'Panel')),
    'tagline' => env('BRAND_TAGLINE', 'Gestiona clientes, pedidos y mensajes desde un unico panel.'),
    'logo' => env('BRAND_LOGO'),
    'primary_color' => env('BRAND_PRIMARY_COLOR', '#0f172a'),
    'support_text' => env('BRAND_SUPPORT_TEXT', 'Personaliza este acceso con las variables BRAND_NAME, BRAND_TAGLINE, BRAND_LOGO y BRAND_PRIMARY_COLOR.'),
];
