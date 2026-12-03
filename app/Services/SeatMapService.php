<?php

namespace App\Services;

use RuntimeException;

/**
 * Denah kursi hall/studio.
 *
 * Format JSON yang disimpan di venue_halls.seat_map:
 * {
 *   "rows": [ {"label":"A","zone":"VIP","seats":12,"gaps":[6],"blocked":[1]} , ... ],
 *   "zones": { "VIP": {"name":"VIP","color":"#f59e0b"} }
 * }
 * - Kursi diberi label <baris><nomor>, mis. A1..A12.
 * - "gaps": lorong (jarak) setelah nomor kursi tsb.
 * - "blocked": nomor kursi yang tidak dijual (rusak / kursi roda / kamera).
 *
 * Admin mengisi spesifikasi teks, satu baris per kelompok baris:
 *   A-C | VIP | 14 | 7
 *   D-J | REG | 16 | 4,12
 *   K   | REG | 16 | 4,12 | 1,16      (kolom ke-5 opsional: kursi diblokir)
 */
class SeatMapService
{
    public const ZONE_COLORS = ['#F59E0B', '#2563EB', '#10B981', '#EC4899', '#8B5CF6', '#06B6D4', '#EF4444', '#84CC16'];

    /** Bangun denah dari spesifikasi teks admin. */
    public static function fromSpec(string $spec): array
    {
        $rows  = [];
        $zones = [];
        $seen  = [];
        foreach (preg_split('/\R/', trim($spec)) as $n => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 3) {
                throw new RuntimeException('Baris ' . ($n + 1) . ': format "BARIS | ZONA | JUMLAH KURSI | LORONG" tidak valid.');
            }
            [$range, $zone, $count] = $parts;
            $zone  = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $zone));
            $count = (int) $count;
            if ($zone === '' || $count < 1 || $count > 60) {
                throw new RuntimeException('Baris ' . ($n + 1) . ': zona wajib diisi dan jumlah kursi 1–60.');
            }
            $gaps    = self::intList($parts[3] ?? '');
            $blocked = self::intList($parts[4] ?? '');

            foreach (self::expandRange($range) as $label) {
                if (isset($seen[$label])) {
                    throw new RuntimeException("Baris kursi {$label} didefinisikan lebih dari sekali.");
                }
                $seen[$label] = true;
                $rows[]       = ['label' => $label, 'zone' => $zone, 'seats' => $count, 'gaps' => $gaps, 'blocked' => $blocked];
            }
            if (! isset($zones[$zone])) {
                $zones[$zone] = ['name' => $zone, 'color' => self::ZONE_COLORS[count($zones) % count(self::ZONE_COLORS)]];
            }
        }
        if ($rows === []) {
            throw new RuntimeException('Denah kursi kosong.');
        }

        return ['rows' => $rows, 'zones' => $zones];
    }

    /** Kembalikan spesifikasi teks dari denah (untuk form edit). */
    public static function toSpec(?array $map): string
    {
        if (! $map || empty($map['rows'])) {
            return "A-C | VIP | 12 | 6\nD-H | REG | 14 | 3,11";
        }
        $lines = [];
        $group = null;
        foreach ($map['rows'] as $r) {
            $key = $r['zone'] . '|' . $r['seats'] . '|' . implode(',', $r['gaps'] ?? []) . '|' . implode(',', $r['blocked'] ?? []);
            if ($group && $group['key'] === $key && ord($r['label']) === ord($group['to']) + 1 && strlen($r['label']) === 1) {
                $group['to'] = $r['label'];
                continue;
            }
            if ($group) {
                $lines[] = self::groupLine($group);
            }
            $group = ['key' => $key, 'from' => $r['label'], 'to' => $r['label'], 'row' => $r];
        }
        $lines[] = self::groupLine($group);

        return implode("\n", $lines);
    }

    private static function groupLine(array $g): string
    {
        $r    = $g['row'];
        $line = ($g['from'] === $g['to'] ? $g['from'] : $g['from'] . '-' . $g['to']) . ' | ' . $r['zone'] . ' | ' . $r['seats']
            . ' | ' . implode(',', $r['gaps'] ?? []);
        if (! empty($r['blocked'])) {
            $line .= ' | ' . implode(',', $r['blocked']);
        }

        return $line;
    }

    public static function decode(?string $json): ?array
    {
        $map = $json ? json_decode($json, true) : null;

        return is_array($map) && ! empty($map['rows']) ? $map : null;
    }

    /**
     * Semua kursi yang dapat dijual.
     *
     * @return array<string,string> [label => zone]
     */
    public static function seats(?array $map): array
    {
        $out = [];
        foreach ($map['rows'] ?? [] as $r) {
            $blocked = array_flip($r['blocked'] ?? []);
            for ($i = 1; $i <= (int) $r['seats']; $i++) {
                if (! isset($blocked[$i])) {
                    $out[$r['label'] . $i] = $r['zone'];
                }
            }
        }

        return $out;
    }

    /** @return array<string,int> jumlah kursi per zona */
    public static function zoneCounts(?array $map): array
    {
        return array_count_values(self::seats($map));
    }

    public static function capacity(?array $map): int
    {
        return count(self::seats($map));
    }

    /** "A-C" -> [A,B,C]; "AA" -> [AA]; "A,C" -> [A,C] */
    private static function expandRange(string $range): array
    {
        $out = [];
        foreach (array_map('trim', explode(',', strtoupper($range))) as $part) {
            if (preg_match('/^([A-Z])\s*-\s*([A-Z])$/', $part, $m)) {
                if (ord($m[2]) < ord($m[1])) {
                    throw new RuntimeException("Rentang baris {$part} terbalik.");
                }
                foreach (range($m[1], $m[2]) as $l) {
                    $out[] = $l;
                }
            } elseif (preg_match('/^[A-Z]{1,2}$/', $part)) {
                $out[] = $part;
            } elseif ($part !== '') {
                throw new RuntimeException("Label baris \"{$part}\" tidak valid (gunakan huruf A–Z).");
            }
        }

        return $out;
    }

    private static function intList(string $s): array
    {
        $vals = array_filter(array_map('intval', preg_split('/[\s,;]+/', $s)), static fn ($v) => $v > 0);

        return array_values(array_unique($vals));
    }
}
