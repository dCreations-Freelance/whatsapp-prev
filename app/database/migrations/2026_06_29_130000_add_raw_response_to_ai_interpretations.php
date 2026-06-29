<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_interpretations', function (Blueprint $table) {
            $table->json('raw_response')->nullable()->after('output_json');
        });
    }

    public function down(): void
    {
        Schema::table('ai_interpretations', function (Blueprint $table) {
            $table->dropColumn('raw_response');
        });
    }
};
