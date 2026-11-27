# Eventory — Backend API (Smart Campus Event Management Platform)

Layanan RESTful API untuk **Eventory**, platform manajemen acara kampus yang menangani autentikasi pengguna, pengelolaan acara dan kuota peserta, pendaftaran dan presensi berbasis QR token, penerbitan nomor sertifikat, broadcast serta manajemen pengumuman acara, dan administrasi akun pengguna.

## Tech Stack

- **Framework:** Laravel (PHP)
- **Autentikasi API:** Laravel Sanctum
- **Database:** MySQL
- **Utilitas & Layanan Inti:** Carbon, `Illuminate\Support\Str`, Mail Facade

## Endpoint Utama

- **Autentikasi:** `POST /api/register`, `POST /api/login`, `POST /api/logout`
- **Acara (Publik & Admin):**
  - `GET /api/events`, `GET /api/events/{id}`
  - `POST /api/events`, `POST /api/events/{id}`, `DELETE /api/events/{id}` *(Admin)*
- **Kepesertaan, Presensi & Sertifikat:**
  - `GET /api/my-events`, `POST /api/events/{id}/register`, `GET /api/events/{id}/check-registration`, `DELETE /api/events/{id}/cancel-registration`
  - `POST /api/attend/{qr_token}`, `GET /api/events/validate-qr/{token}`
  - `GET /api/events/{id}/certificate`
  - Endpoint admin peserta & sertifikat: `/api/events/{id}/participants`, `/api/events/{id}/attended`, `/api/events/{eventId}/participants/{participantId}/attend`, `/api/events/{eventId}/participants/{participantId}/certificate`, `/api/events/{eventId}/participants/{participantId}`
- **Pengumuman Acara:**
  - `GET /api/my-announcements` *(User login)*
  - `POST /api/events/{eventId}/broadcast`, `GET /api/events/{eventId}/announcements`, `PUT /api/events/{eventId}/announcements/{announcementId}`, `DELETE /api/events/{eventId}/announcements/{announcementId}` *(Admin)*
- **Manajemen Pengguna (Admin):**
  - `GET /api/admin/users`, `PATCH /api/admin/users/{id}/role`, `POST /api/admin/users/{id}/reset-password`, `DELETE /api/admin/users/{id}`

## Panduan Instalasi & Menjalankan Aplikasi

1. Masuk ke direktori backend:
   `cd backend`

2. Install dependensi PHP:
   `composer install`

3. Salin dan atur file `.env`:
   `cp .env.example .env`
   `php artisan key:generate`
   Sesuaikan konfigurasi database (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=eventory`, `DB_USERNAME=...`, `DB_PASSWORD=...`) serta pengaturan email (`MAIL_MAILER`).

4. Pastikan layanan MySQL aktif, lalu jalankan migrasi database:
   `php artisan migrate`

5. Jalankan server API lokal:
   `php artisan serve`
   API akan berjalan di `[http://127.0.0.1:8000](http://127.0.0.1:8000)` (dengan base path `/api`).

## Tautan Publikasi / Deployment

- **Website:** *(https://www.eventory.my.id/)*
