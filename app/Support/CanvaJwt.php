<?php

namespace App\Support;

use App\Exceptions\CanvaException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class CanvaJwt
{
    public const string KeysUrl = 'https://api.canva.com/rest/v1/connect/keys';

    /**
     * @return array{design_id: string, correlation_state: string, sub: string, team_id: string}
     */
    public function verifyReturnToken(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw CanvaException::requestFailed(__('The Canva return token is invalid.'));
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = $this->jsonSegment($encodedHeader);
        $payload = $this->jsonSegment($encodedPayload);

        if (($header['alg'] ?? null) !== 'RS256' || ! filled($header['kid'] ?? null)) {
            throw CanvaException::requestFailed(__('The Canva return token is invalid.'));
        }

        $key = $this->publicKeyFor((string) $header['kid']);

        $signature = $this->base64UrlDecode($encodedSignature);
        $valid = openssl_verify(
            $encodedHeader.'.'.$encodedPayload,
            $signature,
            $key,
            OPENSSL_ALGO_SHA256
        );

        if ($valid !== 1) {
            throw CanvaException::requestFailed(__('The Canva return token could not be verified.'));
        }

        $clientId = (string) config('services.canva.client_id');

        if (($payload['aud'] ?? null) !== $clientId) {
            throw CanvaException::requestFailed(__('The Canva return token is for another app.'));
        }

        if (($payload['type'] ?? null) !== 'rti') {
            throw CanvaException::requestFailed(__('The Canva return token is invalid.'));
        }

        if (! filled($payload['exp'] ?? null) || (int) $payload['exp'] < time()) {
            throw CanvaException::requestFailed(__('The Canva return token has expired.'));
        }

        if (! filled($payload['design_id'] ?? null) || ! filled($payload['correlation_state'] ?? null)) {
            throw CanvaException::requestFailed(__('The Canva return token is missing design details.'));
        }

        return [
            'design_id' => (string) $payload['design_id'],
            'correlation_state' => (string) $payload['correlation_state'],
            'sub' => (string) ($payload['sub'] ?? ''),
            'team_id' => (string) ($payload['team_id'] ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonSegment(string $segment): array
    {
        $json = $this->base64UrlDecode($segment);
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            throw CanvaException::requestFailed(__('The Canva return token is invalid.'));
        }

        return $decoded;
    }

    private function publicKeyFor(string $kid): \OpenSSLAsymmetricKey
    {
        try {
            $response = Http::timeout(CanvaClient::TimeoutSeconds)
                ->connectTimeout(CanvaClient::ConnectTimeoutSeconds)
                ->acceptJson()
                ->get(self::KeysUrl);
        } catch (ConnectionException $exception) {
            throw CanvaException::requestFailed($exception->getMessage());
        }

        if (! $response->successful()) {
            throw CanvaException::requestFailed();
        }

        foreach ($response->json('keys') ?? [] as $key) {
            if (! is_array($key) || ($key['kid'] ?? null) !== $kid || ($key['kty'] ?? null) !== 'RSA') {
                continue;
            }

            $pem = $this->jwkToPem((string) ($key['n'] ?? ''), (string) ($key['e'] ?? ''));
            $publicKey = openssl_pkey_get_public($pem);

            if ($publicKey === false) {
                throw CanvaException::requestFailed();
            }

            return $publicKey;
        }

        throw CanvaException::requestFailed(__('No matching Canva signing key was found.'));
    }

    private function jwkToPem(string $n, string $e): string
    {
        $modulus = $this->base64UrlDecode($n);
        $exponent = $this->base64UrlDecode($e);

        $rsaPublicKey = $this->asn1Sequence(
            $this->asn1Sequence(
                $this->asn1ObjectIdentifier('1.2.840.113549.1.1.1')
                .$this->asn1Null()
            )
            .$this->asn1BitString(
                $this->asn1Sequence(
                    $this->asn1Integer($modulus)
                    .$this->asn1Integer($exponent)
                )
            )
        );

        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($rsaPublicKey), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    private function asn1Sequence(string $value): string
    {
        return "\x30".$this->asn1Length(strlen($value)).$value;
    }

    private function asn1Integer(string $value): string
    {
        if ($value !== '' && (ord($value[0]) & 0x80) !== 0) {
            $value = "\x00".$value;
        }

        return "\x02".$this->asn1Length(strlen($value)).$value;
    }

    private function asn1BitString(string $value): string
    {
        $value = "\x00".$value;

        return "\x03".$this->asn1Length(strlen($value)).$value;
    }

    private function asn1Null(): string
    {
        return "\x05\x00";
    }

    private function asn1ObjectIdentifier(string $oid): string
    {
        $parts = array_map('intval', explode('.', $oid));
        $first = array_shift($parts);
        $second = array_shift($parts);
        $body = chr((($first ?? 0) * 40) + ($second ?? 0));

        foreach ($parts as $part) {
            if ($part < 128) {
                $body .= chr($part);

                continue;
            }

            $bytes = '';
            $value = $part;

            while ($value > 0) {
                $bytes = chr(($value & 0x7F) | ($bytes === '' ? 0x00 : 0x80)).$bytes;
                $value >>= 7;
            }

            $body .= $bytes;
        }

        return "\x06".$this->asn1Length(strlen($body)).$body;
    }

    private function asn1Length(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            throw CanvaException::requestFailed(__('The Canva return token is invalid.'));
        }

        return $decoded;
    }
}
