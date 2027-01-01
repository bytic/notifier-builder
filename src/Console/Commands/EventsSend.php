<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Console\Commands;

use ByTIC\Console\Command;
use ByTIC\NotifierBuilder\Events\Models\Event;
use ByTIC\NotifierBuilder\Topics\Actions\FindTopicsByNamespace;
use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;
use ByTIC\NotifierBuilder\Utility\PackageConfig;
use Nip\Records\Collections\Collection;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class EventsSend.
 */
class EventsSend extends Command
{
    public const NAME = 'notifier-builder:events:send';

    private const LIMIT = 10;

    private int $limit = self::LIMIT;

    /**
     * @var int[]
     */
    private array $tried = [];

    protected function configure(): void
    {
        parent::configure();
        $this->setName(static::NAME);

        $this
//            ->setAliases([':cleanup'])
            ->setDescription('Send notifications events stored in DB')
            ->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'How many events to send', (string) self::LIMIT);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->limit = max(1, (int) $input->getOption('limit'));
        $result = $this->handle();
        $output->writeln("Sent [{$result}] events");

        return 0;
    }

    public function handle(): int
    {
        $rows = 0;
        $failed = 0;
        $this->tried = [];
        do {
            $found = false;
            foreach ($this->getNextEvents() as $event) {
                if (\in_array((int) $event->id, $this->tried, true)) {
                    continue;
                }
                $found = true;
                $this->tried[] = (int) $event->id;
                $this->sendEvent($event) ? ++$rows : ++$failed;
                if ($rows >= $this->limit || $failed >= 10 * $this->limit) {
                    return $rows;
                }
            }
            // Events that fail stay pending, so look behind them
        } while ($found);

        return $rows;
    }

    /**
     * @return Collection
     */
    protected function getNextEvents()
    {
        $activeTopics = FindTopicsByNamespace::for(PackageConfig::namespace())->fetch();
        $topicIds = $activeTopics->pluck('id')->toArray();

        if ([] === $topicIds) {
            return NotifierBuilderModels::events()->newCollection();
        }

        $params = [];
        if ([] !== $this->tried) {
            $params['where'][] = ['`id` NOT IN ?', $this->tried];
        }
        $params['where'][] = ['`status` = \'pending\' '];
        $params['where'][] = ['`id_topic` IN ?', $topicIds];
        // An event that fails goes to the end, so that the next run starts with the others
        $params['order'] = [['modified', 'ASC'], ['id', 'ASC']];
        $params['limit'] = $this->limit;

        return NotifierBuilderModels::events()->findByParams($params);
    }

    /**
     * @param Event $event
     */
    protected function sendEvent($event)
    {
        $output = 'send event ['.$event->id.']';
        try {
            $sent = $event->send();
            $output .= '['.$event->getStatus()->getName().']';
            $this->info($output);

            // A skipped event is not sent
            return false === $sent ? 0 : 1;
        } catch (\Throwable $exception) {
            $output .= ' [ERROR SENDING: '.$exception->getMessage().']';
            $this->error($output);
            $this->moveToTheEnd($event);
        }

        return 0;
    }

    /**
     * @param Event $event
     */
    private function moveToTheEnd($event): void
    {
        try {
            $event->setModelTimeAttribute('modified');
            $event->save();
        } catch (\Throwable $exception) {
            $this->error('event ['.$event->id.'] keeps its place: '.$exception->getMessage());
        }
    }
}
