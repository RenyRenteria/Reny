<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class ManualMerchConfigTest extends TestCase
{
    public function test_only_standard_rates_open_by_default_and_explicit_pauses_win(): void
    {
        // PHPUnit forces manual sales off. Load the real config with isolated
        // environment variables so the missing-variable case matches a deployment.
        foreach ([
            [false, false, 'false', true, 'yoycol_standard'],
            ['true', '', 'false', true, 'yoycol_standard'],
            ['false', 'yoycol_standard', 'false', false, 'yoycol_standard'],
            [false, false, 'true', false, 'yoycol_standard'],
            [false, 'included', 'false', false, 'included'],
            ['true', 'fixed', 'false', true, 'fixed'],
        ] as [$enabled, $mode, $supplier, $expectedEnabled, $expectedMode]) {
            $process = new Process([
                PHP_BINARY, '-r', 'require "vendor/autoload.php"; echo json_encode(require "config/manual_merch.php");',
            ], dirname(__DIR__, 2), [
                'MANUAL_MERCH_ENABLED' => $enabled,
                'MANUAL_MERCH_SHIPPING_MODE' => $mode,
                'YOYCOL_ENABLED' => $supplier,
            ]);
            $settings = json_decode($process->mustRun()->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame($expectedEnabled, $settings['enabled']);
            $this->assertSame($expectedMode, $settings['shipping_mode']);
        }
    }
}
