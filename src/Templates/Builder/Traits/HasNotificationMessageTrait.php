<?php

namespace ByTIC\NotifierBuilder\Templates\Builder\Traits;

use ByTIC\Notifier\Notifications\Notification;
use ByTIC\NotifierBuilder\Exceptions\NotificationTemplateNotFoundException;
use ByTIC\NotifierBuilder\Templates\Models\Template;
use Nip\Records\AbstractModels\Record;

/**
 * Trait HasNotificationMessageTrait.
 *
 * @method Notification getNotification
 */
trait HasNotificationMessageTrait
{
    /**
     * @var Record|Template|null
     */
    protected Record|Template|null $notificationTemplate = null;

    /**
     * Returns the email subject.
     *
     * @return string
     */
    public function generateEmailSubject()
    {
        return $this->requireNotificationTemplate()->getSubject();
    }

    /**
     * Returns the email content.
     *
     * @return string|null
     */
    protected function generateEmailContent()
    {
        return $this->requireNotificationTemplate()->getContent();
    }

    public function getNotificationTemplate(): Template|Record|null
    {
        return $this->notificationTemplate;
    }

    protected function requireNotificationTemplate(): Template|Record
    {
        return $this->getNotificationTemplate()
            ?? throw new NotificationTemplateNotFoundException('The notification has no template for its topic, recipient and channel. Add one in the administration, or with "notifier-builder:topics:sync".');
    }

    /**
     * @param Template $template
     */
    public function setNotificationTemplate($template): static
    {
        $this->notificationTemplate = $template;
        return $this;
    }
}
