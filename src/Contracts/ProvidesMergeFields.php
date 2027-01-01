<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Contracts;

/**
 * A record whose values can be used in the templates of its notifications.
 */
interface ProvidesMergeFields
{
    /**
     * The name of each field, and the function that reads its value:
     *
     *     return ['order.number' => static fn (self $order) => $order->number];
     *
     * A template has {{order.number}} then. The value is plain text: it is escaped in the HTML of an e-mail.
     *
     * @return array<string, callable>
     */
    public static function notificationMergeFields(): array;
}
