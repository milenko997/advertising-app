<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Email verification is being switched on. Accounts created before this point
 * never received a verification email, so they are treated as verified;
 * otherwise every existing user would suddenly be locked out of posting ads.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Irreversible: we cannot tell which rows were backfilled.
    }
};
