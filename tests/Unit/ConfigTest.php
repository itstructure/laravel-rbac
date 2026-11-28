<?php

namespace Itstructure\LaRbac\Tests\Unit;

use Itstructure\LaRbac\Tests\TestCase;
use Throwable;

/**
 * @package Itstructure\LaRbac\Tests\Unit
 */
class ConfigTest extends TestCase
{
    /**
     * "php artisan config:cache" exports the config with var_export(). A closure can not be exported.
     */
    public function test_default_config_can_be_cached(): void
    {
        $config = require __DIR__ . '/../../config/rbac.php';

        foreach ($config as $key => $value) {
            try {
                eval('return ' . var_export($value, true) . ';');
                $exported = true;
            } catch (Throwable $e) {
                $exported = false;
            }

            $this->assertTrue($exported, 'rbac.' . $key . ' can not be cached by "php artisan config:cache"');
        }
    }
}
