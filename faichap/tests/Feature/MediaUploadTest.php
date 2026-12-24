<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Partners\Pages\EditPartner;
use App\Filament\Admin\Resources\Products\Pages\EditProduct as AdminEditProduct;
use App\Filament\Partenaire\Pages\Showcase;
use App\Filament\Partenaire\Resources\Products\Pages\EditProduct as PartnerEditProduct;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use App\Services\ShareCardGenerator;
use Carbon\CarbonInterface;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Envoi des photos de plats, logos et couvertures (admin et espace partenaire). */
class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        Storage::fake('public');
        config(['faichap.share_cards_path' => storage_path('framework/testing/share-cards-media')]);
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('framework/testing/share-cards-media'));
        parent::tearDown();
    }

    private function photo(string $name = 'plat.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 1200, 1200);
    }

    public function test_admin_uploads_a_product_photo_and_webp_versions_are_generated(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('phone', '0190000000')->first());
        $product = Product::where('slug', 'chawarma-poulet')->first();

        Livewire::test(AdminEditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['photo' => $this->photo()])
            ->call('save')
            ->assertHasNoFormErrors();

        $media = $product->fresh()->getFirstMedia('photo');
        $this->assertNotNull($media);
        $this->assertTrue($media->hasGeneratedConversion('webp'));
        $this->assertTrue($media->hasGeneratedConversion('thumb'));

        // Site client : vignette dans les listes, version moyenne sur la page produit.
        $this->get(route('partner', $product->partner))->assertSee($media->getUrl('thumb'));
        $this->get(route('product', [$product->partner, $product]))->assertSee($media->getUrl('webp'));
    }

    public function test_a_new_photo_regenerates_the_share_card(): void
    {
        $product = Product::where('slug', 'chawarma-poulet')->first();
        $cards = app(ShareCardGenerator::class);
        $before = $cards->fingerprint($product);

        $product->addMedia($this->photo())->toMediaCollection('photo');

        $this->assertNotSame($before, $cards->fingerprint($product->fresh()));
        $this->get(route('product.card', [$product->partner, $product]))->assertOk();
    }

    public function test_non_image_files_are_refused(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('phone', '0190000000')->first());
        $product = Product::where('slug', 'chawarma-poulet')->first();

        Livewire::test(AdminEditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['photo' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf')])
            ->call('save')
            ->assertHasFormErrors(['photo']);

        $this->assertNull($product->fresh()->getFirstMedia('photo'));
    }

    public function test_admin_uploads_partner_logo_and_cover(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('phone', '0190000000')->first());
        $partner = Partner::where('slug', 'jojo')->first();

        Livewire::test(EditPartner::class, ['record' => $partner->getRouteKey()])
            ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 512, 512), 'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 500)])
            ->call('save')
            ->assertHasNoFormErrors();

        $partner->refresh();
        $this->assertTrue($partner->getFirstMedia('logo')->hasGeneratedConversion('logo'));
        $this->assertTrue($partner->getFirstMedia('cover')->hasGeneratedConversion('webp'));
        $this->get('/')->assertSee($partner->getFirstMediaUrl('logo', 'logo'));
    }

    public function test_partner_uploads_a_photo_for_their_own_dish(): void
    {
        Filament::setCurrentPanel('partenaire');
        $partner = Partner::where('slug', 'jojo')->first();
        $this->actingAs(User::where('partner_id', $partner->id)->first());
        $product = $partner->products()->first();
        $publicPrice = $product->public_price;

        Livewire::test(PartnerEditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['photo' => $this->photo()])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertNotNull($product->getFirstMedia('photo'));
        $this->assertSame($publicPrice, $product->public_price); // aucun champ non autorisé n'a bougé
    }

    public function test_partner_edits_their_showcase_but_not_their_status(): void
    {
        Filament::setCurrentPanel('partenaire');
        $partner = Partner::where('slug', 'ib')->first();
        $this->actingAs(User::where('partner_id', $partner->id)->first());

        Livewire::test(Showcase::class)
            ->fillForm([
                'description' => 'Cuisine béninoise maison, depuis 2010.',
                'default_prep_minutes' => 30,
                'logo' => UploadedFile::fake()->image('logo.png', 512, 512),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $partner->refresh();
        $this->assertSame('Cuisine béninoise maison, depuis 2010.', $partner->description);
        $this->assertSame(30, $partner->default_prep_minutes);
        $this->assertNotNull($partner->getFirstMedia('logo'));
        $this->assertSame('actif', $partner->status->value);
    }

    public function test_admin_edits_opening_hours_including_a_closed_day(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('phone', '0190000000')->first());
        $partner = Partner::where('slug', 'jojo')->first();

        $form = Livewire::test(EditPartner::class, ['record' => $partner->getRouteKey()])
            ->assertSchemaStateSet(['opening_hours.1.open' => '10:00']);

        // Fermé le dimanche, horaires réduits le lundi ; une fermeture avant l'ouverture est refusée.
        $form->fillForm(['opening_hours.7.open' => null, 'opening_hours.7.close' => null, 'opening_hours.1.open' => '11:00', 'opening_hours.1.close' => '10:00'])
            ->call('save')->assertHasFormErrors(['opening_hours.1.close']);
        $form->fillForm(['opening_hours.1.close' => '14:00'])->call('save')->assertHasNoFormErrors();

        $partner->refresh();
        $monday = now()->startOfWeek()->setTime(12, 0);
        $this->assertTrue($partner->isOpenNow($monday));
        $this->assertFalse($partner->isOpenNow($monday->copy()->setTime(15, 0)));
        $this->assertFalse($partner->isOpenNow($monday->copy()->next(CarbonInterface::SUNDAY)->setTime(12, 0)));
    }
}
