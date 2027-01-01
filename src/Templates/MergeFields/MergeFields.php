<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Templates\MergeFields;

use ByTIC\NotifierBuilder\Contracts\ProvidesMergeFields;
use Nip\Records\AbstractModels\Record;

/**
 * Puts the values of a record in the text of a template.
 */
final class MergeFields
{
    private const PATTERN = '/\{\{\s*([\w.\-]+)\s*\}\}/u';

    /**
     * @param array<string, callable> $fields
     */
    private function __construct(private readonly array $fields, private readonly ?Record $record = null)
    {
    }

    public static function forRecord(?Record $record): self
    {
        return new self(null !== $record ? self::fieldsOf($record::class) : [], $record);
    }

    /**
     * Only the names, for a page that shows what a template can use.
     */
    public static function forClass(?string $class): self
    {
        return new self(null !== $class ? self::fieldsOf($class) : []);
    }

    /**
     * The method is enough, because a trait of a package can bring it but cannot add the interface.
     *
     * @return array<string, callable>
     */
    private static function fieldsOf(string $class): array
    {
        return is_subclass_of($class, ProvidesMergeFields::class) || method_exists($class, 'notificationMergeFields')
            ? $class::notificationMergeFields()
            : [];
    }

    /**
     * @return string[]
     */
    public function names(): array
    {
        return array_keys($this->fields);
    }

    public function value(string $name): ?string
    {
        if (null === $this->record || !isset($this->fields[$name])) {
            return null;
        }

        return (string) ($this->fields[$name])($this->record);
    }

    public function inText(?string $template): string
    {
        return $this->replace($template, static fn (string $value): string => $value);
    }

    public function inHtml(?string $template): string
    {
        return $this->replace(
            $template,
            static fn (string $value): string => htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8')
        );
    }

    /**
     * A field that the record does not have stays as it is, so that the mistake can be seen.
     */
    private function replace(?string $template, callable $filter): string
    {
        return (string) preg_replace_callback(
            self::PATTERN,
            function (array $match) use ($filter): string {
                $value = $this->value($match[1]);

                return null === $value ? $match[0] : $filter($value);
            },
            (string) $template
        );
    }
}
