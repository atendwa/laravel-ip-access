<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ip_access_entries', function (Blueprint $table): void {
            $user = config('auth.providers.users.model');

            $table->id();

            is_string($user)
                ? $table->foreignIdFor($user, 'user_id')->nullable()->index()
                : $table->unsignedBigInteger('user_id')->nullable()->index();

            $table->json('ip_addresses');
            $table->string('action')->default('allow');
            $table->string('label')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_access_entries');
    }
};
