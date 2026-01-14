<?php

namespace Dynamic\Foxy\Parser\Tests\Service;

use Dynamic\Foxy\Parser\Service\WebhookVerifier;
use PHPUnit\Framework\TestCase;

/**
 * Tests for WebhookVerifier service.
 */
class WebhookVerifierTest extends TestCase
{

    public function testVerifyValidSignature(): void
    {
        $verifier = WebhookVerifier::create();

        $payload = '{"id": 12345, "status": "completed"}';
        $secret = 'my-secret-key';
        $signature = hash_hmac('sha256', $payload, $secret);

        $this->assertTrue($verifier->verify($payload, $signature, $secret));
    }

    public function testVerifyInvalidSignature(): void
    {
        $verifier = WebhookVerifier::create();

        $payload = '{"id": 12345, "status": "completed"}';
        $secret = 'my-secret-key';
        $wrongSignature = 'invalid-signature-hash';

        $this->assertFalse($verifier->verify($payload, $wrongSignature, $secret));
    }

    public function testVerifyWithWrongSecret(): void
    {
        $verifier = WebhookVerifier::create();

        $payload = '{"id": 12345, "status": "completed"}';
        $correctSecret = 'my-secret-key';
        $wrongSecret = 'wrong-secret-key';
        $signature = hash_hmac('sha256', $payload, $correctSecret);

        $this->assertFalse($verifier->verify($payload, $signature, $wrongSecret));
    }

    public function testVerifyWithModifiedPayload(): void
    {
        $verifier = WebhookVerifier::create();

        $originalPayload = '{"id": 12345, "status": "completed"}';
        $modifiedPayload = '{"id": 12345, "status": "cancelled"}';
        $secret = 'my-secret-key';
        $signature = hash_hmac('sha256', $originalPayload, $secret);

        $this->assertFalse($verifier->verify($modifiedPayload, $signature, $secret));
    }

    public function testVerifyEmptyPayload(): void
    {
        $verifier = WebhookVerifier::create();

        $payload = '';
        $secret = 'my-secret-key';
        $signature = hash_hmac('sha256', $payload, $secret);

        // Empty payload with valid signature should still verify
        $this->assertTrue($verifier->verify($payload, $signature, $secret));
    }

    public function testVerifyWithEmptySecret(): void
    {
        $verifier = WebhookVerifier::create();

        $payload = '{"id": 12345}';
        $secret = '';
        $signature = hash_hmac('sha256', $payload, $secret);

        $this->assertTrue($verifier->verify($payload, $signature, $secret));
    }

    public function testSignatureIsCaseSensitive(): void
    {
        $verifier = WebhookVerifier::create();

        $payload = '{"id": 12345}';
        $secret = 'my-secret-key';
        $signature = hash_hmac('sha256', $payload, $secret);
        $uppercaseSignature = strtoupper($signature);

        // HMAC signatures are lowercase hex, uppercase should fail
        $this->assertFalse($verifier->verify($payload, $uppercaseSignature, $secret));
    }
}
