<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->json('blocks')->nullable()->after('body');
            $table->boolean('is_home')->default(false)->after('status');
            $table->index(['site_id', 'is_home']);
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex(['site_id', 'is_home']);
            $table->dropColumn(['blocks', 'is_home']);
        });
    }
};
