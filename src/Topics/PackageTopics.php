<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Topics;

/**
 * The topics that other packages bring, with their first texts.
 *
 * @internal Use NotifierBuilder::addTopics()
 */
final class PackageTopics
{
    /**
     * @var array<string, callable>
     */
    private static array $packages = [];

    /**
     * @param callable(): array<string, array<string, mixed>> $topics
     */
    public static function add(string $package, callable $topics): void
    {
        self::$packages[$package] = $topics;
    }

    public static function forget(): void
    {
        self::$packages = [];
    }

    /**
     * @param array<string, array<string, mixed>> $application The configuration of the application, which wins
     *
     * @return array<string, array<string, mixed>>
     */
    public static function mergedWith(array $application): array
    {
        $topics = [];
        foreach (self::$packages as $package) {
            foreach ($package() as $target => $triggers) {
                foreach ($triggers as $trigger => $recipients) {
                    $topics[$target][$trigger] ??= self::mergeRecipients([], (array) $recipients);
                }
            }
        }
        foreach ($application as $target => $triggers) {
            if (self::isOff($triggers)) {
                unset($topics[$target]);
                continue;
            }
            foreach ((array) $triggers as $trigger => $recipients) {
                $topics[$target][$trigger] = self::isOff($recipients)
                    ? null
                    : self::mergeRecipients($topics[$target][$trigger] ?? [], (array) $recipients);
            }
        }

        return array_filter(array_map('array_filter', $topics));
    }

    /**
     * @param array<string, mixed> $recipients
     * @param array<mixed>         $changes
     *
     * @return array<string, mixed>
     */
    private static function mergeRecipients(array $recipients, array $changes): array
    {
        foreach ($changes as $name => $options) {
            // A list of names is enough for recipients without options
            if (\is_int($name)) {
                [$name, $options] = [(string) $options, []];
            }
            if (self::isOff($options)) {
                unset($recipients[$name]);
                continue;
            }
            $options = (array) $options;
            $current = $recipients[$name] ?? [];
            $recipients[$name] = $options + $current;
            if (isset($options['templates'], $current['templates'])) {
                $recipients[$name]['templates'] = array_replace_recursive($current['templates'], $options['templates']);
            }
        }

        return $recipients;
    }

    private static function isOff($value): bool
    {
        return null === $value || false === $value;
    }
}
