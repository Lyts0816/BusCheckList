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
        Schema::create('task_handoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('task_document_id')->nullable()->constrained('task_documents')->nullOnDelete();
            $table->foreignId('task_update_id')->nullable()->constrained('task_updates')->nullOnDelete();
            $table->foreignId('passed_by')->constrained('users');
            $table->foreignId('to_department_id')->constrained('departments');
            $table->string('to_person')->nullable();
            $table->text('remarks')->nullable();
            $table->dateTime('passed_at');
            $table->string('status')->default('sent');            // sent, acknowledged, returned
            $table->string('acknowledged_by')->nullable();        // person at the department (typed name)
            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('acknowledgment_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_handoffs');
    }
};
