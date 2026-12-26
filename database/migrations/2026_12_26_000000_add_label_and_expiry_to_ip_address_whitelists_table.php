<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ip_address_whitelists', function (Blueprint $table): void {
            $table->string('label')->nullable();
            $table->timestamp('expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ip_address_whitelists', fn (Blueprint $table) => $table->dropColumn(['label', 'expires_at']));
    }
};
