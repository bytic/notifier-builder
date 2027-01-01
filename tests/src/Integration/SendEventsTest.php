<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Integration;

use ByTIC\NotifierBuilder\Console\Commands\EventsSend;
use ByTIC\NotifierBuilder\Events\Actions\Create\FireEventByTargetTrigger;
use ByTIC\NotifierBuilder\NotifierBuilder;
use Nip\Records\Locator\ModelLocator;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Tester\CommandTester;

class SendEventsTest extends DatabaseTestCase
{
    public function testNotificationClassOfTheApplication(): void
    {
        $this->topic('shipped');

        self::assertNotFalse(FireEventByTargetTrigger::for(self::order(), 'shipped')->fire());
        $tester = new CommandTester(new EventsSend());
        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('Sent [1] events', $tester->getDisplay());

        self::assertSame([['status' => 'sent']], self::rows('SELECT status FROM `notifications-events`'));
        $emails = self::rows('SELECT `to`, subject, body, vars FROM emails');
        self::assertCount(1, $emails);
        self::assertSame('ana@example.com', $emails[0]['to']);
        self::assertSame('Order {{order.number}}', $emails[0]['subject']);
        self::assertSame(['order.number' => 'A-7'], json_decode($emails[0]['vars'], true));
    }

    public function testNothingToSend(): void
    {
        $tester = new CommandTester(new EventsSend());
        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('Sent [0] events', $tester->getDisplay());
    }

    public function testEventThatFailsDoesNotStopTheNextOnes(): void
    {
        $this->topic('broken');
        $this->topic('shipped');
        $this->topic('paid', 'nobody');
        // More than one batch of events of a notification class that throws an Error
        foreach (range(1, 12) as $i) {
            NotifierBuilder::fire(self::order(), 'broken');
        }
        NotifierBuilder::fire(self::order(), 'shipped');

        $tester = new CommandTester(new EventsSend());
        $tester->execute([]);
        self::assertStringContainsString('Sent [1] events', $tester->getDisplay());
        self::assertStringContainsString('ERROR SENDING', $tester->getDisplay());
        self::assertSame(
            [['status' => 'pending', 'c' => 12], ['status' => 'sent', 'c' => 1]],
            self::rows('SELECT status, COUNT(*) c FROM `notifications-events` GROUP BY status')
        );
    }

    public function testLimit(): void
    {
        $this->topic('shipped');
        foreach (range(1, 3) as $i) {
            NotifierBuilder::fire(self::order(), 'shipped');
        }

        $tester = new CommandTester(new EventsSend());
        $tester->execute(['--limit' => 2]);
        self::assertStringContainsString('Sent [2] events', $tester->getDisplay());
        $tester->execute([]);
        self::assertStringContainsString('Sent [1] events', $tester->getDisplay());
        self::assertCount(3, self::rows('SELECT id FROM emails'));
    }

    public function testEventsThatAlwaysFailDoNotBlockTheOthers(): void
    {
        $this->topic('broken');
        $this->topic('shipped');
        foreach (range(1, 10) as $i) {
            NotifierBuilder::fire(self::order(), 'broken');
        }
        NotifierBuilder::fire(self::order(), 'shipped');
        self::pdo()->exec("UPDATE `notifications-events` SET modified = '2020-01-01 00:00:00'");

        // A run with this limit gives up after ten events
        (new CommandTester(new EventsSend()))->execute(['--limit' => 1]);
        $tester = new CommandTester(new EventsSend());
        $tester->execute(['--limit' => 1]);
        self::assertStringContainsString('Sent [1] events', $tester->getDisplay());
    }

    public function testSkippedEventsDoNotCountForTheLimit(): void
    {
        $this->topic('shipped');
        NotifierBuilder::fire(self::order(), 'shipped');
        self::pdo()->exec('UPDATE `notifications-events` SET target_id = 99');
        NotifierBuilder::fire(self::order(), 'shipped');

        $tester = new CommandTester(new EventsSend());
        $tester->execute(['--limit' => 1]);
        self::assertStringContainsString('Sent [1] events', $tester->getDisplay());
        self::assertCount(1, self::rows('SELECT id FROM emails'));
    }

    public function testChannelsThatFailForOnePersonDoNotStopTheOthers(): void
    {
        $this->topic('refused', 'subscriber');
        app()->set('log', new NullLogger());
        $event = NotifierBuilder::send(self::order(), 'refused');

        self::assertSame('sent', $event->getStatus()->getName());
        self::assertCount(1, self::rows('SELECT id FROM emails'));
    }

    public function testEventOfADeletedRecordIsSkipped(): void
    {
        $this->topic('shipped');
        NotifierBuilder::fire(self::order(), 'shipped');
        self::pdo()->exec('DELETE FROM `orders`');
        ModelLocator::get('orders')->getRegistry()->unset('7');

        (new CommandTester(new EventsSend()))->execute([]);
        self::assertSame([['status' => 'skipped']], self::rows('SELECT status FROM `notifications-events`'));
    }

    private function topic(string $trigger, string $recipient = 'customer'): void
    {
        self::pdo()->exec("INSERT INTO `notifications-topics` (target, `trigger`) VALUES ('orders', '$trigger')");
        $id = self::pdo()->lastInsertId();
        self::pdo()->exec("INSERT INTO `notifications-recipients` (id_topic, recipient) VALUES ($id, '$recipient')");
        self::pdo()->exec("INSERT INTO `notifications-templates` (id_topic, recipient, channel, subject, content)
            VALUES ($id, '$recipient', 'email', 'Order {{order.number}}', '<p>Number {{order.number}}</p>')");
    }
}
