<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Thin compatibility wrapper around Laravel's RefreshDatabase trait.
 * Migration errors must fail loudly instead of falling back to mock DDL.
 */
trait RefreshTestDatabase
{
    use RefreshDatabase;
}
