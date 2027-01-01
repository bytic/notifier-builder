# notifier-builder

Notifications whose recipients and texts are edited in the administration of a bytic application.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/notifier-builder.svg?style=flat-square)](https://packagist.org/packages/bytic/notifier-builder)
[![Tests](https://github.com/bytic/notifier-builder/actions/workflows/ci.yml/badge.svg)](https://github.com/bytic/notifier-builder/actions/workflows/ci.yml)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/notifier-builder.svg?style=flat-square)](https://packagist.org/packages/bytic/notifier-builder)

- A **topic** is a kind of record and something that happens to it, such as `orders` and `paid`.
- A **recipient** is who to tell: the name of a relation of the record, such as `customer`.
- A **template** is the text for a recipient and a channel.
- An **event** is one time that it happened. A command sends the events.

## Installation

```sh
composer require bytic/notifier-builder
```

PHP 8.1 or newer is needed.

1. Add `ByTIC\NotifierBuilder\NotifierBuilderProvider::class` to the providers in `config/app.php`.
2. Create `config/notifier-builder.php`. It holds only what differs from
   [the one of the package](config/notifier-builder.php):

   ```php
   return [
       'database' => ['migrations' => true],
       'topics' => [
           'orders' => [
               'paid' => [
                   'customer' => [
                       'subject' => 'Order {{order.number}} is paid',
                       'content' => '<p>Thank you, {{customer.name}}!</p>',
                   ],
               ],
           ],
       ],
   ];
   ```

3. Create the tables, then the topics:

   ```sh
   php vendor/bin/bytic migrations:migrate
   php vendor/bin/bytic notifier-builder:topics:sync
   ```

4. Send the events every minute, with cron or in the `scheduler.php` of `bytic/scheduler`:

   ```php
   scheduler()->command(ByTIC\NotifierBuilder\Console\Commands\EventsSend::class)->everyMinute();
   ```

Run `notifier-builder:topics:sync` in each deploy. It creates what is missing, and never changes what people edited.

## Usage

```php
use ByTIC\NotifierBuilder\NotifierBuilder;

NotifierBuilder::fire($order, 'paid'); // the command sends it
NotifierBuilder::send($order, 'paid'); // sends it now
NotifierBuilder::deliver($user, 'recoverPassword'); // sends it now and stores nothing
```

The record that gets the notification, here what `$order->getCustomer()` returns, uses the trait
`ByTIC\Notifications\Notifiable`, or has at least an `email`. The method can also return a list of records. A record can
be its own recipient: `user` in the topics of `users`.

### Values in the texts

The record says which values a template can use. The page of the template lists them.

```php
use ByTIC\NotifierBuilder\Contracts\ProvidesMergeFields;

class Order extends Record implements ProvidesMergeFields
{
    public static function notificationMergeFields(): array
    {
        return [
            'order.number' => static fn (self $order) => $order->number,
            'customer.name' => static fn (self $order) => $order->getCustomer()->getName(),
        ];
    }
}
```

The values are plain text. They are escaped in the HTML of an e-mail.

### Options of a recipient

| Key | Meaning |
|---|---|
| `subject`, `content` | The first text of its templates |
| `channels` | Any of `email`, `sms`, `push` and `in_app`. The default is `email`. |
| `templates` | A text for each channel: `['sms' => ['content' => '...']]` |
| `active` | `false` to create it turned off |
| `type` | `single` or `collection` |
| `notification` | the class that sends it, see below |

### Channels

The key `channels` of the configuration names the channel of [bytic/notifier](https://github.com/bytic/notifier) for each
one. By default, `email` is `emailDb`, which writes to the table of `bytic/mail-module`. Use `'email' => 'email'` to
send at once without that package. `in_app` has no channel until you name one.

### Topics of a package

A package brings its topics in `boot()` of its service provider:

```php
NotifierBuilder::addTopics('hello', static fn () => [
    'users' => ['registered' => ['user' => ['subject' => 'Welcome', 'content' => '<p>Hello {{user.name}}</p>']]],
]);
```

The command creates them with those of the application. In `config/notifier-builder.php` the application changes only
what it needs, or turns one off:

```php
'topics' => [
    'users' => [
        'registered' => ['user' => ['subject' => 'Welcome to our shop']],
        'passwordChanged' => false,
    ],
],
```

This is for topics that are not in the database yet. After that, edit the texts in the administration.

### The layout of the e-mails

The e-mails use [bytic/mail-templates](https://github.com/bytic/mail-templates). Its settings hold the name, the logo and
the links of the application, and its key `template` the class of another layout.

### A notification class of your own

A topic needs no class. To change how one is sent, create the class that the package looks for. For `orders`, `paid` and
`customer` it is `App\Notifications\Orders\Paid\CustomersNotification`:

```php
use ByTIC\NotifierBuilder\Notifications\Notification;

class CustomersNotification extends Notification
{
    public function generateMailBuilderClass()
    {
        return CustomersEmailBuilder::class; // extends ByTIC\NotifierBuilder\Templates\Builder\EmailBuilder
    }
}
```

Or name any class in the configuration, under `notification`. A package links its topics to its classes in the same way:

```php
'orders' => ['paid' => ['customer' => ['notification' => OrderPaidNotification::class]]],
```

A class with the name above wins over this key. The page of a recipient in the administration shows the class it uses.

Extend `TemplateNotification` instead to keep the channels, the templates and the values.

### When something fails

An event that reaches nobody stays pending, and the command tries it again the next time, after looking at the other
events. If it reached some of its recipients, it counts as sent, so that nobody gets it twice, and the error goes to the
log. `notifier-builder:events:send --limit=50` sends more than 10 events.

## Administration

The pages need `bytic/admin-base`. Create three controllers on the admin controller of the application:

```php
namespace App\Modules\Admin\Controllers\Notifications;

class TopicsController extends AbstractAdminController
{
    use \ByTIC\NotifierBuilder\Bundle\Admin\Controllers\TopicsControllerTrait;

    public function index(): void
    {
        $this->listModels();
    }
}

class RecipientsController extends AbstractAdminController
{
    use \ByTIC\NotifierBuilder\Bundle\Admin\Controllers\RecipientsControllerTrait;
}

class TemplatesController extends AbstractAdminController
{
    use \ByTIC\NotifierBuilder\Bundle\Admin\Controllers\TemplatesControllerTrait;
}
```

The pages are then at `/admin/notifications-topics`. `listModels()` comes with the `AbstractAdminController` of
`bytic/common`. The page of a recipient has a button that turns the notification on or off.

## Development

```sh
composer install
composer test
composer lint
```

The tests in `tests/src/Integration` need MySQL or MariaDB, and are skipped without it. They drop and create tables, so
give them a database of their own:

```sh
DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=notifier_test DB_USERNAME=root DB_PASSWORD= composer test
```

### Inspiration

* https://www.courier.com/
* https://github.com/irishdan/NotificationBundle
* https://github.com/mradmrad/NotificationsBundle
* https://github.com/fazland/Notifire
* https://github.com/rezawikan/custom-notifications
* https://github.com/fenos/Notifynder
* https://github.com/webzop/yii2-notifications
