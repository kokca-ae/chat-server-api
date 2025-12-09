<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("messages", function (Blueprint $table) {
            $table->id();
            $table->foreignId("chat_id")->constrained()->onDelete("cascade");
            $table->foreignId("author_id")->constrained("users")->onDelete("cascade");
            $table->enum("content_type", ["TEXT", "IMAGE"]);
            $table->text("content");
            $table->timestamp("created_at")->useCurrent();
            $table->timestamp("updated_at")->useCurrent();

            $table->index(["chat_id", "created_at"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("messages");
    }
};