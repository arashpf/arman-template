<?php
namespace App\Support;
use InvalidArgumentException;

/**
 * Self-contained QR encoder (byte mode, error-correction level M, versions
 * 1-10) rendering an inline SVG — no package and no external service, so a
 * TOTP secret in the otpauth URI never leaves the server. Capacity at
 * version 10-M is 213 bytes, comfortably above a typical otpauth URI.
 * Mask pattern 0 is always used (valid QR; format bits declare it), which
 * keeps the encoder small and deterministic.
 *
 * Usage in the 2FA settings view:
 *   {!! \App\Support\TotpQr::svg($pendingUri) !!}
 */
class TotpQr
{
    /** version => [ecPerBlock, [[blockCount, dataCodewordsEach],...], alignmentCenters, remainderBits] */
    private const TABLE = [
        1 => [10, [[1, 16]], [], 0],
        2 => [16, [[1, 28]], [6, 18], 7],
        3 => [26, [[1, 44]], [6, 22], 7],
        4 => [18, [[2, 32]], [6, 26], 7],
        5 => [24, [[2, 43]], [6, 30], 7],
        6 => [16, [[4, 27]], [6, 34], 7],
        7 => [18, [[4, 31]], [6, 22, 38], 0],
        8 => [22, [[2, 38], [2, 39]], [6, 24, 42], 0],
        9 => [22, [[3, 36], [2, 37]], [6, 26, 46], 0],
        10 => [26, [[4, 43], [1, 44]], [6, 28, 50], 0],
    ];

    /** Inline SVG (with 4-module quiet zone) for $data, e.g. an otpauth URI. */
    public static function svg(string $data, int $size = 220): string
    {
        $matrix = self::matrix($data);
        $n = count($matrix);
        $total = $n + 8;
        $path = '';
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($matrix[$y][$x]) $path .= 'M'.($x + 4).' '.($y + 4).'h1v1h-1z';
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" '
            .'viewBox="0 0 '.$total.' '.$total.'" role="img" aria-label="QR code" shape-rendering="crispEdges">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<path d="'.$path.'" fill="#000000"/></svg>';
    }

    /** @return bool[][] module matrix, [y][x], true = dark */
    public static function matrix(string $data): array
    {
        if ($data === '') throw new InvalidArgumentException('داده QR خالی است.');
        $version = self::chooseVersion(strlen($data));
        [$ecPerBlock, $groups, $alignment, $remainderBits] = self::TABLE[$version];
        $dataCodewords = self::encodeData($data, $version, $groups);

        // Split into blocks, compute EC per block, interleave.
        $blocks = [];
        $offset = 0;
        foreach ($groups as [$count, $length]) {
            for ($i = 0; $i < $count; $i++) {
                $block = array_slice($dataCodewords, $offset, $length);
                $offset += $length;
                $blocks[] = [$block, self::reedSolomon($block, $ecPerBlock)];
            }
        }
        $bits = [];
        $maxData = max(array_map(fn ($b) => count($b[0]), $blocks));
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as [$block]) {
                if ($i < count($block)) self::pushByte($bits, $block[$i]);
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($blocks as [, $ec]) self::pushByte($bits, $ec[$i]);
        }
        for ($i = 0; $i < $remainderBits; $i++) $bits[] = 0;

