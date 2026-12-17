<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\RundownItem;
use App\Services\RundownCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RundownController extends Controller
{
    private const SESSION_KEY = 'active_event_id';

    /**
     * Halaman utama: rundown aktif, ringkasan, form, tabel, dan riwayat.
     */
    public function index(Request $request, RundownCalculatorService $calculator): View
    {
        $event = $this->resolveActiveEvent($request);

        $events = Event::query()
            ->withCount('items')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $schedule = null;
        $editItem = null;

        if ($event !== null) {
            $schedule = $calculator->build($event);

            if ($request->filled('edit')) {
                $editItem = $event->items()->find($request->integer('edit'));
            }
        }

        return view('rundown.index', [
            'event' => $event,
            'events' => $events,
            'eventCount' => $events->count(),
            'schedule' => $schedule,
            'editItem' => $editItem,
        ]);
    }

    /**
     * Unduh rundown aktif sebagai dokumen Word (.docx) via phpoffice/phpword.
     */
    public function exportWord(Request $request, RundownCalculatorService $calculator): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $event = $this->resolveActiveEvent($request);

        abort_if($event === null, 404, 'Belum ada rundown yang tersimpan.');

        $schedule = $calculator->build($event);

        \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);

        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => 11906,
            'pageSizeH' => 16838,
            'marginLeft' => 850,
            'marginRight' => 850,
            'marginTop' => 850,
            'marginBottom' => 850,
        ]);

        // Judul & sub-informasi.
        $section->addText('RUNDOWN KEGIATAN', ['bold' => true, 'size' => 14], ['alignment' => 'center', 'spaceAfter' => 40]);
        $section->addText((string) $event->nama_acara, ['bold' => true, 'size' => 12], ['alignment' => 'center', 'spaceAfter' => 40]);
        if (! empty($event->lokasi)) {
            $section->addText('Lokasi: '.$event->lokasi, ['size' => 10, 'italic' => false], ['alignment' => 'center', 'spaceAfter' => 120]);
        }

        // Style tabel.
        $tableStyle = [
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 40,
        ];
        $headerStyle = [
            'bgColor' => 'B91C1C',
            'bold' => true,
            'color' => 'FFFFFF',
            'alignment' => 'center',
        ];
        $phpWord->addTableStyle('RundownTable', $tableStyle);

        $table = $section->addTable('RundownTable');

        // Header row (berulang).
        $headerRow = $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $headers = ['Hari/Tanggal', 'Waktu', 'Kegiatan', 'Deskripsi Kegiatan', 'Penanggung Jawab'];
        $widths = [1800, 1300, 1500, 4106, 1500];
        foreach ($headers as $i => $header) {
            $cell = $headerRow->addCell($widths[$i], ['bgColor' => 'B91C1C', 'valign' => 'center']);
            $cell->addText($header, ['bold' => true, 'color' => 'FFFFFF'], ['alignment' => 'center']);
        }

        // Baris data.
        foreach ($schedule['rows'] as $row) {
            $tableRow = $table->addRow(null, ['cantSplit' => true]);

            // Kolom 0: Hari/Tanggal (vMerge).
            $rs = (int) $row['rowspan_tanggal'];
            if ($rs > 1) {
                $cell = $tableRow->addCell($widths[0], ['vMerge' => 'restart', 'valign' => 'center']);
                $textRun = $cell->addTextRun(['alignment' => 'center']);
                $textRun->addText($row['tanggal_label'], ['bold' => true]);
                if (! empty($row['keterangan_hari'])) {
                    $textRun->addTextBreak();
                    $textRun->addText(' ('.$row['keterangan_hari'].')', ['italic' => true, 'size' => 9]);
                }
            } elseif ($rs === 0) {
                $tableRow->addCell($widths[0], ['vMerge' => 'continue', 'valign' => 'center']);
            } else {
                $cell = $tableRow->addCell($widths[0], ['valign' => 'center']);
                $textRun = $cell->addTextRun(['alignment' => 'center']);
                $textRun->addText($row['tanggal_label'], ['bold' => true]);
                if (! empty($row['keterangan_hari'])) {
                    $textRun->addTextBreak();
                    $textRun->addText(' ('.$row['keterangan_hari'].')', ['italic' => true, 'size' => 9]);
                }
            }

            // Kolom 1: Waktu (selalu tampil).
            $cell = $tableRow->addCell($widths[1], ['valign' => 'center']);
            $cell->addText($row['waktu'], ['bold' => true], ['alignment' => 'center']);

            // Kolom 2: Kegiatan (vMerge).
            $rs = (int) $row['rowspan_kegiatan'];
            if ($rs > 1) {
                $cell = $tableRow->addCell($widths[2], ['vMerge' => 'restart', 'valign' => 'center']);
                $cell->addText($row['kegiatan'], ['bold' => true], ['alignment' => 'center']);
            } elseif ($rs === 0) {
                $tableRow->addCell($widths[2], ['vMerge' => 'continue', 'valign' => 'center']);
            } else {
                $cell = $tableRow->addCell($widths[2], ['valign' => 'center']);
                $cell->addText($row['kegiatan'], ['bold' => true], ['alignment' => 'center']);
            }

            // Kolom 3: Deskripsi (selalu tampil).
            $cell = $tableRow->addCell($widths[3], ['valign' => 'center']);
            $cell->addText($row['deskripsi_kegiatan'], [], ['alignment' => 'left']);

            // Kolom 4: PIC (vMerge).
            $rs = (int) $row['rowspan_pic'];
            if ($rs > 1) {
                $cell = $tableRow->addCell($widths[4], ['vMerge' => 'restart', 'valign' => 'center']);
                $cell->addText($row['pic'], ['bold' => true], ['alignment' => 'center']);
            } elseif ($rs === 0) {
                $tableRow->addCell($widths[4], ['vMerge' => 'continue', 'valign' => 'center']);
            } else {
                $cell = $tableRow->addCell($widths[4], ['valign' => 'center']);
                $cell->addText($row['pic'], ['bold' => true], ['alignment' => 'center']);
            }
        }

        // Ringkasan singkat.
        $section->addTextBreak(1);
        $section->addText(
            'Ringkasan: '.$schedule['summary']['total_days'].' hari, '
            .$schedule['summary']['total_sessions'].' sesi, '
            .$schedule['summary']['duration_text'].', rentang '
            .$schedule['summary']['range_text'],
            ['size' => 10],
            ['alignment' => 'left']
        );

        $tempFile = tempnam(sys_get_temp_dir(), 'rundown_');
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempFile);

        $filename = 'Rundown_'.Str::slug($event->nama_acara, '_').'.docx';

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Buat rundown baru lalu langsung membukanya.
     */
    public function storeEvent(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->eventRules());

        $event = Event::query()->create($validated);
        $request->session()->put(self::SESSION_KEY, $event->id);

        return redirect()
            ->route('rundown.index')
            ->with('status', 'Rundown "'.$event->nama_acara.'" berhasil dibuat. Silakan tambahkan kegiatannya.');
    }

    /**
     * Simpan informasi rundown yang sedang dibuka.
     */
    public function updateEvent(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->eventRules());

        $this->activeEvent($request)->update($validated);

        return redirect()
            ->route('rundown.index')
            ->with('status', 'Informasi acara berhasil disimpan. Seluruh jadwal dihitung ulang.');
    }

    /**
     * Hapus rundown beserta seluruh kegiatannya.
     */
    public function destroyEvent(Request $request, Event $event): RedirectResponse
    {
        $name = $event->nama_acara;

        DB::transaction(function () use ($event) {
            $event->items()->delete();
            $event->delete();
        });

        $activeId = $request->session()->get(self::SESSION_KEY);
        $activeStillExists = $activeId !== null
            && Event::query()->whereKey($activeId)->exists();

        if ((int) $activeId === (int) $event->id || ! $activeStillExists) {
            $request->session()->forget(self::SESSION_KEY);

            $next = Event::query()
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();

            if ($next !== null) {
                $request->session()->put(self::SESSION_KEY, $next->id);
            }
        }

        $message = 'Rundown "'.$name.'" beserta seluruh kegiatannya berhasil dihapus.';

        if ((int) $activeId === (int) $event->id) {
            $message .= Event::query()->exists()
                ? ' Anda dialihkan ke rundown lain yang masih tersimpan.'
                : ' Belum ada rundown tersimpan.';
        }

        return redirect()->route('rundown.index')->with('status', $message);
    }

    /**
     * Tambah kegiatan baru ke akhir hari yang dipilih pada rundown aktif.
     */
    public function storeItem(Request $request): RedirectResponse
    {
        $validated = $this->prepareItemData($request->validate($this->itemRules()));
        $event = $this->activeEvent($request);

        $validated['urutan'] = ((int) $event->items()
            ->whereDate('tanggal', $validated['tanggal'])
            ->max('urutan')) + 1;

        $event->items()->create($validated);

        return $this->redirectToEvent(
            $request,
            $event->id,
            'Kegiatan baru berhasil ditambahkan. Jadwal berikutnya menyesuaikan otomatis.'
        );
    }

    /**
     * Perbarui kegiatan; jika tanggal diubah, baris dipindah ke akhir hari baru.
     */
    public function updateItem(Request $request, RundownItem $item): RedirectResponse
    {
        $validated = $this->prepareItemData($request->validate($this->itemRules()));

        if ($item->tanggal->toDateString() !== $validated['tanggal']) {
            $validated['urutan'] = ((int) $item->event->items()
                ->whereDate('tanggal', $validated['tanggal'])
                ->max('urutan')) + 1;
        }

        $item->update($validated);

        return $this->redirectToEvent(
            $request,
            $item->event_id,
            'Kegiatan berhasil diperbarui dan jadwal dihitung ulang.'
        );
    }

    /**
     * Hapus satu kegiatan dari rundown miliknya.
     */
    public function destroyItem(Request $request, RundownItem $item): RedirectResponse
    {
        $eventId = $item->event_id;
        $item->delete();

        return $this->redirectToEvent($request, $eventId, 'Kegiatan berhasil dihapus dari rundown.');
    }

    /**
     * Geser kegiatan naik/turun di dalam hari yang sama.
     */
    public function moveItem(Request $request, RundownItem $item): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ])['direction'];

        $item->loadMissing('event');
        $eventId = $item->event_id;

        $siblings = $item->event->items()
            ->whereDate('tanggal', $item->tanggal->toDateString())
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->values();

        $index = $siblings->search(fn (RundownItem $row) => $row->id === $item->id);
        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || $targetIndex < 0 || $targetIndex >= $siblings->count()) {
            return $this->redirectToEvent(
                $request,
                $eventId,
                'Kegiatan sudah berada di batas hari tersebut.'
            );
        }

        $ids = $siblings->pluck('id')->all();
        [$ids[$index], $ids[$targetIndex]] = [$ids[$targetIndex], $ids[$index]];

        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                RundownItem::query()
                    ->whereKey($id)
                    ->update(['urutan' => $position + 1]);
            }
        });

        return $this->redirectToEvent($request, $eventId, 'Urutan kegiatan berhasil diubah.');
    }

    /**
     * Tentukan rundown aktif: ?event_id= → sesi → rundown paling awal.
     */
    private function resolveActiveEvent(Request $request): ?Event
    {
        if ($request->filled('event_id')) {
            $event = Event::query()->find($request->integer('event_id'));

            if ($event !== null) {
                $request->session()->put(self::SESSION_KEY, $event->id);

                return $event;
            }
        }

        $activeId = $request->session()->get(self::SESSION_KEY);

        if ($activeId !== null) {
            $event = Event::query()->find($activeId);

            if ($event !== null) {
                return $event;
            }

            $request->session()->forget(self::SESSION_KEY);
        }

        $event = Event::query()->orderBy('id')->first();

        if ($event !== null) {
            $request->session()->put(self::SESSION_KEY, $event->id);
        }

        return $event;
    }

    /**
     * Rundown yang sedang dibuka (fallback ke rundown pertama).
     */
    private function activeEvent(Request $request): Event
    {
        $activeId = $request->session()->get(self::SESSION_KEY);
        $event = $activeId !== null ? Event::query()->find($activeId) : null;

        if ($event === null) {
            $event = Event::query()->orderBy('id')->first();
        }

        abort_if($event === null, 404, 'Belum ada rundown yang tersimpan.');

        $request->session()->put(self::SESSION_KEY, $event->id);

        return $event;
    }

    /**
     * Kembali ke halaman utama sambil memastikan rundown terkait tetap aktif.
     */
    private function redirectToEvent(Request $request, int $eventId, string $status): RedirectResponse
    {
        $request->session()->put(self::SESSION_KEY, $eventId);

        return redirect()->route('rundown.index')->with('status', $status);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function eventRules(): array
    {
        return [
            'nama_acara' => ['required', 'string', 'max:150'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'waktu_mulai_default' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function itemRules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'keterangan_hari' => ['nullable', 'string', 'max:100'],
            'waktu_mulai_khusus' => ['nullable', 'date_format:H:i'],
            'kegiatan' => ['required', 'string', 'max:100'],
            'deskripsi_kegiatan' => ['required', 'string', 'max:500'],
            'durasi' => ['required', 'integer', 'min:1', 'max:1440'],
            'pic' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * Ubah isian opsional kosong menjadi null agar kolom nullable bersih.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareItemData(array $data): array
    {
        foreach (['keterangan_hari', 'waktu_mulai_khusus'] as $field) {
            if (($data[$field] ?? null) === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }
}
