<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_configurations', function (Blueprint $table): void {
            $table->unsignedBigInteger('auto_baseline')->nullable();
        });
        Schema::table('pricing_runs', function (Blueprint $table): void {
            $table->foreignId('public_snapshot_id')->nullable()->index();
            $table->timestamp('display_at')->nullable();
        });
        Schema::create('pricing_public_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('run_key', 191)->unique();
            $table->string('mode', 16);
            $table->timestamp('display_at');
            $table->timestamp('published_at');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('republished_from')->nullable();
            $table->json('metals');
            $table->string('reason', 500);
        });
        Schema::create('pricing_daily_baselines', function (Blueprint $table): void {
            $table->id();
            $table->date('price_date');
            $table->foreignId('metal_id')->constrained()->restrictOnDelete();
            $table->foreignId('public_snapshot_id')->constrained('pricing_public_snapshots')->restrictOnDelete();
            $table->unsignedBigInteger('baseline');
            $table->unique(['price_date', 'metal_id']);
        });
        Schema::create('pricing_update_slots', function (Blueprint $table): void {
            $table->id();
            $table->string('slot_key', 32)->unique();
            $table->timestamp('due_at');
            $table->string('status', 16)->default('CHECKING');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->json('readings');
            $table->json('confirmed');
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->foreignId('public_snapshot_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_update_slots');
        Schema::dropIfExists('pricing_daily_baselines');
        Schema::dropIfExists('pricing_public_snapshots');
        Schema::table('pricing_runs', function (Blueprint $table): void {
            $table->dropColumn(['public_snapshot_id', 'display_at']);
        });
        Schema::table('pricing_configurations', function (Blueprint $table): void {
            $table->dropColumn('auto_baseline');
        });
    }
};
