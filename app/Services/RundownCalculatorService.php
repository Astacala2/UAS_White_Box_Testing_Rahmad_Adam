<?php

namespace App\Services;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RundownCalculatorService
{
    /**
     * Ambil seluruh kegiatan acara lalu hitung jadwalnya.
     */
    public function build(Event $event): array
    {
        $items = $event->items()
            ->orderBy('tanggal')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return $this->calculate($event, $items);
    }

    /**
     * Hitung waktu mulai & selesai secara berantai, rowspan, dan ringkasan.
     *
     * @param  Collection<int, \App\Models\RundownItem>  $items
     */
    public function calculate(Event $event, Collection $items): array
    {
        $rows = [];
        $previousEnd = null;
        $currentDate = null;
        $totalMinutes = 0;

        foreach ($items as $index => $item) {
            $dateKey = $item->tanggal->toDateString();
            $customStart = $this->toMinutes($item->waktu_mulai_khusus);

            if ($customStart !== null) {
                $start = $customStart;
            } elseif ($index === 0 || $dateKey !== $currentDate) {
                $start = $this->toMinutes($event->waktu_mulai_default) ?? 8 * 60;
            } else {
                $start = $previousEnd;
            }

            $duration = max(1, (int) $item->durasi);
            $end = $start + $duration;
            $totalMinutes += $duration;

            $rows[] = [
                'id' => $item->id,
                'tanggal' => $dateKey,
                'tanggal_label' => $item->tanggal->copy()->locale('id')->translatedFormat('l, j F Y'),
                'tanggal_singkat' => $item->tanggal->copy()->locale('id')->translatedFormat('j F Y'),
                'keterangan_hari' => $item->keterangan_hari,
                'waktu_mulai_khusus' => $item->waktu_mulai_khusus,
                'kegiatan' => $item->kegiatan,
                'deskripsi_kegiatan' => $item->deskripsi_kegiatan,
                'pic' => $item->pic,
                'durasi' => $duration,
                'durasi_teks' => $this->formatDuration($duration),
                'start_min' => $start,
                'end_min' => $end,
                'start_time' => $this->formatTime($start),
                'end_time' => $this->formatTime($end),
                'waktu' => $this->formatTime($start).' – '.$this->formatTime($end),
            ];

            $currentDate = $dateKey;
            $previousEnd = $end;
        }

        $this->applyGrouping($rows);

        $total = count($rows);
        $dates = array_values(array_unique(array_column($rows, 'tanggal')));
        $firstStart = $total > 0 ? min(array_column($rows, 'start_min')) : null;
        $lastEnd = $total > 0 ? max(array_column($rows, 'end_min')) : null;

        return [
            'rows' => $rows,
            'summary' => [
                'total_days' => count($dates),
                'total_sessions' => $total,
                'total_minutes' => $totalMinutes,
                'duration_text' => $this->formatDuration($totalMinutes),
                'range_text' => $total > 0
                    ? $this->formatTime($firstStart).' – '.$this->formatTime($lastEnd)
                    : '—',
                'date_range_label' => $this->dateRangeLabel($dates),
            ],
        ];
    }

