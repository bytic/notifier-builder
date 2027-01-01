<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Topics\Actions;

use Bytic\Actions\Behaviours\Entities\FindRecords;
use Bytic\Actions\Behaviours\HasSubject\HasSubject;
use ByTIC\NotifierBuilder\Topics\Dto\TopicTarget;
use Nip\Database\Query\Select;

/**
 *
 */
class FindTopicsByNamespace extends AbstractAction
{
    use HasSubject;
    use FindRecords {
        generateQuery as generateQueryWithFilters;
    }

    /**
     * The filters need a request, which a console command does not have.
     */
    protected function generateQuery(): Select
    {
        return [] === $this->filters
            ? $this->getRepository()->paramsToQuery($this->findParams())
            : $this->generateQueryWithFilters();
    }

    protected function findParams(): array
    {
        $params = [];
        $namespace = $this->getSubject();
        if (!empty($namespace)) {
            $params['where'][] = ['target LIKE ?', '' . $namespace . TopicTarget::NAMESPACE_SEPARATOR . '%'];
        }
        return $params;
    }

}