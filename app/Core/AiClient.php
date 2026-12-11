<?php
namespace App\Core;

class AiClient
{
    public static function postJson(string $path, array $payload, int $timeoutMs = 3000): ?array
    {
        $aiServiceUrl = rtrim(getenv('AI_SERVICE_URL') ?: 'http://127.0.0.1:8000', '/');
        $internalKey = getenv('AI_INTERNAL_KEY') ?: 'sm_internal_secure_token_987654321';

        $ch = curl_init("{$aiServiceUrl}{$path}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            "X-Internal-Secret-Key: {$internalKey}",
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, $timeoutMs);

        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300 && $raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }
}
