<?php
use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminMitraController;
use App\Http\Controllers\AdminVetApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DokterController;
use App\Http\Controllers\MitraDashboardController;
use App\Http\Controllers\MitraProfileController;
use App\Http\Controllers\OwnerBookingController;
use App\Http\Controllers\OwnerCatController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\OwnerDokterController;
use App\Http\Controllers\OwnerMitraController;
use App\Http\Controllers\PengajuanDokterController;
use App\Http\Controllers\PetshopController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\KalkulatorbbController;
use App\Http\Controllers\Owner\ConsultationController;

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

if (!defined('UUID_PATTERN')) {
    define('UUID_PATTERN', '[0-9a-fA-F-]{36}');
}

// Halaman Publik
Route::get('/', fn() => view('index'))->name('home');

// KALKULATOR BERAT BADAN (cek status obesitas)
Route::get('/kalkulator', [KalkulatorbbController::class, 'index'])
    ->name('kalkulator.index');
Route::post('/kalkulator', [KalkulatorbbController::class, 'hitung'])
    ->middleware('throttle:30,1')
    ->name('kalkulator.hitung');

// Cari Petshop (publik). Hanya Mitra berstatus approved; jam operasional & ulasan khusus user login (dijaga di controller).
Route::get('/petshops', [PetshopController::class, 'index'])->name('petshops.index');
Route::get('/petshops/{mitra}', [PetshopController::class, 'show'])
    ->where('mitra', UUID_PATTERN)
    ->name('petshops.show');

// Rute Tamu (Hanya dapat diakses jika BELUM login)
Route::middleware('guest')->group(function () {
    Route::get('/login', fn() => view('login'))->name('login');
    Route::get('/register', fn() => view('register'))->name('register');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.submit');
});

// OAuth Callback — tanpa middleware guest agar dapat diakses kapan saja
// (token dikirim lewat URL fragment #access_token, bukan via session)
Route::get('/auth/callback', fn() => view('auth.callback'))->name('auth.callback');

// OAuth Callback Session Handler
Route::post('/auth/session', [AuthController::class, 'session'])
    ->middleware('throttle:10,1')
    ->name('auth.session');

