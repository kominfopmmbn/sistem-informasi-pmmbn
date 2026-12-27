<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_activation_email_otp_verifications', function (Blueprint $table) {
            // null = tidak ada OTP aktif (belum dikirim ulang atau sudah terpakai)
            $table->timestamp('otp_expires_at')->nullable()->after('otp');
            $table->unsignedTinyInteger('attempts')->default(0)->after('otp_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('member_activation_email_otp_verifications', function (Blueprint $table) {
            $table->dropColumn(['otp_expires_at', 'attempts']);
        });
    }
};
