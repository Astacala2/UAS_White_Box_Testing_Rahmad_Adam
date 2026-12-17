<section class="card no-print" id="form-kegiatan">
    <div class="card-head">
        <div>
            <h2>{{ $editItem ? 'Edit Kegiatan' : 'Tambah Kegiatan' }}</h2>
            <p class="card-sub">
                {{ $editItem
                    ? 'Perbarui baris rundown yang dipilih, lalu simpan.'
                    : 'Jam mulai terisi otomatis, kecuali Anda mengisi jam mulai khusus.' }}
            </p>
        </div>
        @if ($editItem)
            <span class="badge">Mode Edit</span>
        @endif
    </div>

    <form method="POST"
          action="{{ $editItem ? route('items.update', $editItem) : route('items.store') }}"
          class="form" novalidate>
        @csrf
        @if ($editItem)
            @method('PUT')
        @endif

        <div class="field-row">
            <div class="field">
                <label for="tanggal">Hari/Tanggal</label>
                <input type="date" id="tanggal" name="tanggal" required
                       value="{{ old('tanggal', $editItem?->tanggal?->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
                @error('tanggal')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="waktu_mulai_khusus">Jam Mulai Khusus <span>opsional</span></label>
                <input type="time" id="waktu_mulai_khusus" name="waktu_mulai_khusus"
                       value="{{ old('waktu_mulai_khusus', $editItem?->waktu_mulai_khusus) }}">
                @error('waktu_mulai_khusus')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="field">
            <label for="keterangan_hari">Keterangan Hari <span>opsional</span></label>
            <input type="text" id="keterangan_hari" name="keterangan_hari" maxlength="100"
                   placeholder="Contoh: Hari 1 - Persiapan & Materi"
                   value="{{ old('keterangan_hari', $editItem?->keterangan_hari) }}">
            @error('keterangan_hari')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="kegiatan">Kegiatan</label>
            <input type="text" id="kegiatan" name="kegiatan" maxlength="100" required
                   placeholder="Contoh: Persiapan, Pemberian materi"
                   value="{{ old('kegiatan', $editItem?->kegiatan) }}">
            @error('kegiatan')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="deskripsi_kegiatan">Deskripsi Kegiatan</label>
            <textarea id="deskripsi_kegiatan" name="deskripsi_kegiatan" rows="2" maxlength="500"
                      required placeholder="Contoh: Pengumpulan peserta dan pembagian kelompok">{{ old('deskripsi_kegiatan', $editItem?->deskripsi_kegiatan) }}</textarea>
            @error('deskripsi_kegiatan')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field-row">
            <div class="field">
                <label for="durasi">Durasi (menit)</label>
                <input type="number" id="durasi" name="durasi" min="1" max="1440" step="1" required
                       value="{{ old('durasi', $editItem?->durasi ?? 30) }}">
                @error('durasi')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="pic">Penanggung Jawab (PIC)</label>
                <input type="text" id="pic" name="pic" maxlength="100" required
                       placeholder="Contoh: Korlap, MC, Divisi Acara"
                       value="{{ old('pic', $editItem?->pic) }}">
                @error('pic')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            {{ $editItem ? 'Simpan Perubahan' : 'Tambah ke Rundown' }}
        </button>

        @if ($editItem)
            <a class="btn btn-light btn-block" href="{{ route('rundown.index') }}#rundown">Batal Edit</a>
        @endif
    </form>
</section>
