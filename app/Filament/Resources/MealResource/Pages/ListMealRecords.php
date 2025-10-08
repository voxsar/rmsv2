<?php

namespace App\Filament\Resources\MealResource\Pages;

if (class_exists('App\\Filament\\Resources\\MealResource\\Pages\\ListMeals', false)) {
    return;
}

use App\Filament\Resources\MealResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMeals extends ListRecords
{
    protected static string $resource = MealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
