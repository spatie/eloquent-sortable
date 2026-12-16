<?php

namespace Spatie\EloquentSortable;

use Illuminate\Database\Schema\Blueprint;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class EloquentSortableServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('eloquent-sortable')
            ->hasConfigFile();

        Blueprint::macro('sortable', function () {
            return $this->integer(config('eloquent-sortable.order_column_name', 'order_column'));
        });
    }
}
