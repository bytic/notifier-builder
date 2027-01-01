<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Notifications;

use ByTIC\NotifierBuilder\Exceptions\NotificationModelNotFoundException;
use ByTIC\NotifierBuilder\Exceptions\NotificationRecipientModelNotFoundException;
use Nip\Container\Container;
use Psr\Log\LoggerInterface;

/**
 * Sends to several people or channels, without letting one that fails stop the others.
 *
 * An event that fails is sent again later. So an error is thrown only if nobody got the notification. Otherwise it goes
 * to the log, because those who got it would get it twice.
 *
 * @internal
 */
final class Delivery
{
    private int $sent = 0;

    /**
     * @var \Throwable[]
     */
    private array $errors = [];

    public function attempt(callable $send): void
    {
        try {
            $send();
            ++$this->sent;
        } catch (\Throwable $error) {
            $this->errors[] = $error;
        }
    }

    public function finish(): void
    {
        if ([] === $this->errors) {
            return;
        }
        if (0 === $this->sent) {
            throw $this->mostImportant();
        }
        foreach ($this->errors as $error) {
            self::log($error);
        }
    }

    /**
     * A missing record ends the event, and another error keeps it for a new try.
     */
    private function mostImportant(): \Throwable
    {
        foreach ($this->errors as $error) {
            if (!$error instanceof NotificationModelNotFoundException
                && !$error instanceof NotificationRecipientModelNotFoundException) {
                return $error;
            }
        }

        return $this->errors[0];
    }

    private static function log(\Throwable $error): void
    {
        $message = 'A notification was sent to some of its recipients only: ' . $error->getMessage();
        $container = Container::getInstance();
        $logger = $container?->has('log') ? $container->get('log') : null;
        if ($logger instanceof LoggerInterface) {
            $logger->error($message, ['exception' => $error]);

            return;
        }
        error_log($message);
    }
}
