<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("chat_user", function (Blueprint $table) {
            $table->id();
            $table->foreignId("chat_id")->constrained()->onDelete("cascade");
            $table->foreignId("user_id")->constrained()->onDelete("cascade");
            $table->timestamp("created_at")->useCurrent();
            $table->timestamp("updated_at")->useCurrent();

            $table->unique(["chat_id", "user_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("chat_user");
    }
};