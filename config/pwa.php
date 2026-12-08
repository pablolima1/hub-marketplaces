<?php

/*
|--------------------------------------------------------------------------
| PWA (aplicativo instalável no celular)
|--------------------------------------------------------------------------
|
| O manifest é servido em /manifest.webmanifest a partir destes valores,
| então trocar nome/cores por cliente não exige novo build do front.
| Ícones: public/icons/icon-192.png, icon-512.png e icon-maskable-512.png.
|
*/

return [

    'name' => env('PWA_NAME', env('APP_NAME', 'Hub Marketplaces')),

    // Nome exibido abaixo do ícone na tela inicial (até ~12 caracteres).
    'short_name' => env('PWA_SHORT_NAME', env('APP_NAME', 'Hub Marketplaces')),

    'description' => env('PWA_DESCRIPTION', ''),

    // Cor da barra do navegador/status bar. Use a cor primária do tema (hex).
    'theme_color' => env('PWA_THEME_COLOR', '#171717'),

    // Cor da splash screen ao abrir o app instalado.
    'background_color' => env('PWA_BACKGROUND_COLOR', '#ffffff'),

    // Página aberta ao tocar no ícone do app.
    'start_url' => env('PWA_START_URL', '/dashboard'),

];
