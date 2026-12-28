# RundownMaker (Laravel)

**Penyusun rundown kegiatan otomatis** — panitia cukup mengisi daftar kegiatan beserta durasinya, lalu aplikasi menghitung jam mulai–selesai setiap baris secara berantai per hari, menggabungkan sel yang sama, dan menyiapkan tabel rundown formal yang siap dicetak.

Dibuat untuk tugas mata kuliah **Implementasi & Pengujian Perangkat Lunak (IPPL)** dengan **Laravel 12**, Blade, SQLite, dan CSS custom (tanpa proses build aset).

---

## 1. Masalah Nyata & Pengguna

### Siapa penggunanya?

Panitia acara — mahasiswa, organisasi kampus, komunitas, atau penyelenggara kegiatan — yang menyusun jadwal sebelum acara berlangsung. Mereka umumnya bukan orang teknis dan bekerja dengan waktu terbatas.

### Masalah yang ingin dipermudah

Rundown kegiatan bersifat **berantai**: jam selesai satu sesi menjadi jam mulai sesi berikutnya. Saat disusun manual (spreadsheet/dokumen), perubahan kecil memaksa hitung ulang semuanya:

- Jam mulai acara bergeser → semua sesi setelahnya harus dihitung ulang.
- Durasi satu sesi berubah → seluruh jadwal setelahnya bergeser.
- Urutan kegiatan digeser → panitia menghitung ulang satu per satu.
- Salah hitung membuat waktu istirahat atau penutupan meleset.

**Yang ingin dipermudah:** cukup masukkan informasi acara dan daftar kegiatan (durasi dalam menit). Aplikasi menghitung semua jam mulai–selesai secara otomatis, menggabungkan sel tabel yang sama, dan menghasilkan dokumen rundown resmi yang siap dicetak atau dibagikan ke grup WhatsApp panitia.

---

## 2. Fitur Utama

### Perhitungan waktu otomatis berantai

Logika utama berada di `app/Services/RundownCalculatorService.php`:

1. Kegiatan diurutkan berdasarkan `tanggal` lalu `urutan`.
2. Item pertama pada suatu tanggal memakai `waktu_mulai_khusus` (jika diisi) atau `waktu_mulai_default` acara.
3. Item berikutnya pada tanggal yang sama melanjutkan jam selesai item sebelumnya, kecuali memiliki `waktu_mulai_khusus`.
4. Jam selesai = jam mulai + durasi. Format tampilan memakai titik, mis. `07.00 – 08.30`.
5. Hari/tanggal diformat ke Bahasa Indonesia, mis. **Jumat, 31 Oktober 2025**, dengan `keterangan_hari` ditampilkan miring dalam tanda kurung di bawahnya.

### Penggabungan sel (rowspan) otomatis

Service menghitung `rowspan` untuk baris **berurutan**:

- **Hari/Tanggal** — digabung selama `tanggal` sama.
- **Kegiatan** — digabung selama `tanggal` dan `kegiatan` sama.
- **Penanggung Jawab (PIC)** — digabung selama `tanggal` dan `pic` sama.

Data contoh sengaja memuat 3 baris "Persiapan" berturut-turut dan 2 baris "Pemberian materi" berturut-turut agar penggabungan langsung terlihat saat aplikasi pertama kali dibuka.

### Ringkasan acara

Kartu ringkasan menampilkan **Total Hari**, **Jumlah Sesi**, **Total Durasi** (format `X jam Y menit`), dan **Rentang Waktu** (jam paling awal sampai jam paling akhir).

### CRUD kegiatan & informasi acara

- Form informasi acara: nama acara, lokasi, jam mulai default.
- Form tambah/edit kegiatan: tanggal, keterangan hari, jam mulai khusus, kegiatan, deskripsi, durasi (1–1440 menit), dan PIC.
- Tombol per baris: **Edit**, **Geser Naik (▲)**, **Geser Turun (▼)**, **Hapus**. Pergeseran dibatasi dalam hari yang sama; jam seluruh baris berikutnya ikut dihitung ulang.
- Seluruh aksi bekerja pada **rundown yang sedang dibuka**, bukan selalu rundown pertama.

### Riwayat rundown & multi-acara (tanpa login)

