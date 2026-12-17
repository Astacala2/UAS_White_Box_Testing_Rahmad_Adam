<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_acara',
        'lokasi',
        'waktu_mulai_default',
    ];

    /**
     * Seluruh baris kegiatan milik acara ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(RundownItem::class);
    }
}
