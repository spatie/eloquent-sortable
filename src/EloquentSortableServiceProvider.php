<?php

namespace Spatie\EloquentSortable;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class EloquentSortableServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('eloquent-sortable')
            ->hasConfigFile();

        Blueprint::macro('sortable', function (): ColumnDefinition {
            $columnName = config('eloquent-sortable.order_column_name', 'order_column');

            return $this->integer($columnName);
        });
    }
}
