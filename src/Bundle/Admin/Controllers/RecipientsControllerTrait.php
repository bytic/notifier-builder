<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Bundle\Admin\Controllers;

use ByTIC\NotifierBuilder\Recipients\Models\Recipient;
use ByTIC\NotifierBuilder\Templates\Actions\Find\FindOrCreateTemplatesByParents;
use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * @method Recipient getModelFromRequest()
 */
trait RecipientsControllerTrait
{
    use AbstractControllerTrait;

    public function view()
    {
        $item = $this->getModelFromRequest();
        $this->changeActiveFromRequest($item);
        $topic = $item->getTopic();
        $channels = $item->getChannelsArray();

        $parentGlobal = $this->getNotifierBuilderTenant();
        $parentType = $this->getRequest()->query->get('parent_type', $parentGlobal?->getManager()->getMorphName());
        $parentId = $this->getRequest()->query->get('parent_id', $parentGlobal?->id);

        $templates = NotifierBuilderModels::templates()->newCollection();
        foreach ($channels as $channel) {
            $templateAction = FindOrCreateTemplatesByParents::for($topic, $item->getRecipient(), $channel);
            if ($parentId && $parentType) {
                $templateAction->withParents([$parentId => $parentType]);
            }
            $templateAction->orCreate();
            $templates->push($templateAction->fetch());
        }

        $this->payload()->with(
            [
                'modelManager' => $this->getModelManager(),
                'item' => $item,
                'templates' => $templates,
                'channels' => $channels,
                'topic' => $topic,
                'activeToken' => $this->activeTokens()?->getToken('notification-recipient')->getValue(),
            ]
        );
    }

    /**
     * The button that turns the notification on or off for this recipient.
     *
     * @param Recipient $item
     */
    protected function changeActiveFromRequest($item): void
    {
        $active = $this->getRequest()->request->all()['active'] ?? null;
        if (!in_array($active, ['yes', 'no'], true) || null === $this->activeTokens()) {
            return;
        }
        $this->denyInvalidCsrfToken('notification-recipient');
        $item->active = $active;
        $item->update();
        $this->redirect($item->getURL());
    }

    /**
     * Without the component that protects forms there is no button.
     */
    private function activeTokens(): ?CsrfTokenManagerInterface
    {
        return app()->has('security.csrf.token_manager') && method_exists($this, 'denyInvalidCsrfToken')
            ? app('security.csrf.token_manager')
            : null;
    }

    protected function generateModelName(): string
    {
        return get_class(NotifierBuilderModels::recipients());
    }
}
