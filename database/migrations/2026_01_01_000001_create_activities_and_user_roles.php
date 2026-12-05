<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users',function(Blueprint $table){$table->string('role',20)->default('viewer');});
  Schema::create('activities',function(Blueprint $table){$table->id();$table->string('isp');$table->string('ticket');$table->string('client');$table->string('location');$table->dateTime('start_at');$table->dateTime('end_at');$table->string('downtime');$table->text('description')->nullable();$table->timestamps();$table->index('start_at');});
  Schema::create('activity_history',function(Blueprint $table){$table->id();$table->unsignedBigInteger('original_activity_id');$table->string('isp');$table->string('ticket');$table->string('client');$table->string('location');$table->dateTime('start_at');$table->dateTime('end_at');$table->string('downtime');$table->text('description')->nullable();$table->string('status',20);$table->dateTime('closed_at');$table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();$table->timestamps();$table->index('closed_at');});
 }
 public function down(): void { Schema::dropIfExists('activity_history');Schema::dropIfExists('activities');Schema::table('users',fn(Blueprint $table)=>$table->dropColumn('role')); }
};
