<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Bundle\Admin\Controllers;

use ByTIC\NotifierBuilder\Bundle\Admin\Forms\Messages\DetailsForm;
use ByTIC\NotifierBuilder\Notifications\NotificationFactory;
use ByTIC\NotifierBuilder\Templates\Models\Template;
use ByTIC\NotifierBuilder\Templates\Models\TemplateTrait;
use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;
use Nip\Records\AbstractModels\Record;

/**
 * Trait MessagesControllerTrait.
 *
 * @method TemplateTrait getModelFromRequest
 */
trait TemplatesControllerTrait
{
    use AbstractControllerTrait;

    public function view()
    {
        if (method_exists(parent::class, 'view')) {
            parent::view();
        }

        $item = $this->getModelFromRequest();
        if (!method_exists(parent::class, 'view')) {
            $form = $this->getModelForm($item, 'view');
            $form->addHidden('_token');
            $form->getElement('_token')->setValue(
                app('security.csrf.token_manager')->getToken('notification-template')->getValue()
            );
            if ($form->submited()) {
                $this->denyInvalidCsrfToken('notification-template');
            }
            if ($form->execute()) {
                $this->redirect($item->getURL());
            }
            $this->payload()->with(['form' => $form]);
        }
        $recipient = $item->getNotificationRecipient();

        $notification = NotificationFactory::createFromRecipient($recipient);
        $notification->setNotificationMessage($item);
        $this->payload()->with(
            [
                'modelManager' => $this->getModelManager(),
                'item' => $item,
                'nMergeFields' => $notification->generateMessageBuilder()->getMergeFields(),
            ]
        );
    }

    protected function getModelFormClass($model, $action = null): string
    {
        return DetailsForm::class;
    }

    protected function generateModelName(): string
    {
        return get_class(NotifierBuilderModels::templates());
    }

    /**
     * @param Template $item
     *
     * @return bool
     */
    protected function checkItemAccess($item)
    {
        if (false === ($item instanceof Template)) {
            return false;
        }
        if ($item->hasParentRecord()) {
            $parent = $item->getParentRecord();
            if (false === $this->checkItemParentAccess($parent)) {
                return false;
            }
        }

        return parent::checkItemAccess($item);
    }

    protected function checkItemParentAccess($parent): bool
    {
        return $parent instanceof Record;
    }
}
