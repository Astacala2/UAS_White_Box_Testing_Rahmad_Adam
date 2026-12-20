<?php

namespace Tests\Feature;

use App\Http\Controllers\RundownController;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

/**
 * UAS IPPL - White-Box Testing (Basis Path Testing)
 * Fungsi uji : RundownController::resolveActiveEvent(Request $request)
 *              app/Http/Controllers/RundownController.php, baris 361-392
 *
 * Fungsi bersifat private, sehingga dipanggil langsung lewat Reflection
 * agar yang diuji murni logika percabangannya (tanpa lapisan view/HTTP).
 *
 * Satu method test = satu jalur independen (P1..P6), V(G) = 6.
 * Dua method tambahan (X1, X2) hanyalah variasi data, bukan jalur baru.
 */
class BasisPathTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'active_event_id';

    /**
     * Panggil resolveActiveEvent() dengan query string dan isi session tertentu.
     *
     * @param  array<string, mixed>  $query
     * @return array{0: ?Event, 1: mixed}  [hasil fungsi, isi session sesudah pemanggilan]
     */
    private function resolve(array $query = [], mixed $sessionId = null): array
    {
        $session = $this->app['session.store'];
        if ($sessionId !== null) {
            $session->put(self::KEY, $sessionId);
        }

        $request = Request::create('/', 'GET', $query);
        $request->setLaravelSession($session);

        $method = new ReflectionMethod(RundownController::class, 'resolveActiveEvent');
        $method->setAccessible(true);

        $result = $method->invoke(new RundownController(), $request);

        return [$result, $session->get(self::KEY)];
    }

    private function makeEvent(string $name): Event
    {
        return Event::query()->create([
            'nama_acara' => $name,
            'lokasi' => null,
            'waktu_mulai_default' => '08:00',
        ]);
    }

    /**
     * P1: N1 -> N2 -> N3 -> N4 -> N15
     * event_id terisi dan ditemukan -> event itu dikembalikan, session ditimpa.
     */
    public function test_p1_event_id_valid_returns_that_event_and_overwrites_session(): void
    {
        $a = $this->makeEvent('Acara A');
        $b = $this->makeEvent('Acara B');

        [$event, $sessionAfter] = $this->resolve(['event_id' => $b->id], $a->id);

        $this->assertNotNull($event);
        $this->assertSame($b->id, $event->id);
        $this->assertSame($b->id, $sessionAfter);
    }

    /**
     * P2: N1 -> N2 -> N3 -> N5 -> N6 -> N7 -> N8 -> N9 -> N15
     * event_id terisi tetapi tidak ada di DB -> jatuh ke session yang valid.
     */
    public function test_p2_event_id_not_found_falls_back_to_valid_session(): void
    {
        $a = $this->makeEvent('Acara A');
        $this->makeEvent('Acara B');

        [$event, $sessionAfter] = $this->resolve(['event_id' => 9999], $a->id);

        $this->assertNotNull($event);
        $this->assertSame($a->id, $event->id);
        $this->assertSame($a->id, $sessionAfter);
    }

    /**
     * P3: N1 -> N5 -> N6 -> N7 -> N8 -> N9 -> N15
     * tanpa event_id, session berisi ID valid -> event dari session.
     */
    public function test_p3_no_event_id_uses_valid_session(): void
    {
        $this->makeEvent('Acara A');
        $b = $this->makeEvent('Acara B');

        [$event, $sessionAfter] = $this->resolve([], $b->id);

        $this->assertNotNull($event);
        $this->assertSame($b->id, $event->id);
        $this->assertSame($b->id, $sessionAfter);
    }

    /**
     * P4: N1 -> N5 -> N6 -> N11 -> N12 -> N13 -> N14 -> N15
     * tanpa event_id dan tanpa session, DB berisi acara -> acara ber-id terkecil,
     * lalu disimpan ke session.
     */
    public function test_p4_no_event_id_no_session_uses_first_event_by_id(): void
    {
        $a = $this->makeEvent('Acara A');
        $b = $this->makeEvent('Acara B');
        // Acara B dibuat lebih baru; fallback harus tetap memakai urutan id, bukan updated_at.
        $b->forceFill(['updated_at' => now()->addDay()])->save();

        [$event, $sessionAfter] = $this->resolve([], null);

        $this->assertNotNull($event);
        $this->assertSame($a->id, $event->id);
        $this->assertSame($a->id, $sessionAfter);
    }

    /**
     * P5: N1 -> N5 -> N6 -> N11 -> N12 -> N14 -> N15
     * tanpa event_id, tanpa session, DB kosong -> null dan session tidak diisi.
     */
    public function test_p5_empty_database_returns_null_and_leaves_session_empty(): void
    {
        [$event, $sessionAfter] = $this->resolve([], null);

        $this->assertNull($event);
        $this->assertNull($sessionAfter);
    }

    /**
     * P6: N1 -> N5 -> N6 -> N7 -> N8 -> N10 -> N11 -> N12 -> N13 -> N14 -> N15
     * tanpa event_id, session berisi ID usang (event sudah dihapus) -> session dibersihkan,
     * lalu fallback ke acara pertama dan session diganti.
     */
    public function test_p6_stale_session_is_cleared_and_falls_back_to_first_event(): void
    {
        $a = $this->makeEvent('Acara A');
        $this->makeEvent('Acara B');

        [$event, $sessionAfter] = $this->resolve([], 9999);

        $this->assertNotNull($event);
        $this->assertSame($a->id, $event->id);
        $this->assertSame($a->id, $sessionAfter);
    }

    /**
     * X1 (tambahan, bukan jalur baru): event_id string kosong -> filled() bernilai false,
     * sehingga perilakunya sama dengan jalur P3 (cabang N1 = Tidak).
     */
    public function test_x1_empty_string_event_id_is_treated_as_absent(): void
    {
        $this->makeEvent('Acara A');
        $b = $this->makeEvent('Acara B');

        [$event, $sessionAfter] = $this->resolve(['event_id' => ''], $b->id);

        $this->assertSame($b->id, $event->id);
        $this->assertSame($b->id, $sessionAfter);
    }

    /**
     * X2 (tambahan, bukan jalur baru): event_id non-numerik -> integer() menghasilkan 0,
     * find(0) null, sehingga perilakunya sama dengan jalur P2.
     */
    public function test_x2_non_numeric_event_id_falls_back_to_session(): void
    {
        $a = $this->makeEvent('Acara A');
        $this->makeEvent('Acara B');

        [$event, $sessionAfter] = $this->resolve(['event_id' => 'abc'], $a->id);

        $this->assertSame($a->id, $event->id);
        $this->assertSame($a->id, $sessionAfter);
    }
}
