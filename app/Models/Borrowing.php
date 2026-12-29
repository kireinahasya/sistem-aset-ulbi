<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'submission_key', 'room_id', 'room_manager', 'borrower_name', 'unit', 'email', 'phone',
    'event_name', 'purpose', 'tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta',
    'attachment_path', 'sarpras_letter_path', 'notes',
])]
#[Hidden(['submission_key', 'attachment_path', 'sarpras_letter_path'])]
class Borrowing extends Model
{
    protected function casts(): array
    {
        return ['jumlah_peserta' => 'integer'];
    }

    /** Store the date without a time component on both SQLite and MySQL. */
    protected function tanggal(): Attribute
    {
        return Attribute::get(fn (string $value) => CarbonImmutable::parse($value, 'Asia/Jakarta'));
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'borrowing_equipment')->withPivot('jumlah');
    }

    #[Scope]
    protected function allocated(Builder $query): void
    {
        $query->whereIn('status', ['disetujui', 'sedang_dipinjam']);
    }

    public function number(): string
    {
        return sprintf('ULBI-%06d', $this->id);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu persetujuan',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function reviewers(): string
    {
        $units = [];
        if ($this->room_manager !== null) {
            $units[] = $this->room_manager;
        }
        if ($this->equipment->isNotEmpty()) {
            $units[] = 'Sarpras';
        }

        return implode(' dan ', array_unique($units));
    }
}
