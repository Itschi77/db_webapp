<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_backup_settings', function (Blueprint $table) {
            $table->id();
            $table->string('smb_share')->default('//alderaan/Backup_Janus');
            $table->string('credentials_path')->default('/run/janus-backup/janus-backup.credentials');
            $table->string('db_directory')->default('DB');
            $table->string('webapp_directory')->default('Webapp');
            $table->boolean('db_enabled')->default(false);
            $table->boolean('webapp_enabled')->default(false);
            $table->string('db_time', 5)->default('02:00');
            $table->string('webapp_time', 5)->default('03:00');
            $table->json('db_weekdays')->nullable();
            $table->json('webapp_weekdays')->nullable();
            $table->unsignedInteger('db_retention_days')->default(30);
            $table->unsignedInteger('webapp_retention_days')->default(30);
            $table->boolean('compression')->default(true);
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_backup_runs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('status', 20)->default('queued');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('phase')->nullable();
            $table->string('actor')->nullable();
            $table->text('message')->nullable();
            $table->unsignedBigInteger('bytes_written')->default(0);
            $table->unsignedBigInteger('expected_bytes')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_backup_runs');
        Schema::dropIfExists('admin_backup_settings');
    }
};
