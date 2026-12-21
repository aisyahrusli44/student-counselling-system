<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class Appointment extends Model
{
    protected $fillable = [
        'user_id',
        'preferred_date',
        'preferred_time',
        'purpose',
        'status',
        'rejection_reason',
    ];
    
          /*Get the student who owns this appointment.*/
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /* Purposes offered on the booking form; anything else is a student's own "Other" text. */
    public const PURPOSES = [
        'Academic Issues',
        'Personal Issues',
        'Career Guidance',
        'Family Issues',
    ];

    /* History of this appointment, oldest step first. */
    public function logs(): HasMany
    {
        return $this->hasMany(AppointmentLog::class)->orderBy('created_at')->orderBy('id');
    }

    /* Record a step in the history, done by the logged-in user. */
    public function log(string $action, ?string $note = null): void
    {
        AppointmentLog::create([
            'appointment_id' => $this->id,
            'user_id' => Auth::id(),
            'action' => $action,
            'note' => $note,
        ]);
    }

    /* Shown to the student when a request is rejected automatically. */
    public const EXPIRED_REASON = 'Automatically rejected because the appointment date passed before the counselling office reviewed it. Please book another date.';

    /*
     * Reject every request that is still Pending after its appointment date
     * (from the next day onwards). Returns how many were rejected.
     */
    public static function rejectExpired(): int
    {
        $expiredIds = static::where('status', 'Pending')
            ->whereDate('preferred_date', '<', now('Asia/Kuala_Lumpur')->toDateString())
            ->pluck('id');

        $rejected = 0;
        foreach ($expiredIds as $id) {
            DB::transaction(function () use ($id, &$rejected) {
                // Check "Pending" again here, so two page loads at once can't record it twice
                $updated = static::whereKey($id)->where('status', 'Pending')->update([
                    'status' => 'Rejected',
                    'rejection_reason' => self::EXPIRED_REASON,
                ]);

                if ($updated === 1) {
                    AppointmentLog::create([
                        'appointment_id' => $id,
                        'user_id' => null, // done by the system, not a person
                        'action' => 'auto_rejected',
                        'note' => self::EXPIRED_REASON,
                    ]);
                    $rejected++;
                }
            });
        }

        return $rejected;
    }

    /* "10 Dec 2026, 2:30 PM" */
    public function whenText(): string
    {
        return Carbon::parse($this->preferred_date)->format('d M Y') . ', '
            . Carbon::parse($this->preferred_time)->format('g:i A');
    }

    /* Sort by date and time, earliest first. */
    public function scopeByDateTime(Builder $query): Builder
    {
        return $query->orderBy('preferred_date')->orderBy('preferred_time');
    }

    /*
     * The $limit appointments closest to today, shown earliest first:
     * upcoming ones first, topped up with the most recent past ones.
     * $appointments must already be sorted earliest first.
     */
    public static function nearestToToday(Collection $appointments, int $limit = 5): Collection
    {
        $today = now('Asia/Kuala_Lumpur')->toDateString();
        [$upcoming, $past] = $appointments->partition(fn ($a) => (string) $a->preferred_date >= $today);

        $upcoming = $upcoming->take($limit);
        $pastNeeded = $limit - $upcoming->count();

        return $past->slice(max(0, $past->count() - $pastNeeded))
            ->concat($upcoming)
            ->values();
    }

    /* Short purpose for overviews: a custom purpose shows as "Others". */
    protected function purposeLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => in_array($this->purpose, self::PURPOSES, true) ? $this->purpose : 'Others',
        );
    }

    /* Always show the purpose with a capital first letter,*/
    protected function purpose(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Str::ucfirst(trim($value)),
            set: fn (?string $value) => $value === null ? null : Str::ucfirst(trim($value)),
        );
    }
}
