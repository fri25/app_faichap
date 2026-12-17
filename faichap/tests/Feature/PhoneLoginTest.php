<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PhoneLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    public function test_staff_logs_in_with_phone_in_any_format(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['phone' => '01 90 00 00 00', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs(User::where('phone', '0190000000')->first());
    }

    public function test_wrong_password_is_rejected(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['phone' => '0190000000', 'password' => 'mauvais'])
            ->call('authenticate')
            ->assertHasFormErrors(['phone']);

        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        User::where('phone', '0190000000')->update(['is_active' => false]);

        Livewire::test(Login::class)
            ->fillForm(['phone' => '0190000000', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasFormErrors(['phone']);

        $this->assertGuest();
    }
}
