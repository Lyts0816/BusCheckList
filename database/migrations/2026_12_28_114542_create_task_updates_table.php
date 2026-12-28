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
        Schema::create('task_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('task_document_id')->nullable()->constrained('task_documents')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');   // who added it
            $table->string('type')->default('note');              // note, info_gathered, follow_up, submitted, revised, completed
            $table->text('description');                          // what was done
            $table->dateTime('performed_at');                     // when it was done
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete(); // who last edited it
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();

            $table->index(['task_id', 'performed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_updates');
    }
};
