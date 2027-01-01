<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder;

use ByTIC\NotifierBuilder\Events\Actions\Create\FireEventByTargetTrigger;
use ByTIC\NotifierBuilder\Events\Models\Event;
use ByTIC\NotifierBuilder\Notifications\Actions\SendByTopicRecipient;
use ByTIC\NotifierBuilder\Notifications\Delivery;
use ByTIC\NotifierBuilder\Topics\Actions\CreateTopicTarget;
use ByTIC\NotifierBuilder\Topics\Actions\FindTopicByTargetTrigger;
use ByTIC\NotifierBuilder\Topics\Actions\SyncTopics;
use ByTIC\NotifierBuilder\Topics\PackageTopics;
use ByTIC\NotifierBuilder\Utility\PackageConfig;
use Nip\Records\AbstractModels\Record;

/**
 * What an application calls to notify people about one of its records:
 *
 *     NotifierBuilder::fire($order, 'paid');
 */
final class NotifierBuilder
{
    /**
     * For a package that brings topics with their first texts, in the format of the key "topics" of the configuration.
     * The application can change or turn off each one there. Call it in boot() of the service provider of the package.
     *
     * @param callable(): array<string, array<string, mixed>> $topics
     */
    public static function addTopics(string $package, callable $topics): void
    {
        PackageTopics::add($package, $topics);
    }

    /**
     * Stores an event, which the command notifier-builder:events:send sends later.
     *
     * @return Event|null Null if there is no topic for this kind of record and trigger
     */
    public static function fire(Record $record, string $trigger): ?Event
    {
        $action = FireEventByTargetTrigger::for($record, $trigger);
        $namespace = (string) PackageConfig::namespace();
        if ('' !== $namespace) {
            $action->withNamespace($namespace);
        }

        return $action->fire() ?: null;
    }

    /**
     * Stores an event and sends it at once. If that fails, the command tries again later.
     *
     * @return Event|null Null if there is no topic for this kind of record and trigger
     */
    public static function send(Record $record, string $trigger): ?Event
    {
        $event = self::fire($record, $trigger);
        $event?->send();

        return $event;
    }

    /**
     * Sends at once and stores no event, so there is no new try later. It is for texts with a value that only exists now,
     * such as the link to a new password. A topic of the configuration that is missing in the database is created.
     *
     * @return int How many notifications were sent
     *
     * @throws \Throwable If nobody got it because of an error
     */
    public static function deliver(Record $record, string $trigger): int
    {
        $target = CreateTopicTarget::from($record)->withNamespace(PackageConfig::namespace() ?: null)->get();
        $topic = FindTopicByTargetTrigger::for($target, $trigger)->fetch();
        if (!$topic) {
            $name = $record->getManager()->getMorphName();
            $recipients = PackageConfig::topics()[$name][$trigger] ?? null;
            if (null === $recipients) {
                return 0;
            }
            SyncTopics::from([$name => [$trigger => $recipients]])->handle();
            $topic = FindTopicByTargetTrigger::for($target, $trigger)->fetch();
        }

        $delivery = new Delivery();
        $sent = 0;
        foreach ($topic->getRecipients() as $recipient) {
            if (!$recipient->isActive()) {
                continue;
            }
            $delivery->attempt(static function () use ($record, $topic, $recipient, &$sent): int {
                $count = SendByTopicRecipient::for($record)->withTopic($topic)->withRecipient($recipient)->send();
                $sent += $count;

                return $count;
            });
        }
        $delivery->finish();

        return $sent;
    }
}
