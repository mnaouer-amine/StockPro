<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->renameColumn('name', 'nom');

            $table->renameColumn('password', 'mot_de_passe');

            $table->enum('role', ['admin', 'gestionnaire'])->default('gestionnaire')->after('email');

            $table->dropColumn('email_verified_at');
            $table->dropColumn('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nom', 'name');
            $table->renameColumn('mot_de_passe', 'password');
            $table->dropColumn('role');
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
        });
    }
};