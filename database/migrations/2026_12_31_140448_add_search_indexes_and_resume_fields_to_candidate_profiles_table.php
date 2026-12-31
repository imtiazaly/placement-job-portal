<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->string('resume_path')->nullable()->after('resume_url');
            $table->string('resume_original_name')->nullable()->after('resume_path');

            $table->index(['is_open_to_work', 'location', 'experience_years'], 'cp_search_composite_idx');
            $table->index(['is_open_to_work', 'experience_years'], 'cp_open_exp_idx');
        });

        Schema::table('candidate_skill', function (Blueprint $table) {
            $table->index('skill_id', 'candidate_skill_skill_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('candidate_skill', function (Blueprint $table) {
            $table->dropIndex('candidate_skill_skill_id_idx');
        });

        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->dropIndex('cp_search_composite_idx');
            $table->dropIndex('cp_open_exp_idx');
            $table->dropColumn(['resume_path', 'resume_original_name']);
        });
    }
};
