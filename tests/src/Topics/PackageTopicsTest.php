<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Tests\Topics;

use ByTIC\NotifierBuilder\Tests\AbstractTest;
use ByTIC\NotifierBuilder\Topics\PackageTopics;

class PackageTopicsTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();
        PackageTopics::add('hello', static fn () => ['users' => [
            'registered' => ['user' => ['subject' => 'Welcome', 'content' => 'Hi']],
            'closed' => ['user' => ['subject' => 'Bye', 'templates' => ['sms' => ['content' => 'Bye']]]],
        ]]);
    }

    protected function tearDown(): void
    {
        PackageTopics::forget();
        parent::tearDown();
    }

    public function testApplicationChangesOnlyWhatItNames(): void
    {
        $topics = PackageTopics::mergedWith(['users' => [
            'registered' => ['user' => ['subject' => 'Hello', 'channels' => ['email', 'sms']], 'admins'],
            'closed' => ['user' => ['templates' => ['email' => ['content' => 'Mail']]]],
        ], 'orders' => ['paid' => ['customer']]]);

        self::assertSame([
            'user' => ['subject' => 'Hello', 'channels' => ['email', 'sms'], 'content' => 'Hi'],
            'admins' => [],
        ], $topics['users']['registered']);
        self::assertSame(
            ['sms' => ['content' => 'Bye'], 'email' => ['content' => 'Mail']],
            $topics['users']['closed']['user']['templates']
        );
        self::assertSame(['paid' => ['customer' => []]], $topics['orders']);
    }

    public function testListOfRecipientsOfAPackage(): void
    {
        PackageTopics::add('shop', static fn () => ['orders' => ['paid' => ['customer', 'admins']]]);

        self::assertSame(
            ['customer' => []],
            PackageTopics::mergedWith(['orders' => ['paid' => ['admins' => false]]])['orders']['paid']
        );
    }

    public function testApplicationTurnsOff(): void
    {
        self::assertSame(['closed'], array_keys(PackageTopics::mergedWith(['users' => ['registered' => false]])['users']));
        self::assertSame([], PackageTopics::mergedWith(['users' => false]));
        self::assertSame(
            ['closed'],
            array_keys(PackageTopics::mergedWith(['users' => ['registered' => ['user' => false]]])['users'])
        );
    }
}
