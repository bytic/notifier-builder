<?php

declare(strict_types=1);

use ByTIC\NotifierBuilder\Jobs\Models\Jobs;
use ByTIC\NotifierBuilder\Events\Models\Events;
use ByTIC\NotifierBuilder\Recipients\Models\Recipients;
use ByTIC\NotifierBuilder\Templates\Models\Templates;
use ByTIC\NotifierBuilder\Topics\Models\Topics;
use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;

// An application lists only what it changes.
return [
    'models' => [
        NotifierBuilderModels::EVENTS => Events::class,
        NotifierBuilderModels::TEMPLATES => Templates::class,
        NotifierBuilderModels::RECIPIENTS => Recipients::class,
        NotifierBuilderModels::TOPICS => Topics::class,
        NotifierBuilderModels::JOBS => Jobs::class,
    ],
    'tables' => [
        NotifierBuilderModels::EVENTS => Events::TABLE,
        NotifierBuilderModels::TEMPLATES => Templates::TABLE,
        NotifierBuilderModels::RECIPIENTS => Recipients::TABLE,
        NotifierBuilderModels::TOPICS => Topics::TABLE,
        NotifierBuilderModels::JOBS => Jobs::TABLE,
    ],
    // Put before the name of each topic, when several applications share the tables: "shop::orders"
    'namespace' => null,
    // The channel of bytic/notifier for each channel of a recipient, for topics without a notification class in the
    // application. "emailDb" writes to the table of bytic/mail-module, and "email" sends at once. Null turns one off.
    'channels' => [
        'email' => 'emailDb',
        'sms' => 'sms',
        'push' => 'push',
    ],
    // What the command notifier-builder:topics:sync creates. It never changes what exists.
    'topics' => [
        // 'orders' => [
        //     'paid' => [
        //         'customer' => [
        //             'channels' => ['email', 'sms'],
        //             'subject' => 'Order {{order.number}} is paid',
        //             'content' => '<p>Thank you, {{customer.name}}!</p>',
        //         ],
        //     ],
        // ],
    ],
    'database' => [
        'connection' => 'main',
        'migrations' => true,
    ],
];
