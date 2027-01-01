<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Notifications;

use ByTIC\NotifierBuilder\Channels\Dto\ChannelsEnum;
use ByTIC\NotifierBuilder\Templates\Builder\TemplateEmailBuilder;
use ByTIC\NotifierBuilder\Utility\PackageConfig;
use Symfony\Component\Notifier\Notification\Notification as SymfonyNotification;

/**
 * Sends the templates of a topic, for a topic without a notification class in the application.
 *
 * It uses the channels of the recipient. The key "channels" of the configuration names the channel of bytic/notifier
 * for each.
 */
class TemplateNotification extends Notification
{
    private ?string $channel = null;

    /**
     * Each channel has its own template, and toSymfony() does not get the channel from bytic/notifier.
     *
     * @param string $channel A channel of the recipient, such as "sms"
     */
    public function usingChannel(string $channel): static
    {
        $notification = clone $this;
        $notification->channel = $channel;

        return $notification;
    }

    /**
     * @return array<string, string> The channel of bytic/notifier for each channel of the recipient
     */
    public function channels(): array
    {
        $channels = $this->getRecipient()?->getChannelsArray() ?: [ChannelsEnum::EMAIL->value];

        return array_intersect_key(PackageConfig::channels(), array_flip($channels));
    }

    public function via($notifiable)
    {
        return array_values($this->channels());
    }

    public function toSymfony($notifiable): SymfonyNotification
    {
        $name = $this->channel ?? ChannelsEnum::EMAIL->value;
        $builder = $this->generateMessageBuilder();
        $builder->setNotificationTemplate($this->getNotificationMessage($name));

        return TemplateSymfonyNotification::fromBuilder($builder, $name);
    }

    public function generateMessageBuilder($type = 'mail')
    {
        $builder = parent::generateMessageBuilder($type);
        $topic = $this->getTopic() ?: $this->getRecipient()?->getTopic();
        $manager = $topic?->getTargetManager();
        if ($manager && $builder instanceof TemplateEmailBuilder) {
            $builder->setRecordClass($manager->getModel());
        }

        return $builder;
    }

    public function generateMailBuilderClass()
    {
        return TemplateEmailBuilder::class;
    }
}
