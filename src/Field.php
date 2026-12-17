<?php

declare(strict_types=1);

namespace Itineris\AcfGravityFormsField;

use acf_field;
use GFAPI;
use GFFormsModel;

use function array_filter;
use function array_map;
use function array_merge;
use function array_unique;
use function array_values;
use function class_exists;
use function dirname;
use function filemtime;
use function is_array;
use function printf;
use function sprintf;

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps,SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
final class Field extends acf_field
{
    /** @var array<int, string>|null */
    private ?array $activeFormChoices = null;

    public function initialize(): void
    {
        $this->name = 'forms';
        $this->label = __('Gravity Form', 'acf-gravityforms-field');
        $this->description = __('Select a Gravity Form.', 'acf-gravityforms-field');
        $this->category = 'relational';
        $this->show_in_rest = false;
        $this->supports['bindings'] = false;
        $this->defaults = [
            'return_format' => 'post_object',
            'multiple' => 0,
            'allow_null' => 0,
        ];
    }

    public function input_admin_enqueue_scripts(): void
    {
        $pluginDir = dirname(__DIR__);
        $pluginFile = "{$pluginDir}/acf-gravityforms-field.php";
        $scriptFile = "{$pluginDir}/assets/forms-field.js";
        $version = (string) filemtime($scriptFile);

        wp_enqueue_script(
            'acf-gravityforms-field',
            plugins_url('assets/forms-field.js', $pluginFile),
            ['acf-input'],
            $version,
            true,
        );
    }

    /**
     * @param array<string, mixed> $field
     */
    public function render_field_settings(array $field): void
    {
        acf_render_field_setting($field, [
            'label' => __('Return Value', 'acf-gravityforms-field'),
            'instructions' => __('Specify the returned value on front end', 'acf-gravityforms-field'),
            'type' => 'radio',
            'name' => 'return_format',
            'layout' => 'horizontal',
            'choices' => [
                'post_object' => __('Form Object', 'acf-gravityforms-field'),
                'id' => __('Form ID', 'acf-gravityforms-field'),
            ],
        ]);

        acf_render_field_setting($field, [
            'label' => __('Allow Null?', 'acf-gravityforms-field'),
            'type' => 'true_false',
            'name' => 'allow_null',
            'ui' => 1,
        ]);

        acf_render_field_setting($field, [
            'label' => __('Select multiple values?', 'acf-gravityforms-field'),
            'type' => 'true_false',
            'name' => 'multiple',
            'ui' => 1,
        ]);
    }

    /**
     * Fetches only the ID and title columns, once per request, however many fields render.
     *
     * @return array<int, string>
     */
    private function activeFormChoices(): array
    {
        if (null !== $this->activeFormChoices) {
            return $this->activeFormChoices;
        }

        $choices = [];
        foreach (GFFormsModel::get_forms_columns(true, false, 'title', 'ASC', ['id', 'title']) as $form) {
            if (! is_array($form)) {
                continue;
            }

            $choices[(int) $form['id']] = (string) $form['title'];
        }

        $this->activeFormChoices = $choices;

        return $choices;
    }

    /**
     * @param array<string, mixed> $field
     */
    public function render_field(array $field): void
    {
        if (! class_exists(GFAPI::class)) {
            printf('<p>%s</p>', esc_html__('Gravity Forms must be active to select a form.', 'acf-gravityforms-field'));

            return;
        }

        $choices = $this->activeFormChoices();

        foreach (self::selectedFormIds($field['value'] ?? null) as $selectedId) {
            $choices[$selectedId] ??= self::unavailableFormLabel($selectedId);
        }

        if ([] === $choices) {
            printf('<p>%s</p>', esc_html__('No active Gravity Forms found.', 'acf-gravityforms-field'));

            return;
        }

        $selectDefaults = [
            'ui' => 0,
            'ajax' => 0,
            'placeholder' => '',
        ];

        $select = acf_get_field_type('select');
        if (! $select instanceof acf_field) {
            return;
        }

        $select->render_field(array_merge($selectDefaults, $field, ['type' => 'select', 'choices' => $choices]));
    }

    public function update_value(mixed $value, mixed $postId, mixed $field): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        return array_values(array_filter($value));
    }

    /**
     * @return array<mixed>|int|false
     */
    public function format_value(mixed $value, mixed $postId, mixed $field): array|int|false
    {
        if (is_array($value)) {
            $formatted = array_filter(array_map(
                fn ($formId) => $this->format_value($formId, $postId, $field),
                $value,
            ));

            return [] === $formatted ? false : $formatted;
        }

        $formId = (int) $value;
        if (0 >= $formId) {
            return false;
        }

        if ('id' === ($field['return_format'] ?? null)) {
            return $formId;
        }

        if (! class_exists(GFAPI::class)) {
            return false;
        }

        $form = GFAPI::get_form($formId);

        return is_array($form) ? $form : false;
    }

    /**
     * @return array<int, int>
     */
    private static function selectedFormIds(array|int|string|null $value): array
    {
        $formIds = array_map(static fn ($formId): int => (int) $formId, (array) $value);

        return array_values(array_unique(array_filter($formIds, static fn (int $formId): bool => 0 < $formId)));
    }

    private static function unavailableFormLabel(int $formId): string
    {
        $form = GFAPI::get_form($formId);
        if (is_array($form)) {
            // translators: %s: the form title.
            return sprintf(__('%s (inactive)', 'acf-gravityforms-field'), (string) $form['title']);
        }

        // translators: %d: the form ID.
        return sprintf(__('Form %d (not found)', 'acf-gravityforms-field'), $formId);
    }
}
// phpcs:enable PSR1.Methods.CamelCapsMethodName.NotCamelCaps,SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
