<?php

namespace App\Mail\Transport;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

class GmailApiTransport extends AbstractTransport
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SEND_URL = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';

    public static function isConfigured(): bool
    {
        return config('mail.default') === 'gmail_api'
            && filled(config('services.gmail.client_id'))
            && filled(config('services.gmail.client_secret'))
            && filled(config('services.gmail.refresh_token'))
            && filter_var(config('services.gmail.from_address'), FILTER_VALIDATE_EMAIL) !== false;
    }

    protected function doSend(SentMessage $message): void
    {
        if (! self::isConfigured()) {
            throw new TransportException('Gmail API OAuth settings are incomplete.');
        }

        $tokenResponse = $this->post(self::TOKEN_URL, [
            'client_id' => config('services.gmail.client_id'),
            'client_secret' => config('services.gmail.client_secret'),
            'refresh_token' => config('services.gmail.refresh_token'),
            'grant_type' => 'refresh_token',
        ], true);
        $this->throwIfFailed($tokenResponse, 'Google OAuth token request');

        $accessToken = $tokenResponse->json('access_token');
        if (! \is_string($accessToken) || $accessToken === '') {
            throw new TransportException('Google OAuth did not return an access token.');
        }

        $rawMessage = rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=');
        $sendResponse = $this->post(self::SEND_URL, ['raw' => $rawMessage], false, $accessToken);
        $this->throwIfFailed($sendResponse, 'Gmail API send request');
    }

    public function __toString(): string
    {
        return 'gmail-api';
    }

    private function post(string $url, array $data, bool $formEncoded, ?string $accessToken = null): Response
    {
        try {
            $request = Http::timeout(15)->acceptJson();

            if ($accessToken !== null) {
                $request = $request->withToken($accessToken);
            }

            if ($formEncoded) {
                $request = $request->asForm();
            }

            return $request->post($url, $data);
        } catch (ConnectionException $exception) {
            throw new TransportException('Could not connect to the Google Gmail API.', 0, $exception);
        }
    }

    private function throwIfFailed(Response $response, string $operation): void
    {
        if ($response->successful()) {
            return;
        }

        $error = data_get($response->json(), 'error_description')
            ?? data_get($response->json(), 'error.message')
            ?? data_get($response->json(), 'error')
            ?? 'Unknown error';

        throw new TransportException(\sprintf(
            '%s failed (HTTP %d): %s',
            $operation,
            $response->status(),
            \is_scalar($error) ? (string) $error : 'Unknown error'
        ));
    }
}