Rundown disimpan di tabel `events`, sehingga satu pengguna dapat mengelola banyak acara sekaligus:

- Topbar menampilkan tombol **Riwayat Rundown (n)** dengan jumlah rundown tersimpan dan tombol **+ Rundown Baru**.
- Modal riwayat mengurutkan rundown dari yang **terbaru diubah** (`updated_at desc`) dan menampilkan nama acara, lokasi, jumlah sesi, tanggal terakhir diubah, serta badge **Sedang Dibuka** pada rundown aktif.
- Setiap item riwayat punya aksi **Buka** (`GET /?event_id={id}`) dan **Hapus** (dengan konfirmasi; seluruh `rundown_items` ikut terhapus lewat cascade).
- **+ Rundown Baru** membuka modal berisi nama acara, lokasi, dan jam mulai default; rundown baru langsung dibuka dan siap diisi kegiatan.
- Rundown aktif disimpan di session. Jika rundown yang sedang dibuka dihapus, aplikasi otomatis membuka rundown lain yang masih ada. Jika semua rundown dihapus, tampil *empty state* dengan tombol **+ Buat Rundown Baru**.
- `RundownSeeder` tetap menyediakan 1 contoh rundown 2 hari berisi 8 kegiatan. Data contoh tersebut muncul di riwayat dan otomatis terbuka pada kunjungan pertama.

### Cetak dokumen resmi & ekspor Word

- **Cetak / Simpan PDF** memakai `window.print()` dan CSS `@media print`:
  - Semua UI non-cetak disembunyikan (topbar, ringkasan, form, tombol, kolom Aksi, tombol Riwayat Rundown, tombol + Rundown Baru, serta modal/panel riwayat yang memakai class `no-print`).
  - Muncul `.print-header` berisi **RUNDOWN KEGIATAN [NAMA ACARA]**, lokasi, dan rentang tanggal dengan garis pembatas.
  - Hanya tabel 5 kolom resmi yang dicetak.
  - `@page { size: A4 portrait; margin: 15mm; }`, `thead` berulang di setiap halaman, baris tidak terpotong (`break-inside: avoid`), dan warna header tabel ikut tercetak (`print-color-adjust: exact`).
  - Info durasi kecil di kolom Waktu hanya tampil di layar, disembunyikan saat cetak.
- **Simpan Word** mengekspor rundown aktif menjadi berkas `.docx` (ZIP/OOXML, tabel 5 kolom dengan penggabungan sel dan ringkasan) yang dapat dibuka di Microsoft Word.

### Keamanan & pola request

- Validasi server melalui `$request->validate()` untuk setiap aksi.
- Proteksi **CSRF** pada semua form (`@csrf`), termasuk method spoofing `@method('PUT'/'DELETE')`.
- Escaping otomatis Blade `{{ }}` (anti-XSS).
- Pola **Post-Redirect-Get**: setiap aksi POST diakhiri redirect ke `/` dengan pesan status.

---

## 3. Struktur Database

### Tabel `events`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `nama_acara` | string | Nama acara |
| `lokasi` | string, nullable | Lokasi acara |
| `waktu_mulai_default` | string(5) | Format `HH:MM`, default `08:00` |
| `timestamps` | timestamp | created_at / updated_at |

### Tabel `rundown_items`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `event_id` | foreignId | `constrained('events')->cascadeOnDelete()` |
| `tanggal` | date | Hari kegiatan |
| `keterangan_hari` | string, nullable | Contoh: *Hari 1 - Persiapan & Materi* |
| `waktu_mulai_khusus` | string(5), nullable | Override jam mulai (`HH:MM`) |
| `kegiatan` | string | Kategori/sesi, mis. *Persiapan* |
| `deskripsi_kegiatan` | text | Rincian aktivitas |
| `durasi` | integer | Menit, minimal 1 |
| `pic` | string | Penanggung jawab |
| `urutan` | integer | Posisi baris dalam hari |
| `timestamps` | timestamp | created_at / updated_at |

Migration dibuat dengan skema standar Laravel sehingga kompatibel dengan MySQL; default proyek memakai SQLite.

---

## 4. Instalasi & Menjalankan

### Kebutuhan

