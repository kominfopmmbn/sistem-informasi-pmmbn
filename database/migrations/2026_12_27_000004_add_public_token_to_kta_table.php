<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kta', function (Blueprint $table) {
            // Kode acak untuk URL/QR publik; nomor KTA berurutan sehingga mudah ditebak.
            $table->string('public_token', 32)->nullable()->unique()->after('number');
        });

        DB::table('kta')->whereNull('public_token')->orderBy('id')->pluck('id')->each(
            fn ($id) => DB::table('kta')->where('id', $id)->update(['public_token' => Str::random(20)]),
        );
    }

    public function down(): void
    {
        Schema::table('kta', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
