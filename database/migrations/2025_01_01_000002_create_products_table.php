<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_firebase_id', 128)->nullable()->unique();
            $table->string('name', 150)->index();
            $table->string('slug', 180)->unique();
            $table->string('category', 60)->default('coffee')->index();
            $table->decimal('price', 12, 2);
            $table->text('description')->nullable();
            $table->string('image_path', 255);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
