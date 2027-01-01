<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Recipients\Actions;

use ByTIC\NotifierBuilder\Events\Models\Event;
use ByTIC\NotifierBuilder\Exceptions\NotificationModelNotFoundException;
use ByTIC\NotifierBuilder\Recipients\Models\Recipient;
use Nip\Records\Record;

class GenerateRecipients
{
    protected $subject;
    protected Recipient $recipient;

    /**
     * @return static
     *
     * @throws NotificationModelNotFoundException
     */
    public static function forEvent($recipient, Event $event): self
    {
        return static::forSubject($recipient, $event->getModel());
    }

    /**
     * @return static
     */
    public static function forSubject(Recipient $recipient, $subject): self
    {
        $self = new self();
        $self->subject = $subject;
        $self->recipient = $recipient;

        return $self;
    }

    /**
     * @return null
     */
    public function generate()
    {
        $method = $this->generateRecipientGetterMethod($this->recipient->getRecipient());
        if ($this->subject instanceof Record) {
            if ($this->isTheSubject($method)) {
                return $this->subject;
            }

            return $this->subject->$method();
        }

        return null;
    }

    /**
     * A notification about a user can go to that user: the recipient "user" of the topic "users".
     */
    private function isTheSubject(string $method): bool
    {
        $manager = $this->subject->getManager();

        return $method === static::generateRecipientGetterMethod($manager->getMorphName())
            && !method_exists($this->subject, $method)
            && !$manager->hasRelation(substr($method, 3));
    }

    /**
     * @param string $name
     */
    public static function generateRecipientGetterMethod($name): string
    {
        return 'get'.inflector()->singularize(inflector()->classify($name));
    }
}