    /**
     * Tandai baris pertama tiap grup dan hitung rowspan untuk
     * kolom Hari/Tanggal, Kegiatan, dan Penanggung Jawab (PIC).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function applyGrouping(array &$rows): void
    {
        $count = count($rows);

        for ($i = 0; $i < $count; $i++) {
            $previous = $i > 0 ? $rows[$i - 1] : null;

            $rows[$i]['show_tanggal'] = $previous === null
                || $previous['tanggal'] !== $rows[$i]['tanggal'];
            $rows[$i]['show_kegiatan'] = $rows[$i]['show_tanggal']
                || $previous['kegiatan'] !== $rows[$i]['kegiatan'];
            $rows[$i]['show_pic'] = $rows[$i]['show_tanggal']
                || $previous['pic'] !== $rows[$i]['pic'];

            $rows[$i]['rowspan_tanggal'] = 0;
            $rows[$i]['rowspan_kegiatan'] = 0;
            $rows[$i]['rowspan_pic'] = 0;

            $rows[$i]['can_move_up'] = $previous !== null
                && $previous['tanggal'] === $rows[$i]['tanggal'];
            $rows[$i]['can_move_down'] = $i < $count - 1
                && $rows[$i + 1]['tanggal'] === $rows[$i]['tanggal'];
        }

        for ($i = 0; $i < $count; $i++) {
            if ($rows[$i]['show_tanggal']) {
                $span = 1;
                while ($i + $span < $count && $rows[$i + $span]['tanggal'] === $rows[$i]['tanggal']) {
                    $span++;
                }
                $rows[$i]['rowspan_tanggal'] = $span;
            }

            if ($rows[$i]['show_kegiatan']) {
                $span = 1;
                while (
                    $i + $span < $count
                    && $rows[$i + $span]['tanggal'] === $rows[$i]['tanggal']
                    && $rows[$i + $span]['kegiatan'] === $rows[$i]['kegiatan']
                ) {
                    $span++;
                }
                $rows[$i]['rowspan_kegiatan'] = $span;
            }

            if ($rows[$i]['show_pic']) {
                $span = 1;
                while (
                    $i + $span < $count
                    && $rows[$i + $span]['tanggal'] === $rows[$i]['tanggal']
                    && $rows[$i + $span]['pic'] === $rows[$i]['pic']
                ) {
                    $span++;
                }
                $rows[$i]['rowspan_pic'] = $span;
            }
        }
    }

    /**
     * Teks rundown siap tempel ke grup WhatsApp panitia.
     */
    public function toPlainText(Event $event, array $schedule): string
    {
        $lines = [
            'RUNDOWN KEGIATAN',
            mb_strtoupper($event->nama_acara),
        ];

        if (!empty($event->lokasi)) {
            $lines[] = 'Lokasi: '.$event->lokasi;
        }

        $lines[] = 'Tanggal: '.$schedule['summary']['date_range_label'];
        $lines[] = 'Total: '.$schedule['summary']['duration_text']
            .' ('.$schedule['summary']['total_sessions'].' sesi, '
            .$schedule['summary']['total_days'].' hari)';
        $lines[] = '';

        $currentDate = null;
        $number = 1;

        foreach ($schedule['rows'] as $row) {
            if ($row['tanggal'] !== $currentDate) {
                if ($currentDate !== null) {
                    $lines[] = '';
                }

                $dayLine = $row['tanggal_label'];
                if (!empty($row['keterangan_hari'])) {
                    $dayLine .= ' ('.$row['keterangan_hari'].')';
                }
                $lines[] = $dayLine;
                $currentDate = $row['tanggal'];
            }

            $lines[] = $number++.'. '.$row['start_time'].'–'.$row['end_time']
                .' | '.$row['kegiatan'].': '.$row['deskripsi_kegiatan']
                .' (PIC: '.$row['pic'].')';
        }

        return implode("\n", $lines);
    }

    /**
     * Format "Jumat, 31 Oktober 2025" atau rentang dua tanggal.
     *
     * @param  array<int, string>  $dates
     */
    protected function dateRangeLabel(array $dates): string
    {
        if ($dates === []) {
            return 'Belum ada jadwal';
        }

        $first = Carbon::parse($dates[0])->locale('id');
        $last = Carbon::parse($dates[count($dates) - 1])->locale('id');

        if (count($dates) === 1) {
            return $first->translatedFormat('j F Y');
        }

        return $first->translatedFormat('j F Y').' – '.$last->translatedFormat('j F Y');
    }

    /**
     * "HH:MM" menjadi menit sejak tengah malam.
     */
    protected function toMinutes(?string $time): ?int
    {
        if ($time === null || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $matches)) {
            return null;
        }

        return ((int) $matches[1] * 60) + (int) $matches[2];
    }

    /**
     * Menit menjadi "HH.MM" (format titik sesuai dokumen rundown).
     */
    public function formatTime(int $minutes): string
    {
        $minutes = max(0, $minutes);

        return sprintf('%02d.%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }

    /**
     * Menit menjadi "X jam Y menit".
     */
    public function formatDuration(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours.' jam';
        }
        if ($rest > 0 || $hours === 0) {
            $parts[] = $rest.' menit';
        }

        return implode(' ', $parts);
    }
}
