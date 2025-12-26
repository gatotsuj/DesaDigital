<?php

namespace Database\Factories;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Announcement>
 */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    /**
     * Daftar kategori pengumuman
     */
    private array $categories = [
        'Umum', 'Kesehatan', 'Pendidikan', 'Sosial', 'Keamanan',
        'Lingkungan', 'Pembangunan', 'Kegiatan', 'Bantuan', 'Informasi',
    ];

    /**
     * Daftar judul pengumuman yang realistis
     */
    private array $titles = [
        'Jadwal Posyandu Bulan Ini',
        'Pengumuman Pembagian Bantuan Sosial',
        'Himbauan Kebersihan Lingkungan',
        'Jadwal Vaksinasi COVID-19',
        'Pengumuman Pemilihan Kepala Desa',
        'Informasi Pembayaran PBB',
        'Jadwal Kerja Bakti Desa',
        'Pengumuman Pendaftaran UMKM',
        'Informasi Bantuan Benih Pertanian',
        'Jadwal Penyuluhan Kesehatan',
        'Pengumuman Lomba Desa Bersih',
        'Informasi Pelatihan Keterampilan',
        'Jadwal Pengajian Rutin',
        'Pengumuman Gotong Royong',
        'Informasi Pendaftaran BLT',
        'Jadwal Rapat Warga RT/RW',
        'Pengumuman Perbaikan Jalan Desa',
        'Informasi Program KB',
        'Jadwal Senam Sehat',
        'Pengumuman Pembagian Sembako',
    ];

    public function definition(): array
    {
        $title = $this->faker->randomElement($this->titles).' - '.$this->faker->monthName().' '.date('Y');
        $isPublished = $this->faker->boolean(80);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1000, 9999),
            'content' => $this->generateContent(),
            'category' => $this->faker->randomElement($this->categories),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? $this->faker->dateTimeBetween('-60 days', 'now') : null,
        ];
    }

    /**
     * Generate konten pengumuman yang realistis
     */
    private function generateContent(): string
    {
        $paragraphs = [];

        // Paragraf pembuka
        $paragraphs[] = 'Dengan hormat,\\n\\nBersama ini kami sampaikan kepada seluruh warga Desa bahwa '.
                        strtolower($this->faker->sentence(10));

        // Paragraf isi
        for ($i = 0; $i < $this->faker->numberBetween(2, 4); $i++) {
            $paragraphs[] = $this->faker->paragraph(4);
        }

        // Paragraf penutup
        $paragraphs[] = 'Demikian pengumuman ini kami sampaikan. Atas perhatian dan kerjasamanya, kami ucapkan terima kasih.\\n\\n'.
                        'Hormat kami,\\nKepala Desa';

        return implode('\\n\\n', $paragraphs);
    }

    /**
     * State untuk pengumuman yang sudah dipublikasikan
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
            'published_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    /**
     * State untuk pengumuman draft
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
