<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instances', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type', 20)->index();
            $table->string('url');
            $table->text('api_key');          // encrypted (APP_KEY)
            $table->boolean('enabled')->default(true);
            $table->boolean('managed')->default(false);  // from ARR_DASHBOARD_INSTANCES
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instances');
    }
};
