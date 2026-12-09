<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_endpoint_kesehatan_menjawab_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_livewire_terpasang(): void
    {
        $this->assertTrue(class_exists(\Livewire\Livewire::class));
    }
}
