<?php

namespace Dynamic\Foxy\Parser\Foxy;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\ArrayList;
use SilverStripe\View\ArrayData;

/**
 * Parses Foxy.io transaction data from JSON webhook payload.
 */
class JsonTransaction implements TransactionInterface
{
    use Injectable;
    use Configurable;

    private ?string $raw_data = null;

    private ?array $transaction = null;

    private ?ArrayData $transaction_data = null;

    private ?ArrayList $discount_data = null;

    private ?ArrayList $product_data = null;

    private ?ArrayList $custom_fields_data = null;

    public function __construct(string $jsonData)
    {
        $this->setRawData($jsonData);
        $this->parseTransaction($jsonData);
    }

    public function setRawData(string $data): static
    {
        $this->raw_data = $data;

        return $this;
    }

    public function getEncryptedData(): ?string
    {
        return $this->raw_data;
    }

    /**
     * Parse the JSON payload into transaction data.
     */
    protected function parseTransaction(string $jsonData): static
    {
        $data = json_decode($jsonData, true);

        if ($data !== null && isset($data['_embedded']['fx:transaction'])) {
            $this->transaction = $data['_embedded']['fx:transaction'];
        } elseif ($data !== null && isset($data['id'])) {
            // Direct transaction object
            $this->transaction = $data;
        } else {
            $this->transaction = null;
        }

        return $this;
    }

    protected function getTransaction(): ?array
    {
        return $this->transaction;
    }

    public function exists(): bool
    {
        return $this->transaction !== null && !empty($this->transaction['id'] ?? null);
    }

    public function getParsedTransactionData(): ArrayData
    {
        return ArrayData::create([
            'transaction' => $this->getTransactionData(),
            'products' => $this->getProductData(),
            'discounts' => $this->getDiscountData(),
            'custom_fields' => $this->getCustomFieldsData(),
        ]);
    }

    protected function getTransactionData(): ?ArrayData
    {
        if (!$this->transaction_data instanceof ArrayData) {
            $this->setTransactionData();
        }

        return $this->transaction_data;
    }

    private function setTransactionData(): static
    {
        $transaction = $this->getTransaction();
        if ($transaction === null) {
            $this->transaction_data = ArrayData::create([]);
            return $this;
        }

        $mapping = $this->config()->get('transaction_mapping') ?? [];
        $dataArray = [];

        foreach ($mapping as $field => $type) {
            $value = $this->getNestedValue($transaction, $field);
            $dataArray[$field] = $this->castValue($value, $type);
        }

        $this->transaction_data = ArrayData::create($dataArray);

        return $this;
    }

    protected function getDiscountData(): ArrayList
    {
        if (!$this->discount_data instanceof ArrayList) {
            $this->setDiscountData();
        }

        return $this->discount_data;
    }

    protected function setDiscountData(): static
    {
        $discountsList = ArrayList::create();
        $transaction = $this->getTransaction();

        if ($transaction && isset($transaction['_embedded']['fx:discounts'])) {
            $mapping = $this->config()->get('discounts_mapping') ?? [];

            foreach ($transaction['_embedded']['fx:discounts'] as $discount) {
                $dataArray = [];
                foreach ($mapping as $field => $type) {
                    $value = $this->getNestedValue($discount, $field);
                    $dataArray[$field] = $this->castValue($value, $type);
                }
                $discountsList->push(ArrayData::create($dataArray));
            }
        }

        $this->discount_data = $discountsList;

        return $this;
    }

    protected function getProductData(): ArrayList
    {
        if (!$this->product_data instanceof ArrayList) {
            $this->setProductData();
        }

        return $this->product_data;
    }

    protected function setProductData(): static
    {
        $detailsList = ArrayList::create();
        $transaction = $this->getTransaction();

        if ($transaction && isset($transaction['_embedded']['fx:items'])) {
            $mapping = $this->config()->get('transaction_detail_mapping') ?? [];
            $optionMapping = $this->config()->get('transaction_detail_option_mapping') ?? [];

            foreach ($transaction['_embedded']['fx:items'] as $item) {
                $dataArray = [];
                foreach ($mapping as $field => $type) {
                    $value = $this->getNestedValue($item, $field);
                    $dataArray[$field] = $this->castValue($value, $type);
                }

                $product = ArrayData::create($dataArray);

                // Parse item options
                $options = ArrayList::create();
                if (isset($item['_embedded']['fx:item_options'])) {
                    foreach ($item['_embedded']['fx:item_options'] as $option) {
                        $optionData = [];
                        foreach ($optionMapping as $optField => $optType) {
                            $optValue = $this->getNestedValue($option, $optField);
                            $optionData[$optField] = $this->castValue($optValue, $optType);
                        }
                        $options->push(ArrayData::create($optionData));
                    }
                }
                $product->transaction_detail_options = $options;

                $detailsList->push($product);
            }
        }

        $this->product_data = $detailsList;

        return $this;
    }

    protected function getCustomFieldsData(): ArrayList
    {
        if (!$this->custom_fields_data instanceof ArrayList) {
            $this->setCustomFieldsData();
        }

        return $this->custom_fields_data;
    }

    protected function setCustomFieldsData(): static
    {
        $customFieldsList = ArrayList::create();
        $transaction = $this->getTransaction();

        if ($transaction && isset($transaction['_embedded']['fx:custom_fields'])) {
            $mapping = $this->config()->get('custom_fields_mapping') ?? [];

            foreach ($transaction['_embedded']['fx:custom_fields'] as $field) {
                $dataArray = [];
                foreach ($mapping as $fieldName => $type) {
                    $value = $this->getNestedValue($field, $fieldName);
                    $dataArray[$fieldName] = $this->castValue($value, $type);
                }
                $customFieldsList->push(ArrayData::create($dataArray));
            }
        }

        $this->custom_fields_data = $customFieldsList;

        return $this;
    }

    /**
     * Get a value from nested array using dot notation or direct key.
     */
    protected function getNestedValue(array $data, string $key): mixed
    {
        // Map JSON API field names to XML field names for compatibility
        $jsonToXmlMapping = [
            'customer_first_name' => 'customer_first_name',
            'customer_last_name' => 'customer_last_name',
            'customer_email' => 'customer_email',
            'transaction_date' => 'transaction_date',
            'product_total' => 'total_item_price',
            'tax_total' => 'total_tax',
            'shipping_total' => 'total_shipping',
            'order_total' => 'total_order',
            'receipt_url' => 'receipt_url',
            'status' => 'status',
            'product_name' => 'name',
            'product_quantity' => 'quantity',
            'product_price' => 'price',
            'product_code' => 'code',
        ];

        $jsonKey = $jsonToXmlMapping[$key] ?? $key;

        if (isset($data[$jsonKey])) {
            return $data[$jsonKey];
        }

        if (isset($data[$key])) {
            return $data[$key];
        }

        return null;
    }

    /**
     * Cast a value to the specified type.
     */
    protected function castValue(mixed $value, string $type): mixed
    {
        if ($value === null) {
            return match ($type) {
                'int' => 0,
                'float' => 0.0,
                'bool', 'boolean' => false,
                default => '',
            };
        }

        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool', 'boolean' => (bool) $value,
            default => (string) $value,
        };
    }
}
