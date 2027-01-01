<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Topics\Actions;

use ByTIC\NotifierBuilder\Channels\Dto\ChannelsEnum;
use ByTIC\NotifierBuilder\Templates\Actions\Find\FindOrCreateTemplatesByParents;
use ByTIC\NotifierBuilder\Topics\Dto\TopicTarget;
use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;
use ByTIC\NotifierBuilder\Utility\PackageConfig;
use Nip\Records\AbstractModels\Record;

/**
 * Creates the topics of the configuration, with their recipients and templates.
 *
 * It only adds what is missing. What people changed or wrote in the administration stays.
 */
final class SyncTopics
{
    /**
     * @var string[]
     */
    private array $created = [];

    /**
     * @param array<string, array<string, mixed>> $topics
     */
    private function __construct(private readonly array $topics)
    {
    }

    /**
     * @param array<string, array<string, mixed>>|null $topics Null for the key "topics" of the configuration
     */
    public static function from(?array $topics = null): self
    {
        return new self($topics ?? PackageConfig::topics());
    }

    /**
     * @return string[] What was created
     */
    public function handle(): array
    {
        $this->created = [];
        foreach ($this->topics as $target => $triggers) {
            foreach ((array) $triggers as $trigger => $recipients) {
                $this->syncTopic((string) $target, (string) $trigger, (array) $recipients);
            }
        }

        return $this->created;
    }

    private function syncTopic(string $repository, string $trigger, array $recipients): void
    {
        $target = (new TopicTarget())->setNamespace(PackageConfig::namespace())->setRepository($repository);
        $name = $target . ' ' . $trigger;
        $topic = FindTopicByTargetTrigger::for($target, $trigger)->fetch();
        if (null === $topic) {
            $topic = FindTopicByTargetTrigger::for($target, $trigger)->orCreate()->fetch();
            $this->created[] = 'topic ' . $name;
        }

        foreach ($recipients as $recipient => $options) {
            // A list of names is enough for recipients without options
            if (\is_int($recipient)) {
                [$recipient, $options] = [(string) $options, []];
            }
            $this->syncRecipient($topic, $name, $recipient, (array) $options);
        }
    }

    private function syncRecipient(Record $topic, string $topicName, string $name, array $options): void
    {
        $channels = (array) ($options['channels'] ?? ChannelsEnum::EMAIL->value);
        foreach ($channels as $channel) {
            if (null === ChannelsEnum::tryFrom((string) $channel)) {
                throw new \InvalidArgumentException(sprintf('Unknown channel "%s" for "%s" in the topic "%s". Use one of: %s.', $channel, $name, $topicName, implode(', ', ChannelsEnum::all())));
            }
        }

        $repository = NotifierBuilderModels::recipients();
        $found = $repository->findOneByParams(['where' => [
            ['`id_topic` = ?', $topic->id],
            ['`recipient` = ?', $name],
        ]]);
        if (!$found) {
            $repository->getNewRecord([
                'id_topic' => $topic->id,
                'recipient' => $name,
                'type' => $options['type'] ?? 'single',
                'channels' => implode(',', $channels),
                'active' => ($options['active'] ?? true) ? 'yes' : 'no',
            ])->saveRecord();
            $this->created[] = 'recipient ' . $name . ' of ' . $topicName;
        }

        foreach ($channels as $channel) {
            // One text for all channels, or one for each under "templates"
            $text = $options['templates'][$channel] ?? $options;
            if (!isset($text['subject']) && !isset($text['content'])) {
                continue;
            }
            $finder = FindOrCreateTemplatesByParents::for($topic, $name, $channel);
            if (null === $finder->fetch()) {
                $finder->orCreate([
                    'subject' => (string) ($text['subject'] ?? ''),
                    'content' => (string) ($text['content'] ?? ''),
                ])->fetch();
                $this->created[] = $channel . ' template for ' . $name . ' of ' . $topicName;
            }
        }
    }
}
