<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Filament\Admin\Resources\Products\Pages\EditProduct as AdminProduct;
use App\Filament\Admin\Resources\Products\Pages\ListProducts as AdminProducts;
use App\Filament\Partenaire\Resources\Products\Pages\EditProduct as PartnerProduct;
use App\Filament\Partenaire\Resources\Products\Pages\ListProducts as PartnerProducts;
use App\Livewire\Client\ProductPage;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use App\Services\ShareCardGenerator;
use App\Support\DishShare;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Cartes de partage 9:16 et page produit partageable (section 4.5). */
class ShareCardTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0)); // restaurants ouverts, avant de créer les ventes flash
        $this->seed(DatabaseSeeder::class);
        $this->dir = storage_path('framework/testing/share-cards');
        File::deleteDirectory($this->dir);
        config(['faichap.share_cards_path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function product(string $slug = 'chawarma-poulet'): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function cardUrl(Product $product): string
    {
        return route('product.card', [$product->partner, $product], false);
    }

    public function test_card_is_a_1080x1920_jpeg(): void
    {
        $response = $this->get($this->cardUrl($this->product()))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        [$width, $height, $type] = getimagesize($response->baseResponse->getFile()->getPathname());
        $this->assertSame([1080, 1920, IMAGETYPE_JPEG], [$width, $height, $type]);
    }

    public function test_card_is_cached_and_regenerated_when_the_product_changes(): void
    {
        $cards = app(ShareCardGenerator::class);
        $product = $this->product();

        $first = $cards->path($product);
        $this->assertSame($first, $cards->path($product->fresh())); // même empreinte : pas de régénération

        $product->update(['public_price' => 1700]);
        $second = $cards->path($product->fresh());

        $this->assertNotSame($first, $second);
        $this->assertFileDoesNotExist($first); // l'ancienne version est supprimée
        $this->assertCount(1, glob($this->dir.'/'.$product->id.'-*.jpg'));
    }

    public function test_long_names_still_render(): void
    {
        $product = $this->product();
        $product->update(['name' => 'Grande assiette de riz au gras, poulet braisé, alloco, salade et sauce piment maison du chef']);

        $this->get($this->cardUrl($product->fresh()))->assertOk();
    }

    public function test_download_variant_is_an_attachment(): void
    {
        $this->get($this->cardUrl($this->product()).'?telecharger=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=faichap-jojo-chawarma-poulet.jpg');
    }

    public function test_hidden_products_and_inactive_partners_have_no_card(): void
    {
        $hidden = Product::where('status', 'masque')->firstOrFail();
        $this->get($this->cardUrl($hidden))->assertNotFound();

        $product = $this->product();
        $product->partner->update(['status' => PartnerStatus::Suspendu]);
        $this->get($this->cardUrl($product))->assertNotFound();
    }

    public function test_product_must_belong_to_the_partner_in_the_url(): void
    {
        $other = Partner::where('slug', 'ola')->first();
        $this->get("/r/{$other->slug}/chawarma-poulet/carte.jpg")->assertNotFound();
        $this->get("/r/{$other->slug}/chawarma-poulet")->assertNotFound();
    }

    public function test_link_preview_is_a_light_horizontal_card(): void
    {
        $product = $this->product();
        $response = $this->get(route('product.preview', [$product->partner, $product], false))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $path = $response->baseResponse->getFile()->getPathname();

        [$width, $height] = getimagesize($path);
        $this->assertSame([1200, 630], [$width, $height]);
        $this->assertLessThan(300 * 1024, filesize($path)); // au-delà, WhatsApp peut ignorer l'image

        // Générer l'un ne supprime pas l'autre.
        $card = app(ShareCardGenerator::class)->path($product);
        $this->assertFileExists($path);
        $this->assertFileExists($card);

        $hidden = Product::where('status', 'masque')->firstOrFail();
        $this->get(route('product.preview', [$hidden->partner, $hidden], false))->assertNotFound();
    }

    public function test_product_page_exposes_open_graph_preview(): void
    {
        $product = $this->product();
        $html = $this->get(route('product', [$product->partner, $product]))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Chawarma poulet — Jojo Grill">', false)
            ->assertSee('Partager sur WhatsApp')
            ->getContent();

        preg_match('/<meta property="og:image" content="([^"]+)">/', $html, $m);
        $this->assertStringStartsWith(route('product.preview', [$product->partner, $product]), $m[1]);
        $this->get($m[1])->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_shared_message_carries_the_card_and_the_link_to_the_dish(): void
    {
        $product = $this->product();
        $link = route('product', [$product->partner, $product]);
        $page = fn () => Livewire::test(ProductPage::class, ['partner' => $product->partner, 'product' => $product->fresh()]);

        $text = $page()->viewData('share')->text;
        $this->assertStringContainsString('Chawarma poulet chez Jojo Grill', $text);
        $this->assertStringEndsWith("\n".$link, $text); // seul sur sa ligne : toujours cliquable
        $page()->assertSee('https://wa.me/?text='.rawurlencode($text), false);
        $this->get($link)->assertOk()->assertSee('Chawarma poulet')->assertSee('Ajouter');

        // Le prix promotionnel est daté : le message reste vrai une fois la vente terminée.
        $this->assertStringContainsString('1 500 FCFA — vente flash : 1 200 FCFA jusqu’au ', $text);
        $this->travelTo(now()->addMonth());
        $this->assertStringNotContainsString('vente flash', $page()->viewData('share')->text);
    }

    public function test_link_opened_outside_opening_hours_says_when_to_come_back(): void
    {
        $product = $this->product();
        $link = route('product', [$product->partner, $product]);

        $this->travelTo(now()->setTime(3, 0));
        $this->get($link)->assertOk()->assertSee('Jojo Grill est fermé pour le moment.')->assertSee('Horaires du jour')->assertDontSee('pas disponible pour le moment');

        $this->travelTo(now()->setTime(12, 0));
        $product->update(['status' => 'indisponible']);
        $this->get($link)->assertOk()->assertSee('pas disponible pour le moment')->assertDontSee('est fermé pour le moment');
    }

    public function test_card_address_changes_with_the_dish(): void
    {
        $product = $this->product();
        $url = fn () => Livewire::test(ProductPage::class, ['partner' => $product->partner, 'product' => $product->fresh()])->viewData('share')->cardUrl;

        $before = $url();
        $this->assertSame($before, $url());
        $product->update(['public_price' => 1700]);
        $this->assertNotSame($before, $url());
    }

    /** Le bouton « Partager » des espaces partenaire et admin envoie le même message que le site. */
    #[DataProvider('panels')]
    public function test_panels_share_the_card_with_the_link(string $panel, string $list, string $edit): void
    {
        $product = $this->product();
        $this->openPanel($panel, $product->partner);
        $share = DishShare::for($product);

        Livewire::test($list)->mountAction(TestAction::make('shareCard')->table($product))
            ->assertMountedActionModalSee('Chawarma poulet chez Jojo Grill')
            ->assertMountedActionModalSee($share->displayUrl())
            ->assertMountedActionModalSeeHtml(['href="'.e($share->whatsappUrl()).'"', 'src="'.e($share->cardUrl).'"', 'href="'.e($share->downloadUrl()).'"']);
        Livewire::test($edit, ['record' => $product->getRouteKey()])->mountAction('shareCard')->assertMountedActionModalSee($share->displayUrl());
        $this->assertSame($share->text, Livewire::test(ProductPage::class, ['partner' => $product->partner, 'product' => $product->fresh()])->viewData('share')->text);
        $this->get(Filament::getPanel($panel)->getUrl())->assertOk()->assertSee('assets/partage-', false);
    }

    #[DataProvider('panels')]
    public function test_panels_do_not_share_a_dish_without_public_page(string $panel, string $list, string $edit): void
    {
        $product = $this->product();
        $this->openPanel($panel, $product->partner);

        $product->update(['status' => 'masque']);
        Livewire::test($list)->assertActionHidden(TestAction::make('shareCard')->table($product));
        Livewire::test($edit, ['record' => $product->getRouteKey()])->assertActionHidden('shareCard');
        $product->update(['status' => 'disponible']);
        Livewire::test($list)->assertActionVisible(TestAction::make('shareCard')->table($product));
        $product->partner->update(['status' => PartnerStatus::Suspendu]);
        $this->assertFalse(DishShare::possible($product->fresh()));
    }

    public static function panels(): array
    {
        return ['partenaire' => ['partenaire', PartnerProducts::class, PartnerProduct::class], 'admin' => ['admin', AdminProducts::class, AdminProduct::class]];
    }

    private function openPanel(string $panel, Partner $partner): void
    {
        Filament::setCurrentPanel($panel);
        $this->actingAs($panel === 'admin' ? User::where('phone', '0190000000')->firstOrFail() : User::where('partner_id', $partner->id)->firstOrFail());
    }
}
