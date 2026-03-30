<?php

namespace App\Service;

use App\Entity\User;

class JwtService
{
    public function createToken(User $user): string
    {
        $secret = $this->getSecret();
        $ttl = $this->getTtlSeconds();
        $now = time();

        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload = [
            'sub' => $user->getId(),
            'username' => $user->getUserIdentifier(),
            'roles' => $user->getRoles(),
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        $headerEncoded = $this->base64UrlEncode((string) json_encode($header, JSON_THROW_ON_ERROR));
        $payloadEncoded = $this->base64UrlEncode((string) json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', $headerEncoded.'.'.$payloadEncoded, $secret, true);
        $signatureEncoded = $this->base64UrlEncode($signature);

        return $headerEncoded.'.'.$payloadEncoded.'.'.$signatureEncoded;
    }

    public function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;
        if ($headerEncoded === '' || $payloadEncoded === '' || $signatureEncoded === '') {
            return null;
        }

        $expectedSignature = $this->base64UrlEncode(hash_hmac(
            'sha256',
            $headerEncoded.'.'.$payloadEncoded,
            $this->getSecret(),
            true
        ));

        if (!hash_equals($expectedSignature, $signatureEncoded)) {
            return null;
        }

        $payloadJson = $this->base64UrlDecode($payloadEncoded);
        if ($payloadJson === null) {
            return null;
        }

        try {
            $payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($payload)) {
            return null;
        }

        $exp = isset($payload['exp']) ? (int) $payload['exp'] : 0;
        if ($exp <= time()) {
            return null;
        }

        return $payload;
    }

    public function getTtlSeconds(): int
    {
        $ttl = (int) ($_SERVER['APP_JWT_TTL'] ?? $_ENV['APP_JWT_TTL'] ?? 3600);

        return $ttl > 0 ? $ttl : 3600;
    }

    private function getSecret(): string
    {
        $secret = (string) ($_SERVER['APP_JWT_SECRET'] ?? $_ENV['APP_JWT_SECRET'] ?? '');
        if ($secret === '') {
            throw new \RuntimeException('APP_JWT_SECRET is not configured.');
        }

        return $secret;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        $padded = strtr($value, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);

        return $decoded === false ? null : $decoded;
    }
}
