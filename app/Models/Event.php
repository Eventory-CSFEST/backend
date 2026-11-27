<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'type',
        'location_or_link',
        'event_date',
        'end_date',
        'max_participants',
        'thumbnail',
        'qr_token',
        'has_certificate',
        'certificate_template',
        'latitude',
        'longitude',
        'attendance_radius',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'end_date' => 'datetime',
        'max_participants' => 'integer',
        'has_certificate' => 'boolean',
    ];

    protected $appends = ['status'];

    public function getStatusAttribute(): string
    {
        if (array_key_exists('status', $this->attributes) && $this->attributes['status']) {
            return $this->attributes['status'];
        }

        if (empty($this->event_date) || empty($this->end_date)) {
            return 'akan_datang';
        }

        $now = now();
        $start = Carbon::parse($this->event_date);
        $end = Carbon::parse($this->end_date);

        if ($now->lt($start)) {
            return 'akan_datang';
        }

        if ($now->lt($end)) {
            return 'berlangsung';
        }

        return 'berakhir';
    }

    public function participants()
    {
        return $this->hasMany(Participant::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
