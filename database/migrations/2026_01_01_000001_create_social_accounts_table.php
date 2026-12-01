<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Why a separate `social_accounts` table instead of `google_id` / `apple_id` columns on `users`?
     * 1. One user can link MULTIPLE providers (e.g., Google + Apple + Facebook) to the same account.
     * 2. Adding a new OAuth provider later doesn't require altering the `users` table.
     * 3. Each linked provider can store its own provider-specific email and avatar URL.
     */
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();

            // `foreignId()->constrained()->cascadeOnDelete()` creates an indexed `user_id`
            // foreign key referencing `users.id`. If a user is deleted, all of their linked
            // social accounts are automatically deleted too (no orphaned rows).
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Provider slug, e.g. 'google', 'facebook', or 'apple'.
            $table->string('provider');

            // The unique user identifier issued by that provider (e.g. Google's `sub` claim).
            // Never rely on email alone for OAuth identity, because users can change emails!
            $table->string('provider_user_id');

            // Email and avatar returned by the provider at login time (both optional;
            // Apple, for example, only sends email/name on the very first authorization).
            $table->string('provider_email')->nullable();
            $table->string('avatar')->nullable();

            $table->timestamps();

            // Composite unique index: guarantees a given (provider, provider_user_id) pair
            // can only ever belong to one local user, and makes lookups super fast.
            $table->unique(['provider', 'provider_user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
