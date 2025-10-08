<?php

namespace App\Filament\Resources\MealResource\Pages;

if (class_exists('App\\Filament\\Resources\\MealResource\\Pages\\CreateMeal', false)) {
    return;
}

use App\Filament\Resources\MealResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateMeal extends CreateRecord
{
    protected static string $resource = MealResource::class;
}
