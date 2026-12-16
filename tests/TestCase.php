<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Cada prueba arranca con los datos de prueba del script. */
    protected $seed = true;
}
