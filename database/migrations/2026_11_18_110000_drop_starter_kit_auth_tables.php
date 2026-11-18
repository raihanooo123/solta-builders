<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the Fortify passkey table and two-factor columns left behind by the
 * starter kit on databases created before Fortify was removed. On a fresh
 * install none of these exist and this migration does nothing.
 *
 * Admin two-factor authentication, if enabled later, belongs to Filament and
 * uses its own columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('passkeys');

        $columns = array_values(array_filter(
            ['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'],
            fn (string $column): bool => Schema::hasColumn('users', $column),
        ));

        if ($columns !== []) {
            Schema::table('users', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    /**
     * Not reversible: Fortify is no longer installed.
     */
    public function down(): void
    {
        //
    }
};
