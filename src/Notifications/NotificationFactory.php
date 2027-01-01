<?php

namespace ByTIC\NotifierBuilder\Notifications;

use ByTIC\NotifierBuilder\Recipients\Models\RecipientTrait;
use ByTIC\NotifierBuilder\Topics\Dto\TopicTarget;

/**
 * Class NotificationFactory.
 */
class NotificationFactory extends \ByTIC\Notifier\Notifications\NotificationFactory
{
    /**
     * The notification of the application, or one that sends the templates if the application has no class for it.
     *
     * {@inheritDoc}
     */
    public static function create($target, $trigger, $recipient, $params = [])
    {
        // "shop::orders" is a topic of one of several applications, and its classes are named after "orders"
        $separator = strrpos((string) $target, TopicTarget::NAMESPACE_SEPARATOR);
        if (false !== $separator) {
            $target = substr((string) $target, $separator + \strlen(TopicTarget::NAMESPACE_SEPARATOR));
        }
        if (!class_exists(static::generateNotificationName($target, $trigger, $recipient))) {
            return new TemplateNotification();
        }

        return parent::create($target, $trigger, $recipient, $params);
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
