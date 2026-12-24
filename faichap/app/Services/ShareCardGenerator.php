<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\File;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Typography\FontFactory;

/**
 * Cartes de partage 9:16 (section 4.5) : 1080×1920, pour WhatsApp Statut, Instagram et Facebook Stories.
 * Contenu : logo FaiChap, photo, restaurant, nom du plat, prix public, appel à commander, lien.
 *
 * L'image est mise en cache sur disque ; son nom contient une empreinte des données affichées,
 * elle est donc régénérée automatiquement dès que le produit (nom, prix, photo…) change.
 */
class ShareCardGenerator
{
    public const WIDTH = 1080;

    public const HEIGHT = 1920;

    /** À incrémenter quand la mise en page change, pour régénérer toutes les cartes. */
    private const LAYOUT_VERSION = 4;

    private const BLEU = '2121a3';

    private const JAUNE = 'fec200';

    private const JAUNE_CLAIR = 'fff5cc';

    private const ENCRE = '14142b';

    public function __construct(private ?ImageManager $manager = null)
    {
        $this->manager ??= ImageManager::gd();
    }

    /** Chemin du fichier JPEG de la carte, généré si besoin. */
    public function path(Product $product): string
    {
        $path = $this->directory().DIRECTORY_SEPARATOR.$product->id.'-'.$this->fingerprint($product).'.jpg';

        if (! is_file($path)) {
            // Supprime les anciennes versions de cette carte avant de régénérer.
            foreach (glob($this->directory().DIRECTORY_SEPARATOR.$product->id.'-*.jpg') ?: [] as $old) {
                @unlink($old);
            }
            File::ensureDirectoryExists($this->directory());
            file_put_contents($path, $this->render($product));
        }

        return $path;
    }

    /** Empreinte de tout ce qui apparaît sur la carte. */
    public function fingerprint(Product $product): string
    {
        $product->loadMissing(['partner', 'media', 'partner.media']);
        $photo = $product->getFirstMedia('photo');
        $logo = $product->partner->getFirstMedia('logo');

        return substr(md5(implode('|', [
            self::LAYOUT_VERSION,
            $product->name,
            $product->public_price,
            $product->partner->name,
            $product->partner->slug,
            $product->slug,
            $photo ? $photo->id.'@'.$photo->updated_at?->timestamp : '-',
            $logo ? $logo->id.'@'.$logo->updated_at?->timestamp : '-',
            config('app.url'),
        ])), 0, 12);
    }

    public function render(Product $product): string
    {
        $product->loadMissing(['partner.media', 'media']);
        $card = $this->manager->create(self::WIDTH, self::HEIGHT)->fill(self::BLEU);

        // Décor : disque jaune discret en haut à droite (ne touche pas la photo).
        $card->drawEllipse(self::WIDTH, 0, fn ($e) => $e->size(500, 500)->background('rgba(254, 194, 0, 0.14)'));

        // Logo FaiChap.
        $logo = $this->manager->read(public_path('images/logo-blanc.png'))->scale(width: 380);
        $card->place($logo, 'top', 0, 110);

        // Photo du plat (ou visuel de remplacement), coins arrondis.
        $card->place($this->photo($product, 920), 'top-left', 80, 290);

        // Logo du restaurant (s'il existe), en bas à gauche de la photo, sur fond blanc.
        $logo = $product->partner->getFirstMedia('logo');
        if ($logo && is_file($logo->getPath())) {
            $frame = $this->manager->create(168, 168)->fill('ffffff');
            $frame->place($this->manager->read($logo->getPath())->cover(152, 152), 'center');
            $card->place($frame, 'top-left', 120, 1012);
        }

        // Restaurant.
        $card->text($product->partner->name, self::WIDTH / 2, 1275, fn (FontFactory $f) => $f
            ->filename($this->font('Medium'))->size(46)->color(self::JAUNE)->align('center')->valign('top'));

        // Nom du plat : taille ajustée pour tenir sur 2 lignes.
        [$size, $lines] = $this->fit($product->name, $this->font('ExtraBold'), 920, [92, 82, 72, 64, 56], 2);
        $card->text(implode("\n", $lines), self::WIDTH / 2, 1350, fn (FontFactory $f) => $f
            ->filename($this->font('ExtraBold'))->size($size)->color('ffffff')->align('center')->valign('top')->lineHeight(1.25));

        // Prix public dans une pastille jaune, juste sous le nom (1 ou 2 lignes).
        $pillY = min(1580, 1350 + (int) (count($lines) * $size * 1.25) + 70);
        $price = number_format($product->public_price, 0, ',', ' ').' FCFA';
        $priceWidth = $this->textWidth($price, $this->font('ExtraBold'), 70) + 110;
        $pill = $this->rounded($this->manager->create($priceWidth, 136)->fill(self::JAUNE), 68, self::BLEU);
        $card->place($pill, 'top-left', (int) ((self::WIDTH - $priceWidth) / 2), $pillY);
        $card->text($price, self::WIDTH / 2, $pillY + 68, fn (FontFactory $f) => $f
            ->filename($this->font('ExtraBold'))->size(70)->color(self::ENCRE)->align('center')->valign('middle'));

        // Appel à commander + lien.
        $card->text('Commandez sur FaiChap', self::WIDTH / 2, 1772, fn (FontFactory $f) => $f
            ->filename($this->font('ExtraBoldItalic'))->size(48)->color('ffffff')->align('center')->valign('top'));
        $card->text($this->displayUrl($product), self::WIDTH / 2, 1842, fn (FontFactory $f) => $f
            ->filename($this->font('Medium'))->size(36)->color('c9c9ef')->align('center')->valign('top'));

        return (string) $card->toJpeg(quality: 88);
    }

