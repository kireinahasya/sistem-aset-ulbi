<?php

namespace App\Http\Requests;

use App\Services\RoomTimetable;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBorrowingRequest extends FormRequest
{
    protected $redirectRoute = 'borrowings.create';

    public function authorize(): bool
    {
        return $this->routeIs('borrowings.resume') || $this->user('mahasiswa') !== null;
    }

    public function rules(): array
    {
        $pdf = $this->routeIs('borrowings.resume')
            ? ['prohibited']
            : ['bail', 'nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120'];

        return [
            'submission_key' => ['required', 'uuid'],
            'ruangan' => ['nullable', 'string', 'max:80'],
            'sarana' => ['sometimes', 'array'],
            'sarana.*' => ['bail', 'nullable', 'integer', 'min:0'],
            'borrower_name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255'],
            'phone' => ['bail', 'required', 'string', 'max:30', 'regex:/^\+?[\d ()-]+$/', 'regex:/(?:\D*\d){7}/'],
            'event_name' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:5000'],
            'tanggal' => ['bail', 'required', 'date_format:Y-m-d'],
            'jam_mulai' => ['bail', 'required', 'date_format:H:i', 'after_or_equal:'.RoomTimetable::OPENS_AT],
            'jam_selesai' => ['bail', 'required', 'date_format:H:i', 'after:jam_mulai', 'before_or_equal:'.RoomTimetable::CLOSES_AT],
            'jumlah_peserta' => ['exclude_without:ruangan', 'bail', 'required_with:ruangan', 'nullable', 'integer', 'min:1', 'max:65535'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => $pdf,
            'sarpras_letter' => $pdf,
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $quantities = $this->input('sarana', []);
            if (! $this->filled('ruangan') && ! array_filter($quantities, fn ($value) => (int) $value > 0)) {
                $validator->errors()->add('ruangan', 'Pilih ruangan atau setidaknya satu sarana.');
            }

            $now = CarbonImmutable::now('Asia/Jakarta');
            if ($this->input('tanggal').' '.$this->input('jam_mulai') <= $now->format('Y-m-d H:i')) {
                $validator->errors()->add('tanggal', 'Pilih waktu mulai yang belum lewat dalam WIB.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'submission_key.*' => 'Muat ulang formulir sebelum mengirim pengajuan.',
            'required' => 'Isi :attribute.',
            'string' => 'Isian :attribute tidak valid.',
            'max.string' => 'Batas :attribute adalah :max karakter.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'phone.regex' => 'Masukkan nomor telepon yang valid dengan minimal tujuh digit.',
            'tanggal.date_format' => 'Tanggal penggunaan tidak valid.',
            'date_format' => 'Gunakan format jam dan menit yang valid.',
            'jam_mulai.after_or_equal' => 'Jam mulai paling awal 08.00 WIB.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'jam_selesai.before_or_equal' => 'Jam selesai paling akhir 17.00 WIB.',
            'jumlah_peserta.*' => 'Isi jumlah peserta dengan bilangan bulat positif sesuai kapasitas ruangan.',
            'sarana.array' => 'Periksa kembali pilihan sarana.',
            'sarana.*.*' => 'Jumlah sarana harus berupa bilangan bulat nol atau lebih.',
            'attachment.*' => 'Periksa surat permohonan. Gunakan PDF sesuai batas ukuran yang tertera.',
            'sarpras_letter.*' => 'Periksa surat tambahan Sarpras. Gunakan PDF sesuai batas ukuran yang tertera.',
        ];
    }

    public function attributes(): array
    {
        return [
            'borrower_name' => 'nama penanggung jawab',
            'unit' => 'unit atau organisasi',
            'phone' => 'nomor telepon',
            'event_name' => 'nama kegiatan',
            'purpose' => 'tujuan penggunaan',
            'jam_mulai' => 'jam mulai',
            'jam_selesai' => 'jam selesai',
            'notes' => 'catatan',
        ];
    }
}
