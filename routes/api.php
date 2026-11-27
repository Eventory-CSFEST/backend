<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ParticipantController;
use Illuminate\Support\Facades\Route;

// Public Routes (Tanpa Login)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);

// Protected Routes (Harus Login - User & Admin)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard User: Daftar acara & pengumuman untuk user
    Route::get('/my-events', [ParticipantController::class, 'myEvents']);
    Route::get('/my-announcements', [ParticipantController::class, 'myAnnouncements']);

    // Fitur User: Pendaftaran, Cek Status, Batal, Sertifikat
    Route::post('/events/{id}/register', [ParticipantController::class, 'registerEvent']);
    Route::get('/events/{id}/check-registration', [ParticipantController::class, 'checkRegistration']);
    Route::delete('/events/{id}/cancel-registration', [ParticipantController::class, 'cancelRegistration']);
    Route::get('/events/{id}/certificate', [ParticipantController::class, 'getCertificate']);
    Route::get('/events/validate-qr/{token}', [
        EventController::class,
        'validateQrForAttendance',
    ]);

    // Presensi QR
    Route::post('/attend/{qr_token}', [ParticipantController::class, 'attendViaQr']);

    // Fitur Khusus Admin
    Route::middleware('admin')->group(function () {
        // CRUD Acara
        Route::post('/events', [EventController::class, 'store']);
        Route::post('/events/{id}', [EventController::class, 'update']);
        Route::delete('/events/{id}', [EventController::class, 'destroy']);

        // Kelola Peserta, Presensi Manual, Sertifikat, & Broadcast Pengumuman
        Route::get('/events/{id}/participants', [ParticipantController::class, 'listRegistered']);
        Route::get('/events/{id}/attended', [ParticipantController::class, 'listAttended']);
        Route::post('/events/{eventId}/participants/{participantId}/attend', [ParticipantController::class, 'markAttendedByAdmin']);
        Route::post('/events/{eventId}/participants/{participantId}/certificate', [ParticipantController::class, 'issueOrSendCertificateByAdmin']);
        Route::post('/events/{eventId}/broadcast', [ParticipantController::class, 'broadcastToParticipants']);
        Route::get('/events/{eventId}/announcements', [ParticipantController::class, 'listAnnouncements']);
        Route::put('/events/{eventId}/announcements/{announcementId}', [ParticipantController::class, 'updateAnnouncement']);
        Route::delete('/events/{eventId}/announcements/{announcementId}', [ParticipantController::class, 'deleteAnnouncement']);
        Route::delete('/events/{eventId}/participants/{participantId}', [ParticipantController::class, 'removeParticipantByAdmin']);

        // Manajemen Akun Pengguna
        Route::get('/admin/users', [AdminUserController::class, 'index']);
        Route::patch('/admin/users/{id}/role', [AdminUserController::class, 'updateRole']);
        Route::post('/admin/users/{id}/reset-password', [AdminUserController::class, 'resetPassword']);
        Route::delete('/admin/users/{id}', [AdminUserController::class, 'destroy']);
    });
});