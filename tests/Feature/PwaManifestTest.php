<?php

it('serve o manifest do PWA a partir de config/pwa.php', function () {
    config([
        'pwa.name' => 'Sistema do Cliente',
        'pwa.short_name' => 'Cliente',
        'pwa.theme_color' => '#2563eb',
    ]);

    $this->get('/manifest.webmanifest')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJson([
            'name' => 'Sistema do Cliente',
            'short_name' => 'Cliente',
            'theme_color' => '#2563eb',
            'display' => 'standalone',
            'lang' => 'pt-BR',
        ])
        ->assertJsonCount(3, 'icons');
});

it('inclui o manifest e o theme-color nas páginas', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', escape: false)
        ->assertSee('name="theme-color"', escape: false);
});
