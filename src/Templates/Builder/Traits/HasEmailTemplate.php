<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Templates\Builder\Traits;

use Bytic\MailTemplates\Resources\Templates\Ink\InkTemplate;
use Bytic\MailTemplates\Templates\AbstractTemplate;

trait HasEmailTemplate
{
    protected ?AbstractTemplate $emailTemplate = null;

    /**
     * @return string|null
     */
    public function generateEmailBody()
    {
        return $this->getEmailTemplate()
            ->with('content', $this->generateEmailContent())
            ->render();
    }

    public function getEmailTemplate(): AbstractTemplate
    {
        if (null === $this->emailTemplate) {
            $this->emailTemplate = $this->generateEmailTemplate();
        }

        return $this->emailTemplate;
    }

    protected function generateEmailTemplate(): AbstractTemplate
    {
        return new InkTemplate();
    }
}
