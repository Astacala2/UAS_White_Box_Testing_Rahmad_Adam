<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RundownItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'tanggal',
        'keterangan_hari',
        'waktu_mulai_khusus',
        'kegiatan',
        'deskripsi_kegiatan',
        'durasi',
        'pic',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'durasi' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
