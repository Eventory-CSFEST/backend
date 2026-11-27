<<<<<<< HEAD
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
=======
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
>>>>>>> 38073db05bf808771e1b290d3dbbf1ab12c397b3
