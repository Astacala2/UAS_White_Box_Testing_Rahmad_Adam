<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\RundownItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RundownSeeder extends Seeder
{
    /**
     * Data contoh: LDK & Study Group selama 2 hari.
     * Beberapa baris berurutan sengaja memakai tanggal, kegiatan,
     * dan PIC yang sama agar rowspan otomatis langsung terlihat.
     */
    public function run(): void
    {
        DB::transaction(function () {
            RundownItem::query()->delete();
            Event::query()->delete();

            $event = Event::query()->create([
                'nama_acara' => 'Latihan Dasar Kepemimpinan & Study Group',
                'lokasi' => 'Aula Kampus & Ruang Kelas 2.03',
                'waktu_mulai_default' => '07:00',
            ]);

            $items = [
                // ---------- Hari 1 ----------
                [
                    'tanggal' => '2025-10-31',
                    'keterangan_hari' => 'Hari 1 - Persiapan & Materi',
                    'waktu_mulai_khusus' => null,
                    'kegiatan' => 'Persiapan',
                    'deskripsi_kegiatan' => 'Pengumpulan peserta dan pembagian kelompok',
                    'durasi' => 30,
                    'pic' => 'Korlap',
                    'urutan' => 1,
                ],
                [
                    'tanggal' => '2025-10-31',
                    'keterangan_hari' => 'Hari 1 - Persiapan & Materi',
                    'waktu_mulai_khusus' => null,
                    'kegiatan' => 'Persiapan',
                    'deskripsi_kegiatan' => 'Pengecekan perlengkapan dan sound system',
                    'durasi' => 30,
                    'pic' => 'Korlap',
                    'urutan' => 2,
                ],
                [
                    'tanggal' => '2025-10-31',
                    'keterangan_hari' => 'Hari 1 - Persiapan & Materi',
                    'waktu_mulai_khusus' => null,
                    'kegiatan' => 'Persiapan',
                    'deskripsi_kegiatan' => 'Briefing panitia dan pembagian tugas',
                    'durasi' => 30,
                    'pic' => 'Korlap',
                    'urutan' => 3,
                ],
                [
                    'tanggal' => '2025-10-31',
                    'keterangan_hari' => 'Hari 1 - Persiapan & Materi',
                    'waktu_mulai_khusus' => null,
                    'kegiatan' => 'Pemberian materi',
                    'deskripsi_kegiatan' => 'Materi 1: Selayang Pandang LDK',
                    'durasi' => 60,
                    'pic' => 'VOT MOT',
                    'urutan' => 4,
                ],
                [
                    'tanggal' => '2025-10-31',
                    'keterangan_hari' => 'Hari 1 - Persiapan & Materi',
                    'waktu_mulai_khusus' => null,
                    'kegiatan' => 'Pemberian materi',
                    'deskripsi_kegiatan' => 'Materi 2: Kepemimpinan Dasar',
                    'durasi' => 60,
                    'pic' => 'VOT MOT',
                    'urutan' => 5,
                ],

                // ---------- Hari 2 ----------
                [
                    'tanggal' => '2025-11-01',
                    'keterangan_hari' => 'Hari 2 - Evaluasi & Penutupan',
                    'waktu_mulai_khusus' => '08:00',
                    'kegiatan' => 'Persiapan',
                    'deskripsi_kegiatan' => 'Registrasi ulang peserta',
                    'durasi' => 30,
                    'pic' => 'Divisi Acara',
                    'urutan' => 6,
                ],
                [
                    'tanggal' => '2025-11-01',
                    'keterangan_hari' => 'Hari 2 - Evaluasi & Penutupan',
                    'waktu_mulai_khusus' => null,
                    'kegiatan' => 'Pemberian materi',
                    'deskripsi_kegiatan' => 'Materi 3: Studi Kasus & Diskusi Kelompok',
                    'durasi' => 90,
                    'pic' => 'MC',
                    'urutan' => 7,
                ],
                [
                    'tanggal' => '2025-11-01',
                    'keterangan_hari' => 'Hari 2 - Evaluasi & Penutupan',
                    'waktu_mulai_khusus' => null,
                    'kegiatan' => 'Penutupan',
                    'deskripsi_kegiatan' => 'Evaluasi kegiatan dan penutupan',
                    'durasi' => 30,
                    'pic' => 'MC',
                    'urutan' => 8,
                ],
            ];

            foreach ($items as $item) {
                $event->items()->create($item);
            }
        });
    }
}
