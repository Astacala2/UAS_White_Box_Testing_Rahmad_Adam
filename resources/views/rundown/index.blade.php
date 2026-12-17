@extends('layouts.app')

@section('title', ($event?->nama_acara ?? 'RundownMaker').' — RundownMaker')

@section('content')
@php($summary = $event ? $schedule['summary'] : null)

<div class="container">

    <header class="topbar no-print">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">R</span>
            <div class="brand-text">
                <span class="brand-title">RundownMaker</span>
                <span class="brand-sub">Penyusun rundown acara otomatis &amp; siap cetak</span>
            </div>
        </div>

        <div class="topbar-actions">
            @if ($event)
                <button type="button" class="btn btn-light" onclick="window.print()">Cetak / Simpan PDF</button>
                <a class="btn btn-light" href="{{ route('rundown.export.word') }}">Simpan Word</a>
            @endif

            <button type="button" class="btn btn-light" data-modal-open="historyModal">
                Riwayat Rundown ({{ $eventCount }})
            </button>

            <button type="button" class="btn btn-primary" data-modal-open="newRundownModal">
                + Rundown Baru
            </button>
        </div>
    </header>

    @if (session('status'))
        <div class="alert alert-success no-print" role="status">
            <span class="alert-dot" aria-hidden="true"></span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error no-print" role="alert">
            <div>
                <strong>Periksa kembali isian Anda.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if ($event === null)

        <section class="empty-state no-print">
            <span class="empty-state-mark" aria-hidden="true">R</span>
            <h1>Belum ada rundown tersimpan</h1>
            <p>
                Semua rundown sudah dihapus. Buat rundown baru untuk mulai menyusun
                jadwal kegiatan, atau muat ulang data contoh dengan
                <code>php artisan migrate:fresh --seed</code>.
            </p>
            <button type="button" class="btn btn-primary" data-modal-open="newRundownModal">
                + Buat Rundown Baru
            </button>
        </section>

    @else

        {{-- Header khusus cetak: tersembunyi di layar, muncul di hasil cetak/PDF. --}}
        <div class="print-header">
            <h1>
                RUNDOWN KEGIATAN
                <span>{{ mb_strtoupper($event->nama_acara) }}</span>
            </h1>
            <div class="print-meta">
                @if ($event->lokasi)
                    <span>{{ $event->lokasi }}</span>
                @endif
                <span>{{ $summary['date_range_label'] }}</span>
            </div>
        </div>

        <section class="event-hero no-print">
            <p class="eyebrow">Rundown Acara</p>
            <h1>{{ $event->nama_acara }}</h1>
            <p class="event-meta">
                <span>{{ $event->lokasi ?: 'Lokasi belum diisi' }}</span>
                <span class="sep" aria-hidden="true">•</span>
                <span>{{ $summary['date_range_label'] }}</span>
            </p>
        </section>

        <section class="summary no-print" aria-label="Ringkasan acara">
            <article class="summary-card">
                <p class="summary-label">Total Hari</p>
                <p class="summary-value">{{ $summary['total_days'] }} <span>hari</span></p>
            </article>
            <article class="summary-card">
                <p class="summary-label">Jumlah Sesi</p>
                <p class="summary-value">{{ $summary['total_sessions'] }} <span>sesi</span></p>
            </article>
            <article class="summary-card">
                <p class="summary-label">Total Durasi</p>
                <p class="summary-value summary-value-text">{{ $summary['duration_text'] }}</p>
            </article>
            <article class="summary-card">
                <p class="summary-label">Rentang Waktu</p>
                <p class="summary-value summary-value-text">{{ $summary['range_text'] }}</p>
            </article>
        </section>

        <div class="layout">

            <main class="main-col">
                <section class="card rundown-card" id="rundown">
                    <div class="card-head no-print">
                        <div>
                            <h2>Tabel Rundown</h2>
                            <p class="card-sub">Jam mulai dan selesai dihitung berantai per hari. Sel yang sama otomatis digabung.</p>
                        </div>
                        <span class="badge">{{ $summary['total_sessions'] }} kegiatan</span>
                    </div>

                    <div class="table-wrap">
                        <table class="rundown-table">
                            <thead>
                                <tr>
                                    <th class="col-date">Hari/Tanggal</th>
                                    <th class="col-time">Waktu</th>
                                    <th class="col-activity">Kegiatan</th>
                                    <th class="col-desc">Deskripsi Kegiatan</th>
                                    <th class="col-pic">Penanggung Jawab</th>
                                    <th class="col-actions no-print">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($schedule['rows'] as $row)
                                    <tr>
                                        @if ($row['show_tanggal'])
                                            <td rowspan="{{ $row['rowspan_tanggal'] }}" class="cell-center date-cell">
                                                <span class="date-main">{{ $row['tanggal_label'] }}</span>
                                                @if ($row['keterangan_hari'])
                                                    <span class="date-note">({{ $row['keterangan_hari'] }})</span>
                                                @endif
                                            </td>
                                        @endif

                                        <td class="cell-center time-cell">
                                            <span class="time-value">{{ $row['waktu'] }}</span>
                                            <span class="duration-info">{{ $row['durasi_teks'] }}</span>
                                        </td>

                                        @if ($row['show_kegiatan'])
                                            <td rowspan="{{ $row['rowspan_kegiatan'] }}" class="cell-center activity-cell">
                                                {{ $row['kegiatan'] }}
                                            </td>
                                        @endif

                                        <td class="desc-cell">{{ $row['deskripsi_kegiatan'] }}</td>

                                        @if ($row['show_pic'])
                                            <td rowspan="{{ $row['rowspan_pic'] }}" class="cell-center pic-cell">
                                                {{ $row['pic'] }}
                                            </td>
                                        @endif

                                        <td class="cell-center actions-cell no-print">
                                            <div class="row-actions">
                                                <a class="btn btn-xs"
                                                   href="{{ route('rundown.index', ['event_id' => $event->id, 'edit' => $row['id']]) }}#form-kegiatan"
                                                   title="Edit kegiatan">Edit</a>

                                                <form method="POST" action="{{ route('items.move', $row['id']) }}">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" class="btn btn-xs btn-square"
                                                            title="Geser naik" aria-label="Geser naik"
                                                            @disabled(!$row['can_move_up'])>▲</button>
                                                </form>

                                                <form method="POST" action="{{ route('items.move', $row['id']) }}">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" class="btn btn-xs btn-square"
                                                            title="Geser turun" aria-label="Geser turun"
                                                            @disabled(!$row['can_move_down'])>▼</button>
                                                </form>

                                                <form method="POST" action="{{ route('items.destroy', $row['id']) }}"
                                                      onsubmit="return confirm('Hapus kegiatan ini dari rundown?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-danger">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="empty">
                                            Belum ada kegiatan. Tambahkan kegiatan pertama melalui formulir di samping.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <p class="table-note no-print">
                        Sel Hari/Tanggal, Kegiatan, dan PIC digabung otomatis untuk baris berurutan yang sama.
                        Jam seluruh baris berikutnya ikut menyesuaikan setiap kali durasi atau urutan diubah.
                    </p>
                </section>
            </main>

            <aside class="side-col no-print">

                <section class="card" id="form-acara">
                    <div class="card-head">
                        <div>
                            <h2>Informasi Acara</h2>
                            <p class="card-sub">Simpan untuk menghitung ulang seluruh jadwal.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('event.update') }}" class="form">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_context" value="event">

                        <div class="field">
                            <label for="nama_acara">Nama Acara</label>
                            <input type="text" id="nama_acara" name="nama_acara" maxlength="150" required
                                   value="{{ old('form_context') === 'event' ? old('nama_acara', $event->nama_acara) : $event->nama_acara }}">
                            @error('nama_acara')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="lokasi">Lokasi</label>
                            <input type="text" id="lokasi" name="lokasi" maxlength="150"
                                   placeholder="Contoh: Aula Kampus"
                                   value="{{ old('form_context') === 'event' ? old('lokasi', $event->lokasi) : $event->lokasi }}">
                            @error('lokasi')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="waktu_mulai_default">Jam Mulai Default</label>
                            <input type="time" id="waktu_mulai_default" name="waktu_mulai_default" required
                                   value="{{ old('form_context') === 'event' ? old('waktu_mulai_default', $event->waktu_mulai_default) : $event->waktu_mulai_default }}">
                            @error('waktu_mulai_default')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Simpan &amp; Hitung Ulang</button>
                    </form>
                </section>

                @include('rundown._item-form', ['editItem' => $editItem])

            </aside>

        </div>

        <footer class="footer no-print">
            <p>RundownMaker — proyek mata kuliah Implementasi &amp; Pengujian Perangkat Lunak.</p>
            <p>Laravel {{ app()->version() }} · SQLite · <code>database/database.sqlite</code></p>
        </footer>

    @endif

    {{-- ============ Modal: Riwayat Rundown ============ --}}
    <div class="modal no-print" id="historyModal" data-auto-open="false" hidden>
        <div class="modal-backdrop" data-modal-close></div>

        <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="historyTitle">
            <div class="modal-head">
                <div>
                    <p class="eyebrow">Arsip</p>
                    <h2 id="historyTitle">Riwayat Rundown</h2>
                    <p class="card-sub">{{ $eventCount }} rundown tersimpan, terbaru di atas.</p>
                </div>
                <button type="button" class="modal-x" data-modal-close aria-label="Tutup">&times;</button>
            </div>

            <div class="history-list">
                @forelse ($events as $saved)
                    <article class="history-item {{ $event && $event->id === $saved->id ? 'is-active' : '' }}">
                        <div class="history-main">
                            <h3>{{ $saved->nama_acara }}</h3>
                            <p class="history-meta">
                                <span>{{ $saved->lokasi ?: 'Lokasi belum diisi' }}</span>
                                <span class="sep" aria-hidden="true">•</span>
                                <span>{{ $saved->items_count }} sesi</span>
                                <span class="sep" aria-hidden="true">•</span>
                                <span>Diubah {{ $saved->updated_at->copy()->locale('id')->translatedFormat('j F Y, H.i') }}</span>
                            </p>
                        </div>

                        <div class="history-actions">
                            @if ($event && $event->id === $saved->id)
                                <span class="badge badge-active">Sedang Dibuka</span>
                            @else
                                <a class="btn btn-xs"
                                   href="{{ route('rundown.index', ['event_id' => $saved->id]) }}">Buka</a>
                            @endif

                            <form method="POST" action="{{ route('events.destroy', $saved) }}"
                                  onsubmit="return confirm('Hapus rundown ini beserta seluruh kegiatannya? Tindakan ini tidak dapat dibatalkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger">Hapus</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="history-empty">
                        Belum ada rundown tersimpan. Buat rundown baru untuk mulai menyusun jadwal.
                    </p>
                @endforelse
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-light" data-modal-close>Tutup</button>
                <button type="button" class="btn btn-primary" data-modal-open="newRundownModal">+ Rundown Baru</button>
            </div>
        </div>
    </div>

    {{-- ============ Modal: Rundown Baru ============ --}}
    <div class="modal no-print" id="newRundownModal" data-auto-open="{{ old('form_context') === 'new-rundown' && $errors->any() ? 'true' : 'false' }}" hidden>
        <div class="modal-backdrop" data-modal-close></div>

        <div class="modal-panel modal-panel-sm" role="dialog" aria-modal="true" aria-labelledby="newRundownTitle">
            <div class="modal-head">
                <div>
                    <p class="eyebrow">Baru</p>
                    <h2 id="newRundownTitle">Buat Rundown Baru</h2>
                    <p class="card-sub">Rundown langsung dibuka dan siap diisi kegiatannya.</p>
                </div>
                <button type="button" class="modal-x" data-modal-close aria-label="Tutup">&times;</button>
            </div>

            <form method="POST" action="{{ route('events.store') }}" class="form">
                @csrf
                <input type="hidden" name="form_context" value="new-rundown">

                <div class="field">
                    <label for="new_nama_acara">Nama Acara</label>
                    <input type="text" id="new_nama_acara" name="nama_acara" maxlength="150" required
                           placeholder="Contoh: Seminar Nasional Teknologi"
                           value="{{ old('form_context') === 'new-rundown' ? old('nama_acara') : '' }}">
                </div>

                <div class="field">
                    <label for="new_lokasi">Lokasi</label>
                    <input type="text" id="new_lokasi" name="lokasi" maxlength="150"
                           placeholder="Contoh: Aula Kampus"
                           value="{{ old('form_context') === 'new-rundown' ? old('lokasi') : '' }}">
                </div>

                <div class="field">
                    <label for="new_waktu_mulai_default">Jam Mulai Default</label>
                    <input type="time" id="new_waktu_mulai_default" name="waktu_mulai_default" required
                           value="{{ old('form_context') === 'new-rundown' ? old('waktu_mulai_default', '08:00') : '08:00' }}">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Buat &amp; Buka Rundown</button>
            </form>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
