<?php

declare(strict_types=1);

namespace LynxCms\Media\Fields;

use Closure;
use LynxCms\Core\Fields\FieldRegistry;
use LynxCms\Core\Fields\Items\ItemNormalizer;
use LynxCms\Core\Fields\Items\ItemSettingsRules;
use LynxCms\Core\Fields\Items\StoresItems;
use LynxCms\Core\Fields\Items\Subfield;
use LynxCms\Core\Support\Value;

/**
 * The fields a media field lists for each of its files (ADR-0160), as a repeater lists its
 * subfields: the "fields" setting's rules, and each file's values for them.
 *
 * @internal
 */
final class FileFields
{
    /** Keys a file's own values use, which no listed field may take. */
    public const array RESERVED = ['key', 'file', 'bytes', 'mime', 'tags', 'description', 'language', 'private', 'alt', 'decorative', 'width', 'height', 'focus', 'variation'];

    /**
     * Rules for the "fields" setting: a repeater's entries, optional, without fields that store
     * items (files inside files) or that would take a file's own key.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $rules = ItemSettingsRules::fields('fields');
        $rules['fields'] = ['sometimes', 'array', 'list'];
        $rules['fields.*.name'] = [...Value::list($rules['fields.*.name']), self::allowed()];

        return $rules;
    }

    /**
     * A file's values besides its own keys: the listed fields' values checked by their types, and
     * values of fields the media field no longer lists, kept (rule 6). Keys that name no field are
     * dropped. Errors go under "{index}.{name}".
     *
     * @param  array<string, mixed>  $values
     * @param  list<Subfield>  $subfields
     * @param  array<string, string>  $errors
     * @return array<string, mixed>
     */
    public static function values(array $values, array $subfields, string $index, bool $isNew, ItemNormalizer $normalizer, array &$errors): array
    {
        // Only values named after a field: one the media field lists, or one it no longer lists.
        $fields = app(FieldRegistry::class);
        $values = array_filter(array_diff_key($values, array_flip(self::RESERVED)), fn (string $name): bool => $fields->find($name) !== null, ARRAY_FILTER_USE_KEY);

        if ($subfields === []) {
            return $values;
        }

        [$result, $found] = $normalizer->subfieldValues($values, $subfields, $index, $isNew);
        $errors += $found;

        return $result;
    }

    private static function allowed(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $name = Value::string($value);
            $field = app(FieldRegistry::class)->find($name);

            if (in_array($name, self::RESERVED, true)) {
                $fail(Value::string(__('lynx-media::validation.reserved_field', ['field' => $name])));
            } elseif ($field !== null && $field->fieldType() instanceof StoresItems) {
                $fail(Value::string(__('lynx::structure.field.nested', ['field' => $name])));
            }
        };
    }
}
