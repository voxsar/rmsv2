<?php

namespace App\Filament\Resources\MealResource\Pages;

if (class_exists('App\\Filament\\Resources\\MealResource\\Pages\\ViewMeal', false)) {
    return;
}

use App\Filament\Resources\MealResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMeal extends ViewRecord
{
    protected static string $resource = MealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}