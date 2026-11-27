<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAnnouncement;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ParticipantController extends Controller
{
    private function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371000; // Meter

        $lat1 = deg2rad($lat1);
        $lat2 = deg2rad($lat2);

        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLon = deg2rad($lon2 - $lon1);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1)
            * cos($lat2)
            * sin($deltaLon / 2) ** 2;

        $c = 2 * atan2(
            sqrt($a),
            sqrt(1 - $a)
        );

        return $earthRadius * $c;
    }
    // CREATE: User daftar suatu acara
    public function registerEvent(Request $request, $eventId)
    {
        $event = Event::withCount('participants')->findOrFail($eventId);

        if ($event->status === 'berakhir') {
            return response()->json(['message' => 'Pendaftaran ditutup, acara sudah berakhir.'], 400);
        }

        $exists = Participant::where('event_id', $eventId)
            ->where('user_id', $request->user()->id)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Anda sudah terdaftar di acara ini.'], 409);
        }

        if ($event->max_participants !== null && $event->participants_count >= $event->max_participants) {
            return response()->json([
                'message' => 'Kuota peserta untuk acara ini sudah penuh (' . $event->max_participants . ' peserta).'
            ], 400);
        }

        $participant = Participant::create([
            'event_id' => $eventId,
            'user_id' => $request->user()->id,
            'ticket_code' => 'EVT-' . strtoupper(Str::random(8)),
        ]);

        return response()->json([
            'message' => 'Berhasil mendaftar acara',
            'data' => $participant
        ], 201);
    }

    // READ: Cek apakah user yang login sudah terdaftar di acara tertentu + pengumuman acara
    public function checkRegistration(Request $request, $eventId)
    {
        $participant = Participant::where('event_id', $eventId)
            ->where('user_id', $request->user()->id)
            ->first();

        $announcements = [];
        if ($participant) {
            $allowedTargets = ['all', $participant->is_attended ? 'attended' : 'unattended'];
            $announcements = EventAnnouncement::where('event_id', $eventId)
                ->whereIn('target', $allowedTargets)
                ->latest()
                ->get();
        }

        return response()->json([
            'is_registered' => (bool) $participant,
            'data' => $participant,
            'announcements' => $announcements,
        ]);
    }

    // READ: List semua peserta yang mendaftar (Admin)
    public function listRegistered($eventId)
    {
        $participants = Participant::with('user:id,name,nim,email')
            ->where('event_id', $eventId)
            ->latest()
            ->get();

        return response()->json(['data' => $participants]);
    }

    // READ: List peserta yang sudah absen (Admin)
    public function listAttended($eventId)
    {
        $attended = Participant::with('user:id,name,nim,email')
            ->where('event_id', $eventId)
            ->where('is_attended', true)
            ->orderBy('attended_at', 'desc')
            ->get();

        return response()->json(['data' => $attended]);
    }

    // REDIRECT / SCAN QR: Presensi peserta via QR Code acara
    public function attendViaQr(Request $request, $qrToken)
    {
        $event = Event::where('qr_token', $qrToken)->first();

        if (!$event) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code tidak valid atau acara tidak ditemukan.'
            ], 404);
        }

        // Validasi status acara
        if ($event->status !== 'berlangsung') {
            return response()->json([
                'success' => false,
                'message' => 'Presensi gagal. Acara belum dimulai atau sudah berakhir.',
                'event_status' => $event->status
            ], 400);
        }

        // Validasi peserta terdaftar
        $participant = Participant::where('event_id', $event->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$participant) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum terdaftar sebagai peserta acara ini.'
            ], 403);
        }

        // Jika sudah presensi, tidak perlu validasi lokasi ulang
        if ($participant->is_attended) {
            return response()->json([
                'success' => true,
                'already_attended' => true,
                'message' => 'Anda sudah melakukan presensi sebelumnya.',
                'attended_at' => $participant->attended_at,
                'data' => $participant
            ]);
        }

        /*
    |--------------------------------------------------------------------------
    | Validasi lokasi khusus event on-site
    |--------------------------------------------------------------------------
    */
        $participantLocation = null;
        $distance = null;

        if ($event->type === 'on-site') {

            // Pastikan lokasi acara sudah dikonfigurasi
            if (
                $event->latitude === null ||
                $event->longitude === null ||
                $event->attendance_radius === null
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lokasi presensi acara belum dikonfigurasi oleh admin.'
                ], 422);
            }

            // Validasi koordinat peserta dari frontend
            $location = $request->validate([
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
            ]);

            $participantLocation = [
                'latitude' => (float) $location['latitude'],
                'longitude' => (float) $location['longitude'],
            ];

            // Hitung jarak peserta ke lokasi acara
            $distance = $this->calculateDistance(
                (float) $event->latitude,
                (float) $event->longitude,
                $participantLocation['latitude'],
                $participantLocation['longitude']
            );

            // Tolak presensi jika berada di luar radius
            if ($distance > (float) $event->attendance_radius) {
                return response()->json([
                    'success' => false,
                    'message' => sprintf(
                        'Presensi ditolak. Anda berada %.0f meter dari lokasi acara, sedangkan radius presensi maksimal %.0f meter.',
                        $distance,
                        $event->attendance_radius
                    ),
                    'distance' => round($distance, 2),
                    'attendance_radius' => (int) $event->attendance_radius,
                ], 403);
            }
        }

        /*
    |--------------------------------------------------------------------------
    | Buat nomor sertifikat
    |--------------------------------------------------------------------------
    */
        $certNumber = $event->has_certificate
            ? 'CERT/' . date('Y') . '/' . $event->id . '/' . strtoupper(Str::random(6))
            : null;

        /*
    |--------------------------------------------------------------------------
    | Simpan presensi
    |--------------------------------------------------------------------------
    */
        $participant->update([
            'is_attended' => true,
            'attended_at' => now(),
            'certificate_number' => $certNumber,

            // Simpan lokasi peserta jika event on-site
            'attendance_latitude' => $participantLocation['latitude'] ?? null,
            'attendance_longitude' => $participantLocation['longitude'] ?? null,
            'attendance_distance' => $distance !== null
                ? round($distance, 2)
                : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Presensi berhasil dicatat!',
            'event' => $event->title,
            'distance' => $distance !== null
                ? round($distance, 2)
                : null,
            'data' => $participant->fresh()
        ]);
    }

    // ADMIN: Presensi manual oleh admin (fallback jika scan QR bermasalah)
    public function markAttendedByAdmin($eventId, $participantId)
    {
        $event = Event::findOrFail($eventId);
        $participant = Participant::with('user')
            ->where('event_id', $eventId)
            ->where('id', $participantId)
            ->firstOrFail();

        $certNumber = $participant->certificate_number;
        if ($event->has_certificate && !$certNumber) {
            $certNumber = 'CERT/' . date('Y') . '/' . $event->id . '/' . strtoupper(Str::random(6));
        }

        $participant->update([
            'is_attended' => true,
            'attended_at' => $participant->attended_at ?? now(),
            'certificate_number' => $certNumber,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kehadiran ' . ($participant->user?->name ?? 'peserta') . ' berhasil dicatat.',
            'data' => $participant->fresh('user')
        ]);
    }

    // ADMIN: Terbitkan nomor sertifikat & kirim notifikasi email ke peserta
    public function issueOrSendCertificateByAdmin($eventId, $participantId)
    {
        $event = Event::findOrFail($eventId);

        if (!$event->has_certificate) {
            return response()->json([
                'success' => false,
                'message' => 'Aktifkan terlebih dahulu opsi Sertifikat Kepesertaan pada pengaturan acara.'
            ], 400);
        }

        $participant = Participant::with('user')
            ->where('event_id', $eventId)
            ->where('id', $participantId)
            ->firstOrFail();

        $certNumber = $participant->certificate_number
            ?: 'CERT/' . date('Y') . '/' . $event->id . '/' . strtoupper(Str::random(6));

        $participant->update([
            'is_attended' => true,
            'attended_at' => $participant->attended_at ?? now(),
            'certificate_number' => $certNumber,
        ]);

        $user = $participant->user;
        $emailSent = false;

        if ($user && $user->email) {
            try {
                $body = "Halo {$user->name},\n\n"
                    . "Selamat! Sertifikat kepesertaan Anda untuk acara \"{$event->title}\" telah diterbitkan.\n\n"
                    . "Nomor Sertifikat : {$certNumber}\n"
                    . "Kode Tiket       : {$participant->ticket_code}\n\n"
                    . "Silakan login ke portal Eventory pada menu Sertifikat Digital untuk mengunduh atau mencetak sertifikat Anda.\n\n"
                    . "Salam hangat,\nPanitia Eventory";

                Mail::raw($body, function ($msg) use ($user, $event) {
                    $msg->to($user->email, $user->name)
                        ->subject("Sertifikat Kepesertaan: {$event->title}");
                });
                $emailSent = true;
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email sertifikat: ' . $e->getMessage());
            }
        }

        $mailer = config('mail.default');
        $note = $mailer === 'log'
            ? ' (Mode MAIL_MAILER=log aktif: salinan email tersimpan di storage/logs/laravel.log)'
            : ($emailSent ? ' dan notifikasi email telah dikirim ke ' . $user->email : '');

        return response()->json([
            'success' => true,
            'message' => "Sertifikat ({$certNumber}) siap di akun peserta{$note}.",
            'data' => $participant->fresh('user')
        ]);
    }

    // ADMIN: Simpan pengumuman ke database & kirim email ke peserta terdaftar
    public function broadcastToParticipants(Request $request, $eventId)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'target' => 'nullable|in:all,attended,unattended',
        ]);

        $event = Event::findOrFail($eventId);
        $target = $validated['target'] ?? 'all';

        $query = Participant::with('user')->where('event_id', $eventId);

        if ($target === 'attended') {
            $query->where('is_attended', true);
        } elseif ($target === 'unattended') {
            $query->where('is_attended', false);
        }

        $participants = $query->get();

        if ($participants->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada peserta pada kategori target yang dipilih.'
            ], 400);
        }

        EventAnnouncement::create([
            'event_id' => $event->id,
            'created_by' => $request->user()->id,
            'target' => $target,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
        ]);

        $sentCount = 0;
        foreach ($participants as $p) {
            if (!$p->user || !$p->user->email) {
                continue;
            }

            try {
                $fullMessage = "Halo {$p->user->name},\n\n"
                    . $validated['message'] . "\n\n"
                    . "---\n"
                    . "Acara      : {$event->title}\n"
                    . "Kode Tiket : {$p->ticket_code}\n"
                    . "Lokasi/Link: {$event->location_or_link}\n"
                    . "Dikirim melalui Eventory Smart Campus Platform";

                Mail::raw($fullMessage, function ($mail) use ($p, $validated, $event) {
                    $mail->to($p->user->email, $p->user->name)
                        ->subject("[{$event->title}] {$validated['subject']}");
                });
                $sentCount++;
            } catch (\Throwable $e) {
                Log::warning("Gagal broadcast ke {$p->user->email}: " . $e->getMessage());
            }
        }

        $mailerNote = config('mail.default') === 'log'
            ? ' (salinan email tercatat di storage/logs/laravel.log karena MAIL_MAILER=log)'
            : '';

        return response()->json([
            'success' => true,
            'message' => "Pengumuman berhasil diterbitkan di portal peserta dan diproses untuk {$sentCount} email{$mailerNote}."
        ]);
    }
    // ADMIN: Ambil riwayat pengumuman pada suatu acara
    public function listAnnouncements($eventId)
    {
        Event::findOrFail($eventId);

        $announcements = EventAnnouncement::with('creator:id,name')
            ->where('event_id', $eventId)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $announcements,
        ]);
    }

    // ADMIN: Edit isi / target pengumuman yang sudah diterbitkan
    public function updateAnnouncement(Request $request, $eventId, $announcementId)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'target' => 'nullable|in:all,attended,unattended',
        ]);

        $announcement = EventAnnouncement::where('event_id', $eventId)
            ->where('id', $announcementId)
            ->firstOrFail();

        $announcement->update([
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'target' => $validated['target'] ?? $announcement->target,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil diperbarui.',
            'data' => $announcement->fresh('creator:id,name'),
        ]);
    }

    // ADMIN: Hapus pengumuman (otomatis hilang dari dashboard & detail acara user)
    public function deleteAnnouncement($eventId, $announcementId)
    {
        $announcement = EventAnnouncement::where('event_id', $eventId)
            ->where('id', $announcementId)
            ->firstOrFail();

        $announcement->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil dihapus.',
        ]);
    }

    // READ: Semua pengumuman dari acara yang diikuti oleh user yang sedang login
    public function myAnnouncements(Request $request)
    {
        $participations = Participant::where('user_id', $request->user()->id)->get();

        if ($participations->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $announcements = EventAnnouncement::with('event:id,title,type,location_or_link,event_date')
            ->whereIn('event_id', $participations->pluck('event_id'))
            ->latest()
            ->get()
            ->filter(function ($ann) use ($participations) {
                $p = $participations->firstWhere('event_id', $ann->event_id);
                if (!$p) {
                    return false;
                }
                if ($ann->target === 'attended') {
                    return (bool) $p->is_attended;
                }
                if ($ann->target === 'unattended') {
                    return !$p->is_attended;
                }
                return true;
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $announcements,
        ]);
    }

    // READ: Data Sertifikat User (Jika sudah hadir & acara punya sertifikat)
    public function getCertificate(Request $request, $eventId)
    {
        $participant = Participant::with(['event', 'user'])
            ->where('event_id', $eventId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (!$participant->event->has_certificate) {
            return response()->json([
                'success' => false,
                'message' => 'Acara ini tidak menyediakan sertifikat.'
            ], 400);
        }

        if (!$participant->is_attended) {
            return response()->json([
                'success' => false,
                'message' => 'Sertifikat tidak tersedia karena Anda belum melakukan presensi.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'certificate_number' => $participant->certificate_number,
            'participant_name' => $participant->user->name,
            'nim' => $participant->user->nim,
            'attended_at' => $participant->attended_at,
            'event_title' => $participant->event->title,
            'event_date' => $participant->event->event_date,
            'template_url' => $participant->event->certificate_template
                ? asset('storage/' . $participant->event->certificate_template)
                : null,
        ]);
    }

    // DELETE: User membatalkan pendaftaran sendiri (tidak jadi ikut acara)
    public function cancelRegistration(Request $request, $eventId)
    {
        $participant = Participant::where('event_id', $eventId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($participant->is_attended) {
            return response()->json(['message' => 'Tidak dapat membatalkan karena sudah melakukan presensi.'], 400);
        }

        $participant->delete();

        return response()->json(['message' => 'Pendaftaran acara berhasil dibatalkan.']);
    }

    // DELETE: Admin menghapus peserta dari acara
    public function removeParticipantByAdmin($eventId, $participantId)
    {
        $participant = Participant::where('event_id', $eventId)
            ->where('id', $participantId)
            ->firstOrFail();

        $participant->delete();

        return response()->json(['message' => 'Peserta berhasil dihapus oleh Admin.']);
    }

    // READ: List semua acara yang diikuti oleh user yang sedang login
    public function myEvents(Request $request)
    {
        $participations = Participant::with('event')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('attended_at')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $participations
        ]);
    }
}
