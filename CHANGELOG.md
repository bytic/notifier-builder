# Changelog

## 2.2.0 - Unreleased

### Added

- `NotifierBuilder::addTopics()`: a package brings topics with their first texts, and the application changes them or
  turns them off in `config/notifier-builder.php`.
- `NotifierBuilder::deliver()` sends at once without storing an event, for values that only exist now.
- A record can be its own recipient: `user` in the topics of `users`.
- A recipient that has an `email` no longer needs the trait `Notifiable`.
- The method `notificationMergeFields()` works without the interface, so that a trait can bring it.
- The key `notification` of a recipient links a topic to any notification class, also one of a package. The
  administration shows the class of each recipient.
- The administration page of a recipient has a button that turns the notification on or off for it.
- The layout of the e-mails comes from the key `template` of `config/mail-templates.php`, with `bytic/mail-templates` 2.1.

### Changed

- `bytic/notifier` 2.2 is the lowest version.

## 2.1.0 - 2027-01-01

### Added

- Topics work without a notification class in the application: their templates are sent through the channels of the
  recipient, e-mail, SMS or push. Classes of the application are used as before.
- `ProvidesMergeFields`: a record lists the values that its templates can use.
- The key `topics` of the configuration and the command `notifier-builder:topics:sync`, which creates them.
- `NotifierBuilder::fire()` and `NotifierBuilder::send()`, which use the namespace of the configuration.
- The option `--limit` of `notifier-builder:events:send`.
- A record that receives notifications needs only the trait `Notifiable`, not `IsRecipientTrait` too, and the getter can
  return a list.
- The admin pages work on the `AbstractAdminController` of `bytic/common`, without more code. The form of a template is
  protected with a CSRF token there.
- Tests with a real database, for PHP 8.3 to 8.5 and Symfony 6.4 to 8.

### Changed

- `bytic/notifier` 2.1 is the lowest version.
- composer.json names all the packages that the code uses directly, such as `bytic/actions`.
- An event that reached only some of its recipients counts as sent, and the error goes to the log. Before, all of them
  got it again at each run.
- A recipient that is missing no longer stops the recipients after it.

### Fixed

- `notifier-builder:events:send` failed when there were no topics, and when the console had no request.
- A skipped event was counted as sent.
- Topics with a namespace did not find the notification classes of the application.
- Ten events that failed kept all later ones from being sent, and a PHP error in one stopped the command.
- An event whose record was deleted crashed. It is skipped now.
- `SendByTopicRecipient` without an event crashed.
- A recipient without a record ended the whole command, because its error message called a missing method.
- The template of a channel other than e-mail was stored as the one for e-mail.
- `hasRecipient()` looked at the event.
- The statuses and the topic of a job used names that do not exist.
- The form of a template crashed with the newer versions of `bytic/form`, which have no text editor.
- The last migration ignored the table names of the configuration.
- The English texts of topics and recipients were in Romanian.
