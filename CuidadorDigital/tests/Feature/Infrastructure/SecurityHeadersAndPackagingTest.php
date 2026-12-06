<?php

namespace Tests\Feature\Infrastructure;

use Tests\TestCase;

class SecurityHeadersAndPackagingTest extends TestCase
{
    public function test_responses_include_baseline_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
    }

    public function test_eb_platform_scripts_exist_and_have_unix_lf_line_endings(): void
    {
        $scripts = [
            base_path('.platform/hooks/postdeploy/01_laravel.sh'),
            base_path('.platform/hooks/postdeploy/02_worker_and_cron.sh'),
            base_path('.platform/confighooks/postdeploy/01_config_cache.sh'),
        ];

        foreach ($scripts as $scriptPath) {
            $this->assertFileExists($scriptPath);
            $contents = file_get_contents($scriptPath);
            $this->assertNotFalse($contents);
            $this->assertStringNotContainsString("\r", $contents, "CRLF detected in {$scriptPath}");
        }

        $this->assertFileDoesNotExist(base_path('public/hot'));
        $this->assertFileExists(base_path('.platform/nginx/conf.d/elasticbeanstalk/laravel.conf'));
        $this->assertFileExists(base_path('.ebextensions/00_fix_hooks.config'));
    }

    public function test_openapi_spec_file_exists_and_contains_core_paths(): void
    {
        $path = base_path('docs/openapi.yaml');
        $this->assertFileExists($path);

        $contents = (string) file_get_contents($path);
        $this->assertStringContainsString('openapi: 3.0.3', $contents);
        $this->assertStringContainsString('/v1/auth/login:', $contents);
        $this->assertStringContainsString('/v1/nuclei/{nucleus}/dashboard:', $contents);
        $this->assertStringContainsString('/process/patients/{patient}/metrics:', $contents);
    }
}
