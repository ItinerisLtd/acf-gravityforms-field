<?php

declare(strict_types=1);

namespace Itineris\AcfGravityFormsField\Tests\Unit;

use Brain\Monkey\Functions;
use Itineris\AcfGravityFormsField\Field;
use Itineris\AcfGravityFormsField\Plugin;

final class PluginTest extends TestCase
{
    public function testRunRegistersTheFieldOnAcfIncludeFieldTypes(): void
    {
        Plugin::run();

        self::assertNotFalse(has_action('acf/include_field_types', [Plugin::class, 'registerField']));
    }

    public function testRegisterFieldRegistersTheFieldClassWithAcf(): void
    {
        $registered = null;
        Functions\when('acf_register_field_type')->alias(
            function (string $class) use (&$registered): void {
                $registered = $class;
            },
        );

        Plugin::registerField();

        self::assertSame(Field::class, $registered);
    }
}
