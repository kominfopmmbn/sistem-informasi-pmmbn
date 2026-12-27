<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Id media di DB test mulai dari 1, jadi tanpa ini test bisa menimpa berkas asli di storage lokal.
        Storage::fake('public');
        Storage::fake('local');
        config(['laravel-pdf.cache.store' => 'array']);
    }
}
