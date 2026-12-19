<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Starter stack: one-time markers that must survive redeploys. The first row
// records that the administrator account has been created, so it is never
// created again and a changed password is never reset.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('starter_markers', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('starter_markers');
    }
};
