<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** NIM pada pengajuan belum terbukti, jadi tidak boleh mengunci NIM milik orang lain. */
    public function up(): void
    {
        Schema::table('member_activations', function (Blueprint $table) {
            $table->dropUnique(['nim']);
            $table->index('nim');
        });
    }

    public function down(): void
    {
        Schema::table('member_activations', function (Blueprint $table) {
            $table->dropIndex(['nim']);
            $table->unique('nim');
        });
    }
};
