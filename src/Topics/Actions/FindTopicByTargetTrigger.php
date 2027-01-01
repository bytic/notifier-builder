<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Topics\Actions;

use Bytic\Actions\Behaviours\Entities\FindRecord;

class FindTopicByTargetTrigger extends AbstractAction
{
    use FindRecord;

    protected string $target;
    protected string $trigger;

    public static function for($target, $trigger): self
    {
        $self = new self();
        $self->setTarget($target);
        $self->setTrigger($trigger);

        return $self;
    }

    /**
     * @return $this
     */
    protected function setTarget($target): static
    {
        $target = $this->normalizeTarget($target);
        $this->target = $target;

        return $this;
    }

    protected function normalizeTarget($target): string
    {
        $target = CreateTopicTarget::from($target)->get();

        return (string) $target;
    }

    protected function setTrigger($trigger): static
    {
        $trigger = $this->normalizeTrigger($trigger);
        $this->trigger = $trigger;

        return $this;
    }

    protected function normalizeTrigger($trigger): string
    {
        return (string) $trigger;
    }

    /**
     * @return mixed
     */
    protected function findParams(): array
    {
        $params = [
            'where' => [
                ['`target` = ?', $this->target],
                ['`trigger` = ?', $this->trigger],
            ],
        ];

        return $params;
    }

    protected function orCreateData($data): array
    {
        $data = [
            'target' => $this->target,
            'trigger' => $this->trigger,
        ];

        return $data;
    }
}
