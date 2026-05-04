<?php
define('JWT_SECRET', 'bloodbank_secret_key_change_this');
define('JWT_EXPIRY', 86400); // 24 hours in seconds

class JWT {
    public static function encode(array $payload): string {
        $header = base64_encode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT'
        ]));

        $payload['exp'] = time() + JWT_EXPIRY;
        $payload = base64_encode(json_encode($payload));

        $signature = base64_encode(hash_hmac(
            'sha256',
            "$header.$payload",
            JWT_SECRET,
            true
        ));

        return "$header.$payload.$signature";
    }

    public static function decode(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $payload, $signature] = $parts;

        $validSig = base64_encode(hash_hmac(
            'sha256',
            "$header.$payload",
            JWT_SECRET,
            true
        ));

        if ($signature !== $validSig) return null;

        $data = json_decode(base64_decode($payload), true);

        if ($data['exp'] < time()) return null;

        return $data;
    }
}