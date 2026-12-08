<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/* One step in an appointment's history (requested, edited, approved, rejected, cancelled). */
class AppointmentLog extends Model
{
    public const LABELS = [
        'requested' => 'Request submitted',
        'edited'    => 'Request edited',
        'approved'  => 'Approved',
        'rejected'  => 'Rejected',
        'cancelled' => 'Cancelled by student',
    ];

    protected $fillable = [
        'appointment_id',
        'user_id',
        'action',
        'note',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /* The student or admin who did this step. */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? ucfirst($this->action);
    }

    /* "Fatimah Yusof (student)", "Administrator (admin)", or "Admin" when not recorded. */
    public function actorName(): string
    {
        if (! $this->actor) {
            return 'Admin';
        }

        return $this->actor->name . ' (' . ($this->actor->role === 'admin' ? 'admin' : 'student') . ')';
    }
}
