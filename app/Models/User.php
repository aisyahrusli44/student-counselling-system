<?php
namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Appointment;

#[Fillable(['name', 'student_id', 'email', 'phone', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    /*
     * Save names with a capital first letter on every word, whatever the
     * student typed: "sITI aisyah  binti rusli" => "Siti Aisyah Binti Rusli".
     * Only changes how a name is saved (register / profile), not existing names.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null
                ? null
                : mb_convert_case(preg_replace('/\s+/u', ' ', trim($value)), MB_CASE_TITLE, 'UTF-8'),
        );
    }

    /* Malaysian mobile number, saved as digits only: 01X followed by 7-8 digits. */
    public const PHONE_RULE = 'regex:/^01\d{8,9}$/';

    /* "+60 12-345 6789" / "012 345 6789" => "0123456789" (validate the result with PHONE_RULE). */
    public static function normalizePhone(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (str_starts_with($digits, '60')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits === '' ? null : $digits;
    }

    /* Phone for display: "0123456789" => "012-345 6789". */
    protected function phoneDisplay(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->phone
                ? substr($this->phone, 0, 3) . '-' . substr($this->phone, 3, -4) . ' ' . substr($this->phone, -4)
                : null,
        );
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
