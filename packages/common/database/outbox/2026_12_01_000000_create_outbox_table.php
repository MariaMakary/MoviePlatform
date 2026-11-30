<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('routing_key', 100);
            $table->json('payload');
            $table->timestamp('created_at', 6);
            $table->timestamp('published_at', 6)->nullable();
            $table->integer('attempts')->default(0);
            $table->text('last_error')->nullable();
        });

        DB::statement('ALTER TABLE outbox ADD COLUMN position bigint GENERATED ALWAYS AS IDENTITY');
        DB::statement('ALTER TABLE outbox ADD CONSTRAINT outbox_position_unique UNIQUE (position)');
        DB::statement('ALTER TABLE outbox ADD CONSTRAINT outbox_attempts_check CHECK (attempts >= 0)');
        DB::statement('CREATE INDEX outbox_unpublished_index ON outbox (position) WHERE published_at IS NULL');
        DB::statement('CREATE INDEX outbox_published_at_index ON outbox (published_at) WHERE published_at IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox');
    }
};
