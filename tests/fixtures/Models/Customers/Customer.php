<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Models\Customers;

use ByTIC\Notifications\Notifiable;
use ByTIC\NotifierBuilder\Recipients\Models\IsRecipientTrait;
use Nip\Records\Record;

class Customer extends Record
{
    use IsRecipientTrait;
    use Notifiable;

    public function getRegistry(): void
    {
    }
}
