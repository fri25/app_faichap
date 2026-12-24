<?php

namespace App\Filament\Partenaire\Pages;

use App\Filament\Forms\ImageUploads;
use App\Models\Partner;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * « Ma vitrine » : le partenaire modifie uniquement les informations autorisées
 * (présentation, logo, couverture, temps de préparation habituel).
 * Nom, statut, coordonnées privées et prix publics restent gérés par FaiChap.
 */
class Showcase extends Page
{
    protected string $view = 'filament.partenaire.pages.showcase';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Ma vitrine';

    protected static ?string $title = 'Ma vitrine';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function partner(): Partner
    {
        return auth()->user()->partner;
    }

    public function mount(): void
    {
        $this->form->fill($this->partner()->only(['description', 'default_prep_minutes']));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model($this->partner())
            ->statePath('data')
            ->components([
                Section::make('Présentation')->schema([
                    Textarea::make('description')->label('Présentation de l’établissement')->rows(3)->maxLength(500)
                        ->helperText('Visible en haut de votre vitrine.'),
                    TextInput::make('default_prep_minutes')->label('Temps de préparation habituel')->suffix('min')
                        ->integer()->minValue(1)->maxValue(240)->required(),
                ]),
                Section::make('Images')->columns(3)->schema([
                    ImageUploads::partnerLogo(),
                    ImageUploads::partnerCover()->columnSpan(2),
                ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $partner = $this->partner();

        $partner->update([
            'description' => $data['description'] ?? null,
            'default_prep_minutes' => (int) $data['default_prep_minutes'],
        ]);
        $this->form->model($partner)->saveRelationships();

        activity('partenaires')->performedOn($partner)->causedBy(auth()->user())->log('Vitrine modifiée par le partenaire');
        Notification::make()->success()->title('Vitrine enregistrée')->send();
    }
}
