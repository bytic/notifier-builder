<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder;

use ByTIC\NotifierBuilder\Events\Actions\Create\FireEventByTargetTrigger;
use ByTIC\NotifierBuilder\Events\Models\Event;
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
}
