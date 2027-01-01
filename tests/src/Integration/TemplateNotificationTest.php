<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Integration;

use ByTIC\Notifications\ChannelManager;
use ByTIC\NotifierBuilder\Console\Commands\TopicsSync;
use ByTIC\NotifierBuilder\Notifications\Actions\SendByTopicRecipient;
use ByTIC\NotifierBuilder\Notifications\NotificationFactory;
use ByTIC\NotifierBuilder\Notifications\TemplateNotification;
use ByTIC\NotifierBuilder\NotifierBuilder;
use ByTIC\NotifierBuilder\Recipients\Actions\GenerateNotifiables;
use ByTIC\NotifierBuilder\Recipients\Models\Recipient;
use ByTIC\NotifierBuilder\Tests\Fixtures\Notifications\Orders\Shipped\CustomersNotification;
use ByTIC\NotifierBuilder\Topics\PackageTopics;
use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;
use Nip\Collection;
use Nip\Records\Locator\ModelLocator;
use Psr\Log\AbstractLogger;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Notifier\Notification\EmailNotificationInterface;
use Symfony\Component\Notifier\Notification\Notification as SymfonyNotification;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\Notifier\Recipient\Recipient as SymfonyRecipient;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

/**
 * An application without notification classes: the topics come from the configuration.
 */
class TemplateNotificationTest extends DatabaseTestCase
{
    private object $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->notifier = new class implements NotifierInterface {
            public array $sent = [];
            public ?\Exception $error = null;

