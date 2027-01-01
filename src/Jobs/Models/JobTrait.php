<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Jobs\Models;

use ByTIC\DataObjects\Behaviors\Timestampable\TimestampableTrait;
use ByTIC\Models\SmartProperties\RecordsTraits\HasStatus\RecordTrait;
use ByTIC\NotifierBuilder\Topics\Models\TopicTrait as Topic;

/**
 * Trait JobsTrait.
 *
 * @method Topic getTopic()
 *
 * @property int $topic_id
 * @property int $event_id
 */
trait JobTrait
{
    use RecordTrait;
    use TimestampableTrait;

    /**
     * @var string
     */
    protected static $createTimestamps = ['created'];

    /**
     * @var string
     */
    protected static $updateTimestamps = ['modified'];

}
