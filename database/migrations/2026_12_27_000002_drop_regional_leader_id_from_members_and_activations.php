<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('regional_leader_id');
        });
        Schema::table('member_activations', function (Blueprint $table) {
            $table->dropColumn('regional_leader_id');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->unsignedBigInteger('regional_leader_id')->nullable();
        });
        Schema::table('member_activations', function (Blueprint $table) {
            $table->unsignedBigInteger('regional_leader_id')->nullable();
        });
    }
};
