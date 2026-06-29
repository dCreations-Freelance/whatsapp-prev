<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reminder_logs', function (Blueprint $table) {
            $table->string('provider')->default('whatsapp')->after('reminder_type')->index();
            $table->foreignId('message_id')
                ->nullable()
                ->after('provider_message_id')
                ->constrained('messages')
                ->nullOnDelete();
            $table->timestamp('responded_at')->nullable()->after('sent_at')->index();
        });

        Schema::table('reminder_logs', function (Blueprint $table) {
            $table->index(['client_id', 'reminder_type', 'scheduled_for'], 'reminder_logs_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::table('reminder_logs', function (Blueprint $table) {
            $table->dropIndex('reminder_logs_lookup_index');
            $table->dropConstrainedForeignId('message_id');
            $table->dropIndex(['responded_at']);
            $table->dropColumn(['provider', 'responded_at']);
        });
    }
};
