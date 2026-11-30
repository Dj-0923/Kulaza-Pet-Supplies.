<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

test('gmail API transport exchanges the refresh token and sends a raw email', function () {
    config([
        'mail.default' => 'gmail_api',
        'mail.mailers.gmail_api.transport' => 'gmail_api',
        'mail.from.address' => 'sender@gmail.com',
        'mail.from.name' => 'Kulaza Pet Supplies',
        'services.gmail.client_id' => 'test-client-id',
        'services.gmail.client_secret' => 'test-client-secret',
        'services.gmail.refresh_token' => 'test-refresh-token',
        'services.gmail.from_address' => 'sender@gmail.com',
    ]);

    $rawMessage = null;

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'test-access-token',
            'expires_in' => 3600,
        ]),
        'https://gmail.googleapis.com/gmail/v1/users/me/messages/send' => function (Request $request) use (&$rawMessage) {
            $rawMessage = $request->data()['raw'] ?? null;

            return Http::response(['id' => 'gmail-message-id']);
        },
    ]);

    Mail::purge('gmail_api');
    Mail::raw('Welcome to Kulaza.', function ($message) {
        $message->to('staff@gmail.com')->subject('Staff account setup');
    });

    Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/token'
        && ($request->data()['refresh_token'] ?? null) === 'test-refresh-token'
        && ($request->data()['grant_type'] ?? null) === 'refresh_token');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send'
        && $request->hasHeader('Authorization', 'Bearer test-access-token'));

    expect($rawMessage)->toBeString();

    $encoded = strtr($rawMessage, '-_', '+/');
    $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
    $decodedMessage = base64_decode($encoded, true);

    expect($decodedMessage)
        ->toContain('To: staff@gmail.com')
        ->toContain('Subject: Staff account setup')
        ->toContain('Welcome to Kulaza.');
});
