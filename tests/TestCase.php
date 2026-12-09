<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $config = $app->make('config');

        if (! $app->environment('testing') || $config->get('database.default') !== 'mysql'
            || $config->get('database.connections.mysql.database') !== 'santri_test'
            || $config->get('database.connections.mysql.url')) {
            throw new RuntimeException('Pengujian wajib menggunakan schema MySQL santri_test tanpa DB_URL.');
        }

        return $app;
    }
}
