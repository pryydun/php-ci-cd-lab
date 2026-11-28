<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer');
            $table->string('phone')->nullable();
            $table->text('default_address')->nullable();
            $table->string('loyalty_code')->nullable()->unique();
            $table->timestamp('registered_at')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['loyalty_code']);

            $table->dropColumn([
                'role',
                'phone',
                'default_address',
                'loyalty_code',
                'registered_at',
                'is_active',
            ]);
        });
    }
};
