<?php

namespace ByTIC\NotifierBuilder\Tests\Notifications;

use ByTIC\Notifications\Notification;
use ByTIC\Notifier\Notifications\NotificationFactory;
use ByTIC\NotifierBuilder\Tests\AbstractTest;
use ByTIC\NotifierBuilder\Tests\Fixtures\Library\Application;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Class NotificationFactoryTest.
 */
class NotificationFactoryTest extends AbstractTest
{
    public function testCreateWithOneParam(): void
    {
        app()->set('app', new Application());

        $notification = NotificationFactory::create('fundraising-page', 'pending', 'org_supporters', ['789']);

        self::assertInstanceOf(Notification::class, $notification);
        self::assertSame('789', $notification->param);
    }

    #[DataProvider('generateNotificationNameData')]
    public function testGenerateNotificationName(string $class, string $target, string $trigger, string $recipient): void
    {
        app()->set('app', new Application());
        self::assertSame($class, NotificationFactory::generateNotificationName($target, $trigger, $recipient));
    }

    public static function generateNotificationNameData(): array
    {
        return [
            [
                'ByTIC\NotifierBuilder\Tests\Fixtures\Notifications\Fundraising_Pages\Pending\OrgSupportersNotification',
                'fundraising-page',
                'pending',
                'org_supporters',
            ],
        ];
    }
}