- PHP **8.2+** (ekstensi `pdo_sqlite`, `mbstring`)
- Composer 2

### Langkah

```bash
cd Tugas-RundownMaker-UAS

# 1. Pasang dependensi
composer install

# 2. Siapkan file environment
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate

# 3. Buat file database SQLite
touch database/database.sqlite # Windows CMD: type nul > database\database.sqlite

# 4. Migrasi + data contoh
php artisan migrate --seed

# Catatan: pastikan ekstensi PHP `zip` aktif (diperlukan phpoffice/phpword)

# 5. Jalankan
php artisan serve
```

Buka **http://127.0.0.1:8000**.

> Pastikan `.env` berisi `DB_CONNECTION=sqlite` (sudah default).

### Perintah berguna

```bash
php artisan migrate:fresh --seed   # bangun ulang database + data contoh
php artisan route:list             # daftar route
php artisan test                   # jalankan feature test
```

### Laragon / XAMPP

Letakkan folder di `www`/`htdocs`, jalankan `composer install`, lalu akses melalui virtual host/`php artisan serve`. Tidak perlu konfigurasi MySQL.

---

## 5. Struktur Proyek Penting

```
rundownmaker-laravel/
├── app/
│   ├── Http/Controllers/RundownController.php   # CRUD + validasi + PRG
│   ├── Models/Event.php                          # Acara
│   ├── Models/RundownItem.php                    # Baris kegiatan
│   └── Services/RundownCalculatorService.php     # Jadwal, rowspan, ringkasan, teks
├── database/
│   ├── migrations/2026_12_11_000001_create_events_table.php
│   ├── migrations/2026_12_11_000002_create_rundown_items_table.php
│   ├── seeders/RundownSeeder.php                 # 1 acara, 8 kegiatan, 2 hari
│   └── seeders/DatabaseSeeder.php
├── resources/views/
│   ├── layouts/app.blade.php
│   └── rundown/
│       ├── index.blade.php                       # Halaman utama + tabel + header cetak
│       └── _item-form.blade.php                  # Form tambah/edit
├── public/css/app.css                            # Styling + @media print
├── routes/web.php
├── tests/Feature/
        ├──RundownTest.php
        └──BasisPathTest.php
└── README.md
```

### Route

| Method | URI | Aksi |
| --- | --- | --- |
| GET | `/` | Halaman utama (`?event_id={id}` membuka rundown tertentu) |
| POST | `/events` | Buat rundown baru |
| PUT | `/event` | Simpan informasi rundown aktif |
| DELETE | `/events/{event}` | Hapus rundown + seluruh kegiatannya |
| POST | `/items` | Tambah kegiatan |
| PUT | `/items/{item}` | Edit kegiatan |
| DELETE | `/items/{item}` | Hapus kegiatan |
| POST | `/items/{item}/move` | Geser naik/turun |
| GET | `/export/word` | Ekspor rundown aktif ke `.docx` |

---

## 6. Bukti Fitur Berjalan (Screenshot)

> **PLACEHOLDER — isi sebelum dikumpulkan.** Simpan screenshot ke folder `docs/` di dalam proyek ini, lalu ganti setiap baris placeholder dengan gambar, contoh format:
> `![Tabel rundown](docs/01-halaman-utama.png)`

| No | Skenario | Status | Bukti |
| --- | --- | --- | --- |
| 1 | Halaman utama: ringkasan, form, tabel dengan rowspan | ⬜ Belum diisi | `docs/01-halaman-utama.png` |
| 2 | Ubah jam mulai default → seluruh jadwal berubah | ⬜ Belum diisi | `docs/02-ubah-jam-mulai.png` |
| 3 | Tambah kegiatan baru | ⬜ Belum diisi | `docs/03-tambah-kegiatan.png` |
| 4 | Edit kegiatan/durasi | ⬜ Belum diisi | `docs/04-edit-kegiatan.png` |
| 5 | Geser urutan naik/turun | ⬜ Belum diisi | `docs/05-geser-urutan.png` |
| 6 | Hapus kegiatan | ⬜ Belum diisi | `docs/06-hapus-kegiatan.png` |
| 7 | Riwayat Rundown: daftar rundown, badge aktif, buka/hapus | ⬜ Belum diisi | `docs/07-riwayat-rundown.png` |
| 8 | **Ekspor Simpan Word** (berkas `.docx`) | ⬜ Belum diisi | `docs/08-hasil-word.docx` |
| 9 | **Hasil cetak / Simpan PDF** (header resmi + tabel 5 kolom) | ⬜ Belum diisi | `docs/09-hasil-cetak.pdf` |
| 10 | Tampilan responsif di ponsel | ⬜ Belum diisi | `docs/10-mobile.png` |

