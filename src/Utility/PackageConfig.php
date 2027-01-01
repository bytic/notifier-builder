<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Utility;

use ByTIC\NotifierBuilder\Channels\Dto\ChannelsEnum;
use ByTIC\NotifierBuilder\NotifierBuilderProvider;
use ByTIC\NotifierBuilder\Topics\PackageTopics;

/**
 * Class PackageConfig.
 */
class PackageConfig extends \ByTIC\PackageBase\Utility\PackageConfig
{
    protected $name = NotifierBuilderProvider::NAME;

    public static function configPath(): string
    {
        return PathsHelpers::config('/notifier-builder.php');
    }

    /**
     * @throws \Exception
     */
    public static function databaseConnection(): ?string
    {
        return (string) static::instance()->get('database.connection');
    }

    public static function shouldRunMigrations(): bool
    {
        return false !== static::instance()->get('database.migrations', false);
    }

    /**
     * The channel of bytic/notifier for each channel of a recipient.
     *
     * @return array<string, string>
     */
    public static function channels(): array
    {
        $channels = static::toArray(static::instance()->get('channels', []));

        return array_filter($channels + [
            ChannelsEnum::EMAIL->value => 'emailDb',
            ChannelsEnum::SMS->value => 'sms',
            ChannelsEnum::PUSH->value => 'push',
        ]);
    }

    /**
     * The topics that the command notifier-builder:topics:sync creates: those of the application and of its packages.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function topics(): array
    {
        return PackageTopics::mergedWith(static::toArray(static::instance()->get('topics', [])));
    }

    private static function toArray($value): array
    {
        return is_object($value) && method_exists($value, 'toArray') ? $value->toArray() : (array) $value;
    }

    public static function namespace(): ?string
    {
        return static::instance()->get('namespace');
    }
}
