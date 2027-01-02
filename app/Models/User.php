<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['is_active' => true, 'must_change_password' => true];

    public function assignedClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'officer_id');
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function changePassword(#[\SensitiveParameter] string $password, bool $temporary, #[\SensitiveParameter] ?string $current = null): void
    {
        DB::transaction(function () use ($password, $temporary, $current): void {
            $account = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if ($current !== null) {
                if (! $account->is_active || ! Hash::check($current, $account->password)) {
                    throw ValidationException::withMessages(['current_password' => __('validation.current_password')]);
                }
                if (hash_equals($current, $password)) {
                    throw ValidationException::withMessages(['password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.']);
                }
            }
            $account->update(['password' => $password, 'must_change_password' => $temporary]);
            $account->revokeSessions();
            // Keep the request's guard bound to the hash committed by this change.
            $this->setRawAttributes($account->getAttributes(), true);
        });
    }

    public function revokeSessions(): void
    {
        DB::table('sessions')->where('user_id', $this->id)->delete();
    }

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
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }
}
