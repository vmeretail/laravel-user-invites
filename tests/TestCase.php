<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests;

use Flux\FluxServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\InviteContext;
use VmeRetail\UserInvites\Tests\Fixtures\User;
use VmeRetail\UserInvites\UserInvitesServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            FluxServiceProvider::class,
            UserInvitesServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultContext(function ($context): void {
            $context->userModel = User::class;
        });
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
    }

    /**
     * Mutate (and re-register) the default invite context for the test app.
     */
    protected function defaultContext(?callable $mutator = null): InviteContext
    {
        $registry = $this->app->make(ContextRegistry::class);
        $context = $registry->get('default');

        if ($mutator !== null) {
            $mutator($context);
            $registry->put($context);
        }

        return $context;
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
