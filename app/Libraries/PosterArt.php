<?php

namespace App\Libraries;

/**
 * Membuat poster (2:3) dan banner promo (16:7) berformat SVG untuk data contoh,
 * supaya katalog terlihat hidup tanpa aset gambar eksternal.
 */
class PosterArt
{
    private const PALETTES = [
        ['#0F172A', '#7C3AED', '#F472B6'],
        ['#0B1F3F', '#2563EB', '#22D3EE'],
        ['#1F0A2E', '#DB2777', '#F59E0B'],
        ['#062925', '#059669', '#A3E635'],
        ['#2A0A0A', '#DC2626', '#FB923C'],
        ['#111827', '#4F46E5', '#A78BFA'],
        ['#1C1917', '#B45309', '#FCD34D'],
        ['#0C0A3E', '#7B2CBF', '#00F5D4'],
    ];

    public static function poster(string $title, string $tag, string $sub, int $seed): string
    {
        [$a, $b, $c] = self::PALETTES[$seed % count(self::PALETTES)];
        $lines = self::wrap(mb_strtoupper($title), 14);
        $size  = count($lines) > 3 ? 42 : 52;
        $text  = '';
        $y     = 560 - (count($lines) - 1) * ($size + 6);
        foreach ($lines as $l) {
            $text .= '<text x="40" y="' . $y . '" font-size="' . $size . '" font-weight="800" fill="#fff" letter-spacing="1">' . self::e($l) . '</text>';
            $y += $size + 6;
        }
        $shapes = self::shapes($seed, $b, $c);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 720" width="480" height="720" font-family="Poppins, Arial, sans-serif">
<defs>
<linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$b}"/><stop offset="1" stop-color="{$a}"/></linearGradient>
<linearGradient id="f" x1="0" y1="0" x2="0" y2="1"><stop offset=".35" stop-color="{$a}" stop-opacity="0"/><stop offset="1" stop-color="{$a}" stop-opacity=".95"/></linearGradient>
</defs>
<rect width="480" height="720" fill="url(#g)"/>
{$shapes}
<rect width="480" height="720" fill="url(#f)"/>
<rect x="40" y="40" rx="14" width="150" height="34" fill="#ffffff22" stroke="#ffffff55"/>
<text x="56" y="63" font-size="15" font-weight="600" fill="#fff">{$tag}</text>
{$text}
<rect x="40" y="636" width="60" height="4" fill="{$c}"/>
<text x="40" y="670" font-size="18" fill="#ffffffcc">{$sub}</text>
<text x="440" y="700" font-size="13" text-anchor="end" fill="#ffffff88" font-weight="700">TIKETIN</text>
</svg>
SVG;
    }

    public static function banner(string $title, string $subtitle, string $code, int $seed): string
    {
        [$a, $b, $c] = self::PALETTES[$seed % count(self::PALETTES)];
        $t = self::e($title);
        $s = self::e($subtitle);
        $k = self::e($code);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 420" width="960" height="420" font-family="Poppins, Arial, sans-serif">
<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$a}"/><stop offset="1" stop-color="{$b}"/></linearGradient></defs>
<rect width="960" height="420" fill="url(#g)"/>
<circle cx="820" cy="80" r="220" fill="{$c}" opacity=".25"/><circle cx="900" cy="380" r="150" fill="#fff" opacity=".08"/>
<g transform="translate(640 120) rotate(-8)"><rect width="240" height="150" rx="18" fill="#fff"/><rect x="170" width="2" height="150" fill="{$a}" opacity=".25"/>
<text x="24" y="52" font-size="18" fill="{$a}" font-weight="700">PROMO</text><text x="24" y="96" font-size="30" fill="{$b}" font-weight="800">{$k}</text>
<text x="24" y="128" font-size="13" fill="#64748b">pakai saat checkout</text></g>
<text x="56" y="110" font-size="20" fill="#ffffffcc" font-weight="600">TIKETIN PROMO</text>
<text x="56" y="190" font-size="50" fill="#fff" font-weight="800">{$t}</text>
<text x="56" y="245" font-size="24" fill="#ffffffdd">{$s}</text>
<rect x="56" y="300" rx="24" width="210" height="48" fill="{$c}"/><text x="161" y="331" font-size="18" text-anchor="middle" font-weight="700" fill="{$a}">Lihat Promo</text>
</svg>
SVG;
    }

    // ------------------------------------------------------------------
    // Poster & banner berbahan FOTO ASLI (JPG) – dipakai data contoh.
    // Butuh ekstensi GD + FreeType dan satu font tebal di sistem.
    // ------------------------------------------------------------------

    /** Font tebal yang tersedia di mesin (Windows/Linux/macOS), atau null. */
    public static function font(bool $black = true): ?string
    {
        $c = $black
            ? ['C:/Windows/Fonts/seguibl.ttf', 'C:/Windows/Fonts/ariblk.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/Library/Fonts/Arial Black.ttf']
            : ['C:/Windows/Fonts/segoeuib.ttf', 'C:/Windows/Fonts/arialbd.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/Library/Fonts/Arial Bold.ttf'];
        foreach ($c as $f) {
            if (is_file($f)) {
                return $f;
            }
        }

        return null;
    }

    public static function canCompose(): bool
    {
        return function_exists('imagettftext') && self::font() !== null;
    }

    /**
     * Poster 2:3 (720x1080): foto dipotong penuh, gradasi gelap, label genre,
     * judul besar, garis aksen, dan dua baris info (kota / venue).
     */
    public static function photoPoster(string $photo, string $out, string $title, string $tag, string $line1, string $line2, string $accent = '#FFB020'): void
    {
        [$W, $H] = [720, 1080];
        $im = self::cover($photo, $W, $H);
        self::shade($im, 0, (int) ($H * .22), 0.55, 0.0);                  // atas
        self::shade($im, (int) ($H * .38), $H, 0.0, 0.92);                 // bawah
        $fb = self::font(true);
        $fm = self::font(false);
        $white = imagecolorallocate($im, 255, 255, 255);
        $soft  = imagecolorallocatealpha($im, 255, 255, 255, 30);
        [$r, $g, $b] = sscanf($accent, '#%02x%02x%02x');
        $acc = imagecolorallocate($im, $r, $g, $b);

        // label genre
        $tag = mb_strtoupper($tag);
        $bb  = imagettfbbox(17, 0, $fm, $tag);
        $tw  = $bb[2] - $bb[0];
        imagefilledrectangle($im, 52, 56, 52 + $tw + 36, 98, imagecolorallocatealpha($im, 0, 0, 0, 70));
        imagerectangle($im, 52, 56, 52 + $tw + 36, 98, $soft);
        imagettftext($im, 17, 0, 70, 85, $white, $fm, $tag);

        // judul (ukuran menyesuaikan)
        $T = mb_strtoupper($title);
        foreach ([60, 54, 48, 43, 38, 34] as $size) {
            $lines = self::wrapPx($T, $fb, $size, $W - 104);
            if (count($lines) <= 4) {
                break;
            }
        }
        $lh = (int) ($size * 1.36);
        $y  = 900 - (count($lines) - 1) * $lh - 40;
        foreach ($lines as $l) {
            imagettftext($im, $size, 0, 52, $y, $white, $fb, $l);
            $y += $lh;
        }
        imagefilledrectangle($im, 52, $y - $lh + 26, 132, $y - $lh + 32, $acc);
        imagettftext($im, 21, 0, 52, $y - $lh + 74, $white, $fm, mb_strtoupper($line1));
        imagettftext($im, 17, 0, 52, $y - $lh + 106, $soft, $fm, $line2);

        imagejpeg($im, $out, 84);
    }

    /** Banner promo 12:5 (1200x500): foto + gradasi dari kiri + judul + kode. */
    public static function photoBanner(string $photo, string $out, string $title, string $subtitle, string $code): void
    {
        [$W, $H] = [1200, 500];
        $im = self::cover($photo, $W, $H);
        for ($x = 0; $x < $W; $x += 4) {
            $a = max(0.0, 0.9 - ($x / $W) * 1.15);
            imagefilledrectangle($im, $x, 0, $x + 3, $H, imagecolorallocatealpha($im, 8, 12, 30, (int) (127 - $a * 127)));
        }
        $fb = self::font(true);
        $fm = self::font(false);
        $white = imagecolorallocate($im, 255, 255, 255);
        $y = 170;
        foreach (self::wrapPx($title, $fb, 46, 640) as $l) {
            imagettftext($im, 46, 0, 64, $y, $white, $fb, $l);
            $y += 58;
        }
        imagettftext($im, 22, 0, 64, $y + 4, imagecolorallocatealpha($im, 255, 255, 255, 25), $fm, $subtitle);
        if ($code !== '') {
            $bb = imagettfbbox(22, 0, $fm, $code);
            $w  = $bb[2] - $bb[0] + 150;
            imagefilledrectangle($im, 64, $y + 40, 64 + $w, $y + 96, imagecolorallocate($im, 255, 176, 32));
            imagettftext($im, 15, 0, 84, $y + 74, imagecolorallocate($im, 26, 20, 70), $fm, 'KODE');
            imagettftext($im, 22, 0, 150, $y + 77, imagecolorallocate($im, 26, 20, 70), $fm, $code);
        }
        imagejpeg($im, $out, 84);
    }

    /** Salin foto sebagai JPG ukuran tetap (dipotong di tengah), mis. untuk foto venue. */
    public static function photoCrop(string $photo, string $out, int $w, int $h): void
    {
        $im = self::cover($photo, $w, $h);
        imagejpeg($im, $out, 84);
    }

    /**
     * Gambar utuh (tidak terpotong) di atas latar versi buram dirinya sendiri.
     * Dipakai untuk poster resmi: banner lanskap -> poster potret, atau poster potret -> backdrop lebar.
     * $caption (opsional, untuk poster potret): [tag, judul, baris info].
     */
    public static function fitBlur(string $photo, string $out, int $W, int $H, ?array $caption = null): void
    {
        // latar: cover -> kecilkan -> blur -> besarkan lagi (murah & halus)
        $bg    = self::cover($photo, $W, $H);
        $small = imagecreatetruecolor(max(1, intdiv($W, 16)), max(1, intdiv($H, 16)));
        imagecopyresampled($small, $bg, 0, 0, 0, 0, imagesx($small), imagesy($small), $W, $H);
        for ($i = 0; $i < 4; $i++) {
            imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        }
        imagecopyresampled($bg, $small, 0, 0, 0, 0, $W, $H, imagesx($small), imagesy($small));
        imagealphablending($bg, true);
        self::shade($bg, 0, $H, 0.45, 0.6);

        $src = imagecreatefromjpeg($photo);
        [$w, $h] = [imagesx($src), imagesy($src)];
        $areaH   = $caption ? (int) ($H * 0.62) : $H;
        $sc      = min($W / $w, $areaH / $h);
        $dw      = (int) round($w * $sc);
        $dh      = (int) round($h * $sc);
        $dx      = intdiv($W - $dw, 2);
        $dy      = $caption ? max(60, intdiv($areaH - $dh, 2) + 40) : intdiv($H - $dh, 2);
        // bayangan tipis di bawah gambar
        imagefilledrectangle($bg, $dx + 8, $dy + 12, $dx + $dw + 8, $dy + $dh + 12, imagecolorallocatealpha($bg, 0, 0, 0, 80));
        imagecopyresampled($bg, $src, $dx, $dy, 0, 0, $dw, $dh, $w, $h);

        if ($caption && self::canCompose()) {
            [$tag, $title, $info] = $caption + ['', '', ''];
            $fb    = self::font(true);
            $fm    = self::font(false);
            $white = imagecolorallocate($bg, 255, 255, 255);
            $y     = $dy + $dh + 90;
            if ($tag !== '') {
                $tag = mb_strtoupper($tag);
                $bb  = imagettfbbox(16, 0, $fm, $tag);
                imagefilledrectangle($bg, 52, $y - 30, 52 + ($bb[2] - $bb[0]) + 32, $y + 8, imagecolorallocate($bg, 255, 210, 63));
                imagettftext($bg, 16, 0, 68, $y - 3, imagecolorallocate($bg, 20, 17, 43), $fm, $tag);
                $y += 70;
            }
            foreach ([44, 38, 34, 30] as $size) {
                $lines = self::wrapPx(mb_strtoupper($title), $fb, $size, $W - 104);
                if (count($lines) <= 3) {
                    break;
                }
            }
            foreach (array_slice($lines, 0, 3) as $l) {
                imagettftext($bg, $size, 0, 52, $y, $white, $fb, $l);
                $y += (int) ($size * 1.36);
            }
            imagettftext($bg, 18, 0, 52, $y + 6, imagecolorallocatealpha($bg, 255, 255, 255, 30), $fm, $info);
        }
        imagejpeg($bg, $out, 86);
    }

    private static function cover(string $photo, int $W, int $H)
    {
        $src = imagecreatefromjpeg($photo);
        [$w, $h] = [imagesx($src), imagesy($src)];
        $sc = max($W / $w, $H / $h);
        $cw = (int) round($W / $sc);
        $ch = (int) round($H / $sc);
        $im = imagecreatetruecolor($W, $H);
        imagecopyresampled($im, $src, 0, 0, intdiv($w - $cw, 2), intdiv($h - $ch, 2), $W, $H, $cw, $ch);
        imagealphablending($im, true);

        return $im;
    }

    /** Gradasi hitam vertikal dari opasitas $a0 ke $a1 (0..1). */
    private static function shade($im, int $y0, int $y1, float $a0, float $a1): void
    {
        $W = imagesx($im);
        for ($y = $y0; $y < $y1; $y += 2) {
            $t = ($y - $y0) / max(1, $y1 - $y0);
            $a = $a0 + ($a1 - $a0) * ($t * $t * (3 - 2 * $t));
            imagefilledrectangle($im, 0, $y, $W, $y + 1, imagecolorallocatealpha($im, 6, 8, 20, (int) (127 - $a * 127)));
        }
    }

    private static function wrapPx(string $text, string $font, int $size, int $max): array
    {
        $lines = [];
        $cur   = '';
        foreach (preg_split('/\s+/u', trim($text)) as $w) {
            $try = $cur === '' ? $w : $cur . ' ' . $w;
            $bb  = imagettfbbox($size, 0, $font, $try);
            if ($cur !== '' && ($bb[2] - $bb[0]) > $max) {
                $lines[] = $cur;
                $cur     = $w;
            } else {
                $cur = $try;
            }
        }
        if ($cur !== '') {
            $lines[] = $cur;
        }

        return $lines;
    }

    private static function shapes(int $seed, string $b, string $c): string
    {
        mt_srand($seed * 7919);
        $out = '';
        for ($i = 0; $i < 6; $i++) {
            $out .= sprintf(
                '<circle cx="%d" cy="%d" r="%d" fill="%s" opacity="%.2f"/>',
                mt_rand(0, 480), mt_rand(0, 480), mt_rand(40, 170), $i % 2 ? $c : '#ffffff', mt_rand(8, 30) / 100
            );
        }
        $out .= sprintf('<path d="M0 %d Q240 %d 480 %d L480 720 L0 720Z" fill="%s" opacity=".35"/>', mt_rand(380, 460), mt_rand(250, 380), mt_rand(380, 460), $b);
        mt_srand();

        return $out;
    }

    private static function wrap(string $text, int $width): array
    {
        $lines = [];
        $cur   = '';
        foreach (preg_split('/\s+/', $text) as $w) {
            if ($cur !== '' && mb_strlen($cur . ' ' . $w) > $width) {
                $lines[] = $cur;
                $cur     = $w;
            } else {
                $cur = trim($cur . ' ' . $w);
            }
        }
        $lines[] = $cur;

        return array_slice($lines, 0, 5);
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
