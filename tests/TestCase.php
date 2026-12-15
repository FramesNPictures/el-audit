<?php

namespace Fnp\ElAudit\Tests;

use Fnp\ElAudit\AuditServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [AuditServiceProvider::class];
    }
}
