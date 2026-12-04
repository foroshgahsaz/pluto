<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->timestamp('seen_at')->nullable()->after('created_at');
            $table->index(['site_id', 'seen_at'], 'form_sub_site_seen_idx');
        });

        DB::table('form_submissions')
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropIndex('form_sub_site_seen_idx');
            $table->dropColumn('seen_at');
        });
    }
};
