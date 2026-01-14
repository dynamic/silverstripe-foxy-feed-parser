<?php

namespace Dynamic\Foxy\Parser\Foxy;

use Dynamic\Foxy\Model\FoxyHelper;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\ArrayList;
use SilverStripe\ORM\ValidationException;
use SilverStripe\View\ArrayData;

/**
 * Parses Foxy.io transaction data from encrypted XML data feed.
 */
class XmlTransaction implements TransactionInterface
{
    use Injectable;
    use Configurable;

    private ?string $encrypted_data = null;

    private mixed $transaction = null;

    private ?ArrayData $transaction_data = null;

    private ?ArrayList $discount_data = null;

    private ?ArrayList $product_data = null;

    private ?ArrayList $custom_fields_data = null;

    /**
     * @throws ValidationException
     */
    public function __construct(string $data)
    {
        $this->setEncryptedData($data);
        $this->setTransaction($data);
    }

    public function setEncryptedData(string $data): static
    {
        $this->encrypted_data = $data;

        return $this;
    }

    public function getEncryptedData(): ?string
    {
        return $this->encrypted_data;
    }

    /**
     * Set the decrypted transaction data to use.
     *
     * @throws ValidationException
     */
    public function setTransaction(string $data): static
    {
        $decryptedData = $this->getDecryptedData($data);

        foreach ($decryptedData->transactions->transaction as $transaction) {
            if ($this->hasID($transaction)) {
                $this->transaction = $transaction;
                break;
            }
        }

        if (!$this->transaction) {
            $this->transaction = false;
        }

        return $this;
    }

    /**
     * Check if there is a transaction ID for the given decrypted transaction data.
     */
    protected function hasID(mixed $transaction): bool
    {
        return (int) $transaction->id > 0;
    }

    /**
     * Return the decrypted transaction xml data.
     */
    protected function getTransaction(): mixed
    {
        return $this->transaction;
    }

    /**
     * Return an ArrayData containing transaction, products and discounts data.
     */
    public function getParsedTransactionData(): ArrayData
    {
        return ArrayData::create([
            'transaction' => $this->getTransactionData(),
            'products' => $this->getProductData(),
            'discounts' => $this->getDiscountData(),
            'custom_fields' => $this->getCustomFieldsData(),
        ]);
    }

    /**
     * Set the base transaction data in an ArrayData object.
     */
    private function setTransactionData(): static
    {
        $this->transaction_data = $this->getObject(
            $this->getTransaction(),
            $this->config()->get('transaction_mapping')
        );

        return $this;
    }

    /**
     * Return base transaction data.
     */
    protected function getTransactionData(): ?ArrayData
    {
        if (!$this->transaction_data instanceof ArrayData) {
            $this->setTransactionData();
        }

        return $this->transaction_data;
    }

    /**
     * Return discounts data from Foxy.io xml data feed if any.
     */
    protected function getDiscountData(): ArrayList
    {
        if (!$this->discount_data instanceof ArrayList) {
            $this->setDiscountData();
        }

        return $this->discount_data;
    }

    /**
     * Set an ArrayList with possible discount data as ArrayData objects.
     */
    protected function setDiscountData(): static
    {
        $discounts = $this->getTransaction()->discounts;
        $discountsList = ArrayList::create();

        foreach ($discounts as $discount) {
            $discountsList->push($this->getObject($discount->discount, $this->config()->get('discounts_mapping')));
        }

        $this->discount_data = $discountsList;

        return $this;
    }

    /**
     * Return transaction_details data from Foxy.io xml data feed if any.
     */
    protected function getProductData(): ArrayList
    {
        if (!$this->product_data instanceof ArrayList) {
            $this->setProductData();
        }

        return $this->product_data;
    }

    /**
     * Set an ArrayList with possible transaction_detail data as ArrayData objects.
     */
    protected function setProductData(): static
    {
        $details = $this->getTransaction()->transaction_details->transaction_detail;
        $detailsList = ArrayList::create();

        foreach ($details as $detail) {
            $product = $this->getObject($detail, $this->config()->get('transaction_detail_mapping'));

            $product->transaction_detail_options =
                $this->getProductOptions($detail->transaction_detail_options->transaction_detail_option);

            $detailsList->push($product);
        }

        $this->product_data = $detailsList;

        return $this;
    }

    /**
     * Returns an ArrayList containing possible transaction_detail_option data as ArrayData objects.
     */
    protected function getProductOptions(mixed $data): ArrayList
    {
        $options = ArrayList::create();

        foreach ($data as $option) {
            $options->push($this->getObject($option, $this->config()->get('transaction_detail_option_mapping')));
        }

        return $options;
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
        $customFields = $this->getTransaction()->custom_fields;
        $customFieldsList = ArrayList::create();

        foreach ($customFields as $customFieldArray) {
            foreach ($customFieldArray as $customField) {
                $customFieldsList->push($this->getObject(
                    $customField,
                    $this->config()->get('custom_fields_mapping')
                ));
            }
        }

        $this->custom_fields_data = $customFieldsList;

        return $this;
    }

    /**
     * Returns an ArrayData object based on the given iterable data and a key/val config array.
     */
    protected function getObject(mixed $data, array $config = []): ArrayData
    {
        $dataArray = [];

        foreach ($config as $name => $type) {
            switch ($type) {
                case 'int':
                    $dataArray[$name] = (int) $data->{$name};
                    break;
                case 'float':
                    $dataArray[$name] = (float) $data->{$name};
                    break;
                case 'bool':
                case 'boolean':
                    $dataArray[$name] = (bool) $data->{$name};
                    break;
                case 'string':
                default:
                    $dataArray[$name] = (string) $data->{$name};
                    break;
            }
        }

        return ArrayData::create($dataArray);
    }

    public function exists(): bool
    {
        return $this->getTransaction() != false && !empty($this->getTransaction());
    }

    /**
     * @throws ValidationException
     */
    private function getDecryptedData(string $data): \SimpleXMLElement
    {
        $helper = new FoxyHelper();

        return new \SimpleXMLElement(\rc4crypt::decrypt($helper->config()->get('secret'), $data));
    }
}
