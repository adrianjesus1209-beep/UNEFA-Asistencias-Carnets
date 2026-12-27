<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $useUnsigned = true;

        if (DB::getDriverName() === 'mysql') {
            $column = DB::selectOne("SHOW COLUMNS FROM career LIKE 'id'");
            if ($column && isset($column->Type) && !str_contains(strtolower((string) $column->Type), 'unsigned')) {
                $useUnsigned = false;
            }
        }

        if (!Schema::hasTable('career_academic_period')) {
            Schema::create('career_academic_period', function (Blueprint $table) use ($useUnsigned) {
                $table->id();
                $useUnsigned ? $table->unsignedInteger('career_id') : $table->integer('career_id');
                $useUnsigned ? $table->unsignedInteger('academic_period_id') : $table->integer('academic_period_id');
                $table->enum('status', ['Active', 'Finished'])->default('Active');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $useUnsigned ? $table->unsignedInteger('updated_by_id')->nullable() : $table->integer('updated_by_id')->nullable();
                $table->timestamps();

                $table->unique(['career_id', 'academic_period_id'], 'uq_career_period');
                $table->index(['career_id', 'status'], 'idx_career_period_status');
                $table->foreign('career_id', 'fk_cap_career')->references('id')->on('career')->cascadeOnDelete();
                $table->foreign('academic_period_id', 'fk_cap_period')->references('id')->on('academic_period')->cascadeOnDelete();
                $table->foreign('updated_by_id', 'fk_cap_updated_by')->references('id')->on('user_account')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('career_coordinator')) {
            Schema::create('career_coordinator', function (Blueprint $table) use ($useUnsigned) {
                $table->id();
                $useUnsigned ? $table->unsignedInteger('career_id') : $table->integer('career_id');
                $useUnsigned ? $table->unsignedInteger('coordinator_id') : $table->integer('coordinator_id');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['career_id', 'coordinator_id'], 'uq_career_coordinator');
                $table->foreign('career_id', 'fk_cc_career')->references('id')->on('career')->cascadeOnDelete();
                $table->foreign('coordinator_id', 'fk_cc_coordinator')->references('id')->on('user_account')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('career_coordinator');
        Schema::dropIfExists('career_academic_period');
    }
};