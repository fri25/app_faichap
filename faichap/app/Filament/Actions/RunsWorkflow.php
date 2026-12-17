<?php

namespace App\Filament\Actions;

use App\Exceptions\WorkflowException;
use Filament\Notifications\Notification;

/**
 * Exécute une transition métier depuis un bouton Filament :
 * succès → notification verte ; règle non respectée → notification rouge avec le message métier.
 */
final class RunsWorkflow
{
    public static function run(callable $transition, string $success): void
    {
        try {
            $transition();
            Notification::make()->success()->title($success)->send();
        } catch (WorkflowException $e) {
            Notification::make()->danger()->title('Action impossible')->body($e->getMessage())->persistent()->send();
        }
    }
}
