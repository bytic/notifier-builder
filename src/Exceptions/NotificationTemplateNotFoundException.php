<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Exceptions;

/**
 * The event stays pending, so that it is sent once there is a template.
 */
class NotificationTemplateNotFoundException extends \RuntimeException
{
}
