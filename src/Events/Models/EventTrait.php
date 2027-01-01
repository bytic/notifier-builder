<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Events\Models;

use ByTIC\Common\Records\Emails\Builder\BuilderAwareTrait;
use ByTIC\DataObjects\Behaviors\Timestampable\TimestampableTrait;
use ByTIC\Models\SmartProperties\RecordsTraits\HasStatus\RecordTrait;
use ByTIC\NotifierBuilder\Events\Dispatcher\EventDispatcher;
use ByTIC\NotifierBuilder\Exceptions\NotificationModelNotFoundException;
use ByTIC\NotifierBuilder\Exceptions\NotificationRecipientModelNotFoundException;
use ByTIC\NotifierBuilder\Recipients\Models\RecipientTrait;
use ByTIC\NotifierBuilder\Topics\Models\TopicTrait as Topic;
use Nip\Records\AbstractModels\Record;
use Nip\Records\Locator\ModelLocator;

/**
 * Trait EventsTrait.
 *
 * @method Topic getTopic()
 * @method Events getManager()
 *
 * @property int $id_topic
 * @property int $target_id
 * @property string $target_type
 */
trait EventTrait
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

    /**
     * @var Record|null
     */
    protected $model = null;

    /**
     * @return bool
     */
    public function send()
    {
        try {
            $this->sendToDispatcher();
        } catch (NotificationRecipientModelNotFoundException $exception) {
            $this->updateStatus('skipped');

            return false;
        } catch (NotificationModelNotFoundException $exception) {
            $this->updateStatus('skipped');

            return false;
        }
        $this->updateStatus('sent');

        return true;
    }

    /**
     * @throws NotificationModelNotFoundException
     * @throws NotificationRecipientModelNotFoundException
     */
    protected function sendToDispatcher()
    {
        EventDispatcher::create($this)->dispatch();
    }

    /**
     * @return RecipientTrait[]
     */
    public function getRecipients()
    {
        return $this->getTopic()->getRecipients();
    }

    /**
     * @param Topic $topic
     */
    public function populateFromTopic($topic)
    {
        $this->id_topic = $topic->id;
        return $this;
    }

    /**
     * @param Record $model
     */
    public function populateFromModel($model)
    {
        $this->setModel($model);
        if ($this->getManager()->hasField('id_item')) {
            // @deprecated update DB
            $this->id_item = $model->id;
        } else {
            $this->target_id = $model->id;
            $this->target_type = $model->getManager()->getMorphName();
        }
        return $this;
    }

    /**
     * @return Record|BuilderAwareTrait
     *
     * @throws NotificationModelNotFoundException
     */
    public function getModel()
    {
        if (null === $this->model) {
            $this->initModel();
        }

        return $this->model;
    }

    /**
     * @throws NotificationModelNotFoundException
     */
    public function initModel()
    {
        $item = $this->findModel();
        if ($item instanceof Record) {
            $this->setModel($item);

            return;
        }
        throw new NotificationModelNotFoundException('Error finding item [' . $this->target_type . ' ' . $this->target_id . ']');
    }

    /**
     * @param Record|null $model
     */
    public function setModel(Record $model)
    {
        $this->model = $model;
    }

    /**
     * @return Record
     */
    public function findModel(): ?Record
    {
        if (ModelLocator::has($this->target_type)) {
            $manager = ModelLocator::get($this->target_type);
        } else {
            $manager = $this->getTopic()->getTargetManager();
        }

        return $manager ? ($manager->findOne($this->target_id) ?: null) : null;
    }
}
