<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Models\Orders;

use ByTIC\NotifierBuilder\Tests\Fixtures\Models\Customers\Customers;
use Nip\Records\RecordManager;

class Orders extends RecordManager
{
    protected $table = 'orders';

    protected function initRelations(): void
    {
        parent::initRelations();
        $this->belongsTo('Customer', ['class' => Customers::class, 'fk' => 'id_customer']);
    }
}
