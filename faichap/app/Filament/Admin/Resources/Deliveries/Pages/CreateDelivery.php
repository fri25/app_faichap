<?php

namespace App\Filament\Admin\Resources\Deliveries\Pages;

use App\Exceptions\WorkflowException;
use App\Filament\Admin\Resources\Deliveries\DeliveryResource;
use App\Services\DeliveryWorkflow;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateDelivery extends CreateRecord
{
    protected static string $resource = DeliveryResource::class;

    protected static ?string $title = 'Nouvelle course manuelle';

    protected function handleRecordCreation(array $data): Model
    {
        if (($data['amount_to_collect'] ?? null) === null || $data['amount_to_collect'] === '') {
            unset($data['amount_to_collect']);
        }

        try {
            return app(DeliveryWorkflow::class)->createManual($data, auth()->user());
        } catch (WorkflowException $e) {
            Notification::make()->danger()->title('Course non créée')->body($e->getMessage())->send();
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return DeliveryResource::getUrl('view', ['record' => $this->record]);
    }
}
