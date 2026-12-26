<?php

use App\Enums\RoleName;
use App\Http\Controllers\Admin\ArchiveController as AdminArchiveController;
use App\Http\Controllers\Admin\ArsipBemController as AdminArsipBemController;
use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\OrmawaAccountController as AdminOrmawaAccountController;
use App\Http\Controllers\Admin\SuratController as AdminSuratController;
use App\Http\Controllers\Admin\TemplateRuanganController as AdminTemplateRuanganController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Ormawa\SuratController as OrmawaSuratController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\SelfProfileController;
use Illuminate\Support\Facades\Route;

Route::controller(PublicPortalController::class)->group(function (): void {
    Route::get('/', 'home')->name('public.home');
    Route::get('/profil', 'profil')->name('public.profil');
    Route::get('/berita', 'berita')->name('public.berita.index');
    Route::get('/berita/{profil}', 'beritaShow')->name('public.berita.show');
    Route::get('/kalender', 'kalender')->name('public.kalender');
    Route::get('/layanan-esurat', 'layananEsurat')->name('public.layanan-esurat');
    Route::get('/template', 'template')->name('public.template.index');
    Route::get('/template/{info}/unduh', 'downloadTemplate')->name('public.template.download');
    Route::get('/media/konten/{profil}', 'media')->name('public.media.show');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active', 'role:' . RoleName::ADMIN->value . ',' . RoleName::ORMAWA->value])
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::post('/{tracking}/read', [NotificationController::class, 'markRead'])
            ->whereNumber('tracking')
            ->name('read');
    });

Route::middleware(['auth', 'active', 'role:' . RoleName::ADMIN->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminSuratController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil-akun', [SelfProfileController::class, 'edit'])->name('profil.edit');
        Route::patch('/profil-akun', [SelfProfileController::class, 'update'])->name('profil.update');
        Route::patch('/profil-akun/password', [SelfProfileController::class, 'updatePassword'])->name('profil.password');

        Route::get('/surat', [AdminSuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/{surat}', [AdminSuratController::class, 'show'])
            ->whereNumber('surat')
            ->name('surat.show');
        Route::post('/surat/{surat}/tinjau', [AdminSuratController::class, 'startReview'])
            ->whereNumber('surat')
            ->name('surat.tinjau');
        Route::post('/surat/{surat}/minta-revisi', [AdminSuratController::class, 'requestRevision'])
            ->whereNumber('surat')
            ->name('surat.minta-revisi');
        Route::post('/surat/{surat}/setujui', [AdminSuratController::class, 'approve'])
            ->whereNumber('surat')
            ->name('surat.setujui');
        Route::get('/surat/{surat}/dokumen/{version}', [AdminSuratController::class, 'document'])
            ->whereNumber(['surat', 'version'])
            ->name('surat.document');
        Route::get('/surat/{surat}/dokumen-tervalidasi', [AdminSuratController::class, 'approvedDocument'])
            ->whereNumber('surat')
            ->name('surat.approved-document');
        Route::get('/surat/{surat}/balasan', [AdminSuratController::class, 'downloadBalasan'])
            ->whereNumber('surat')
            ->name('surat.balasan');
        Route::patch('/surat/{surat}/arsipkan', [AdminSuratController::class, 'toggleArchive'])
            ->whereNumber('surat')
            ->name('surat.archive');

        Route::get('/arsip', [AdminArchiveController::class, 'index'])->name('arsip.index');
        Route::get('/arsip/ekspor-csv', [AdminArchiveController::class, 'exportCsv'])->name('arsip.export-csv');

        Route::get('/arsip-bem/create', [AdminArsipBemController::class, 'create'])->name('arsip-bem.create');
        Route::post('/arsip-bem', [AdminArsipBemController::class, 'store'])->name('arsip-bem.store');
        Route::get('/arsip-bem/{arsip}/unduh', [AdminArsipBemController::class, 'download'])
            ->whereNumber('arsip')
            ->name('arsip-bem.download');

        Route::controller(AdminOrmawaAccountController::class)->prefix('akun')->name('akun.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{user}/edit', 'edit')->name('edit');
            Route::put('/{user}', 'update')->name('update');
            Route::patch('/{user}/password', 'updatePassword')->name('password');
            Route::patch('/{user}/toggle-active', 'toggleActive')->name('toggle-active');
        });

        Route::get('/profil-kabinet', [AdminContentController::class, 'profilKabinet'])->name('konten.profil');
        Route::get('/berita', [AdminContentController::class, 'berita'])->name('konten.berita');
        Route::get('/kalender-proker', [AdminContentController::class, 'kalender'])->name('konten.kalender');

        Route::controller(AdminContentController::class)->prefix('konten')->name('konten.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{profil}/edit', 'edit')->name('edit');
            Route::put('/{profil}', 'update')->name('update');
            Route::patch('/{profil}/toggle-publish', 'togglePublish')->name('toggle-publish');
            Route::delete('/{profil}', 'destroy')->name('destroy');
            Route::get('/{profil}/media', 'media')->name('media');
        });

        Route::controller(AdminTemplateRuanganController::class)->prefix('template-ruangan')->name('template.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{info}/edit', 'edit')->name('edit');
            Route::put('/{info}', 'update')->name('update');
            Route::patch('/{info}/toggle-publish', 'togglePublish')->name('toggle-publish');
            Route::delete('/{info}', 'destroy')->name('destroy');
            Route::get('/{info}/unduh', 'download')->name('download');
        });
    });

Route::middleware(['auth', 'active', 'role:' . RoleName::ORMAWA->value])
    ->prefix('ormawa')
    ->name('ormawa.')
    ->group(function (): void {
        Route::get('/dashboard', [OrmawaSuratController::class, 'dashboard'])->name('dashboard');

        Route::get('/profil-akun', [SelfProfileController::class, 'edit'])->name('profil.edit');
        Route::patch('/profil-akun', [SelfProfileController::class, 'update'])->name('profil.update');
        Route::patch('/profil-akun/password', [SelfProfileController::class, 'updatePassword'])->name('profil.password');

        Route::get('/surat', [OrmawaSuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/create', [OrmawaSuratController::class, 'create'])->name('surat.create');
        Route::post('/surat', [OrmawaSuratController::class, 'store'])->name('surat.store');
        Route::get('/surat/{surat}', [OrmawaSuratController::class, 'show'])
            ->whereNumber('surat')
            ->name('surat.show');
        Route::get('/surat/{surat}/revisi', [OrmawaSuratController::class, 'reviseForm'])
            ->whereNumber('surat')
            ->name('surat.revise-form');
        Route::post('/surat/{surat}/revisi', [OrmawaSuratController::class, 'revise'])
            ->whereNumber('surat')
            ->name('surat.revise');
        Route::get('/surat/{surat}/dokumen/{version}', [OrmawaSuratController::class, 'document'])
            ->whereNumber(['surat', 'version'])
            ->name('surat.document');
        Route::get('/surat/{surat}/dokumen-tervalidasi', [OrmawaSuratController::class, 'approvedDocument'])
            ->whereNumber('surat')
            ->name('surat.approved-document');
        Route::get('/surat/{surat}/balasan', [OrmawaSuratController::class, 'downloadBalasan'])
            ->whereNumber('surat')
            ->name('surat.balasan');
    });
