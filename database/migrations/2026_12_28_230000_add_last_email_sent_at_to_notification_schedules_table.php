<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_schedules', function (Blueprint $table): void {
            $table->timestamp('last_email_sent_at')->nullable()->after('last_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('notification_schedules', function (Blueprint $table): void {
            $table->dropColumn('last_email_sent_at');
        });
    }
};