    /* ======================= Éléments ======================= */

    private function photo(Product $product, int $size): ImageInterface
    {
        $media = $product->getFirstMedia('photo');

        if ($media && is_file($media->getPath())) {
            $image = $this->manager->read($media->getPath())->cover($size, $size);
        } else {
            // Pas encore de photo : fond clair et assiette stylisée.
            $image = $this->manager->create($size, $size)->fill(self::JAUNE_CLAIR);
            $center = (int) ($size / 2);
            $image->drawEllipse($center, $center, fn ($e) => $e->size(600, 600)->background('e6e1f5'));
            $image->drawEllipse($center, $center, fn ($e) => $e->size(440, 440)->background('ffffff'));
            $image->drawEllipse($center, $center, fn ($e) => $e->size(400, 400)->border('e6e1f5', 6));
        }

        return $this->rounded($image, 56, self::BLEU);
    }

    /** Arrondit les coins en peignant l'extérieur des quarts de cercle avec la couleur du fond. */
    private function rounded(ImageInterface $image, int $radius, string $background): ImageInterface
    {
        $gd = $image->core()->native();
        $w = imagesx($gd);
        $h = imagesy($gd);
        [$r, $g, $b] = sscanf($background, '%02x%02x%02x');
        $color = imagecolorallocate($gd, $r, $g, $b);

        foreach ([[$radius, $radius, 0, 0], [$w - $radius - 1, $radius, $w - $radius, 0], [$radius, $h - $radius - 1, 0, $h - $radius], [$w - $radius - 1, $h - $radius - 1, $w - $radius, $h - $radius]] as [$cx, $cy, $x0, $y0]) {
            for ($x = $x0; $x < $x0 + $radius; $x++) {
                for ($y = $y0; $y < $y0 + $radius; $y++) {
                    if (($x - $cx) ** 2 + ($y - $cy) ** 2 > $radius ** 2) {
                        imagesetpixel($gd, $x, $y, $color);
                    }
                }
            }
        }

        return $image;
    }

    /* ======================= Texte ======================= */

    /**
     * Plus grande taille pour laquelle le texte tient en $maxLines lignes de $width pixels.
     *
     * @param  list<int>  $sizes
     * @return array{0:int, 1:list<string>}
     */
    private function fit(string $text, string $font, int $width, array $sizes, int $maxLines): array
    {
        foreach ($sizes as $size) {
            $lines = $this->wrap($text, $font, $size, $width);
            if (count($lines) <= $maxLines) {
                return [$size, $lines];
            }
        }

        $size = end($sizes);
        $lines = $this->wrap($text, $font, $size, $width);
        $kept = array_slice($lines, 0, $maxLines);
        $kept[$maxLines - 1] = rtrim($kept[$maxLines - 1], ' ,.').'…';

        return [$size, $kept];
    }

    /** @return list<string> */
    private function wrap(string $text, string $font, int $size, int $width): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($current !== '' && $this->textWidth($candidate, $font, $size) > $width) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        return $current === '' ? $lines : [...$lines, $current];
    }

    private function textWidth(string $text, string $font, int $size): int
    {
        $box = imagettfbbox(round($size * 0.76, 6), 0, $font, $text); // même conversion que le pilote GD d'Intervention

        return (int) abs($box[2] - $box[0]);
    }

    private function font(string $weight): string
    {
        return resource_path("fonts/Epilogue-{$weight}.ttf");
    }

    private function displayUrl(Product $product): string
    {
        $url = route('product', [$product->partner, $product]);

        return preg_replace('#^https?://(www\.)?#', '', $url);
    }

    private function directory(): string
    {
        return config('faichap.share_cards_path') ?? storage_path('app/share-cards');
    }
}
