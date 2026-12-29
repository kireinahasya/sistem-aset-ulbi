<?php

use App\Http\Controllers\Auth\MahasiswaForgotPasswordController;
use App\Http\Controllers\Auth\MahasiswaLoginController;
use App\Http\Controllers\Auth\MahasiswaRegisterController;
use App\Http\Controllers\Auth\MahasiswaResetPasswordController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\EquipmentCatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MahasiswaProfileController;
use App\Http\Controllers\RoomCatalogController;
use App\Services\EquipmentCatalog;
use App\Services\RoomCatalog;
use App\Services\RoomTimetable;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$availabilityDemo = [
    'rooms' => [
        [
            'name' => 'Ruang A',
            'capacity' => 40,
            'status' => 'Jadwal bentrok',
            'statusStyle' => 'conflict',
            'schedule' => [
                'Jadwal terisi' => '09.00–11.00 WIB',
                'Waktu diminta' => '10.00–12.00 WIB',
            ],
        ],
        [
            'name' => 'Ruang B',
            'capacity' => 50,
            'status' => 'Tersedia',
            'statusStyle' => 'available',
            'schedule' => [
                'Slot tersedia' => '10.00–12.00 WIB',
            ],
        ],
    ],
    'equipment' => [
        'name' => 'Mikrofon nirkabel',
        'requested' => 4,
        'available' => 2,
    ],
];

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest:mahasiswa')->group(function () {
    Route::post('/peminjaman/lanjut', [BorrowingController::class, 'resume'])->name('borrowings.resume');
    Route::get('/masuk', [MahasiswaLoginController::class, 'create'])->name('login');
    Route::post('/masuk', [MahasiswaLoginController::class, 'store'])->name('login.store');

    Route::get('/daftar', [MahasiswaRegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [MahasiswaRegisterController::class, 'store'])->name('register.store');

    Route::get('/lupa-kata-sandi', [MahasiswaForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/lupa-kata-sandi', [MahasiswaForgotPasswordController::class, 'store'])->name('password.email');

    Route::get('/reset-kata-sandi/{token}', [MahasiswaResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-kata-sandi', [MahasiswaResetPasswordController::class, 'store'])->name('password.update');
});

Route::middleware('auth:mahasiswa')->group(function () {
    Route::post('/peminjaman', [BorrowingController::class, 'store'])->name('borrowings.store');
    Route::get('/peminjaman/saya', [BorrowingController::class, 'index'])->name('borrowings.index');
    Route::get('/peminjaman/saya/{borrowing}', [BorrowingController::class, 'show'])->whereNumber('borrowing')->name('borrowings.show');
    Route::get('/peminjaman/saya/{borrowing}/surat/{document}', [BorrowingController::class, 'download'])
        ->whereNumber('borrowing')->whereIn('document', ['permohonan', 'sarpras'])->name('borrowings.download');

    Route::get('/profil', [MahasiswaProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil/kata-sandi', [MahasiswaProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/keluar', [MahasiswaLoginController::class, 'destroy'])->name('logout');
});
Route::get('/ruangan', [RoomCatalogController::class, 'index'])->name('rooms.index');
Route::get('/ruangan/{room}', [RoomCatalogController::class, 'show'])->name('rooms.show');
Route::get('/sarana', [EquipmentCatalogController::class, 'index'])->name('equipment.index');
Route::get('/sarana/{equipment:slug}', [EquipmentCatalogController::class, 'show'])->name('equipment.show');
Route::get('/peminjaman/baru', [BorrowingController::class, 'create'])->name('borrowings.create');
Route::get('/peminjaman/cek-jadwal', [BorrowingController::class, 'check'])->name('borrowings.check');
Route::get('/jadwal-stok', function (Request $request, RoomCatalog $rooms, EquipmentCatalog $equipment, RoomTimetable $timetable) use ($availabilityDemo): View {
    if (! $rooms->isInstalled()) {
        return view('availability', $availabilityDemo);
    }

    $input = $request->validate(['tanggal' => ['sometimes', 'date_format:Y-m-d']]);
    $date = $input['tanggal'] ?? CarbonImmutable::today('Asia/Jakarta')->toDateString();

    return view('availability', [
        'inventory' => $equipment->items(),
        'date' => $date,
        'scheduledRooms' => $timetable->on($date),
    ]);
})->name('availability');
