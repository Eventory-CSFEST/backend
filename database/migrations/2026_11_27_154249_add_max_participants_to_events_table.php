<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('events', 'end_date')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dateTime('end_date')->nullable()->after('event_date');
            });
        }

        if (!Schema::hasColumn('events', 'max_participants')) {
            Schema::table('events', function (Blueprint $table) {
                $table->unsignedInteger('max_participants')->nullable()->after('end_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'max_participants')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('max_participants');
            });
        }
    }
};