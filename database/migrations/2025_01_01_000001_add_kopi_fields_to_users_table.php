<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->after('password')->index();
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('legacy_firebase_uid', 128)->nullable()->unique()->after('phone');
            $table->boolean('password_reset_required')->default(false)->after('legacy_firebase_uid');
            $table->boolean('is_active')->default(true)->after('password_reset_required')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'phone',
                'legacy_firebase_uid',
                'password_reset_required',
                'is_active',
            ]);
        });
    }
};
