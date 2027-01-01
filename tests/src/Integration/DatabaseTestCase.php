<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Integration;

use ByTIC\NotifierBuilder\Tests\AbstractTest;
use ByTIC\NotifierBuilder\Tests\Fixtures\Library\Application;
use ByTIC\NotifierBuilder\Tests\Fixtures\Models\Customers\Customers;
use ByTIC\NotifierBuilder\Tests\Fixtures\Models\Orders\Order;
use ByTIC\NotifierBuilder\Tests\Fixtures\Models\Orders\Orders;
use ByTIC\NotifierBuilder\Utility\PackageConfig;
use ByTIC\PackageBase\Utility\ModelFinder;
use Nip\Cache\Stores\Repository;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Database\DatabaseManager;
use Nip\Inflector\Inflector;
use Nip\MailModule\Models\Emails\Emails;
use Nip\Records\Locator\ModelLocator;
use Phinx\Migration\Manager;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * Runs the migrations of the package and the real queries. It needs a MySQL or MariaDB server, and drops and creates
 * the tables of this package in its database: DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD.
 */
abstract class DatabaseTestCase extends AbstractTest
{
    private const TABLES = [
        'notifications-jobs', 'notifications-events', 'notifications-templates', 'notifications-recipients',
        'notifications-topics', 'emails', 'orders', 'customers',
    ];

    private static ?\PDO $pdo = null;

    private static ?Container $container = null;

    private ?Container $previous = null;

    protected function setUp(): void
    {
        parent::setUp();
        if (false === getenv('DB_DATABASE')) {
            self::markTestSkipped('Set DB_DATABASE to run the tests with a database.');
        }
        $this->previous = Container::getInstance();
        self::forgetModels();
        if (null === self::$container) {
            self::$container = self::newContainer();
            Container::setInstance(self::$container);
            self::migrate();
        }
        Container::setInstance(self::$container);
        ModelLocator::set('emails', ModelLocator::get(Emails::class));
        ModelLocator::set('orders', ModelLocator::get(Orders::class));
        ModelLocator::set('customers', ModelLocator::get(Customers::class));

        foreach (self::TABLES as $table) {
            self::pdo()->exec('DELETE FROM `'.$table.'`');
        }
        self::pdo()->exec("INSERT INTO `customers` VALUES (1, 'Ana <b>Pop</b>', 'ana@example.com', '+40700000000')");
        self::pdo()->exec("INSERT INTO `orders` VALUES (7, 1, 'A-7')");
    }

    protected function tearDown(): void
    {
        if (null !== $this->previous) {
            self::forgetModels();
            Container::setInstance($this->previous);
        }
        parent::tearDown();
    }

    protected static function order(): Order
    {
        return ModelLocator::get('orders')->findOne(7);
    }

    /**
     * @param array<string, mixed> $values
     */
    protected static function configure(array $values): void
    {
        app('config')->merge(new Config(['notifier-builder' => $values]));
        (new \ReflectionProperty(PackageConfig::class, 'cache'))->setValue(PackageConfig::instance(), []);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function rows(string $query): array
    {
        return self::pdo()->query($query)->fetchAll(\PDO::FETCH_ASSOC);
    }

    protected static function pdo(): \PDO
    {
        return self::$pdo ??= new \PDO(
            'mysql:host='.self::env('DB_HOST', '127.0.0.1').';port='.self::env('DB_PORT', '3306')
            .';dbname='.self::env('DB_DATABASE'),
            self::env('DB_USERNAME'),
            self::env('DB_PASSWORD'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
    }

    private static function newContainer(): Container
    {
        $container = new Container();
        Container::setInstance($container);
        $container->set('inflector', Inflector::instance());
        $container->set('app', new Application());
        $container->set('config', new Config([
            'mail' => ['from' => ['address' => 'shop@example.com', 'name' => 'Shop']],
            'database' => ['default' => 'main', 'connections' => ['main' => [
                'driver' => 'pdo_mysql',
                'host' => self::env('DB_HOST', '127.0.0.1'),
                'port' => (int) self::env('DB_PORT', '3306'),
                'database' => self::env('DB_DATABASE'),
                'username' => self::env('DB_USERNAME'),
                'password' => self::env('DB_PASSWORD'),
                'prefix' => '',
                'charset' => 'utf8mb4',
            ]]],
            'notifier-builder' => require \dirname(__DIR__, 3).'/config/notifier-builder.php',
        ]));
        $manager = new DatabaseManager();
        $container->set('db', $manager);
        $container->set('db.connection', $manager->connection());
        $container->set('events', new EventDispatcher());
        $store = new Repository(new ArrayAdapter());
        $container->set('cache.store', $store);

        return $container;
    }

    private static function migrate(): void
    {
        self::pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        self::pdo()->exec('DROP TABLE IF EXISTS `'.implode('`, `', [...self::TABLES, 'migrations-test']).'`');
        self::pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
        self::pdo()->exec('CREATE TABLE `customers` (id INT PRIMARY KEY, name VARCHAR(50), email VARCHAR(50), phone_number VARCHAR(20))');
        self::pdo()->exec('CREATE TABLE `orders` (id INT PRIMARY KEY, id_customer INT, number VARCHAR(20))');
        self::pdo()->exec('CREATE TABLE `emails` (id INT AUTO_INCREMENT PRIMARY KEY, id_item INT NULL, type VARCHAR(50), `from` VARCHAR(50), from_name VARCHAR(50), `to` VARCHAR(50), subject VARCHAR(255), body MEDIUMTEXT, vars TEXT, is_html VARCHAR(3), sent VARCHAR(3), compressed VARCHAR(3), created DATETIME)');

        $config = new \Phinx\Config\Config([
            'paths' => ['migrations' => \dirname(__DIR__, 3).'/migrations'],
            'environments' => [
                'default_migration_table' => 'migrations-test',
                'default_environment' => 'test',
                'test' => [
                    'adapter' => 'mysql',
                    'host' => self::env('DB_HOST', '127.0.0.1'),
                    'port' => self::env('DB_PORT', '3306'),
                    'name' => self::env('DB_DATABASE'),
                    'user' => self::env('DB_USERNAME'),
                    'pass' => self::env('DB_PASSWORD'),
                    'charset' => 'utf8mb4',
                ],
            ],
        ]);
        (new Manager($config, new ArrayInput([]), new NullOutput()))->migrate('test');
    }

    private static function env(string $name, string $default = ''): string
    {
        $value = getenv($name);

        return false === $value ? $default : $value;
    }

    /**
     * Other tests put mocks in the place of the models.
     */
    private static function forgetModels(): void
    {
        (new \ReflectionProperty(ModelFinder::class, 'models'))->setValue(null, []);
        (new \ReflectionProperty(ModelLocator::class, 'instance'))->setValue(null, null);
    }
}