// Rute Terproteksi (SUDAH login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // PEMILIK KUCING & MITRA (role: pemilik_kucing, mitra)
    Route::prefix('owner')->name('owner.')->middleware('role:pemilik_kucing,mitra')->group(function () {
        Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/vaccine-calculator', [OwnerDashboardController::class, 'vaccineCalculator'])->name('vaccine.calculator');

        // RIWAYAT BOOKING & BUAT BOOKING KLINIK (owner_id = user session, diverifikasi di controller)
        Route::get('/bookings', [OwnerBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create/{mitra}', [OwnerBookingController::class, 'create'])
            ->where('mitra', UUID_PATTERN)->name('bookings.create');
        Route::get('/bookings/slots/{mitra}', [OwnerBookingController::class, 'slots'])
            ->where('mitra', UUID_PATTERN)->name('bookings.slots');
        Route::post('/bookings', [OwnerBookingController::class, 'store'])
            ->middleware('throttle:20,1')->name('bookings.store');
        Route::post('/bookings/{booking}/cancel', [OwnerBookingController::class, 'cancel'])
            ->where('booking', UUID_PATTERN)->middleware('throttle:20,1')->name('bookings.cancel');

        // PROFIL KUCING (kepemilikan diverifikasi di controller: owner_id = user session)
        Route::prefix('cats')->name('cats.')->group(function () {
            Route::get('/', [OwnerCatController::class, 'index'])->name('index');
            Route::get('/create', [OwnerCatController::class, 'create'])->name('create');
            Route::post('/', [OwnerCatController::class, 'store'])->middleware('throttle:20,1')->name('store');
            Route::get('/{cat}/edit', [OwnerCatController::class, 'edit'])
                ->where('cat', UUID_PATTERN)->name('edit');
            Route::put('/{cat}', [OwnerCatController::class, 'update'])
                ->where('cat', UUID_PATTERN)->middleware('throttle:20,1')->name('update');
            Route::delete('/{cat}', [OwnerCatController::class, 'destroy'])
                ->where('cat', UUID_PATTERN)->middleware('throttle:20,1')->name('destroy');
        });

        // KATALOG DOKTER HEWAN (owner memilih dokter)
        Route::get('/dokter', [OwnerDokterController::class, 'index'])->name('dokter.index');
        Route::get('/dokter/{dokter}', [OwnerDokterController::class, 'show'])
            ->where('dokter', UUID_PATTERN)
            ->name('dokter.show');

        // KONSULTASI ONLINE: pilih jam -> bayar (QRIS dummy)
        Route::get('/konsultasi/buat/{vet}', [ConsultationController::class, 'create'])
            ->where('vet', UUID_PATTERN)->name('konsultasi.create');
        Route::get('/konsultasi/buat/{vet}/slots', [ConsultationController::class, 'slots'])
            ->where('vet', UUID_PATTERN)->name('konsultasi.slots');
        Route::post('/konsultasi/buat/{vet}', [ConsultationController::class, 'store'])
            ->where('vet', UUID_PATTERN)->middleware('throttle:10,1')->name('konsultasi.store');

        Route::get('/konsultasi/{id}/bayar', [ConsultationController::class, 'pay'])
            ->where('id', UUID_PATTERN)->name('konsultasi.pay');
        Route::get('/konsultasi/{id}/status', [ConsultationController::class, 'status'])
            ->where('id', UUID_PATTERN)->name('konsultasi.status');
        Route::post('/konsultasi/{id}/simulasi-bayar', [ConsultationController::class, 'simulatePay'])
            ->where('id', UUID_PATTERN)->middleware('throttle:10,1')->name('konsultasi.simulate');
    });

    // RUANG KONSULTASI (chat): dipakai pemilik DAN dokter; akses dicek di ConsultationController
    // (owner_id atau vet_id = user login), jadi dokter_hewan ikut diizinkan di sini.
    Route::prefix('owner')->name('owner.')->middleware('role:pemilik_kucing,mitra,dokter_hewan')->group(function () {
        Route::get('/konsultasi/{id}/ruang', [ConsultationController::class, 'room'])
            ->where('id', UUID_PATTERN)->name('konsultasi.room');
        Route::get('/konsultasi/{id}/pesan', [ConsultationController::class, 'messages'])
            ->where('id', UUID_PATTERN)->name('konsultasi.messages');
        Route::post('/konsultasi/{id}/pesan', [ConsultationController::class, 'send'])
            ->where('id', UUID_PATTERN)->middleware('throttle:60,1')->name('konsultasi.send');
    });

    // MENU MITRA di sisi owner (daftar, status, dashboard, aksi booking)
    // Kepemilikan mitra diverifikasi langsung di controller (owner_id = user session),
    // sehingga TIDAK memerlukan middleware 'mitra.owner'.
    Route::prefix('owner')->name('owner.')->middleware('role:pemilik_kucing,mitra')->group(function () {
        Route::get('/mitra', [OwnerMitraController::class, 'index'])->name('mitra');

        // Dashboard mitra default (tanpa parameter UUID di URL)
        Route::get('/mitra/dashboard', [MitraDashboardController::class, 'index'])->name('mitra.dashboard');

        Route::get('/mitra/{mitra}/status', [OwnerMitraController::class, 'status'])
            ->where('mitra', UUID_PATTERN)
            ->name('mitra.status');

        // -> route('owner.mitra.dashboard.unit', ['mitra' => $id, 'tab' => 'booking'])
        Route::get('/mitra/{mitra}/dashboard', [MitraDashboardController::class, 'index'])
            ->where('mitra', UUID_PATTERN)
            ->name('mitra.dashboard.unit');

        // -> route('owner.mitra.booking.status', ['mitra' => $id, 'booking' => $bookingId])
        Route::post('/mitra/{mitra}/bookings/{booking}/status', [MitraDashboardController::class, 'updateBookingStatus'])
            ->where('mitra', UUID_PATTERN)
            ->name('mitra.booking.status');

        // Kelola layanan mitra
        Route::post('/mitra/{mitra}/services', [MitraDashboardController::class, 'storeService'])
            ->where('mitra', UUID_PATTERN)
            ->name('mitra.service.store');
        Route::put('/mitra/{mitra}/services/{service}', [MitraDashboardController::class, 'updateService'])
            ->where(['mitra' => UUID_PATTERN, 'service' => UUID_PATTERN])
            ->name('mitra.service.update');
        Route::delete('/mitra/{mitra}/services/{service}', [MitraDashboardController::class, 'destroyService'])
            ->where(['mitra' => UUID_PATTERN, 'service' => UUID_PATTERN])
            ->name('mitra.service.destroy');
        Route::patch('/mitra/{mitra}/services/{service}/toggle', [MitraDashboardController::class, 'toggleService'])
            ->where(['mitra' => UUID_PATTERN, 'service' => UUID_PATTERN])
            ->name('mitra.service.toggle');

        // Kelola tim klinik (khusus PAW_HEALTH): buat akun admin klinik & dokter
        Route::post('/mitra/{mitra}/members', [MitraDashboardController::class, 'memberStore'])
            ->where('mitra', UUID_PATTERN)->middleware('throttle:20,1')
            ->name('mitra.member.store');
        Route::patch('/mitra/{mitra}/members/{member}/toggle', [MitraDashboardController::class, 'memberToggle'])
            ->where(['mitra' => UUID_PATTERN, 'member' => UUID_PATTERN])
            ->name('mitra.member.toggle');
        Route::patch('/mitra/{mitra}/members/{member}/password', [MitraDashboardController::class, 'memberResetPassword'])
            ->where(['mitra' => UUID_PATTERN, 'member' => UUID_PATTERN])->middleware('throttle:10,1')
            ->name('mitra.member.password');
        Route::delete('/mitra/{mitra}/members/{member}', [MitraDashboardController::class, 'memberDestroy'])
            ->where(['mitra' => UUID_PATTERN, 'member' => UUID_PATTERN])
            ->name('mitra.member.destroy');

        // Kemitraan dokter hewan (undang dokter, terima/tolak pengajuan, lepas relasi)
        Route::post('/mitra/{mitra}/doctors/invite', [MitraDashboardController::class, 'doctorInvite'])
            ->where('mitra', UUID_PATTERN)->middleware('throttle:20,1')
            ->name('mitra.doctor.invite');
        Route::post('/mitra/{mitra}/doctors/{member}/respond', [MitraDashboardController::class, 'doctorRespond'])
            ->where(['mitra' => UUID_PATTERN, 'member' => UUID_PATTERN])->middleware('throttle:30,1')
            ->name('mitra.doctor.respond');
        Route::post('/mitra/{mitra}/doctors/{member}/remove', [MitraDashboardController::class, 'doctorRemove'])
            ->where(['mitra' => UUID_PATTERN, 'member' => UUID_PATTERN])->middleware('throttle:20,1')
            ->name('mitra.doctor.remove');

        // Profil mitra: ganti/hapus foto profil (logo_url) dan ubah nama + deskripsi
        Route::put('/mitra/{mitra}/profile', [MitraProfileController::class, 'updateInfo'])
            ->where('mitra', UUID_PATTERN)->middleware('throttle:20,1')
            ->name('mitra.profile.update');
        Route::post('/mitra/{mitra}/profile/logo', [MitraProfileController::class, 'updateLogo'])
            ->where('mitra', UUID_PATTERN)->middleware('throttle:10,1')
            ->name('mitra.profile.logo.update');
        Route::delete('/mitra/{mitra}/profile/logo', [MitraProfileController::class, 'removeLogo'])
            ->where('mitra', UUID_PATTERN)->middleware('throttle:10,1')
            ->name('mitra.profile.logo.destroy');

        Route::get('/mitra/create', [OwnerMitraController::class, 'create'])->name('mitra.create');
        Route::post('/mitra', [OwnerMitraController::class, 'store'])->name('mitra.store');

        Route::get('/mitra/{mitra}/edit', [OwnerMitraController::class, 'edit'])
            ->where('mitra', UUID_PATTERN)->name('mitra.edit');
        Route::put('/mitra/{mitra}', [OwnerMitraController::class, 'update'])
            ->where('mitra', UUID_PATTERN)->name('mitra.update');
    });

    // ADMIN KLINIK (member_role = admin_klinik di mitra_members, khusus PAW_HEALTH)
    // Profil admin klinik berperan pemilik_kucing, jadi middleware role hanya meloloskan sesi login;
    // keanggotaan klinik diverifikasi langsung di AdminMitraController (mitra_members.user_id = user session).
    Route::prefix('admin-mitra')->name('admin_mitra.')->middleware('role:pemilik_kucing,mitra')->group(function () {
        Route::get('/', [AdminMitraController::class, 'index'])->name('index');

        Route::get('/{mitra}/dashboard', [AdminMitraController::class, 'dashboard'])
            ->where('mitra', UUID_PATTERN)
            ->name('dashboard');

        Route::get('/{mitra}/booking', [AdminMitraController::class, 'booking'])
            ->where('mitra', UUID_PATTERN)
            ->name('booking');

        // Terima / tolak / mulai layani / selesai
        Route::post('/{mitra}/booking/{booking}/status', [AdminMitraController::class, 'updateStatus'])
            ->where(['mitra' => UUID_PATTERN, 'booking' => UUID_PATTERN])
            ->middleware('throttle:60,1')
            ->name('booking.status');

        // Teruskan booking ke dokter
        Route::post('/{mitra}/booking/{booking}/dokter', [AdminMitraController::class, 'assignDoctor'])
            ->where(['mitra' => UUID_PATTERN, 'booking' => UUID_PATTERN])
            ->middleware('throttle:60,1')
            ->name('booking.dokter');

        // Manajemen dokter & kemitraan klinik
        Route::get('/{mitra}/dokter', [AdminMitraController::class, 'doctors'])
            ->where('mitra', UUID_PATTERN)
            ->name('dokter');
        Route::post('/{mitra}/dokter/invite', [AdminMitraController::class, 'doctorInvite'])
            ->where('mitra', UUID_PATTERN)->middleware('throttle:20,1')
            ->name('dokter.invite');
        Route::post('/{mitra}/dokter/{member}/respond', [AdminMitraController::class, 'doctorRespond'])
            ->where(['mitra' => UUID_PATTERN, 'member' => UUID_PATTERN])->middleware('throttle:30,1')
            ->name('dokter.respond');
        Route::post('/{mitra}/dokter/{member}/remove', [AdminMitraController::class, 'doctorRemove'])
            ->where(['mitra' => UUID_PATTERN, 'member' => UUID_PATTERN])->middleware('throttle:20,1')
            ->name('dokter.remove');
    });

    // PENGAJUAN PRAKTIK DOKTER HEWAN
    // Diajukan oleh akun pemilik_kucing/mitra; dokter_hewan ikut diizinkan agar dokter yang
    // sudah disetujui tetap bisa melihat status dan mengubah data praktiknya.
    Route::prefix('pengajuan-dokter')->name('pengajuan_dokter.')->middleware('role:pemilik_kucing,mitra,dokter_hewan')->group(function () {
        Route::get('/', [PengajuanDokterController::class, 'index'])->name('index');
        Route::get('/form', [PengajuanDokterController::class, 'form'])->name('form');
        Route::post('/', [PengajuanDokterController::class, 'save'])
            ->middleware('throttle:10,1')
            ->name('save');
        // Lihat dokumen sendiri (bucket privat -> signed URL)
        Route::get('/dokumen', [PengajuanDokterController::class, 'dokumen'])
            ->middleware('throttle:30,1')
            ->name('dokumen');
    });

    // ALIAS & PENGALIHAN RUTE MITRA
    Route::get('/mitra', fn() => redirect()->route('owner.mitra.dashboard'));
    Route::get('/mitra/dashboard', fn() => redirect()->route('owner.mitra.dashboard'))->name('mitra.legacy');

    Route::prefix('mitra/{mitra}')->as('mitra.')->where(['mitra' => UUID_PATTERN])->group(function () {
        Route::get('/dashboard', fn(string $mitra) => redirect()->route('owner.mitra.dashboard.unit', ['mitra' => $mitra]))->name('dashboard');
        Route::get('/bookings', fn(string $mitra) => redirect()->route('owner.mitra.dashboard.unit', ['mitra' => $mitra, 'tab' => 'booking']))->name('bookings');
        Route::get('/services', fn(string $mitra) => redirect()->route('owner.mitra.dashboard.unit', ['mitra' => $mitra, 'tab' => 'layanan']))->name('services');
        Route::get('/profile', fn(string $mitra) => redirect()->route('owner.mitra.dashboard.unit', ['mitra' => $mitra, 'tab' => 'profil']))->name('profile');
    });

    // ADMIN (role: admin)
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Persetujuan Petshop & Log Aktivitas
        Route::get('/petshops', [AdminDashboardController::class, 'petshops'])->name('petshops');
        Route::post('/petshops/{id}/status', [AdminDashboardController::class, 'updatePetshopStatus'])->name('petshops.status');

        // Verifikasi dokter hewan klinik (STR/SIP diperiksa admin PawKu)
        Route::get('/dokter', [AdminDashboardController::class, 'doctors'])->name('doctors');
        Route::post('/dokter/{member}/status', [AdminDashboardController::class, 'updateDoctorStatus'])
            ->where('member', UUID_PATTERN)
            ->middleware('throttle:30,1')
            ->name('doctors.status');

        // Persetujuan pengajuan praktik dokter hewan (vet_profiles: pending -> approved/rejected)
        Route::get('/pengajuan-dokter', [AdminVetApplicationController::class, 'index'])
            ->name('vet_applications');
        Route::post('/pengajuan-dokter/{id}/status', [AdminVetApplicationController::class, 'updateStatus'])
            ->where('id', UUID_PATTERN)
            ->middleware('throttle:30,1')
            ->name('vet_applications.status');
        Route::get('/pengajuan-dokter/{id}/dokumen', [AdminVetApplicationController::class, 'document'])
            ->where('id', UUID_PATTERN)
            ->middleware('throttle:30,1')
            ->name('vet_applications.document');

        Route::get('/activity', [AdminDashboardController::class, 'activity'])->name('activity');

        Route::view('/pricing', 'admin.pricing')->name('pricing');
        Route::view('/banner', 'admin.banner-promo')->name('banner');

        // Kelola Article
        Route::get('/artikel', [AdminArticleController::class, 'index'])->name('articles');
        Route::post('/artikel', [AdminArticleController::class, 'store'])->name('articles.store');
        Route::put('/artikel/{id}', [AdminArticleController::class, 'update'])->name('articles.update');
        Route::delete('/artikel/{id}', [AdminArticleController::class, 'destroy'])->name('articles.destroy');

        // Backup Data
        Route::get('/backup', [AdminBackupController::class, 'index'])->name('backup');
        Route::post('/backup/download', [AdminBackupController::class, 'download'])
            ->middleware('throttle:5,1')
            ->name('backup.download');
    });

    // SUPERADMIN (role: super_admin)
    Route::prefix('superadmin')->name('superadmin.')->middleware('role:super_admin')->group(function () {
        Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');

        Route::view('/pendapatan', 'superadmin.pendapatan')->name('pendapatan');

        Route::get('/petshops', [SuperAdminController::class, 'petshops'])->name('petshops');
        Route::post('/petshops/{id}/status', [SuperAdminController::class, 'updatePetshopStatus'])->name('petshops.status');

        Route::get('/admins', [SuperAdminController::class, 'admins'])->name('admins');
        Route::post('/admins', [SuperAdminController::class, 'storeAdmin'])->name('admins.store');
        Route::post('/admins/{id}/action', [SuperAdminController::class, 'adminAction'])->name('admins.action');
    });
});

