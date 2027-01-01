<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Notifications\Orders\Shipped;

use ByTIC\NotifierBuilder\Notifications\Notification;

class CustomersNotification extends Notification
{
    public function generateMailBuilderClass()
    {
        return EmailBuilder::class;
    }
}
