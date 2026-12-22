<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['applied', 'shortlisted', 'interview', 'offered', 'rejected', 'withdrawn'])
                ->default('applied');
            $table->text('cover_note')->nullable();
            $table->string('resume_snapshot_url')->nullable();
            $table->timestamps();

            $table->unique(['opportunity_id', 'candidate_id'], 'uq_applications_opp_candidate');
            $table->index(['opportunity_id', 'status'], 'idx_applications_opp_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
