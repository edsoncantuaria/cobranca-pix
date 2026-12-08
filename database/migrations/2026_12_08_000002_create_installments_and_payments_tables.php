<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->unsignedTinyInteger('installments_count')->default(1)->after('amount_cents');
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('paid_amount_cents')->default(0);
            $table->date('due_on');
            $table->string('status', 10)->default('aberta')->index();
            $table->string('txid', 25)->unique();
            $table->text('payload');
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_via', 12)->nullable();
            $table->timestamps();

            $table->unique(['charge_id', 'number']);
        });

        Schema::create('charge_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('installment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('txid', 25)->unique();
            $table->text('payload');
            $table->string('status', 12)->default('pendente')->index();
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_via', 12)->nullable();
            $table->string('payer_name', 100)->nullable();
            $table->string('public_token', 32)->unique();
            $table->timestamps();
        });

        Schema::table('payment_events', function (Blueprint $table) {
            $table->foreignId('installment_id')->nullable()->after('charge_id')->constrained()->nullOnDelete();
            $table->foreignId('charge_payment_id')->nullable()->after('installment_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('charge_payment_id');
            $table->dropConstrainedForeignId('installment_id');
        });
        Schema::dropIfExists('charge_payments');
        Schema::dropIfExists('installments');
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn('installments_count');
        });
    }
};
