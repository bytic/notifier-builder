<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Models\Orders;

use ByTIC\NotifierBuilder\Contracts\ProvidesMergeFields;
use ByTIC\NotifierBuilder\Tests\Fixtures\Models\Customers\Customer;
use Nip\Records\Record;

/**
 * @method Customer getCustomer()
 */
class Order extends Record implements ProvidesMergeFields
{
    public static function notificationMergeFields(): array
    {
        return [
            'order.number' => static fn (self $order) => $order->number,
            'customer.name' => static fn (self $order) => $order->getCustomer()->name,
        ];
    }

    /**
     * @return Customer[]
     */
    public function getSubscriber(): array
    {
        return [$this->getCustomer(), $this->getCustomer()];
    }

    public function getOffice(): Record
    {
        $office = new Record();
        $office->writeData(['email' => 'office@example.com']);

        return $office;
    }

    /**
     * @return Record[]
     */
    public function getBranch(): array
    {
        return [$this->getOffice()];
    }

    public function getMissing(): ?Customer
    {
        return null;
    }

    public function getRegistry(): void
    {
    }
}
