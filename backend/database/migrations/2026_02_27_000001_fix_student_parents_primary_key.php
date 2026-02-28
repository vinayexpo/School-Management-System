<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_parents', function (Blueprint $table) {
            $table->dropPrimary('student_parents_id_primary');
            $table->dropColumn('id');
            $table->primary(['student_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::table('student_parents', function (Blueprint $table) {
            $table->dropPrimary(['student_id', 'parent_id']);
            $table->uuid('id')->primary()->first();
        });
    }
};
