<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents a single third-party OAuth identity linked to a local User.
 *
 * Separating social identities into their own table lets one User link
 * Google, Apple, and Facebook simultaneously without modifying the `users` table.
 */
#[Fillable(['user_id', 'provider', 'provider_user_id', 'provider_email', 'avatar'])]
class SocialAccount extends Model
{
    /**
     * Inverse of `User::socialAccounts()`: each SocialAccount belongs to one User.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
