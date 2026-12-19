<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Starter stack: one row per run of the demo job, so the dashboard can show
// that the scheduler and the queue worker are working.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_runs', function (Blueprint $table) {
            $table->id();
            $table->string('worker')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_runs');
    }
};
