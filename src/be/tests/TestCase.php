<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Testing\TestResponse;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\Traits\CreatesApplication;
use Tests\Traits\DatabaseHelpers;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
    use DatabaseHelpers;
    use RefreshDatabase;
    use WithFaker;

    /**
     * @var TestResponse|null
     */
    protected $response;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up testing environment
        $this->artisan('config:clear');
        $this->artisan('cache:clear');

        // Disable Laravel Telescope for testing
        config(['telescope.enabled' => false]);

        // Set up faker locale
        $this->faker = $this->faker();
        $this->faker->locale = 'en_US';
    }

    /**
     * Assert JSON response structure
     */
    protected function assertJsonResponseStructure(array $structure, $response = null): void
    {
        $response ??= $this->response;
        $response->assertJsonStructure($structure);
    }

    /**
     * Assert API response format
     */
    protected function assertApiResponse(int $status = 200, bool $hasData = true): void
    {
        $this->response->assertStatus($status);

        $expectedStructure = [
            'timestamp',
            'path',
            'method',
            'error',
        ];

        if ($hasData) {
            $expectedStructure[] = 'result';
        }

        $this->assertJsonResponseStructure($expectedStructure);
    }

    /**
     * Assert validation error response
     */
    protected function assertValidationError(array $fields = []): void
    {
        $this->response->assertStatus(422);
        $this->response->assertJsonStructure([
            'timestamp',
            'path',
            'method',
            'error',
            'result',
        ]);

        if (!empty($fields)) {
            $this->response->assertJsonValidationErrors($fields);
        }
    }
}
