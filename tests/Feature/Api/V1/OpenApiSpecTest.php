<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class OpenApiSpecTest extends TestCase
{
    public function test_openapi_spec_documents_all_api_v1_routes_and_every_200_201_response_has_schema(): void
    {
        $specPath = base_path('docs/openapi.yaml');
        $this->assertFileExists($specPath);

        $spec = Yaml::parseFile($specPath);
        $this->assertIsArray($spec);
        $this->assertArrayHasKey('paths', $spec);
        $this->assertArrayHasKey('components', $spec);

        $componentResponses = $spec['components']['responses'] ?? [];
        $documentedOperations = [];

        foreach ($spec['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $httpMethod = strtoupper((string) $method);
                $documentedOperations["{$httpMethod} /api/v1{$path}"] = true;

                $responses = $operation['responses'] ?? [];

                foreach (['200', '201'] as $statusCode) {
                    if (! array_key_exists($statusCode, $responses)) {
                        continue;
                    }

                    $responseDef = $responses[$statusCode];

                    if (isset($responseDef['$ref'])) {
                        $refName = str_replace('#/components/responses/', '', (string) $responseDef['$ref']);
                        $this->assertArrayHasKey(
                            $refName,
                            $componentResponses,
                            "Missing response component [{$refName}] referenced by {$httpMethod} {$path} ({$statusCode})."
                        );
                        $responseDef = $componentResponses[$refName];
                    }

                    $this->assertArrayHasKey(
                        'content',
                        $responseDef,
                        "Response {$statusCode} for {$httpMethod} {$path} must define content."
                    );
                    $this->assertNotEmpty(
                        $responseDef['content'],
                        "Response {$statusCode} for {$httpMethod} {$path} must not have empty content."
                    );

                    foreach ($responseDef['content'] as $mediaType => $mediaDef) {
                        $this->assertArrayHasKey(
                            'schema',
                            $mediaDef,
                            "Response {$statusCode} ({$mediaType}) for {$httpMethod} {$path} must define a schema."
                        );
                    }
                }
            }
        }

        foreach (Route::getRoutes() as $route) {
            $uri = '/'.$route->uri();
            if (! str_starts_with($uri, '/api/v1/')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD' || $method === 'OPTIONS') {
                    continue;
                }

                $key = "{$method} {$uri}";
                $this->assertArrayHasKey(
                    $key,
                    $documentedOperations,
                    "Registered route [{$key}] is missing from docs/openapi.yaml."
                );
            }
        }
    }
}
