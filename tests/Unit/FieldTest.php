<?php

declare(strict_types=1);

namespace Itineris\AcfGravityFormsField\Tests\Unit;

use acf_field;
use Brain\Monkey\Functions;
use GFAPI;
use GFFormsModel;
use Itineris\AcfGravityFormsField\Field;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class FieldTest extends TestCase
{
    public function testInitializeRegistersTheFormsFieldType(): void
    {
        $field = new Field();

        self::assertSame('forms', $field->name);
        self::assertSame('relational', $field->category);
        self::assertSame(
            ['return_format' => 'post_object', 'multiple' => 0, 'allow_null' => 0],
            $field->defaults,
        );
    }

    public function testFormatValueReturnsTheFormObject(): void
    {
        $this->useGravityForms([3 => 'Contact']);

        $result = (new Field())->format_value('3', 1, ['return_format' => 'post_object']);

        self::assertSame(['id' => 3, 'title' => 'Contact'], $result);
    }

    public function testFormatValueReturnsTheFormIdAsAnInteger(): void
    {
        self::assertSame(3, (new Field())->format_value('3', 1, ['return_format' => 'id']));
    }

    public function testFormatValueReturnsFalseForAnEmptyValue(): void
    {
        $field = new Field();

        self::assertFalse($field->format_value('', 1, ['return_format' => 'post_object']));
        self::assertFalse($field->format_value(null, 1, ['return_format' => 'post_object']));
        self::assertFalse($field->format_value('0', 1, ['return_format' => 'id']));
    }

    public function testFormatValueReturnsFalseWhenTheFormNoLongerExists(): void
    {
        $this->useGravityForms([3 => 'Contact']);

        self::assertFalse((new Field())->format_value('99', 1, ['return_format' => 'post_object']));
    }

    public function testFormatValueSkipsMissingFormsInAMultipleValue(): void
    {
        $this->useGravityForms([3 => 'Contact', 4 => 'Newsletter']);

        $result = (new Field())->format_value(['3', '99', '4'], 1, ['return_format' => 'post_object']);

        self::assertSame(
            [0 => ['id' => 3, 'title' => 'Contact'], 2 => ['id' => 4, 'title' => 'Newsletter']],
            $result,
        );
    }

    public function testFormatValueReturnsFalseWhenNoFormInAMultipleValueExists(): void
    {
        $this->useGravityForms([3 => 'Contact']);

        self::assertFalse((new Field())->format_value(['98', '99'], 1, ['return_format' => 'post_object']));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testFormatValueReturnsFalseWhenGravityFormsIsInactive(): void
    {
        self::assertFalse((new Field())->format_value('3', 1, ['return_format' => 'post_object']));
    }

    public function testUpdateValueStripsEmptyValuesFromAMultipleSelection(): void
    {
        self::assertSame(['3', '4'], (new Field())->update_value(['3', '', '4'], 1, []));
    }

    public function testUpdateValueLeavesASingleValueAlone(): void
    {
        self::assertSame('3', (new Field())->update_value('3', 1, []));
    }

    public function testFieldIsNotExposedThroughRestOrBlockBindings(): void
    {
        $field = new Field();

        self::assertFalse($field->show_in_rest);
        self::assertFalse($field->supports['bindings']);
    }

    public function testRenderFieldSettingsAddsReturnFormatNullAndMultipleSettings(): void
    {
        $types = [];
        Functions\when('acf_render_field_setting')->alias(
            function (array $field, array $setting) use (&$types): void {
                $types[$setting['name']] = $setting['type'];
            },
        );

        (new Field())->render_field_settings([]);

        self::assertSame(
            ['return_format' => 'radio', 'allow_null' => 'true_false', 'multiple' => 'true_false'],
            $types,
        );
    }

    public function testRenderFieldDelegatesTheFormChoicesToTheAcfSelect(): void
    {
        $this->useGravityForms([3 => 'Contact', 4 => 'Newsletter']);
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]', 'value' => '3', 'multiple' => 0]);

        self::assertSame('select', $select->rendered['type']);
        self::assertSame([3 => 'Contact', 4 => 'Newsletter'], $select->rendered['choices']);
        self::assertSame('acf[field_1]', $select->rendered['name']);
        self::assertSame('3', $select->rendered['value']);
        self::assertSame(0, $select->rendered['ui']);
        self::assertSame(0, $select->rendered['ajax']);
    }

    public function testRenderFieldSkipsFormsWithMissingMetadata(): void
    {
        $this->useGravityForms([3 => 'Contact']);
        GFAPI::$forms[7] = false;
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]']);

        self::assertSame([3 => 'Contact'], $select->rendered['choices']);
    }

    public function testRenderFieldQueriesTheFormListOnceForSeveralFields(): void
    {
        $this->useGravityForms([3 => 'Contact', 5 => 'Survey']);
        $select = $this->useSelectRenderer();
        $field = new Field();

        $field->render_field(['name' => 'acf[field_1]']);
        $field->render_field(['name' => 'acf[field_2]']);

        self::assertSame(1, GFFormsModel::$columnsQueries);
        self::assertSame([3 => 'Contact', 5 => 'Survey'], $select->rendered['choices']);
    }

    public function testRenderFieldKeepsASavedFormThatIsNoLongerActive(): void
    {
        $this->useGravityForms([3 => 'Contact']);
        GFAPI::$inactiveForms[7] = ['id' => 7, 'title' => 'Old survey'];
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]', 'value' => '7']);

        self::assertSame([3 => 'Contact', 7 => 'Old survey (inactive)'], $select->rendered['choices']);
    }

    public function testRenderFieldKeepsSavedFormsThatWereDeleted(): void
    {
        $this->useGravityForms([3 => 'Contact']);
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]', 'value' => ['3', '99', '0', '99'], 'multiple' => 1]);

        self::assertSame([3 => 'Contact', 99 => 'Form 99 (not found)'], $select->rendered['choices']);
    }

    public function testRenderFieldKeepsASavedFormWhenNoFormsAreActive(): void
    {
        $this->useGravityForms([]);
        GFAPI::$inactiveForms[7] = ['id' => 7, 'title' => 'Old survey'];
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]', 'value' => '7']);

        self::assertSame([7 => 'Old survey (inactive)'], $select->rendered['choices']);
    }

    public function testInputAdminEnqueueScriptsLoadsTheFieldModelAfterAcfInput(): void
    {
        Functions\when('plugins_url')->alias(
            static fn (string $path): string => "https://example.com/wp-content/plugins/acf-gravityforms-field/{$path}",
        );
        $enqueued = [];
        Functions\when('wp_enqueue_script')->alias(
            function (string $handle, string $src, array $deps) use (&$enqueued): void {
                $enqueued = [$handle, $src, $deps];
            },
        );

        (new Field())->input_admin_enqueue_scripts();

        self::assertSame(
            [
                'acf-gravityforms-field',
                'https://example.com/wp-content/plugins/acf-gravityforms-field/assets/forms-field.js',
                ['acf-input'],
            ],
            $enqueued,
        );
    }

    public function testRenderFieldExplainsWhenThereAreNoActiveForms(): void
    {
        $this->useGravityForms([]);
        Functions\expect('acf_get_field_type')->never();

        $this->expectOutputString('<p>No active Gravity Forms found.</p>');

        (new Field())->render_field(['name' => 'acf[field_1]']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testRenderFieldExplainsWhenGravityFormsIsInactive(): void
    {
        Functions\expect('acf_get_field_type')->never();

        $this->expectOutputString('<p>Gravity Forms must be active to select a form.</p>');

        (new Field())->render_field(['name' => 'acf[field_1]']);
    }

    private function useSelectRenderer(): object
    {
        $select = new class () extends acf_field {
            /** @var array<string, mixed> */
            public array $rendered = [];

            /**
             * @param array<string, mixed> $field
             */
            public function render_field(array $field): void
            {
                $this->rendered = $field;
            }
        };

        Functions\when('acf_get_field_type')->justReturn($select);

        return $select;
    }
}
