<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            $table->unsignedBigInteger('regional_leader_id')->nullable()->index()->after('city_code');
        });
    }

    public function down(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            $table->dropIndex(['regional_leader_id']);
            $table->dropColumn('regional_leader_id');
        });
    }
};
