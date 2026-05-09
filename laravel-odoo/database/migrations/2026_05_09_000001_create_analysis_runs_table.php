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
        Schema::create('analysis_runs', function (Blueprint $table) {
            $table->id();
            $table->string('source', 50)->default('scheduler');
            $table->string('status', 20)->default('success');
            $table->unsignedInteger('total_products')->default(0);
            $table->unsignedInteger('ok_stock')->default(0);
            $table->unsignedInteger('low_stock')->default(0);
            $table->unsignedInteger('empty_stock')->default(0);
            $table->string('message')->nullable();
            $table->timestamp('ran_at');
            $table->timestamps();

            $table->index(['status', 'ran_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analysis_runs');
    }
};
