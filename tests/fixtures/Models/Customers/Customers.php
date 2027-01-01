<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Models\Customers;

use Nip\Records\RecordManager;

class Customers extends RecordManager
{
    protected $table = 'customers';
}
