<?php

namespace Dynamic\Foxy\Parser\Controller;

use Dynamic\Foxy\Parser\Foxy\Transaction;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\ORM\ValidationException;

/**
 * Controller to receive and process Foxy.io data feed requests.
 */
class FoxyController extends Controller
{
    public const URLSEGMENT = 'foxy';

    private static array $allowed_actions = [
        'index',
    ];

    public function getURLSegment(): string
    {
        return self::URLSEGMENT;
    }

    /**
     * @throws ValidationException
     */
    public function index(): string
    {
        $request = $this->getRequest();
        if ($request->postVar('FoxyData') || $request->postVar('FoxySubscriptionData')) {
            $this->processFoxyRequest($request);

            return 'foxy';
        }

        return 'No FoxyData or FoxySubscriptionData received.';
    }

    /**
     * Process a request after a transaction is completed via Foxy.
     *
     * @throws ValidationException
     */
    protected function processFoxyRequest(HTTPRequest $request): void
    {
        $encryptedData = $request->postVar('FoxyData')
            ? urldecode($request->postVar('FoxyData'))
            : urldecode($request->postVar('FoxySubscriptionData'));
        $this->parseFeedData($encryptedData);

        $encryptedData = urlencode($encryptedData);

        $this->extend('addIntegrations', $encryptedData);
    }

    /**
     * Parse the XML data feed from Foxy to a Transaction object.
     *
     * @throws ValidationException
     */
    private function parseFeedData(string $encryptedData): void
    {
        $transaction = Transaction::create($encryptedData);

        $this->extend('doAdditionalParse', $transaction);
    }
}
