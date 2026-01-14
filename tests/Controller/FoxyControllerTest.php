<?php

namespace Dynamic\Foxy\Parser\Tests\Controller;

use Dynamic\Foxy\Parser\Controller\FoxyController;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Dev\FunctionalTest;

/**
 * Tests for FoxyController endpoints.
 */
class FoxyControllerTest extends FunctionalTest
{
    /**
     * @var string
     */
    protected static $fixture_file = 'silverstripe-foxy-feed-parser/tests/fixtures.yml';

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Helper to avoid manifest issues in vendor tests
     */
    protected function getItemPath($filename)
    {
        // Check relative to module root (CI context) 
        if (file_exists(__DIR__ . '/../' . basename($filename))) {
            return __DIR__ . '/../' . basename($filename);
        }

        // Check vendor path (Local DDEV context)
        $vendorPath = \SilverStripe\Control\Director::baseFolder() . '/vendor/dynamic/silverstripe-foxy-feed-parser/tests/' . basename($filename);
        if (file_exists($vendorPath)) {
            return $vendorPath;
        }

        return $filename;
    }

    public function testIndexRejectsEmptyRequest(): void
    {
        $controller = FoxyController::create();
        $request = new HTTPRequest('GET', 'foxy/');

        // FoxyController expects config to be available. 
        // Since we are mocking, we rely on Config::modify() if needed, but defaults might work.
        // We might need to mock handleRequest or call index() directly?
        // FoxyController::index() checks for 'FoxyData' in request or similar?
        // Let's call index() directly first.

        $response = $controller->index($request);

        // If index returns array (for view), we check that. If HTTPResponse, check body.
        // FoxyController usually returns a string or array or HTTPResponse.
        // Assuming it returns standard Controller response or we can check what it does.
        // However, FoxyController::index usually handles "FoxyData" posts or similar.
        // The original test expected "No FoxyData".

        $body = (string) $response;
        if ($response instanceof \SilverStripe\Control\HTTPResponse) {
            $body = $response->getBody();
        } elseif (is_array($response)) {
            // ViewableData
            $body = print_r($response, true);
        }

        $this->assertStringContainsString('No FoxyData', $body);
    }

    public function testWebhookEndpointExists(): void
    {
        $controller = FoxyController::create();
        $allowed = $controller->config()->get('allowed_actions');

        $this->assertContains('webhook', $allowed);
    }

    public function testWebhookRejectsEmptyRequest(): void
    {
        $controller = FoxyController::create();
        $request = new HTTPRequest('POST', 'foxy/webhook/');
        $request->addHeader('Content-Type', 'application/json');
        // No body passed

        $response = $controller->webhook($request);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertStringContainsString('No webhook data', $response->getBody());
    }

    public function testGetURLSegment(): void
    {
        $controller = FoxyController::create();
        $this->assertEquals('foxy', $controller->getURLSegment());
    }
}
