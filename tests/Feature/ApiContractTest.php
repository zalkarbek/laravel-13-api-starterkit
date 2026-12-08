<?php

test('unknown API routes return the same JSON error format', function (string $path) {
    $this->get($path)
        ->assertNotFound()
        ->assertExactJson(['error' => ['code' => 'not_found', 'message' => 'Not Found']]);
})->with(['/api', '/api/unknown']);

test('method errors preserve the allowed methods header', function () {
    $this->post('/api/me')
        ->assertStatus(405)
        ->assertHeader('Allow')
        ->assertJsonPath('error.code', 'method_not_allowed');
});

test('API CORS allows only configured origins', function () {
    config(['cors.allowed_origins' => ['https://app.example.com']]);

    $preflight = [
        'Access-Control-Request-Method' => 'PATCH',
        'Access-Control-Request-Headers' => 'authorization, content-type',
    ];

    $this->options('/api/me', [], ['Origin' => 'https://app.example.com', ...$preflight])
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'https://app.example.com');

    $untrustedOrigin = 'https://other.example.com';
    $response = $this->options('/api/me', [], ['Origin' => $untrustedOrigin, ...$preflight]);
    $allowedOrigin = $response->headers->get('Access-Control-Allow-Origin');

    expect($allowedOrigin)->not->toBe($untrustedOrigin)
        ->and($allowedOrigin)->not->toBe('*');
});
