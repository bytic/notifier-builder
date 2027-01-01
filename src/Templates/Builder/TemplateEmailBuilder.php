<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Templates\Builder;

use ByTIC\NotifierBuilder\Templates\MergeFields\MergeFields;

/**
 * The e-mail of a notification that has no class in the application. The values come from the record of the event,
 * if it implements ByTIC\NotifierBuilder\Contracts\ProvidesMergeFields.
 */
class TemplateEmailBuilder extends EmailBuilder
{
    private ?string $recordClass = null;

    /**
     * @param string|null $class The class of the record, for when there is no record yet
     */
    public function setRecordClass(?string $class): static
    {
        $this->recordClass = $class;

        return $this;
    }

    public function generateMergeFields()
    {
        $names = $this->fields()->names();

        return [] === $names ? [] : ['record' => $names];
    }

    public function getMergeFieldValue($field)
    {
        return $this->fields()->value((string) $field);
    }

    /**
     * The values are in the text already, so the mailer must not look for fields in them.
     */
    public function compileMergeFields()
    {
    }

    public function generateEmailSubject()
    {
        return $this->fields()->inText(parent::generateEmailSubject());
    }

    protected function generateEmailContent()
    {
        return $this->fields()->inHtml(parent::generateEmailContent());
    }

    /**
     * The content for a channel without HTML, such as "sms".
     */
    public function generateText(): string
    {
        $content = (string) $this->requireNotificationTemplate()->getContent();
        $content = (string) preg_replace('#<br\s*/?>|</(p|div|li|h[1-6]|tr)>#i', "$0\n", $content);
        $content = html_entity_decode(strip_tags($content), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        return trim($this->fields()->inText($content));
    }

    private function fields(): MergeFields
    {
        return $this->hasItem() ? MergeFields::forRecord($this->getItem()) : MergeFields::forClass($this->recordClass);
    }
}
