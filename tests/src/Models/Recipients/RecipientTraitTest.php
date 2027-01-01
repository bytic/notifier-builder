<?php

namespace ByTIC\NotifierBuilder\Tests\Models\Recipients;

use ByTIC\NotifierBuilder\Recipients\Models\Recipient;
use ByTIC\NotifierBuilder\Templates\Models\Template;
use ByTIC\NotifierBuilder\Templates\Models\Templates;
use ByTIC\NotifierBuilder\Tests\AbstractTest;
use Mockery as m;
use Nip\Records\Locator\ModelLocator;

/**
 * Class RecipientTraitTest.
 */
class RecipientTraitTest extends AbstractTest
{
    public function testIsActive(): void
    {
        $recipient = new Recipient();
        self::assertFalse($recipient->isActive());
    }

    public function testGetNotificationMessage(): void
    {
        $recipient = new Recipient();
        $recipient->id_topic = 7;
        $messages = m::mock(Templates::class)->makePartial();
        $messages->shouldReceive('findOneByParams')->andReturn(new Template());
        ModelLocator::set(Templates::class, $messages);

        self::assertInstanceOf(Template::class, $recipient->getNotificationMessage('mychannel'));
    }

    //    public function testSend()
    //    {
    //        $recipient = new Recipient();
    //
    //        $type = m::mock(Single::class)
    //            ->shouldReceive('sendEvent')->andReturn(1);
    //
    //        $recipients = m::mock(Recipients::class)
    //            ->shouldReceive('getType')->andReturn($type);
    //        $recipient->setManager($recipients);
    //
    //        $event = new Event();
    //
    //        $result = $recipient->sendEvent($event);
    //        self::assertTrue($result);
    //    }

    //    public function testGenerateNotificationName()
    //    {
    //        $recipient = new Recipient();
    //        $recipient->getRelation('Topic')->setResults()
    //
    //        $notificationName = $recipient->generateNotificationName();
    //        self::assertSame('', $notificationName);
    //    }
}
