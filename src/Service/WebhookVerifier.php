<?php

namespace Dynamic\Foxy\Parser\Service;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;

/**
 * Verifies Foxy JSON webhook signatures using HMAC.
 */
class WebhookVerifier
{
    use Injectable;
    use Configurable;

    /**
     * Verify the webhook signature from Foxy.
     *
     * @param string $payload The raw request body
     * @param string $signature The Foxy-Webhook-Signature header value
     * @param string $secret The webhook encryption key from Foxy
     */
    public function verify(string $payload, string $signature, string $secret): bool
    {
        $computedSignature = hash_hmac('sha256', $payload, $secret);

        return hash_equals($computedSignature, $signature);
    }

    /**
     * Decrypt AES-256-CBC encrypted webhook payload (for non-HTTPS endpoints).
     *
     * @param string $encryptedData The encrypted payload
     * @param string $key The encryption key
     * @param string $iv The initialization vector (first 16 bytes of payload)
     */
    public function decrypt(string $encryptedData, string $key): ?string
    {
        // The IV is typically prepended to the encrypted data
        $ivLength = openssl_cipher_iv_length('aes-256-cbc');
        $iv = substr($encryptedData, 0, $ivLength);
        $encrypted = substr($encryptedData, $ivLength);

        $decrypted = openssl_decrypt(
            $encrypted,
            'aes-256-cbc',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        return $decrypted !== false ? $decrypted : null;
    }
}
