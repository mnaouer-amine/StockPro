<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');       
            $table->string('user_role')->default('user');
            $table->enum('action', ['created', 'updated', 'deleted']);
            $table->string('entity_type');      
            $table->unsignedBigInteger('entity_id');
            $table->string('entity_name');         
            $table->json('changes')->nullable();  
            $table->timestamps();

            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};