(function () {
    var modals = Array.prototype.slice.call(document.querySelectorAll('.modal'));

    function closeAll() {
        modals.forEach(function (modal) { modal.hidden = true; });
        document.body.classList.remove('modal-open');
    }

    function openModal(id) {
        var target = document.getElementById(id);
        if (!target) { return; }

        closeAll();
        target.hidden = false;
        document.body.classList.add('modal-open');

        var focusTarget = target.querySelector('input:not([type="hidden"])') || target.querySelector('button');
        if (focusTarget) { focusTarget.focus(); }
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-modal-open]');
        if (opener) {
            event.preventDefault();
            openModal(opener.getAttribute('data-modal-open'));
            return;
        }

        var closer = event.target.closest('[data-modal-close]');
        if (closer) {
            event.preventDefault();
            var modal = closer.closest('.modal');
            if (modal) { modal.hidden = true; }
            if (!document.querySelector('.modal:not([hidden])')) {
                document.body.classList.remove('modal-open');
            }
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.querySelector('.modal:not([hidden])')) {
            closeAll();
        }
    });

    var autoOpen = modals.filter(function (modal) {
        return modal.getAttribute('data-auto-open') === 'true';
    })[0];

    if (autoOpen) {
        openModal(autoOpen.id);
    }
})();
</script>
@endpush
