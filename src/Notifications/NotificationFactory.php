<?php

namespace ByTIC\NotifierBuilder\Notifications;

use ByTIC\NotifierBuilder\Recipients\Models\RecipientTrait;
use ByTIC\NotifierBuilder\Topics\Dto\TopicTarget;
use ByTIC\NotifierBuilder\Utility\PackageConfig;

/**
 * Class NotificationFactory.
 */
class NotificationFactory extends \ByTIC\Notifier\Notifications\NotificationFactory
{
    /**
     * The notification of the application or of a package, or one that sends the templates if there is no class for it.
     *
     * {@inheritDoc}
     */
    public static function create($target, $trigger, $recipient, $params = [])
    {
        $class = static::classFor($target, $trigger, $recipient);

        return TemplateNotification::class === $class ? new $class() : new $class(...$params);
    }

    /**
     * The class linked to a recipient of a topic: the one of the application with the expected name, or the key
     * "notification" of that recipient in the configuration, which a package can fill too.
     *
     * @return class-string
     */
    public static function classFor($target, $trigger, $recipient): string
    {
        // "shop::orders" is a topic of one of several applications, and its classes are named after "orders"
        $separator = strrpos((string) $target, TopicTarget::NAMESPACE_SEPARATOR);
        if (false !== $separator) {
            $target = substr((string) $target, $separator + \strlen(TopicTarget::NAMESPACE_SEPARATOR));
        }
        $class = static::generateNotificationName($target, $trigger, $recipient);
        if (class_exists($class)) {
            return $class;
        }

        $class = PackageConfig::topics()[$target][$trigger][$recipient]['notification'] ?? null;
        if (null === $class) {
            return TemplateNotification::class;
        }
        if (!is_string($class) || !is_subclass_of($class, Notification::class)) {
            throw new \InvalidArgumentException(sprintf('The notification of "%s" in the topic "%s %s" must be a class that extends %s.', $recipient, $target, $trigger, Notification::class));
        }

        return $class;
    }

    /**
     * @param RecipientTrait $recipient
     * @param array          $params
     *
     * @return \ByTIC\Notifications\Notification|Notification
     */
    public static function createFromRecipient($recipient, $params = [])
    {
        $notification = static::create(
            $recipient->getTopic()->getTarget(),
            $recipient->getTopic()->getTrigger(),
            $recipient->getRecipient(),
            $params
        );
        if (method_exists($notification, 'setRecipient')) {
            $notification->setRecipient($recipient);
        }

        return $notification;
    }
}
