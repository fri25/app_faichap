<?php

namespace App\Filament\Admin\Resources\NotificationLogs;

use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\NotificationLogs\Pages\ListNotificationLogs;
use App\Filament\Admin\Resources\NotificationLogs\Tables\NotificationLogsTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\NotificationLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Journal des envois WhatsApp / SMS : statut de livraison et coût estimé, pour suivre le budget (section 4.6). */
class NotificationLogResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'parametres_integrations';

    protected static ?string $model = NotificationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Notifications';

    protected static ?string $modelLabel = 'envoi';

    protected static ?string $pluralModelLabel = 'journal des notifications';

    public static function table(Table $table): Table
    {
        return NotificationLogsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListNotificationLogs::route('/')];
    }
}
