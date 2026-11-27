<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    /**
     * Menghitung status event berdasarkan tanggal.
     * Status hanya ditambahkan ke response, bukan disimpan ke database.
     */
    private function calculateStatus(Event $event): Event
    {
        $now = now();
        $start = Carbon::parse($event->event_date);
        $end = Carbon::parse($event->end_date);

        if ($now->lt($start)) {
            $status = 'akan_datang';
        } elseif ($now->lt($end)) {
            $status = 'berlangsung';
        } else {
            $status = 'berakhir';
        }

        $event->setAttribute('status', $status);

        return $event;
    }

    public function validateQrForAttendance(string $token)
    {
        $event = Event::where('qr_token', $token)->first();

        // 1. Validasi QR
        if (!$event) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code tidak valid atau acara tidak ditemukan.',
            ], 404);
        }

        // 2. Validasi peserta terdaftar
        $user = Auth::user();

        $participant = $event->participants()
            ->where('user_id', $user->id)
            ->first();

        if (!$participant) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu belum terdaftar pada acara ini.',
            ], 403);
        }

        // 3. Validasi waktu acara
        $now = now();
        $start = Carbon::parse($event->event_date);
        $end = Carbon::parse($event->end_date);

        if ($now->lt($start) || $now->gte($end)) {
            return response()->json([
                'success' => false,
                'message' => 'Absensi hanya dapat dilakukan saat acara berlangsung.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'QR valid dan peserta terdaftar.',
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'type' => $event->type,
            ],
        ]);
    }

    /**
     * Helper relasi jumlah peserta terdaftar & sudah absen.
     */
    private function participantCounts(): array
    {
        return [
            'participants',
            'participants as attended_participants_count' => function ($query) {
                $query->where('is_attended', true);
            },
        ];
    }

    /**
     * Menampilkan seluruh event.
     */
    public function index(Request $request)
    {
        $query = Event::withCount($this->participantCounts())
            ->latest();

        $events = $query->get()
            ->map(fn($event) => $this->calculateStatus($event));

        if ($request->filled('status')) {
            $events = $events->filter(
                fn($event) => $event->status === $request->status
            )->values();
        }

        return response()->json([
            'success' => true,
            'data' => $events,
        ]);
    }

    /**
     * Menampilkan detail event.
     */
    public function show($id)
    {
        $event = Event::withCount($this->participantCounts())
            ->findOrFail($id);

        $this->calculateStatus($event);

        return response()->json([
            'success' => true,
            'data' => $event,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => ['required', Rule::in(['on-site', 'online'])],
            'location_or_link' => 'required|string|max:255',

            'event_date' => 'required|date',
            'end_date' => 'required|date|after:event_date',
            'max_participants' => 'nullable|integer|min:1',

            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',

            'has_certificate' => 'required|boolean',
            'certificate_template' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'latitude' => 'required_if:type,on-site|nullable|numeric|between:-90,90',
            'longitude' => 'required_if:type,on-site|nullable|numeric|between:-180,180',
            'attendance_radius' => 'required_if:type,on-site|nullable|integer|min:1|max:5000',
        ]);

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request
                ->file('thumbnail')
                ->store('events/thumbnails', 'public');
        }

        if ($request->hasFile('certificate_template')) {
            $validated['certificate_template'] = $request
                ->file('certificate_template')
                ->store('events/certificates', 'public');
        }

        $validated['created_by'] = auth()->id();
        $validated['qr_token'] = Str::uuid()->toString();

        $event = Event::create($validated);

        $event->loadCount($this->participantCounts());
        $this->calculateStatus($event);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dibuat.',
            'data' => $event,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'type' => ['sometimes', 'required', Rule::in(['on-site', 'online'])],
            'location_or_link' => 'sometimes|required|string|max:255',

            'event_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after:event_date',
            'max_participants' => 'nullable|integer|min:1',

            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',

            'has_certificate' => 'sometimes|required|boolean',
            'certificate_template' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'latitude' => 'required_if:type,on-site|nullable|numeric|between:-90,90',
            'longitude' => 'required_if:type,on-site|nullable|numeric|between:-180,180',
            'attendance_radius' => 'required_if:type,on-site|nullable|integer|min:1|max:5000',
        ]);

        $newStart = $validated['event_date'] ?? $event->event_date;
        $newEnd = $validated['end_date'] ?? $event->end_date;

        if (Carbon::parse($newEnd)->lte(Carbon::parse($newStart))) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal selesai harus setelah tanggal mulai.',
            ], 422);
        }

        if ($request->hasFile('thumbnail')) {
            if ($event->thumbnail) {
                Storage::disk('public')->delete($event->thumbnail);
            }

            $validated['thumbnail'] = $request
                ->file('thumbnail')
                ->store('events/thumbnails', 'public');
        }

        if ($request->hasFile('certificate_template')) {
            if ($event->certificate_template) {
                Storage::disk('public')->delete($event->certificate_template);
            }

            $validated['certificate_template'] = $request
                ->file('certificate_template')
                ->store('events/certificates', 'public');
        }

        $event->update($validated);

        $event->loadCount($this->participantCounts());
        $this->calculateStatus($event);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil diperbarui.',
            'data' => $event,
        ]);
    }

    /**
     * Menghapus event.
     */
    public function destroy($id)
    {
        $event = Event::findOrFail($id);

        if ($event->thumbnail) {
            Storage::disk('public')->delete($event->thumbnail);
        }

        if ($event->certificate_template) {
            Storage::disk('public')->delete($event->certificate_template);
        }

        $event->delete();

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dihapus.',
        ]);
    }
}
