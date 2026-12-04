<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seq');
            $table->unsignedBigInteger('amount_cents');
            $table->string('description', 140);
            $table->string('payer_name', 100);
            $table->string('payer_contact', 120)->nullable();
            $table->date('due_on');
            $table->string('status', 10)->default('aberta')->index();
            $table->string('txid', 25)->unique();
            $table->string('public_token', 40)->unique();
            $table->text('payload');
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('paid_amount_cents')->nullable();
            $table->string('paid_via', 12)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'seq']);
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('charge_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_id', 80);
            $table->string('txid', 40);
            $table->unsignedBigInteger('amount_cents');
            $table->string('payer_name', 100)->nullable();
            $table->timestamp('received_at');
            $table->string('source', 12);
            $table->string('result', 20);
            $table->timestamps();

            $table->unique(['user_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('charges');
    }
};
