<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Notifications\Orders\Refused;

use ByTIC\NotifierBuilder\Tests\Fixtures\Notifications\Orders\Shipped\CustomersNotification;

/**
 * Finds the channels of the first person only.
 */
class SubscribersNotification extends CustomersNotification
{
    private int $calls = 0;

    public function via($notifiable)
    {
        if (++$this->calls > 1) {
            throw new \RuntimeException('No channels');
        }

        return parent::via($notifiable);
    }
}
