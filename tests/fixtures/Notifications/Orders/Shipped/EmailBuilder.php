<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Fixtures\Notifications\Orders\Shipped;

use ByTIC\NotifierBuilder\Templates\Builder\EmailBuilder as AbstractBuilder;

class EmailBuilder extends AbstractBuilder
{
    public function generateMergeFields()
    {
        return ['order' => ['order.number']];
    }

    public function getMergeFieldValue($field)
    {
        return $this->getItem()->number;
    }
}
