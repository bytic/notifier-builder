<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Console\Commands;

use ByTIC\Console\Command;
use ByTIC\NotifierBuilder\Topics\Actions\SyncTopics;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class TopicsSync.
 */
class TopicsSync extends Command
{
    public const NAME = 'notifier-builder:topics:sync';

    protected function configure(): void
    {
        parent::configure();
        $this->setName(static::NAME);
        $this->setDescription('Create the missing topics, recipients and templates of config/notifier-builder.php');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $created = SyncTopics::from()->handle();
        foreach ($created as $name) {
            $output->writeln('Created ' . $name);
        }
        $output->writeln([] === $created ? 'Nothing to create' : \sprintf('Created [%d] records', \count($created)));

        return self::SUCCESS;
    }
}
