<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('kiosks', function (Blueprint $t) { $t->id(); $t->string('code')->unique(); $t->string('name'); $t->string('location'); $t->string('status')->default('INACTIVE'); $t->timestamps(); });
        Schema::create('patient_profiles', function (Blueprint $t) { $t->uuid('id')->primary(); $t->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete(); $t->string('name'); $t->date('birth_date')->nullable(); $t->string('sex')->nullable(); $t->string('synthetic_identity')->nullable()->unique(); $t->timestamps(); });
        Schema::create('kader_assignments', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->restrictOnDelete(); $t->foreignId('kiosk_id')->constrained()->restrictOnDelete(); $t->unique(['user_id','kiosk_id']); $t->timestamps(); });
        Schema::create('visits', function (Blueprint $t) { $t->uuid('id')->primary(); $t->foreignUuid('patient_profile_id')->constrained()->restrictOnDelete(); $t->foreignId('kiosk_id')->constrained()->restrictOnDelete(); $t->foreignId('doctor_user_id')->nullable()->constrained('users')->restrictOnDelete(); $t->string('status')->default('PENDING'); $t->timestampTz('started_at')->nullable(); $t->timestampTz('completed_at')->nullable(); $t->timestampsTz(); });
    }
    public function down(): void { foreach (['visits','kader_assignments','patient_profiles','kiosks'] as $table) { Schema::dropIfExists($table); } }
};
