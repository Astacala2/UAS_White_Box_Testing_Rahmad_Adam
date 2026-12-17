<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\RundownItem;
use App\Services\RundownCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RundownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_renders_demo_rundown_with_merged_cells(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Latihan Dasar Kepemimpinan & Study Group')
            ->assertSee('RUNDOWN KEGIATAN')
            ->assertSee('6 jam')
            ->assertSee('Riwayat Rundown (1)')
            ->assertSee('rowspan="5"', false)
            ->assertSee('rowspan="3"', false);
    }

    public function test_schedule_is_calculated_in_chain_and_respects_custom_start(): void
    {
        $event = Event::query()->firstOrFail();
        $schedule = app(RundownCalculatorService::class)->build($event);

        $this->assertCount(8, $schedule['rows']);
        $this->assertSame('07.00 – 07.30', $schedule['rows'][0]['waktu']);
        $this->assertSame('09.30 – 10.30', $schedule['rows'][4]['waktu']);
        $this->assertSame('08.00 – 08.30', $schedule['rows'][5]['waktu']);

        $this->assertSame(2, $schedule['summary']['total_days']);
        $this->assertSame(8, $schedule['summary']['total_sessions']);
        $this->assertSame(360, $schedule['summary']['total_minutes']);
        $this->assertSame('6 jam', $schedule['summary']['duration_text']);
        $this->assertSame('07.00 – 10.30', $schedule['summary']['range_text']);

        // Rowspan Hari 1 (5 baris), Kegiatan "Persiapan" (3 baris), PIC "Korlap" (3 baris).
        $this->assertSame(5, $schedule['rows'][0]['rowspan_tanggal']);
        $this->assertSame(3, $schedule['rows'][0]['rowspan_kegiatan']);
        $this->assertSame(3, $schedule['rows'][0]['rowspan_pic']);
        $this->assertSame(2, $schedule['rows'][3]['rowspan_kegiatan']);
    }

    public function test_updating_event_start_time_recalculates_whole_schedule(): void
    {
        $response = $this->put('/event', [
            'nama_acara' => 'Latihan Dasar Kepemimpinan & Study Group',
            'lokasi' => 'Aula Kampus',
            'waktu_mulai_default' => '09:00',
        ]);

        $response->assertRedirect('/');
        $this->assertSame('09:00', Event::query()->firstOrFail()->waktu_mulai_default);

        $schedule = app(RundownCalculatorService::class)->build(Event::query()->firstOrFail());

        $this->assertSame('09.00 – 09.30', $schedule['rows'][0]['waktu']);
        $this->assertSame('11.30 – 12.30', $schedule['rows'][4]['waktu']);
        // Hari 2 memakai jam mulai khusus, tidak ikut bergeser.
        $this->assertSame('08.00 – 08.30', $schedule['rows'][5]['waktu']);
    }

    public function test_item_can_be_added_edited_moved_and_deleted(): void
    {
        $payload = [
            'tanggal' => '2025-10-31',
            'keterangan_hari' => 'Hari 1 - Persiapan & Materi',
            'waktu_mulai_khusus' => '',
            'kegiatan' => 'Penutupan',
            'deskripsi_kegiatan' => 'Refleksi dan penutupan hari pertama',
            'durasi' => 45,
            'pic' => 'MC',
        ];

        $this->post('/items', $payload)->assertRedirect('/');
        $this->assertSame(9, RundownItem::query()->count());

        $newItem = RundownItem::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame(6, $newItem->urutan);

        $schedule = app(RundownCalculatorService::class)->build(Event::query()->firstOrFail());
        $this->assertSame('10.30 – 11.15', $schedule['rows'][5]['waktu']);

        $this->put('/items/'.$newItem->id, array_merge($payload, ['durasi' => 60]))
            ->assertRedirect('/');

        $schedule = app(RundownCalculatorService::class)->build(Event::query()->firstOrFail());
        $this->assertSame('10.30 – 11.30', $schedule['rows'][5]['waktu']);

        $this->post('/items/'.$newItem->id.'/move', ['direction' => 'up'])->assertRedirect('/');
        $this->assertSame(5, $newItem->fresh()->urutan);

        $this->delete('/items/'.$newItem->id)->assertRedirect('/');
        $this->assertSame(8, RundownItem::query()->count());
    }

    public function test_invalid_duration_is_rejected(): void
    {
        $this->from('/')->post('/items', [
            'tanggal' => '2025-10-31',
            'kegiatan' => 'Durasi salah',
            'deskripsi_kegiatan' => 'Tidak boleh tersimpan',
            'durasi' => 0,
            'pic' => 'MC',
        ])->assertSessionHasErrors('durasi');

        $this->assertSame(8, RundownItem::query()->count());
    }

    public function test_history_lists_all_rundowns_newest_first_with_active_badge(): void
    {
        $demo = Event::query()->firstOrFail();

        $second = Event::query()->create([
            'nama_acara' => 'Seminar Nasional Teknologi',
            'lokasi' => 'Aula Utama',
            'waktu_mulai_default' => '09:00',
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Riwayat Rundown (2)')
            ->assertSee('Seminar Nasional Teknologi')
            ->assertSee('Aula Utama')
            ->assertSee('8 sesi')
            ->assertSee('Diubah')
            ->assertSee('Sedang Dibuka');

        // Terbaru (updated_at desc, lalu id desc) tampil lebih dulu.
        $this->assertSame(
            [$second->id, $demo->id],
            $response->viewData('events')->pluck('id')->all()
        );
    }

    public function test_new_rundown_can_be_created_and_becomes_the_active_target(): void
    {
        $demo = Event::query()->firstOrFail();

        $this->post('/events', [
            'nama_acara' => 'Seminar Nasional Teknologi',
            'lokasi' => 'Aula Utama',
            'waktu_mulai_default' => '09:00',
        ])->assertRedirect('/');

        $new = Event::query()->where('nama_acara', 'Seminar Nasional Teknologi')->firstOrFail();

        $this->get('/')->assertOk()->assertSee('Seminar Nasional Teknologi');

        $this->post('/items', [
            'tanggal' => '2026-02-10',
            'kegiatan' => 'Registrasi',
            'deskripsi_kegiatan' => 'Registrasi peserta seminar',
            'durasi' => 30,
            'pic' => 'Panitia',
        ])->assertRedirect('/');

        // Kegiatan masuk ke rundown baru, bukan ke rundown contoh.
        $this->assertSame(1, $new->items()->count());
        $this->assertSame(8, $demo->items()->count());

        $schedule = app(RundownCalculatorService::class)->build($new->fresh());
        $this->assertSame('09.00 – 09.30', $schedule['rows'][0]['waktu']);
    }

    public function test_switching_rundown_via_event_id_scopes_all_following_actions(): void
    {
        $demo = Event::query()->firstOrFail();

        $other = Event::query()->create([
            'nama_acara' => 'Rundown Kedua',
            'lokasi' => null,
            'waktu_mulai_default' => '08:00',
        ]);

        $this->get('/?event_id='.$other->id)
            ->assertOk()
            ->assertSee('Rundown Kedua')
            ->assertSee('Sedang Dibuka');

        $this->post('/items', [
            'tanggal' => '2026-03-01',
            'kegiatan' => 'Pembukaan',
            'deskripsi_kegiatan' => 'Sambutan pembukaan',
            'durasi' => 20,
            'pic' => 'MC',
        ])->assertRedirect('/');

        $this->assertSame(1, $other->items()->count());
        $this->assertSame(8, $demo->items()->count());

        // Item milik rundown kedua tetap mengarah ke rundown tersebut.
        $item = $other->items()->firstOrFail();
        $this->put('/items/'.$item->id, [
            'tanggal' => '2026-03-01',
            'kegiatan' => 'Pembukaan',
            'deskripsi_kegiatan' => 'Sambutan pembukaan dan doa',
            'durasi' => 25,
            'pic' => 'MC',
        ])->assertRedirect('/');

        $this->get('/')->assertOk()->assertSee('Rundown Kedua');
    }

    public function test_deleting_active_rundown_switches_to_a_remaining_rundown(): void
    {
        $demo = Event::query()->firstOrFail();

        $active = Event::query()->create([
            'nama_acara' => 'Rundown Sementara',
            'lokasi' => 'Ruang 1',
            'waktu_mulai_default' => '08:00',
        ]);

        $active->items()->create([
            'tanggal' => '2026-04-01',
            'kegiatan' => 'Sesi',
            'deskripsi_kegiatan' => 'Kegiatan sementara',
            'durasi' => 30,
            'pic' => 'Panitia',
            'urutan' => 1,
        ]);

        $this->get('/?event_id='.$active->id)->assertOk();

        $this->delete('/events/'.$active->id)->assertRedirect('/');

        $this->assertDatabaseMissing('events', ['id' => $active->id]);
        $this->assertSame(0, RundownItem::query()->where('event_id', $active->id)->count());

        $this->get('/')
            ->assertOk()
            ->assertSee($demo->nama_acara)
            ->assertSee('Riwayat Rundown (1)');
    }

    public function test_empty_state_is_shown_when_all_rundowns_are_deleted(): void
    {
        foreach (Event::query()->pluck('id') as $id) {
            $this->delete('/events/'.$id)->assertRedirect('/');
        }

        $this->assertSame(0, Event::query()->count());
        $this->assertSame(0, RundownItem::query()->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada rundown tersimpan')
            ->assertSee('Buat Rundown Baru')
            ->assertSee('Riwayat Rundown (0)');
    }
}