        return self::draw($version, $alignment, $bits);
    }

    private static function chooseVersion(int $length): int
    {
        foreach (self::TABLE as $version => [, $groups]) {
            $capacityBits = 0;
            foreach ($groups as [$count, $dc]) $capacityBits += $count * $dc * 8;
            $headerBits = 4 + ($version <= 9 ? 8 : 16);
            if ($headerBits + $length * 8 <= $capacityBits) return $version;
        }
        throw new InvalidArgumentException('داده برای ساخت QR بیش از حد طولانی است (حداکثر ۲۱۳ بایت).');
    }

    /** Byte-mode bitstream padded to the data capacity. @return int[] codewords */
    private static function encodeData(string $data, int $version, array $groups): array
    {
        $capacity = 0;
        foreach ($groups as [$count, $dc]) $capacity += $count * $dc;
        $bits = [];
        self::pushBits($bits, 0b0100, 4);                       // byte mode
        self::pushBits($bits, strlen($data), $version <= 9 ? 8 : 16);
        foreach (str_split($data) as $char) self::pushBits($bits, ord($char), 8);
        $capacityBits = $capacity * 8;
        for ($i = 0; $i < 4 && count($bits) < $capacityBits; $i++) $bits[] = 0; // terminator
        while (count($bits) % 8 !== 0) $bits[] = 0;
        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) $byte = ($byte << 1) | $bits[$i + $j];
            $codewords[] = $byte;
        }
        for ($pad = 0xEC; count($codewords) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $codewords[] = $pad;
        }
        return $codewords;
    }

    private static function pushBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) $bits[] = ($value >> $i) & 1;
    }

    private static function pushByte(array &$bits, int $byte): void
    {
        self::pushBits($bits, $byte, 8);
    }

    // ---- Reed-Solomon over GF(256), primitive polynomial 0x11D ----

    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ ((($z >> 7) & 1) * 0x11D);
            if ((($y >> $i) & 1) !== 0) $z ^= $x;
        }
        return $z;
    }

    /** @param int[] $data @return int[] error-correction codewords */
    private static function reedSolomon(array $data, int $degree): array
    {
        // Generator polynomial coefficients (highest degree first, leading 1 dropped).
        $divisor = array_fill(0, $degree - 1, 0);
        $divisor[] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < count($divisor); $j++) {
                $divisor[$j] = self::gfMultiply($divisor[$j], $root);
                if ($j + 1 < count($divisor)) $divisor[$j] ^= $divisor[$j + 1];
            }
            $root = self::gfMultiply($root, 0x02);
        }
        $result = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) {
                $result[$i] ^= self::gfMultiply($coef, $factor);
            }
        }
        return $result;
    }

    // ---- Matrix drawing ----

    private static function draw(int $version, array $alignment, array $bits): array
    {
        $size = $version * 4 + 17;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $function = array_fill(0, $size, array_fill(0, $size, false));
        $set = function (int $x, int $y, bool $dark) use (&$modules, &$function, $size): void {
            if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                $modules[$y][$x] = $dark;
                $function[$y][$x] = true;
            }
        };

        // Timing patterns.
        for ($i = 0; $i < $size; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }
        // Finder patterns with separators.
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $set($cx + $dx, $cy + $dy, $dist !== 2 && $dist !== 4);
                }
            }
        }
        // Alignment patterns (skipping the three finder corners).
        $count = count($alignment);
        for ($i = 0; $i < $count; $i++) {
            for ($j = 0; $j < $count; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $count - 1) || ($i === $count - 1 && $j === 0)) continue;
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $set($alignment[$j] + $dx, $alignment[$i] + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        // Reserve format-information cells (values drawn after data) + dark module.
        for ($i = 0; $i <= 5; $i++) { $set(8, $i, false); $set($i, 8, false); }
        $set(8, 7, false); $set(8, 8, false); $set(7, 8, false);
        for ($i = 0; $i < 8; $i++) $set($size - 1 - $i, 8, false);
        for ($i = 0; $i < 8; $i++) $set(8, $size - 1 - $i, false);
        $set(8, $size - 8, true);
        // Version information areas (versions >= 7).
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
            $versionBits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $dark = (($versionBits >> $i) & 1) !== 0;
                $set($size - 11 + $i % 3, intdiv($i, 3), $dark);
                $set(intdiv($i, 3), $size - 11 + $i % 3, $dark);
            }
        }

        // Data placement: zigzag in 2-column strips from bottom-right,
        // skipping column 6; mask pattern 0 flips modules where (x+y) is even.
        $bitIndex = 0;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) $right = 5;
            for ($vertical = 0; $vertical < $size; $vertical++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $size - 1 - $vertical : $vertical;
                    if ($function[$y][$x]) continue;
                    $bit = $bitIndex < count($bits) ? $bits[$bitIndex++] : 0;
                    if (($x + $y) % 2 === 0) $bit ^= 1;
                    $modules[$y][$x] = $bit !== 0;
                }
            }
        }

        // Format information: EC level M indicator 00, mask 0, BCH + mask 0x5412.
        $data = 0; // (00 << 3) | 0
        $rem = $data;
        for ($i = 0; $i < 10; $i++) $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        $formatBits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn (int $i): bool => (($formatBits >> $i) & 1) !== 0;
        for ($i = 0; $i <= 5; $i++) $set(8, $i, $bit($i));
        $set(8, 7, $bit(6));
        $set(8, 8, $bit(7));
        $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) $set(14 - $i, 8, $bit($i));
        for ($i = 0; $i < 8; $i++) $set($size - 1 - $i, 8, $bit($i));
        for ($i = 8; $i < 15; $i++) $set(8, $size - 15 + $i, $bit($i));
        $set(8, $size - 8, true); // dark module

        return $modules;
    }
}
