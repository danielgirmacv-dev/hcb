<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('block_sizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('size')->unique(); // 10, 15, 20
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('project_name_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('raw_name')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('production_entries', function (Blueprint $table) {
            $table->id();
            $table->date('production_date')->unique();
            $table->decimal('cement_used', 10, 2)->default(0);
            $table->string('cement_type')->default('PPC');
            $table->string('class_type')->default('C');
            $table->unsignedInteger('manpower')->default(0);
            $table->string('mixing_ratio')->default('1:3:2');
            $table->enum('remarks_reason', [
                'sunday',
                'cement_shortage',
                'aggregate_shortage',
                'pumice_shortage',
                'rain',
                'breakdown',
                'other',
            ])->nullable();
            $table->text('remarks_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('production_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_entry_id')->constrained('production_entries')->cascadeOnDelete();
            $table->foreignId('block_size_id')->constrained('block_sizes')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['production_entry_id', 'block_size_id']);
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            // Required on form validation, nullable in DB to support legacy records missing dates
            $table->date('delivery_date')->nullable();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('mtv_no')->nullable();
            $table->string('vehicle_plate')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('delivery_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('block_size_id')->constrained('block_sizes')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['delivery_id', 'block_size_id']);
        });

        Schema::create('project_demands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('block_size_id')->constrained('block_sizes')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'block_size_id']);
        });

        Schema::create('production_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('form_type')->default('production'); // 'production' or 'delivery'
            $table->json('payload');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_drafts');
        Schema::dropIfExists('project_demands');
        Schema::dropIfExists('delivery_lines');
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('production_lines');
        Schema::dropIfExists('production_entries');
        Schema::dropIfExists('project_name_mappings');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('block_sizes');
    }
};
