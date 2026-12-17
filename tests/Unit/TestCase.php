<?php

declare(strict_types=1);

namespace Itineris\AcfGravityFormsField\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use GFAPI;
use GFFormsModel;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

use function class_exists;
use function dirname;

abstract class TestCase extends PHPUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
    }

    protected function tearDown(): void
    {
        if (class_exists(GFAPI::class, false)) {
            GFAPI::$forms = [];
            GFAPI::$inactiveForms = [];
            GFFormsModel::$columnsQueries = 0;
        }

        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * @param array<int, string> $titlesById
     */
    protected function useGravityForms(array $titlesById): void
    {
        $root = dirname(__DIR__, 2);
        require_once "{$root}/stubs/GFAPI.php";
        require_once "{$root}/stubs/GFFormsModel.php";

        GFAPI::$forms = [];
        foreach ($titlesById as $formId => $title) {
            GFAPI::$forms[$formId] = ['id' => $formId, 'title' => $title];
        }
    }
}
