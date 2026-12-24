<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

/**
 * Éditeur des horaires d'ouverture : une ligne par jour, ouverture et fermeture.
 * Stockage : opening_hours = {"1": {"open": "10:00", "close": "22:00"}, …} (1 = lundi).
 * Un jour sans horaires = fermé ce jour-là.
 */
final class OpeningHours
{
    public const DAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    public static function section(): Section
    {
        return Section::make('Horaires d’ouverture')
            ->description('Laissez un jour vide s’il est fermé. Les commandes ne sont possibles que pendant ces horaires.')
            ->schema(collect(self::DAYS)->map(fn (string $label, int $day) => Grid::make(3)->schema([
                TimePicker::make("opening_hours.{$day}.open")->label($label.' — ouverture')->seconds(false)
                    ->requiredWith("opening_hours.{$day}.close"),
                TimePicker::make("opening_hours.{$day}.close")->label('fermeture')->seconds(false)
                    ->requiredWith("opening_hours.{$day}.open")
                    ->after("opening_hours.{$day}.open"),
            ]))->values()->all());
    }
}
