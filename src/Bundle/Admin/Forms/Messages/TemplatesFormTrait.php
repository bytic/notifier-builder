<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Bundle\Admin\Forms\Messages;

/**
 *
 */
trait TemplatesFormTrait
{
    public function initialize(): void
    {
        parent::initialize();

        $this->initCommon();
    }

    protected function initCommon()
    {
        $this->addInput('subject', translator()->trans('subject'), true);
        if (class_exists('Nip_Form_Element_Texteditor')) {
            $this->addTexteditor('content', translator()->trans('content'), true);
        } else {
            // bytic/form has no editor any more, and the HTML of a template must be stored as it was typed
            $this->add('content', translator()->trans('content'), 'textarea', true, ['plain_text' => true]);
        }

        $this->addButton('save', translator()->trans('submit'));
    }
}
