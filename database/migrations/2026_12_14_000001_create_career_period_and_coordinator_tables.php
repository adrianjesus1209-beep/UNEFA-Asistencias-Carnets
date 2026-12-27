<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('career_academic_period')) {
            Schema::create('career_academic_period', function (Blueprint $table) {
                $table->id();$table->unsignedBigInteger('career_id');
                $table->unsignedBigInteger('academic_period_id');$table->enum('status', ['Active', 'Finished'])->default('Active');
                $table->timestamp('started_at')->nullable();$table->timestamp('finished_at')->nullable();
                $table->unsignedBigInteger('updated_by_id')->nullable();$table->timestamps();

                $table->unique(['career_id', 'academic_period_id'], 'uq_career_period');$table->index(['career_id', 'status'], 'idx_career_period_status');
            });
        }

        if (!Schema::hasTable('career_coordinator')) {
            Schema::create('career_coordinator', function (Blueprint $table) {$table->id();
                $table->unsignedBigInteger('career_id');$table->unsignedBigInteger('coordinator_id');
                $table->boolean('is_active')->default(true);$table->timestamps();

                $table->unique(['career_id', 'coordinator_id'], 'uq_career_coordinator');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('career_coordinator');
        Schema::dropIfExists('career_academic_period');
    }
};