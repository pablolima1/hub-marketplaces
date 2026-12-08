<?php

it('redireciona HTTP para HTTPS em produção', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('http://localhost/login')
        ->assertStatus(301)
        ->assertRedirect('https://localhost/login');
});

it('não redireciona fora de produção', function () {
    $this->get('http://localhost/login')->assertOk();
});
