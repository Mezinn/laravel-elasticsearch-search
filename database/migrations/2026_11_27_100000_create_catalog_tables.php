<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name', 100);
            $table->timestamps(6);
        });

        Schema::create('categories', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories');
            $table->string('slug')->unique();
            $table->jsonb('name');
            $table->timestamps(6);
        });

        Schema::create('products', static function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 32)->unique();
            $table->foreignId('brand_id')->index()->constrained();
            $table->foreignId('category_id')->index()->constrained();
            $table->jsonb('name');
            $table->jsonb('description');
            $table->jsonb('specs');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('stock');
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('review_count');
            $table->unsignedInteger('sales_count');
            // Microseconds: updated_at doubles as the document version in Elasticsearch.
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('brands');
    }
};
