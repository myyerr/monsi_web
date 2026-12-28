<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('MonSI');

        $this->get('/download')
            ->assertOk()
            ->assertSee('Unduh APK MonSI Dosen')
            ->assertSee('monsi-dosen.apk');
    }
}
