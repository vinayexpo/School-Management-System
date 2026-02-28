<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_cycles', function (Blueprint $table) {
            $table->string('exam_type')->nullable()->after('name');
            $table->integer('cycle_number')->default(1)->after('exam_type');
        });
    }

    public function down(): void
    {
        Schema::table('exam_cycles', function (Blueprint $table) {
            $table->dropColumn(['exam_type', 'cycle_number']);
        });
    }
};
