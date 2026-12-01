<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * The User model represents an authenticated person in our application.
 *
 * Notice how Laravel 13 uses PHP 8 attributes (`#[Fillable]` and `#[Hidden]`):
 * - `#[Fillable]` is a mass-assignment allowlist: only these columns can be set via
 *   `User::create([...])` or `$user->update([...])`, protecting against mass-assignment bugs.
 * - `#[Hidden]` prevents sensitive fields like `password` and `remember_token` from leaking
 *   if the model is ever serialized to JSON (e.g. in API responses or logs).
 */
#[Fillable(['name', 'email', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * The `'hashed'` cast automatically hashes any plain-text password assigned to
     * `$user->password` using bcrypt/argon2, so we never accidentally store plain text.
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

    /**
     * One-to-Many relationship: a User can have many linked SocialAccount records
     * (e.g. one for Google, one for Apple, one for Facebook).
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * Check whether this user has a local password set.
     *
     * OAuth-only users have `password === null`. We use this helper in the UI
     * and in `SocialAuthController::unlink()` to prevent locking a user out of
     * their account if they try to unlink their last remaining sign-in method.
     */
    public function hasPassword(): bool
    {
        return ! empty($this->password);
    }

    /**
     * Return a simple list of linked OAuth provider slugs for this user,
     * e.g. `['google', 'apple']`.
     *
     * @return array<int, string>
     */
    public function connectedProviders(): array
    {
        return $this->socialAccounts()
            ->pluck('provider')
            ->all();
    }
}
