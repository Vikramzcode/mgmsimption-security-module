<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_locked')->default(false)->after('is_active');
            $table->timestamp('locked_until')->nullable()->after('is_locked');
            $table->integer('failed_login_attempts')->default(0)->after('locked_until');
            $table->timestamp('last_failed_attempt')->nullable()->after('failed_login_attempts');
            $table->string('category')->default('standard')->after('last_failed_attempt');
            $table->json('allowed_access_times')->nullable()->after('category');
            $table->boolean('require_mfa')->default(false)->after('allowed_access_times');
            $table->string('mfa_method')->nullable()->after('require_mfa');
            $table->text('mfa_secret')->nullable()->after('mfa_method');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_locked',
                'locked_until',
                'failed_login_attempts',
                'last_failed_attempt',
                'category',
                'allowed_access_times',
                'require_mfa',
                'mfa_method',
                'mfa_secret',
            ]);
        });
    }
};
