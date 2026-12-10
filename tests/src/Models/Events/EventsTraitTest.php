<?php

namespace ByTIC\NotifierBuilder\Tests\Models\Events;

use ByTIC\NotifierBuilder\Events\Models\Events;
use ByTIC\NotifierBuilder\Events\Models\Statuses\Pending;
use ByTIC\NotifierBuilder\Events\Models\Statuses\Sent;
use ByTIC\NotifierBuilder\Events\Models\Statuses\Skipped;
use ByTIC\NotifierBuilder\Tests\AbstractTest;

/**
 * Class EventsTraitTest.
 */
class EventsTraitTest extends AbstractTest
{
    public function testGetStatuses(): void
    {
        $repository = $this->newRepository();
        $statuses = $repository->getStatuses();

        self::assertCount(3, $statuses);
        self::assertInstanceOf(Pending::class, $statuses['pending']);
        self::assertInstanceOf(Sent::class, $statuses['sent']);
        self::assertInstanceOf(Skipped::class, $statuses['skipped']);
    }

    public function testGetTable(): void
    {
        $repository = $this->newRepository();
        self::assertSame('notifications-events', $repository->getTable());
    }

    protected function newRepository(): Events
    {
        $repository = new Events();

        return $repository;
    }
}
