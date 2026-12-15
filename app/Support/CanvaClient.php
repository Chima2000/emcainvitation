<?php

namespace App\Support;

use App\Exceptions\CanvaException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CanvaClient
{
    public const int TimeoutSeconds = 20;

    public const int ConnectTimeoutSeconds = 5;

    public const string AuthorizeUrl = 'https://www.canva.com/api/oauth/authorize';

    public const string TokenUrl = 'https://api.canva.com/auth/v1/oauth/token';

    public const string ApiBase = 'https://api.canva.com/rest/v1';

    public function isConfigured(): bool
    {
        return filled(config('services.canva.client_id'))
            && filled(config('services.canva.client_secret'))
            && filled($this->redirectUri());
    }

    public function scopes(): string
    {
        return trim((string) config(
            'services.canva.scopes',
            'design:content:write design:content:read design:meta:read asset:write'
        ));
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('services.canva.redirect_uri'));

        if ($configured !== '') {
            return $configured;
        }

        return rtrim((string) config('app.url'), '/').'/auth/canva/callback';
    }

    /**
     * @return array{verifier: string, challenge: string}
     */
    public function pkcePair(): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');

        return [
            'verifier' => $verifier,
            'challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ];
    }

    public function authorizationUrl(string $codeChallenge, string $state): string
    {
        $this->ensureConfigured();

        return self::AuthorizeUrl.'?'.http_build_query([
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'scope' => $this->scopes(),
            'response_type' => 'code',
            'client_id' => config('services.canva.client_id'),
            'state' => $state,
            'redirect_uri' => $this->redirectUri(),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array{access_token: string, refresh_token: string, expires_in: int, token_type: string, scope?: string}
     */
    public function exchangeAuthorizationCode(string $code, string $codeVerifier): array
    {
        return $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code_verifier' => $codeVerifier,
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
        ]);
    }

    /**
     * @return array{access_token: string, refresh_token: string, expires_in: int, token_type: string, scope?: string}
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        return $this->tokenRequest([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);
    }

    /**
     * Upload an image into the user's Canva asset library and return the asset id.
     */
    public function uploadAsset(string $accessToken, string $bytes, string $filename): string
    {
        $name = Str::limit(basename($filename) ?: 'invitation-card.png', 50, '');

        try {
            $create = Http::baseUrl(self::ApiBase)
                ->timeout(self::TimeoutSeconds)
                ->connectTimeout(self::ConnectTimeoutSeconds)
                ->withToken($accessToken)
                ->acceptJson()
                ->withBody($bytes, 'application/octet-stream')
                ->withHeaders([
                    'Asset-Upload-Metadata' => json_encode([
                        'name_base64' => base64_encode($name),
                    ], JSON_THROW_ON_ERROR),
                ])
                ->post('/asset-uploads');
        } catch (ConnectionException $exception) {
            throw CanvaException::requestFailed($exception->getMessage());
        }

        if (! $create->successful()) {
            throw CanvaException::requestFailed($create->json('message') ?? '');
        }

        $status = (string) $create->json('job.status');
        $jobId = $create->json('job.id');
        $assetId = $create->json('job.asset.id');

        for ($attempt = 0; $attempt < 12 && $status !== 'success'; $attempt++) {
            if ($status === 'failed') {
                throw CanvaException::requestFailed((string) ($create->json('job.error.message') ?? ''));
            }

            if (! is_string($jobId) || $jobId === '') {
                throw CanvaException::requestFailed();
            }

            if ($attempt > 0 || $status === 'in_progress') {
                if ($attempt > 0) {
                    usleep(400_000);
                }

                $job = $this->api($accessToken)->get('/asset-uploads/'.$jobId);

                if (! $job->successful()) {
                    throw CanvaException::requestFailed($job->json('message') ?? '');
                }

                $status = (string) $job->json('job.status');
                $assetId = $job->json('job.asset.id');

                if ($status === 'failed') {
                    throw CanvaException::requestFailed((string) ($job->json('job.error.message') ?? ''));
                }
            }
        }

        if ($status !== 'success' || ! is_string($assetId) || $assetId === '') {
            throw CanvaException::requestFailed(__('The Canva upload did not finish in time.'));
        }

        return $assetId;
    }

    /**
     * @return array{id: string, title?: string, urls: array{edit_url: string, view_url: string}}
     */
    public function createDesign(string $accessToken, string $title, ?string $assetId = null): array
    {
        $payload = [
            'design_type' => [
                'type' => 'custom',
                'width' => (int) config('services.canva.design_width', 1080),
                'height' => (int) config('services.canva.design_height', 1520),
            ],
            'title' => Str::limit($title, 255, ''),
        ];

        if (filled($assetId)) {
            $payload['asset_id'] = $assetId;
        }

        $response = $this->api($accessToken)->post('/designs', $payload);

        if (! $response->successful()) {
            throw CanvaException::requestFailed($response->json('message') ?? '');
        }

        $design = $response->json('design');

        if (! is_array($design) || ! filled($design['id'] ?? null) || ! filled($design['urls']['edit_url'] ?? null)) {
            throw CanvaException::requestFailed();
        }

        return $design;
    }

    /**
     * @return array{id: string, title?: string, urls: array{edit_url: string, view_url: string}}
     */
    public function getDesign(string $accessToken, string $designId): array
    {
        $response = $this->api($accessToken)->get('/designs/'.$designId);

        if (! $response->successful()) {
            throw CanvaException::requestFailed($response->json('message') ?? '');
        }

        $design = $response->json('design') ?? $response->json();

        if (! is_array($design) || ! filled($design['id'] ?? null) || ! filled($design['urls']['edit_url'] ?? null)) {
            throw CanvaException::requestFailed();
        }

        return $design;
    }

    public function editUrlWithReturn(string $editUrl, string $correlationState): string
    {
        // Prefer Canva's target_state deep link when return navigation is enabled.
        // If the portal Return URL is missing, the plain edit URL still opens the editor.
        if (! config('services.canva.return_navigation', true)) {
            return $editUrl;
        }

        $targetState = rtrim(strtr(base64_encode(json_encode([
            'schema' => 'v1',
            'return_navigation' => [
                'correlation_state' => $correlationState,
            ],
        ], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        $separator = str_contains($editUrl, '?') ? '&' : '?';

        return $editUrl.$separator.http_build_query([
            'target_state' => $targetState,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Export the first page as PNG and return the raw image bytes.
     */
    public function exportPng(string $accessToken, string $designId): string
    {
        $create = $this->api($accessToken)->post('/exports', [
            'design_id' => $designId,
            'format' => [
                'type' => 'png',
                'width' => (int) config('services.canva.design_width', 1080),
            ],
        ]);

        if (! $create->successful()) {
            throw CanvaException::requestFailed($create->json('message') ?? '');
        }

        $status = (string) $create->json('job.status');
        $urls = $create->json('job.urls') ?? [];
        $jobId = $create->json('job.id');

        for ($attempt = 0; $attempt < 12 && $status !== 'success'; $attempt++) {
            if ($status === 'failed') {
                throw CanvaException::requestFailed((string) ($create->json('job.error.message') ?? ''));
            }

            if (! is_string($jobId) || $jobId === '') {
                throw CanvaException::requestFailed();
            }

            if ($attempt > 0 || $status === 'in_progress') {
                if ($attempt > 0) {
                    usleep(400_000);
                }

                $job = $this->api($accessToken)->get('/exports/'.$jobId);

                if (! $job->successful()) {
                    throw CanvaException::requestFailed($job->json('message') ?? '');
                }

                $status = (string) $job->json('job.status');
                $urls = $job->json('job.urls') ?? [];

                if ($status === 'failed') {
                    throw CanvaException::requestFailed((string) ($job->json('job.error.message') ?? ''));
                }
            }
        }

        if ($status !== 'success' || ! is_array($urls) || $urls === []) {
            throw CanvaException::requestFailed(__('The Canva export did not finish in time.'));
        }

        $downloadUrl = $urls[0] ?? null;

        if (! is_string($downloadUrl) || $downloadUrl === '') {
            throw CanvaException::requestFailed();
        }

        try {
            $file = Http::timeout(self::TimeoutSeconds)
                ->connectTimeout(self::ConnectTimeoutSeconds)
                ->get($downloadUrl);
        } catch (ConnectionException $exception) {
            throw CanvaException::requestFailed($exception->getMessage());
        }

        if (! $file->successful() || $file->body() === '') {
            throw CanvaException::requestFailed();
        }

        return $file->body();
    }

    /**
     * @param  array<string, string>  $body
     * @return array{access_token: string, refresh_token: string, expires_in: int, token_type: string, scope?: string}
     */
    private function tokenRequest(array $body): array
    {
        $this->ensureConfigured();

        try {
            $response = Http::asForm()
                ->timeout(self::TimeoutSeconds)
                ->connectTimeout(self::ConnectTimeoutSeconds)
                ->withBasicAuth(
                    (string) config('services.canva.client_id'),
                    (string) config('services.canva.client_secret'),
                )
                ->post(self::TokenUrl, $body);
        } catch (ConnectionException $exception) {
            throw CanvaException::requestFailed($exception->getMessage());
        }

        if (! $response->successful()) {
            throw CanvaException::requestFailed($response->json('message') ?? '');
        }

        $payload = $response->json();

        if (! is_array($payload) || ! filled($payload['access_token'] ?? null)) {
            throw CanvaException::requestFailed();
        }

        return $payload;
    }

    private function api(string $accessToken): PendingRequest
    {
        return Http::baseUrl(self::ApiBase)
            ->timeout(self::TimeoutSeconds)
            ->connectTimeout(self::ConnectTimeoutSeconds)
            ->withToken($accessToken)
            ->acceptJson()
            ->asJson();
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw CanvaException::notConfigured();
        }
    }
}
