<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional second role so one account can cover two desks
 * (e.g. Confidential Complaint Handler + Ethics Officer).
 * Only administrators may assign roles via user administration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('secondary_role_id')
                ->nullable()
                ->after('role_id')
                ->constrained('roles')
                ->nullOnDelete();

            $table->index('secondary_role_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('secondary_role_id');
        });
    }
};