### Skenario pengujian manual

1. Buka `/` → ringkasan menunjukkan **2 hari**, **8 sesi**, **6 jam**, rentang **07.00 – 10.30**.
2. Hari 1 tampil 5 baris dengan sel Hari/Tanggal digabung; "Persiapan" dan PIC "Korlap" masing-masing digabung 3 baris.
3. Ubah **Jam Mulai Default** menjadi `09:00` → Hari 1 bergeser mulai 09.00; Hari 2 tetap 08.00 karena punya jam mulai khusus.
4. Tambah kegiatan 45 menit di Hari 1 → otomatis masuk di akhir hari dan jam selesai bertambah.
5. Edit durasi kegiatan → seluruh jam setelahnya ikut bergeser.
6. Geser kegiatan naik/turun → urutan dan jam berubah; tombol nonaktif di batas hari.
7. Hapus kegiatan → total sesi dan durasi berkurang.
8. Klik **Cetak / Simpan PDF** → hanya header resmi + tabel 5 kolom yang tercetak, kolom Aksi hilang, header tabel berwarna marun.
9. Klik **Simpan Word** → berkas `.docx` terunduh dan dapat dibuka di Microsoft Word dengan tabel 5 kolom dan penggabungan sel.
10. Buka **Riwayat Rundown** → daftar rundown tampil dari yang terbaru; badge **Sedang Dibuka** ada pada rundown aktif.
11. Klik **+ Rundown Baru**, isi nama/lokasi/jam mulai → rundown baru langsung terbuka, lalu tambahkan kegiatan dan pastikan kegiatan tersebut tidak masuk ke rundown contoh.
12. Buka rundown lain lewat **Buka** pada riwayat → tabel, ringkasan, dan form mengikuti rundown tersebut.
13. Hapus rundown yang sedang dibuka → aplikasi berpindah ke rundown lain; hapus semua rundown → tampil *empty state* dengan tombol buat rundown baru.
14. Refresh setelah submit → tidak ada dialog kirim ulang (PRG).

---

## 7. Lampiran Salinan Chat LLM

Selama proses pengembangan dan pengujian aplikasi RundownMaker, LLM digunakan sebagai alat bantu untuk berdiskusi, memahami konsep pengujian White Box, menganalisis alur program, serta membantu proses perbaikan dan penyusunan dokumentasi.

Salinan riwayat percakapan dengan LLM dapat diakses melalui lampiran berikut:

- **Salinan percakapan Gemini (PDF):** [Lampiran Chat LLM UAS – RundownMaker](Lampiran_Chat_LLM_UAS_RundownMaker.pdf)
- **Tautan percakapan Claude:** [Lihat Riwayat Chat Claude](https://claude.ai/share/a9d8f42e-c8e5-4b6a-a711-04975c6a5773)

PDF tersebut memuat riwayat diskusi selama pengerjaan UAS, termasuk pembahasan implementasi pengujian White Box, analisis basis path, Control Flow Graph (CFG), serta penyusunan pengujian dan dokumentasi.

## Catatan Teknis

- Waktu dihitung sebagai menit sejak `00:00`; format tampilan `HH.MM` dengan pemisah titik.
- `waktu_mulai_khusus` berguna untuk memulai hari baru pada jam berbeda atau memberi jeda eksplisit.
- Perhitungan dilakukan saat halaman dirender (tanpa menyimpan jam hasil hitung), sehingga selalu konsisten dengan data terbaru.
- Data contoh menggunakan tanggal 31 Oktober – 1 November 2025 agar format hari berbahasa Indonesia langsung terlihat.
"# UAS_White_Box_Testing_Rahmad_Adam" 
