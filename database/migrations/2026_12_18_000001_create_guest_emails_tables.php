<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_emails', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('subject', 150);
            $t->text('message');
            $t->timestamp('queued_at')->nullable();
            $t->timestamps();
        });
        Schema::create('guest_email_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guest_email_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('queued')->index();
            $t->timestamps();
            $t->unique(['guest_email_id', 'registration_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_email_recipients');
        Schema::dropIfExists('guest_emails');
    }
};
