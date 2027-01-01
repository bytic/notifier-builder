<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Models\Jobs;

use ByTIC\NotifierBuilder\Jobs\Models\Jobs;
use ByTIC\NotifierBuilder\Jobs\Models\SendStatus\Sent;
use ByTIC\NotifierBuilder\Tests\AbstractTest;

class JobsTraitTest extends AbstractTest
{
    public function testGetStatuses(): void
    {
        self::assertInstanceOf(Sent::class, (new Jobs())->getStatuses()['sent']);
    }
}
