<?php

namespace App\Notifications;

use App\Enums\NotificationChannel;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Notification aux partenaires et aux livreurs : cloche du site (gratuit) + push sur téléphone (gratuit).
 * Les canaux désactivés par l'utilisateur dans ses préférences sont ignorés.
 */
class TeamNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $kind  identifiant court (nouvelle_commande, annulation, course_affectee…), sert de « tag » push
     * @param  bool  $urgent  push qui reste affiché jusqu'à une action (nouvelle commande, nouvelle course)
     */
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public ?string $url = null,
        public bool $push = true,
        public bool $urgent = false,
        public string $color = 'info',
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        $disabled = method_exists($notifiable, 'notificationPreferences')
            ? $notifiable->notificationPreferences()->where('enabled', false)->pluck('channel')->map->value->all()
            : [];

        $channels = [];
        if (! in_array(NotificationChannel::Site->value, $disabled, true)) {
            $channels[] = 'database';
        }
        if ($this->push && ! in_array(NotificationChannel::Push->value, $disabled, true)) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    /** Format attendu par la cloche Filament (panels admin et partenaire). */
    public function toDatabase(object $notifiable): array
    {
        $notification = FilamentNotification::make()
            ->title($this->title)
            ->body($this->body)
            ->color($this->color)
            ->icon($this->urgent ? 'heroicon-o-bell-alert' : 'heroicon-o-bell')
            ->viewData(['kind' => $this->kind]);

        if ($this->url) {
            $notification->actions([Action::make('open')->label('Ouvrir')->url($this->url)->markAsRead()]);
        }

        return $notification->getDatabaseMessage();
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon('/icons/icon-192.png')
            ->badge('/icons/icon-192.png')
            ->tag($this->kind)
            ->renotify()
            ->requireInteraction($this->urgent)
            ->vibrate($this->urgent ? [300, 100, 300, 100, 300] : [200])
            ->lang('fr')
            ->data(['url' => $this->url ?? '/']);
    }
}
