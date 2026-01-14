<?php

namespace Dynamic\Foxy\Parser\Tests\Foxy;

use Dynamic\Foxy\Parser\Foxy\JsonTransaction;
use PHPUnit\Framework\TestCase;
use SilverStripe\Core\Config\Config;
use SilverStripe\ORM\ArrayList;
use SilverStripe\View\ArrayData;

/**
 * Tests for JsonTransaction class.
 */
class JsonTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Manual config since we are not using SapphireTest and Manifest might be partial
        Config::modify()->set(JsonTransaction::class, 'transaction_mapping', [
            'id' => 'int',
            'store_id' => 'int',
            'transaction_date' => 'string',
            'customer_id' => 'int',
            'customer_first_name' => 'string',
            'customer_last_name' => 'string',
            'customer_email' => 'string',
            'total_item_price' => 'float',
            'total_tax' => 'float',
            'total_shipping' => 'float',
            'total_order' => 'float',
            'receipt_url' => 'string',
            'status' => 'string',
        ]);

        Config::modify()->set(JsonTransaction::class, 'transaction_detail_mapping', [
            'product_name' => 'string',
            'product_price' => 'float',
            'product_quantity' => 'int',
            'product_code' => 'string',
            'image' => 'string',
            'url' => 'string',
            'length' => 'float',
            'width' => 'float',
            'height' => 'float',
            'weight' => 'float',
        ]);

        Config::modify()->set(JsonTransaction::class, 'transaction_detail_option_mapping', [
            'name' => 'string',
            'value' => 'string',
            'price_mod' => 'float',
            'weight_mod' => 'float',
        ]);

        Config::modify()->set(JsonTransaction::class, 'discounts_mapping', [
            'code' => 'string',
            'name' => 'string',
            'amount' => 'float',
            'display' => 'string',
        ]);

        Config::modify()->set(JsonTransaction::class, 'custom_fields_mapping', [
            'name' => 'string',
            'value' => 'string',
            'is_hidden' => 'boolean',
        ]);
    }

    /**
     * Sample JSON payload matching Foxy Hypermedia API structure.
     */
    protected function getSampleTransactionJson(): string
    {
        return json_encode([
            'id' => 12345,
            'store_id' => 1,
            'is_test' => true,
            'transaction_date' => '2026-01-13T12:00:00-0600',
            'customer_id' => 100,
            'customer_first_name' => 'John',
            'customer_last_name' => 'Doe',
            'customer_email' => 'john.doe@example.com',
            'total_item_price' => 99.99,
            'total_tax' => 8.50,
            'total_shipping' => 5.00,
            'total_order' => 113.49,
            'receipt_url' => 'https://foxy.io/receipt/12345',
            'status' => 'completed',
            '_embedded' => [
                'fx:items' => [
                    [
                        'name' => 'Test Product',
                        'quantity' => 2,
                        'price' => 49.99,
                        'code' => 'TEST-001',
                        '_embedded' => [
                            'fx:item_options' => [
                                [
                                    'name' => 'Color',
                                    'value' => 'Blue',
                                    'price_mod' => 0,
                                    'weight_mod' => 0,
                                ],
                            ],
                        ],
                    ],
                ],
                'fx:discounts' => [
                    [
                        'code' => 'SAVE10',
                        'name' => '10% Off',
                        'amount' => -10.00,
                    ],
                ],
                'fx:custom_fields' => [
                    [
                        'name' => 'gift_message',
                        'value' => 'Happy Birthday!',
                        'is_hidden' => false,
                    ],
                ],
            ],
        ]);
    }

    public function testParseValidTransaction(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);

        $this->assertTrue($transaction->exists());
    }

    public function testExistsReturnsFalseForInvalidData(): void
    {
        $transaction = JsonTransaction::create('{}');
        $this->assertFalse($transaction->exists());

        $transaction2 = JsonTransaction::create('{"foo": "bar"}');
        $this->assertFalse($transaction2->exists());
    }

    public function testExistsReturnsFalseForMalformedJson(): void
    {
        $transaction = JsonTransaction::create('not valid json');
        $this->assertFalse($transaction->exists());
    }

    public function testGetParsedTransactionDataStructure(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);
        $data = $transaction->getParsedTransactionData();

        $this->assertInstanceOf(ArrayData::class, $data);
        $this->assertInstanceOf(ArrayData::class, $data->transaction);
        $this->assertInstanceOf(ArrayList::class, $data->products);
        $this->assertInstanceOf(ArrayList::class, $data->discounts);
        $this->assertInstanceOf(ArrayList::class, $data->custom_fields);
    }

    public function testTransactionFieldsParsedCorrectly(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);
        $data = $transaction->getParsedTransactionData();

        $this->assertEquals(12345, $data->transaction->id);
        $this->assertEquals(1, $data->transaction->store_id);
        $this->assertEquals('john.doe@example.com', $data->transaction->customer_email);
    }

    public function testProductsParsedCorrectly(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);
        $data = $transaction->getParsedTransactionData();

        $this->assertCount(1, $data->products);

        $product = $data->products->first();
        $this->assertEquals(2, $product->product_quantity);
    }

    public function testProductOptionsPresent(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);
        $data = $transaction->getParsedTransactionData();

        $product = $data->products->first();
        $this->assertInstanceOf(ArrayList::class, $product->transaction_detail_options);
        $this->assertCount(1, $product->transaction_detail_options);
    }

    public function testDiscountsParsedCorrectly(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);
        $data = $transaction->getParsedTransactionData();

        $this->assertCount(1, $data->discounts);

        $discount = $data->discounts->first();
        $this->assertEquals('SAVE10', $discount->code);
    }

    public function testCustomFieldsParsedCorrectly(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);
        $data = $transaction->getParsedTransactionData();

        $this->assertCount(1, $data->custom_fields);
    }

    public function testGetEncryptedDataReturnsOriginalPayload(): void
    {
        $json = $this->getSampleTransactionJson();
        $transaction = JsonTransaction::create($json);

        $this->assertEquals($json, $transaction->getEncryptedData());
    }
}
