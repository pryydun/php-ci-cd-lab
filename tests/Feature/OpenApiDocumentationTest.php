<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OpenApiDocumentationTest extends TestCase
{
    public function test_generated_specification_covers_every_api_operation_and_security_requirement(): void
    {
        $this->artisan('l5-swagger:generate')->assertSuccessful();
        $spec = json_decode(file_get_contents(storage_path('api-docs/api-docs.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('bearer', $spec['components']['securitySchemes']['bearerAuth']['scheme']);
        $this->assertArrayNotHasKey('bearerFormat', $spec['components']['securitySchemes']['bearerAuth']);
        $operations = 0;
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }
            $path = substr($route->uri(), strlen('api/v1'));
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $operation = $spec['paths'][$path][strtolower($method)] ?? null;
                $this->assertNotNull($operation, $method.' '.$path.' missing from OpenAPI');
                if (in_array('auth:sanctum', $route->gatherMiddleware(), true)) {
                    $this->assertSame([['bearerAuth' => []]], $operation['security']);
                    $this->assertArrayHasKey('401', $operation['responses']);
                    $this->assertArrayHasKey('403', $operation['responses']);
                }
                $operations++;
            }
        }
        $this->assertSame(51, $operations);
        $this->get('/api/documentation')->assertOk()->assertSee('SwaggerUIBundle', false);
    }
}
