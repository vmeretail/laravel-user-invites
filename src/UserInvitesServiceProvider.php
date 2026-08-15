<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use VmeRetail\UserInvites\Contracts\InvitationUrlGenerator;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Urls\SignedInvitationUrlGenerator;

final class UserInvitesServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('user-invites')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_user_invitations_table')
            ->hasRoute('web');
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(ContextRegistry::class);

        $this->app->bind(InvitationUrlGenerator::class, SignedInvitationUrlGenerator::class);
    }
}
