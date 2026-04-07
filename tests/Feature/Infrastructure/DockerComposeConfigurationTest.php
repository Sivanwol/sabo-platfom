<?php

namespace Tests\Feature\Infrastructure;

use Tests\TestCase;

class DockerComposeConfigurationTest extends TestCase
{
    public function test_compose_file_uses_the_explicit_sabo_server_project_name(): void
    {
        $composePath = base_path('compose.yaml');

        $this->assertFileExists($composePath);
        $this->assertStringStartsWith("name: sabo-server\n", (string) file_get_contents($composePath));
        $this->assertStringContainsString('laravel.test:', (string) file_get_contents($composePath));
    }

    public function test_composer_exposes_sail_based_docker_scripts(): void
    {
        $composerPath = base_path('composer.json');
        $composer = json_decode((string) file_get_contents($composerPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($composer);
        $this->assertSame(['./vendor/bin/sail up -d'], $composer['scripts']['docker:up']);
        $this->assertSame(['./vendor/bin/sail down'], $composer['scripts']['docker:down']);
        $this->assertSame(
            [
                'composer install',
                '@php -r "file_exists(\'.env\') || copy(\'.env.example\', \'.env\');"',
                './vendor/bin/sail up -d',
                './vendor/bin/sail artisan key:generate --force',
                './vendor/bin/sail artisan migrate --force',
            ],
            $composer['scripts']['setup:docker'],
        );
    }

    public function test_env_example_sets_the_compose_project_name_for_sail(): void
    {
        $envExamplePath = base_path('.env.example');

        $this->assertFileExists($envExamplePath);
        $this->assertStringContainsString(
            "COMPOSE_PROJECT_NAME=sabo-server\n",
            (string) file_get_contents($envExamplePath),
        );
    }
}
