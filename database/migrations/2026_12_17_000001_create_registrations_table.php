<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_admin')->default(false));
        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique();
            $t->string('first_name', 80);
            $t->string('last_name', 80);
            $t->string('email')->unique();
            $t->string('phone', 40);
            $t->string('country', 100);
            $t->unsignedTinyInteger('attendees');
            $t->string('church')->nullable();
            $t->text('note')->nullable();
            $t->string('status')->default('registered');
            $t->string('email_status')->default('pending');
            $t->timestamp('checked_in_at')->nullable()->index();
            $t->timestamps();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};
