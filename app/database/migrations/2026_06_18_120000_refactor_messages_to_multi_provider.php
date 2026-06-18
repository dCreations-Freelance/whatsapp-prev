<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('whatsapp_messages', 'messages');

        Schema::table('messages', function (Blueprint $table) {
            $table->string('provider')->default('whatsapp')->after('client_id')->index();
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropUnique('whatsapp_messages_whatsapp_message_id_unique');
            });
        } else {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropIndex('whatsapp_messages_whatsapp_message_id_unique');
            });
        }

        Schema::table('messages', function (Blueprint $table) {
            $table->renameColumn('whatsapp_message_id', 'provider_message_id');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->string('provider_message_id')->nullable()->unique()->change();
        });

        Schema::table('reminder_logs', function (Blueprint $table) {
            $table->renameColumn('whatsapp_message_id', 'provider_message_id');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('provider_chat_id')->nullable()->after('phone')->index();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['provider_chat_id']);
            $table->dropColumn('provider_chat_id');
        });

        Schema::table('reminder_logs', function (Blueprint $table) {
            $table->renameColumn('provider_message_id', 'whatsapp_message_id');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropUnique('messages_provider_message_id_unique');
            });
        } else {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropIndex('messages_provider_message_id_unique');
            });
        }

        Schema::table('messages', function (Blueprint $table) {
            $table->renameColumn('provider_message_id', 'whatsapp_message_id');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->string('whatsapp_message_id')->nullable()->unique()->change();
            $table->dropIndex(['provider']);
            $table->dropColumn('provider');
        });

        Schema::rename('messages', 'whatsapp_messages');
    }
};
