<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Recipients\Actions;

use ByTIC\Notifications\Notifiable;
use ByTIC\Notifier\Recipients\OnDemandNotifiable;
use ByTIC\NotifierBuilder\Events\Models\Event;
use ByTIC\NotifierBuilder\Exceptions\NotificationRecipientModelNotFoundException;
use ByTIC\NotifierBuilder\Recipients\Models\IsRecipientTrait;
use ByTIC\NotifierBuilder\Recipients\Models\Recipient;
use Nip\Records\AbstractModels\Record;

class GenerateNotifiables
{
    /**
     * @var Event|Record
     */
    protected $event;

    /**
     * @var Recipient|Record
     */
    protected $recipient;

    private $subject;

    public static function for($recipient, $event): self
    {
        $self = new self();
        $self->event = $event;
        $self->recipient = $recipient;

        return $self;
    }

    /**
     * For a notification about a record, which may have no event.
     */
    public static function forSubject($recipient, $subject, $event = null): self
    {
        $self = static::for($recipient, $event);
        $self->subject = $subject;

        return $self;
    }

    /**
     * A record without the trait Notifiable gets its address from its "email". Anything else stays as it is.
     */
    public static function routable($notifiable)
    {
        if (!$notifiable instanceof Record
            || method_exists($notifiable, 'routeNotificationFor')
            || empty($notifiable->email)
        ) {
            return $notifiable;
        }

        return new OnDemandNotifiable((string) $notifiable->email, (string) ($notifiable->phone_number ?? ''));
    }

    public function handle()
    {
        $notifiableModels =
            GenerateRecipients::forSubject($this->recipient, $this->subject ?? $this->event->getModel())
                ->generate();

        if ($notifiableModels) {
            /* @var IsRecipientTrait $notifiableModels */
            if (is_object($notifiableModels) && method_exists($notifiableModels, 'generateNotifiables')) {
                return $notifiableModels->generateNotifiables();
            }

            if (is_iterable($notifiableModels) && !$notifiableModels instanceof Record) {
                return $notifiableModels;
            }
            $notifiable = self::routable($notifiableModels);
            if (is_object($notifiable) && method_exists($notifiable, 'routeNotificationFor')) {
                return [$notifiable];
            }

            throw new \LogicException('Add the trait '.Notifiable::class.' to '.get_debug_type($notifiableModels).', so that it can get notifications.');
        }

        throw new NotificationRecipientModelNotFoundException('No model found in recipient '.$this->recipient->recipient.($this->event ? ' from notification event ['.$this->event->id.']' : ''));
    }
}
