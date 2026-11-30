<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\CampaignManagementController;
use App\Http\Controllers\CollectionSubmissionController;
use App\Http\Controllers\DonationRequestController;
use App\Http\Controllers\DonationRequestReviewController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicCampaignController;
use App\Http\Controllers\RayonController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RombelController;
use App\Http\Controllers\StudentAccountController;
use App\Http\Controllers\TransparencyController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

// Zona Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/ajukan-bantuan', [DonationRequestController::class, 'create'])->name('bantuan.create');
Route::post('/ajukan-bantuan', [DonationRequestController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('bantuan.store');
Route::get('/ajukan-bantuan/terkirim', [DonationRequestController::class, 'submitted'])->name('bantuan.submitted');
Route::get('/lacak-tiket', [DonationRequestController::class, 'track'])
    ->middleware('throttle:30,1')
    ->name('bantuan.track');
Route::get('/campaign', [PublicCampaignController::class, 'index'])->name('campaign.index');
Route::get('/campaign/{fund:slug}', [PublicCampaignController::class, 'show'])->name('campaign.show');
Route::get('/transparansi', [TransparencyController::class, 'index'])->name('transparansi.index');
Route::get('/transparansi/{expense}', [TransparencyController::class, 'show'])->name('transparansi.show');

// Zona Tamu (belum login)
Route::middleware(['isGuest'])->group(function (): void {
    Route::get('/login', [UserController::class, 'showLogin'])->name('login');
    Route::post('/login', [UserController::class, 'authenticate'])
        ->middleware('throttle:5,1')
        ->name('login.authenticate');
});

// Zona User Login
Route::middleware(['isLoggedIn'])->group(function (): void {
    Route::post('/logout', [UserController::class, 'logout'])->name('logout');
    Route::get('/ganti-kata-sandi', [UserController::class, 'showChangePassword'])->name('password.change.edit');
    Route::put('/ganti-kata-sandi', [UserController::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('password.change.update');
});

// Zona Berbasis Peran
Route::middleware(['isLoggedIn', 'role:siswa,sekretaris'])->group(function (): void {
    Route::get('/siswa/profil', [ProfileController::class, 'index'])->name('siswa.profil.index');
    Route::patch('/siswa/profil/avatar', [ProfileController::class, 'updateAvatar'])->name('siswa.profil.avatar.update');
    Route::delete('/siswa/profil/avatar', [ProfileController::class, 'removeAvatar'])->name('siswa.profil.avatar.destroy');
    Route::patch('/siswa/profil/privasi-peringkat', [GamificationController::class, 'updateLeaderboardPrivacy'])->name('siswa.profil.leaderboard-privacy');
    Route::get('/siswa/pengajuan-bantuan', [DonationRequestController::class, 'studentIndex'])->name('siswa.bantuan.index');
    Route::patch('/siswa/pengajuan-bantuan/{donationRequest}/batalkan', [DonationRequestController::class, 'cancel'])->name('siswa.bantuan.cancel');
});

Route::prefix('sekretaris')
    ->name('sekretaris.')
    ->middleware(['isLoggedIn', 'role:sekretaris'])
    ->group(function (): void {
        Route::get('/setoran', [CollectionSubmissionController::class, 'index'])->name('setoran.index');
        Route::post('/setoran/mulai', [CollectionSubmissionController::class, 'start'])->name('setoran.start');
        Route::get('/setoran/{submission}', [CollectionSubmissionController::class, 'show'])->name('setoran.show');
        Route::patch('/setoran/{submission}/contributions', [CollectionSubmissionController::class, 'upsertContribution'])->name('setoran.contributions.upsert');
        Route::post('/setoran/{submission}/quick-fill', [CollectionSubmissionController::class, 'applyQuickFill'])->name('setoran.quick-fill');
        Route::post('/setoran/{submission}/bulk-fill', [CollectionSubmissionController::class, 'applyBulkFill'])->name('setoran.bulk-fill');
        Route::post('/setoran/{submission}/paste-preview', [CollectionSubmissionController::class, 'previewSpreadsheetPaste'])->name('setoran.paste-preview');
        Route::post('/setoran/{submission}/undo-bulk', [CollectionSubmissionController::class, 'undoLastBulkAction'])->name('setoran.undo-bulk');
        Route::patch('/setoran/{submission}/cash-counter', [CollectionSubmissionController::class, 'updateCashCounter'])->name('setoran.cash-counter.update');
        Route::post('/setoran/{submission}/kirim', [CollectionSubmissionController::class, 'submit'])->name('setoran.submit');
        Route::post('/setoran/{submission}/mulai-revisi', [CollectionSubmissionController::class, 'startRevision'])->name('setoran.start-revision');
        Route::patch('/setoran/{submission}/map-fisik', [CollectionSubmissionController::class, 'markPhysicalFormHandedOver'])->name('setoran.physical-handover');
    });

Route::prefix('guru-pj')
    ->name('guru-pj.')
    ->middleware(['isLoggedIn', 'role:guru_pj'])
    ->group(function (): void {
        Route::get('/verifikasi', [VerificationController::class, 'index'])->name('verifikasi.index');
        Route::get('/verifikasi/{submission}', [VerificationController::class, 'show'])->name('verifikasi.show');
        Route::post('/verifikasi/{submission}/sah', [VerificationController::class, 'verify'])->name('verifikasi.verify');
        Route::post('/verifikasi/{submission}/revisi', [VerificationController::class, 'requestRevision'])->name('verifikasi.revision');

        // Manajemen Akun Siswa & Sekretaris (US-02) — rute statis sebelum parameter {user}
        Route::get('/akun', [StudentAccountController::class, 'index'])->name('akun.index');
        Route::get('/akun/tambah', [StudentAccountController::class, 'create'])->name('akun.create');
        Route::post('/akun', [StudentAccountController::class, 'store'])->name('akun.store');

        Route::get('/akun/impor', [StudentAccountController::class, 'showImportForm'])->name('akun.import.form');
        Route::get('/akun/impor/template', [StudentAccountController::class, 'downloadTemplate'])->name('akun.import.template');
        Route::post('/akun/impor/pratinjau', [StudentAccountController::class, 'previewImport'])->name('akun.import.preview');
        Route::get('/akun/impor/pratinjau', [StudentAccountController::class, 'showImportPreview'])->name('akun.import.preview.show');
        Route::post('/akun/impor/konfirmasi', [StudentAccountController::class, 'confirmImport'])->name('akun.import.confirm');
        Route::get('/akun/impor/unduh-kredensial', [StudentAccountController::class, 'downloadImportCredentials'])->name('akun.import.credentials');

        Route::patch('/akun/status-massal', [StudentAccountController::class, 'bulkUpdateStatus'])->name('akun.bulk-status');

        Route::get('/akun/{user}/edit', [StudentAccountController::class, 'edit'])->name('akun.edit');
        Route::put('/akun/{user}', [StudentAccountController::class, 'update'])->name('akun.update');
        Route::patch('/akun/{user}/jadikan-sekretaris', [StudentAccountController::class, 'appointSecretary'])->name('akun.appoint-secretary');
        Route::patch('/akun/{user}/cabut-sekretaris', [StudentAccountController::class, 'revokeSecretary'])->name('akun.revoke-secretary');
        Route::patch('/akun/{user}/reset-kata-sandi', [StudentAccountController::class, 'resetPassword'])->name('akun.reset-password');
        Route::patch('/akun/{user}/toggle-status', [StudentAccountController::class, 'toggleStatus'])->name('akun.toggle-status');
        Route::delete('/akun/{user}', [StudentAccountController::class, 'destroy'])->name('akun.destroy');

        // Data Master Rombel, Rayon & Tahun Ajaran (US-03) — rute statis sebelum parameter {rombel}
        Route::get('/rombel', [RombelController::class, 'index'])->name('rombel.index');
        Route::get('/rombel/pindah-massal', [RombelController::class, 'bulkMoveForm'])->name('rombel.bulk-move.form');
        Route::post('/rombel/pindah-massal', [RombelController::class, 'bulkMove'])->name('rombel.bulk-move');
        Route::post('/rombel', [RombelController::class, 'store'])->name('rombel.store');
        Route::put('/rombel/{rombel}', [RombelController::class, 'update'])->name('rombel.update');
        Route::patch('/rombel/{rombel}/status', [RombelController::class, 'toggleStatus'])->name('rombel.toggle-status');
        Route::delete('/rombel/{rombel}', [RombelController::class, 'destroy'])->name('rombel.destroy');

        Route::get('/rayon', [RayonController::class, 'index'])->name('rayon.index');
        Route::post('/rayon', [RayonController::class, 'store'])->name('rayon.store');
        Route::put('/rayon/{rayon}', [RayonController::class, 'update'])->name('rayon.update');
        Route::delete('/rayon/{rayon}', [RayonController::class, 'destroy'])->name('rayon.destroy');

        // Pemeriksaan Pengajuan Bantuan (US-14)
        Route::get('/pengajuan-bantuan', [DonationRequestReviewController::class, 'index'])->name('pengajuan-bantuan.index');
        Route::get('/pengajuan-bantuan/{donationRequest}', [DonationRequestReviewController::class, 'show'])->name('pengajuan-bantuan.show');
        Route::post('/pengajuan-bantuan/{donationRequest}/teruskan', [DonationRequestReviewController::class, 'forward'])->name('pengajuan-bantuan.forward');
        Route::post('/pengajuan-bantuan/{donationRequest}/tolak', [DonationRequestReviewController::class, 'reject'])->name('pengajuan-bantuan.reject');

        // Pengelolaan Laporan Pengeluaran (US-16)
        Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('pengeluaran.index');
        Route::get('/pengeluaran/tambah', [ExpenseController::class, 'create'])->name('pengeluaran.create');
        Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('pengeluaran.store');
        Route::get('/pengeluaran/{expense}', [ExpenseController::class, 'show'])->name('pengeluaran.show');
        Route::get('/pengeluaran/{expense}/edit', [ExpenseController::class, 'edit'])->name('pengeluaran.edit');
        Route::put('/pengeluaran/{expense}', [ExpenseController::class, 'update'])->name('pengeluaran.update');
        Route::post('/pengeluaran/{expense}/ajukan', [ExpenseController::class, 'submit'])->name('pengeluaran.submit');
        Route::patch('/pengeluaran/{expense}/batalkan', [ExpenseController::class, 'cancel'])->name('pengeluaran.cancel');

        // Pengelolaan Campaign Fundraising (US-19)
        Route::get('/campaign', [CampaignManagementController::class, 'index'])->name('campaign.index');
        Route::get('/campaign/tambah', [CampaignManagementController::class, 'create'])->name('campaign.create');
        Route::post('/campaign', [CampaignManagementController::class, 'store'])->name('campaign.store');
        Route::get('/campaign/{fund}', [CampaignManagementController::class, 'show'])->name('campaign.show');
        Route::get('/campaign/{fund}/edit', [CampaignManagementController::class, 'edit'])->name('campaign.edit');
        Route::put('/campaign/{fund}', [CampaignManagementController::class, 'update'])->name('campaign.update');
        Route::post('/campaign/{fund}/ajukan', [CampaignManagementController::class, 'submit'])->name('campaign.submit');
        Route::post('/campaign/{fund}/tutup', [CampaignManagementController::class, 'close'])->name('campaign.close');
        Route::post('/campaign/{fund}/batalkan', [CampaignManagementController::class, 'cancel'])->name('campaign.cancel');
    });

Route::prefix('kepala-sekolah')
    ->name('kepala-sekolah.')
    ->middleware(['isLoggedIn', 'role:kepala_sekolah'])
    ->group(function (): void {
        Route::get('/persetujuan', [ApprovalController::class, 'index'])->name('persetujuan.index');
        Route::get('/persetujuan/bantuan/{donationRequest}', [ApprovalController::class, 'showDonationRequest'])->name('persetujuan.bantuan.show');
        Route::post('/persetujuan/bantuan/{donationRequest}/setujui', [ApprovalController::class, 'approveDonationRequest'])->name('persetujuan.bantuan.approve');
        Route::post('/persetujuan/bantuan/{donationRequest}/tolak', [ApprovalController::class, 'rejectDonationRequest'])->name('persetujuan.bantuan.reject');
        Route::get('/persetujuan/pengeluaran/{expense}', [ApprovalController::class, 'showExpense'])->name('persetujuan.pengeluaran.show');
        Route::post('/persetujuan/pengeluaran/{expense}/setujui', [ApprovalController::class, 'approveExpense'])->name('persetujuan.pengeluaran.approve');
        Route::post('/persetujuan/pengeluaran/{expense}/tolak', [ApprovalController::class, 'rejectExpense'])->name('persetujuan.pengeluaran.reject');
        Route::get('/persetujuan/campaign/{fund}', [ApprovalController::class, 'showCampaign'])->name('persetujuan.campaign.show');
        Route::post('/persetujuan/campaign/{fund}/setujui', [ApprovalController::class, 'approveCampaign'])->name('persetujuan.campaign.approve');
        Route::post('/persetujuan/campaign/{fund}/tolak', [ApprovalController::class, 'rejectCampaign'])->name('persetujuan.campaign.reject');
    });

// Zona Gamifikasi Lintas Peran Login (US-24)
Route::middleware(['isLoggedIn'])->group(function (): void {
    Route::get('/gamifikasi', [GamificationController::class, 'index'])->name('gamifikasi.index');
});

// Zona Pusat Notifikasi (Guru PJ, Kepala Sekolah, Sekretaris — US-25)
Route::middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah,sekretaris'])->group(function (): void {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/ringkasan', [NotificationController::class, 'summary'])->name('notifikasi.summary');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifikasi.read-all');
    Route::get('/notifikasi/{notification}/buka', [NotificationController::class, 'open'])->name('notifikasi.open');
});

// Zona Laporan & Ekspor Excel Lintas Peran (Guru PJ & Kepala Sekolah — US-12 & US-18)
Route::middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah'])->group(function (): void {
    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/ekspor', [ReportController::class, 'export'])->name('laporan.export');
    Route::get('/pengeluaran/{expense}/nota-pdf', [ExpenseController::class, 'downloadReceiptPdf'])->name('pengeluaran.nota-pdf');
});

// Dokumen Pengajuan Bantuan Private Terautentikasi (US-14)
Route::middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah,siswa,sekretaris'])->group(function (): void {
    Route::get('/pengajuan-bantuan/{donationRequest}/dokumen', [DonationRequestReviewController::class, 'document'])->name('bantuan.document');
});
