<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Notifications\Orders\Broken;

use ByTIC\NotifierBuilder\Notifications\Notification;

class CustomersNotification extends Notification
{
    public function generateMailBuilderClass()
    {
        throw new \Error("Broken");
    }
}
