<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One complete day in WIB. An empty list confirms the day is free.
 * A missing row means the manager has not supplied a schedule.
 */
#[Fillable(['room_id', 'tanggal', 'jam_terpakai'])]
class RoomSchedule extends Model
{
    protected function casts(): array
    {
        return ['jam_terpakai' => 'array'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
