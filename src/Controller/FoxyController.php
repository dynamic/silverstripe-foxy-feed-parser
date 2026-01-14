<?php

namespace Dynamic\Foxy\Parser\Controller;

use Dynamic\Foxy\Model\FoxyHelper;
use Dynamic\Foxy\Parser\Foxy\JsonTransaction;
use Dynamic\Foxy\Parser\Foxy\Transaction;
use Dynamic\Foxy\Parser\Foxy\TransactionInterface;
use Dynamic\Foxy\Parser\Service\WebhookVerifier;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\ORM\ValidationException;

/**
 * Controller to receive and process Foxy.io data feed requests.
 */
class FoxyController extends Controller
{
    public const URLSEGMENT = 'foxy';

    private static array $allowed_actions = [
        'index',
        'webhook',
    ];

    public function getURLSegment(): string
    {
        return self::URLSEGMENT;
    }

    /**
     * Handle XML datafeed requests (legacy).
     *
     * @throws ValidationException
     */
    public function index(): string
    {
        $request = $this->getRequest();
        if ($request->postVar('FoxyData') || $request->postVar('FoxySubscriptionData')) {
            $this->processXmlFeed($request);

            return 'foxy';
        }

        return 'No FoxyData or FoxySubscriptionData received.';
    }

    /**
     * Handle JSON webhook requests.
     */
    public function webhook(): HTTPResponse
    {
        $request = $this->getRequest();
        $response = HTTPResponse::create();

        // Get raw body
        $body = $request->getBody();

        if (empty($body)) {
            $response->setStatusCode(400);
            $response->setBody('No webhook data received.');

            return $response;
        }

        // Verify signature if present
        $signature = $request->getHeader('Foxy-Webhook-Signature');
        if ($signature) {
            $helper = new FoxyHelper();
            $secret = $helper->config()->get('secret');
            $verifier = WebhookVerifier::create();

            if (!$verifier->verify($body, $signature, $secret)) {
                $response->setStatusCode(401);
                $response->setBody('Invalid webhook signature.');

                return $response;
            }
        }

        // Process the webhook
        try {
            $this->processJsonWebhook($body);
            $response->setStatusCode(200);
            $response->setBody('OK');
        } catch (\Exception $e) {
            $response->setStatusCode(500);
            $response->setBody('Error processing webhook: ' . $e->getMessage());
        }

        return $response;
    }

    /**
     * Process XML datafeed request (legacy).
     *
     * @throws ValidationException
     */
    protected function processXmlFeed(HTTPRequest $request): void
    {
        $encryptedData = $request->postVar('FoxyData')
            ? urldecode($request->postVar('FoxyData'))
            : urldecode($request->postVar('FoxySubscriptionData'));

        $transaction = Transaction::create($encryptedData);

        $this->extend('doAdditionalParse', $transaction);
        $this->extend('addIntegrations', urlencode($encryptedData));
    }

    /**
     * Process JSON webhook request.
     *
     * @throws ValidationException
     */
    protected function processJsonWebhook(string $jsonData): void
    {
        $transaction = JsonTransaction::create($jsonData);

        if ($transaction->exists()) {
            $this->extend('doAdditionalParse', $transaction);
        }
    }
}
