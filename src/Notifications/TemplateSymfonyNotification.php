<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Notifications;

use ByTIC\NotifierBuilder\Channels\Dto\ChannelsEnum;
use ByTIC\NotifierBuilder\Templates\Builder\TemplateEmailBuilder;
use Symfony\Component\Mime\Email;
use Symfony\Component\Notifier\Message\EmailMessage;
use Symfony\Component\Notifier\Notification\EmailNotificationInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\EmailRecipientInterface;

/**
 * A template as a notification of Symfony.
 *
 * @internal
 */
final class TemplateSymfonyNotification extends Notification implements EmailNotificationInterface
{
    private ?string $html = null;

    public static function fromBuilder(TemplateEmailBuilder $builder, string $channel): self
    {
        $subject = $builder->generateEmailSubject();
        if (ChannelsEnum::EMAIL->value === $channel) {
            $notification = new self($subject);
            $notification->html = (string) $builder->generateEmailBody();

            return $notification;
        }

        $text = $builder->generateText();
        if (ChannelsEnum::SMS->value === $channel) {
            // A text message has no subject, and Symfony sends only that
            return new self('' !== $text ? $text : $subject);
        }

        return (new self($subject))->content($text);
    }

    public function asEmailMessage(EmailRecipientInterface $recipient, ?string $transport = null): ?EmailMessage
    {
        if (null === $this->html) {
            return null;
        }

        return new EmailMessage(
            (new Email())->to($recipient->getEmail())->subject($this->getSubject())->html($this->html)
        );
    }
}
