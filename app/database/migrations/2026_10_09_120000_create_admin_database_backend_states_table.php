<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_database_backend_states', function (Blueprint $table) {
            $table->id();
            $table->string('database', 80)->unique();
            $table->string('backend', 20)->default('sqlserver');
            $table->string('updated_by')->nullable();
            $table->timestamp('switched_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_database_backend_states');
    }
};
