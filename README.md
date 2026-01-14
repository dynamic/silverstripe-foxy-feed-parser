# SilverStripe Foxy Feed Parser

An add-on module to parse Foxy.io data feeds and webhooks.

[![Latest Stable Version](https://poser.pugx.org/dynamic/silverstripe-foxy-feed-parser/v/stable)](https://packagist.org/packages/dynamic/silverstripe-foxy-feed-parser)
[![Total Downloads](https://poser.pugx.org/dynamic/silverstripe-foxy-feed-parser/downloads)](https://packagist.org/packages/dynamic/silverstripe-foxy-feed-parser)
[![License](https://poser.pugx.org/dynamic/silverstripe-foxy-feed-parser/license)](https://packagist.org/packages/dynamic/silverstripe-foxy-feed-parser)

## Requirements

* PHP ^8.1
* SilverStripe ^5.0
* SilverStripe Foxy ^3.0

## Installation

```bash
composer require dynamic/silverstripe-foxy-feed-parser
```

## Configuration

This module supports two methods for receiving Foxy transaction data:

### Option 1: XML Datafeed (Legacy)

The traditional XML datafeed endpoint receives encrypted RC4 data:

**Endpoint:** `https://yoursite.com/foxy/`

Configure in Foxy admin under **Store Settings > Advanced > XML Datafeed**.

### Option 2: JSON Webhook (Recommended)

The newer JSON webhook provides real-time event notifications:

**Endpoint:** `https://yoursite.com/foxy/webhook/`

Configure in Foxy admin under **Integrations > Webhooks Next**:

1. Create a new webhook
2. Set the URL to your webhook endpoint
3. Subscribe to `transaction:completed` event
4. (Optional) Configure zoom/filter for additional data

> **Note:** For HTTPS endpoints, data is sent unencrypted. For HTTP endpoints, AES-256-CBC encryption is used.

## Extending

Both endpoints trigger the same extension hook for downstream processing:

```php
class MyExtension extends Extension
{
    public function doAdditionalParse(TransactionInterface $transaction)
    {
        $data = $transaction->getParsedTransactionData();
        // Process transaction, products, discounts, custom_fields
    }
}
```

## License

See [License](LICENSE.md)

## Maintainers

* [Dynamic](http://www.dynamicagency.com) (<dev@dynamicagency.com>)

## Bugtracker

Bugs are tracked in the issues section of this repository.

## Development and Contribution

If you would like to make contributions to the module please ensure you raise a pull request and discuss with the module maintainers.
