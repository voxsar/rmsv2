<?php

namespace App\Filament\Resources\MealResource\Pages;

if (class_exists('App\\Filament\\Resources\\MealResource\\Pages\\EditMeal', false)) {
    return;
}

use App\Filament\Resources\MealResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMeal extends EditRecord
{
    protected static string $resource = MealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
