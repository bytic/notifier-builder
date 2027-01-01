<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Events\Dispatcher;

use ByTIC\NotifierBuilder\Events\Models\EventTrait;
use ByTIC\NotifierBuilder\Exceptions\NotificationModelNotFoundException;
use ByTIC\NotifierBuilder\Exceptions\NotificationRecipientModelNotFoundException;
use ByTIC\NotifierBuilder\Notifications\Actions\SendByTopicRecipient;
use ByTIC\NotifierBuilder\Notifications\Delivery;
use ByTIC\NotifierBuilder\Recipients\Models\RecipientTrait;

/**
 * Class EventDispatcher.
 */
class EventDispatcher
{
    /**
     * @var EventTrait
     */
    protected $event;

    protected $recipients = null;

    /**
     * EventDispatcher constructor.
     *
     * @param EventTrait $event
     */
    public function __construct($event)
    {
        $this->event = $event;
    }

    /**
     * @param $event
     *
     * @return EventDispatcher
     */
    public static function create($event)
    {
        $dispatcher = new static($event);

        return $dispatcher;
    }

    /**
     * @throws NotificationModelNotFoundException
     * @throws NotificationRecipientModelNotFoundException
     */
    public function dispatch()
    {
        $recipients = $this->getRecipients();
        $delivery = new Delivery();
        foreach ($recipients as $recipient) {
            if (true === $recipient->isActive()) {
                $delivery->attempt(fn () => $this->dispatchForRecipient($recipient));
            }
        }
        $delivery->finish();
    }

    /**
     * @param RecipientTrait $recipient
     *
     * @throws NotificationModelNotFoundException
     * @throws NotificationRecipientModelNotFoundException
     */
    public function dispatchForRecipient($recipient)
    {
        if ($recipient->isActive() !== true) {
            return;
        }
        SendByTopicRecipient::fromEvent($this->getEvent())
            ->withRecipient($recipient)
            ->send();
    }

    /**
     * @return EventTrait
     */
    public function getEvent()
    {
        return $this->event;
    }

    /**
     * @return RecipientTrait[]
     */
    public function getRecipients()
    {
        if (null === $this->recipients) {
            $this->initRecipients();
        }

        return $this->recipients;
    }

    protected function initRecipients()
    {
        $this->setRecipients($this->getEvent()->getRecipients());
    }

    /**
     * @param mixed $recipients
     */
    public function setRecipients($recipients)
    {
        $this->recipients = $recipients;
    }
}