            public function send(SymfonyNotification $notification, RecipientInterface ...$recipients): void
            {
                if (null !== $this->error) {
                    throw $this->error;
                }
                $this->sent[] = [$notification, $recipients[0]];
            }
        };
        app()->set('notifier', $this->notifier);
        // Forgets the channels that keep the notifier of the test before
        (new \ReflectionProperty(ChannelManager::class, 'channels'))->setValue(ChannelManager::instance(), new Collection());
        self::configure(['channels' => ['email' => 'emailDb'], 'namespace' => null, 'topics' => ['orders' => ['paid' => [
            'customer' => [
                'subject' => 'Order {{order.number}} for {{ customer.name }}',
                'content' => '<p>Hello {{customer.name}}, {{unknown}}</p>',
            ],
        ]]]]);
    }

    public function testSyncCreatesOnlyWhatIsMissing(): void
    {
        $tester = new CommandTester(new TopicsSync());
        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('Created [3] records', $tester->getDisplay());

        self::pdo()->exec("UPDATE `notifications-templates` SET subject = 'Edited'");
        self::pdo()->exec("UPDATE `notifications-recipients` SET active = 'no'");
        $tester->execute([]);
        self::assertStringContainsString('Nothing to create', $tester->getDisplay());
        self::assertSame([['subject' => 'Edited']], self::rows('SELECT subject FROM `notifications-templates`'));
        self::assertSame([['active' => 'no']], self::rows('SELECT active FROM `notifications-recipients`'));
    }

    public function testEmailWithTheValuesOfTheRecord(): void
    {
        $this->sync();
        $event = NotifierBuilder::send(self::order(), 'paid');

        self::assertSame('sent', $event->getStatus()->getName());
        $email = self::rows('SELECT `to`, subject, body, vars FROM emails')[0];
        self::assertSame('ana@example.com', $email['to']);
        self::assertSame('Order A-7 for Ana <b>Pop</b>', $email['subject']);
        self::assertStringContainsString('Hello Ana &lt;b&gt;Pop&lt;/b&gt;, {{unknown}}', $email['body']);
        self::assertSame([], json_decode($email['vars'], true));
    }

    public function testNoTopic(): void
    {
        self::assertNull(NotifierBuilder::fire(self::order(), 'paid'));
    }

    public function testTopicsOfANamespace(): void
    {
        self::configure(['namespace' => 'shop']);
        $this->sync();

        self::assertSame([['target' => 'shop::orders']], self::rows('SELECT target FROM `notifications-topics`'));
        self::assertSame('sent', NotifierBuilder::send(self::order(), 'paid')->getStatus()->getName());

        $target = NotifierBuilderModels::topics()->findOneByParams([])->getTarget();
        self::assertInstanceOf(CustomersNotification::class, NotificationFactory::create($target, 'shipped', 'customer'));
    }

    public function testEachChannelHasItsTemplate(): void
    {
        self::configure(['channels' => ['email' => 'email'], 'topics' => ['orders' => ['sent' => [
            'customer' => [
                'channels' => ['email', 'sms', 'in_app'],
                'templates' => [
                    'email' => ['subject' => 'Sent', 'content' => '<p>{{customer.name}}</p>'],
                    'sms' => ['content' => '<p>{{order.number}} &amp; more</p>'],
                ],
            ],
        ]]]]);
        $this->sync();
        NotifierBuilder::send(self::order(), 'sent');

        self::assertCount(2, $this->notifier->sent);
        [[$email, $recipient], [$sms, $phone]] = $this->notifier->sent;
        self::assertInstanceOf(EmailNotificationInterface::class, $email);
        $message = $email->asEmailMessage(new SymfonyRecipient($recipient->getEmail()))->getMessage();
        self::assertSame('Sent', $message->getSubject());
        self::assertStringContainsString('Ana &lt;b&gt;Pop', $message->getHtmlBody());
        self::assertSame('A-7 & more', $sms->getSubject());
        self::assertSame('+40700000000', $phone->getPhone());
        self::assertSame([], self::rows('SELECT id FROM emails'));
    }

    public function testEmailIsNotSentAgainWhenTheSmsFails(): void
    {
        self::configure(['topics' => ['orders' => ['delayed' => [
            'customer' => ['channels' => ['email', 'sms'], 'subject' => 'Sent', 'content' => 'Sent'],
        ]]]]);
        $this->sync();
        $this->notifier->error = new \RuntimeException('No credit');
        $logger = new class extends AbstractLogger {
            public array $messages = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->messages[] = (string) $message;
            }
        };
        app()->set('log', $logger);
        $event = NotifierBuilder::send(self::order(), 'delayed');

        self::assertSame('sent', $event->getStatus()->getName());
        self::assertCount(1, self::rows('SELECT id FROM emails'));
        self::assertStringContainsString('No credit', $logger->messages[0]);
    }

    public function testListOfRecordsAndMissingRecord(): void
    {
        self::configure(['topics' => ['orders' => ['listed' => [
            'missing' => ['subject' => 'Sent', 'content' => 'Sent'],
            'subscribers' => ['subject' => 'Sent', 'content' => 'Sent'],
        ]]]]);
        $this->sync();
        app()->set('log', new NullLogger());
        $event = NotifierBuilder::send(self::order(), 'listed');

        self::assertSame('sent', $event->getStatus()->getName());
        self::assertCount(2, self::rows('SELECT id FROM emails'));
    }

    public function testRecipientWithoutChannelDoesNotHideAnError(): void
    {
        self::configure(['topics' => ['orders' => ['hidden' => [
            'customer' => ['channels' => ['in_app'], 'content' => 'Sent'],
            'subscribers' => ['channels' => ['sms'], 'content' => 'Sent'],
        ]]]]);
        $this->sync();
        $this->notifier->error = new \RuntimeException('No credit');
        $event = NotifierBuilder::fire(self::order(), 'hidden');

        $this->expectExceptionMessage('No credit');
        $event->send();
    }

    public function testChannelsThatShareATransportKeepTheirTemplates(): void
    {
        self::configure(['channels' => ['push' => 'chat', 'in_app' => 'chat'], 'topics' => ['orders' => ['shared' => [
            'customer' => ['channels' => ['push', 'in_app'], 'templates' => [
                'push' => ['subject' => 'Push', 'content' => 'Push'],
                'in_app' => ['subject' => 'In app', 'content' => 'In app'],
            ]],
        ]]]]);
        $this->sync();
        NotifierBuilder::send(self::order(), 'shared');
        self::configure(['channels' => ['push' => 'push', 'in_app' => null]]);

        self::assertSame(
            ['Push', 'In app'],
            array_map(fn (array $sent) => $sent[0]->getSubject(), $this->notifier->sent)
        );
    }

    public function testErrorIsThrownWhenNobodyGotTheNotification(): void
    {
        self::configure(['topics' => ['orders' => ['refused' => [
            'customer' => ['channels' => ['sms'], 'content' => 'Sent'],
        ]]]]);
        $this->sync();
        $this->notifier->error = new \RuntimeException('No credit');
        $event = NotifierBuilder::fire(self::order(), 'refused');
        try {
            $event->send();
            self::fail('No exception');
        } catch (\RuntimeException $exception) {
            self::assertSame('No credit', $exception->getMessage());
        }
        self::assertSame([['status' => 'pending']], self::rows('SELECT status FROM `notifications-events`'));
    }

    public function testSendWithoutEvent(): void
    {
        $this->sync();
        SendByTopicRecipient::for(self::order())->withTarget('orders')->withTrigger('paid')
            ->withRecipientName('customer')->send();

        self::assertCount(1, self::rows('SELECT id FROM emails'));
        self::assertSame([], self::rows('SELECT id FROM `notifications-events`'));
    }

    public function testMergeFieldsForTheAdministration(): void
    {
        $this->sync();
        /** @var Recipient $recipient */
        $recipient = NotifierBuilderModels::recipients()->findOneByParams([]);
        $notification = NotificationFactory::createFromRecipient($recipient);
        self::assertInstanceOf(TemplateNotification::class, $notification);
        $notification->setNotificationMessage(NotifierBuilderModels::templates()->findOneByParams([]));

        self::assertSame(
            ['record' => ['order.number', 'customer.name']],
            $notification->generateMessageBuilder()->getMergeFields()
        );
    }

    public function testTemplateIsCreatedWithoutText(): void
    {
        $this->sync();
        $recipient = NotifierBuilderModels::recipients()->findOneByParams([]);
        $template = \ByTIC\NotifierBuilder\Templates\Actions\Find\FindOrCreateTemplatesByParents::for(
            $recipient->getTopic(),
            'customer',
            'push'
        )->orCreate()->fetch();

        self::assertGreaterThan(0, $template->id);
    }

    public function testDeliverToTheRecordItself(): void
    {
        PackageTopics::add('hello', static fn () => ['customers' => ['welcomed' => [
            'customer' => ['subject' => 'Welcome', 'content' => '<p>Hi</p>'],
        ]]]);
        try {
            $customer = ModelLocator::get('customers')->findOne(1);
            self::assertSame(1, NotifierBuilder::deliver($customer, 'welcomed'));
            self::assertSame(0, NotifierBuilder::deliver($customer, 'unknown'));
        } finally {
            PackageTopics::forget();
        }

        self::assertSame([['to' => 'ana@example.com', 'subject' => 'Welcome']], self::rows('SELECT `to`, subject FROM emails'));
        self::assertSame([], self::rows('SELECT id FROM `notifications-events`'));
    }

    public function testClassOfTheConfiguration(): void
    {
        self::configure(['topics' => ['orders' => [
            'linked' => ['customer' => ['notification' => LinkedNotification::class]],
            'shipped' => ['customer' => ['notification' => LinkedNotification::class]],
            'wrong' => ['customer' => ['notification' => \stdClass::class]],
        ]]]);

        self::assertInstanceOf(LinkedNotification::class, NotificationFactory::create('shop::orders', 'linked', 'customer'));
        // The class with the expected name wins
        self::assertInstanceOf(CustomersNotification::class, NotificationFactory::create('orders', 'shipped', 'customer'));
        self::assertSame(TemplateNotification::class, NotificationFactory::classFor('orders', 'linked', 'seller'));
        $this->expectException(\InvalidArgumentException::class);
        NotificationFactory::create('orders', 'wrong', 'customer');
    }

    public function testDeliverFails(): void
    {
        self::configure(['topics' => ['orders' => ['unpaid' => [
            'customer' => ['channels' => ['sms'], 'content' => 'Sent'],
        ]]]]);
        $this->notifier->error = new \RuntimeException('No credit');

        $this->expectExceptionMessage('No credit');
        NotifierBuilder::deliver(self::order(), 'unpaid');
    }

    public function testListOfRecordsWithoutTheTrait(): void
    {
        self::configure(['topics' => ['orders' => ['opened' => ['branch' => ['subject' => 'Open', 'content' => 'x']]]]]);

        self::assertSame(1, NotifierBuilder::deliver(self::order(), 'opened'));
        self::assertSame([['to' => 'office@example.com']], self::rows('SELECT `to` FROM emails'));
    }

    public function testRecordWithoutTheTraitButWithAnAddress(): void
    {
        $recipient = new Recipient();
        $recipient->writeData(['recipient' => 'office']);
        $notifiables = GenerateNotifiables::forSubject($recipient, self::order())->handle();

        self::assertSame('office@example.com', $notifiables[0]->routeNotificationFor('mail'));
    }

    private function sync(): void
    {
        (new CommandTester(new TopicsSync()))->execute([]);
    }
}

class LinkedNotification extends TemplateNotification
{
}
