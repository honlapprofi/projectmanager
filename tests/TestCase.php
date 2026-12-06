<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Minden adatbázis-frissítés után lefut a DatabaseSeeder (szerepkörök, státuszok).
     */
    protected bool $seed = true;
}
