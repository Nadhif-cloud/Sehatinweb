<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPersonalizationProfile extends Model
{
    public const TUJUAN_OPTIONS = [
        'turun_berat' => 'Turun Berat Badan',
        'naik_massa_otot' => 'Naik Massa Otot',
        'jaga_kebugaran' => 'Jaga Kebugaran & Ideal',
    ];

    public const LEVEL_OPTIONS = [
        'pemula' => 'Pemula',
        'menengah' => 'Menengah',
        'lanjut' => 'Lanjut',
    ];

    public const CEDERA_OPTIONS = [
        'tidak_ada' => 'Tidak Ada Cedera',
        'lutut' => 'Lutut',
        'punggung' => 'Punggung',
        'bahu' => 'Bahu',
        'pergelangan' => 'Pergelangan',
        'lainnya' => 'Lainnya',
    ];

    public const ALERGI_OPTIONS = [
        'kacang' => 'Kacang-kacangan',
        'susu' => 'Susu / Produk Olahan Susu',
        'telur' => 'Telur',
        'seafood' => 'Seafood / Ikan',
        'gluten' => 'Gluten / Gandum',
    ];

    public const PREFERENSI_MAKAN_OPTIONS = [
        'bebas' => 'Bebas (Semua Menu)',
        'vegetarian' => 'Vegetarian',
        'rendah_kalori' => 'Rendah Kalori',
        'tinggi_protein' => 'Tinggi Protein',
    ];

    protected $fillable = [
        'user_id',
        'tujuan',
        'level_latihan',
        'kondisi_cedera',
        'alergi',
        'alergi_lainnya',
        'preferensi_makan',
        'catatan_tambahan',
    ];

    protected function casts(): array
    {
        return [
            'kondisi_cedera' => 'array',
            'alergi' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Hitung kelengkapan 6 kelompok bidang profil personalisasi.
     *
     * @return array{filled: int, total: int, has_any: bool}
     */
    public function completionSummary(): array
    {
        $cedera = is_array($this->kondisi_cedera) ? array_filter($this->kondisi_cedera) : [];
        $alergi = is_array($this->alergi) ? array_filter($this->alergi) : [];
        $hasAlergiField = count($alergi) > 0 || trim((string) $this->alergi_lainnya) !== '';

        $checks = [
            filled($this->tujuan),
            filled($this->level_latihan),
            count($cedera) > 0,
            $hasAlergiField,
            filled($this->preferensi_makan),
            filled(trim((string) $this->catatan_tambahan)),
        ];

        $filled = count(array_filter($checks));

        return [
            'filled' => $filled,
            'total' => 6,
            'has_any' => $filled > 0,
        ];
    }

    /**
     * Daftar cedera aktif (tidak termasuk 'tidak_ada').
     *
     * @return array<int, string>
     */
    public function activeInjuries(): array
    {
        $items = is_array($this->kondisi_cedera) ? $this->kondisi_cedera : [];

        return array_values(array_filter(
            array_map(fn ($v) => strtolower(trim((string) $v)), $items),
            fn (string $v) => $v !== '' && $v !== 'tidak_ada',
        ));
    }

    /**
     * Gabungkan alergi pilihan umum dan teks bebas menjadi daftar kata kunci huruf kecil.
     *
     * @return array<int, string>
     */
    public function normalizedAllergies(): array
    {
        $items = is_array($this->alergi) ? $this->alergi : [];
        $extra = trim((string) $this->alergi_lainnya);

        if ($extra !== '') {
            $parts = preg_split('/[,;\n]+/', $extra) ?: [];
            $items = array_merge($items, $parts);
        }

        $normalized = array_map(fn ($v) => strtolower(trim((string) $v)), $items);

        return array_values(array_unique(array_filter(
            $normalized,
            fn (string $v) => $v !== '' && ! in_array($v, ['tidak_ada', 'tidak ada', 'none', '-'], true),
        )));
    }
}