Route::middleware('auth')->prefix('dokter')->name('dokter.')->group(function () {
    Route::get('/', [DokterController::class, 'dashboard'])->name('dashboard');

    Route::get('/pasien', [DokterController::class, 'pasien'])->name('pasien');
    Route::get('/pasien/{id}', [DokterController::class, 'pasienShow'])->name('pasien.show');

    Route::get('/pemeriksaan/baru', [DokterController::class, 'pemeriksaanCreate'])->name('pemeriksaan.create');
    Route::post('/pemeriksaan', [DokterController::class, 'pemeriksaanStore'])->name('pemeriksaan.store');

    Route::get('/rekam-medis', [DokterController::class, 'rekamMedis'])->name('rekam-medis');

    Route::get('/profil', [DokterController::class, 'profil'])->name('profil');
    Route::put('/profil', [DokterController::class, 'profilUpdate'])->name('profil.update');

    Route::get('/klinik', [DokterController::class, 'klinik'])->name('klinik');
    Route::post('/klinik/apply', [DokterController::class, 'klinikApply'])->middleware('throttle:20,1')->name('klinik.apply');
    Route::post('/klinik/invitations/{member}/respond', [DokterController::class, 'klinikRespond'])
        ->where('member', UUID_PATTERN)->middleware('throttle:30,1')->name('klinik.respond');
    Route::post('/klinik/{member}/leave', [DokterController::class, 'klinikLeave'])
        ->where('member', UUID_PATTERN)->middleware('throttle:20,1')->name('klinik.leave');

    Route::post('/klinik/schedules', [DokterController::class, 'scheduleStore'])->middleware('throttle:30,1')->name('schedules.store');
    Route::delete('/klinik/schedules/{schedule}', [DokterController::class, 'scheduleDestroy'])
        ->where('schedule', UUID_PATTERN)->middleware('throttle:30,1')->name('schedules.destroy');

    Route::post('/klinik/ganti', [DokterController::class, 'switchKlinik'])->name('klinik.switch');
});

// KONSULTASI ONLINE: aksi dokter (terima / tolak).
// Nama route sengaja "vet.konsultasi.*" karena dipakai di view owner/konsultasi/room.blade.php.
// Kepemilikan dicek di ConsultationController (vet_id = user login).
Route::middleware('auth')->prefix('dokter')->name('vet.')->group(function () {
    Route::post('/konsultasi/{id}/terima', [ConsultationController::class, 'accept'])
        ->where('id', UUID_PATTERN)->name('konsultasi.accept');
    Route::post('/konsultasi/{id}/tolak', [ConsultationController::class, 'reject'])
        ->where('id', UUID_PATTERN)->name('konsultasi.reject');
});