<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('carriers', function(Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('code')->unique(); $t->string('contact_email')->nullable(); $t->timestamps();
        });
        Schema::create('locations', function(Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('city'); $t->string('country')->default('Indonesia');
            $t->decimal('latitude',10,7)->nullable(); $t->decimal('longitude',10,7)->nullable(); $t->timestamps();
        });
        Schema::create('shipments', function(Blueprint $t) {
            $t->id(); $t->string('shipment_number')->unique();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('carrier_id')->constrained()->restrictOnDelete();
            $t->foreignId('origin_id')->constrained('locations')->restrictOnDelete();
            $t->foreignId('destination_id')->constrained('locations')->restrictOnDelete();
            $t->string('cargo_type'); $t->decimal('weight_kg',10,2); $t->decimal('volume_m3',10,3)->nullable();
            $t->dateTime('expected_departure'); $t->dateTime('expected_arrival');
            $t->string('current_status')->default('CREATED')->index(); $t->timestamps();
        });
        Schema::create('tracking_events', function(Blueprint $t) {
            $t->id(); $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('status'); $t->dateTime('event_time')->index();
            $t->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('latitude',10,7)->nullable(); $t->decimal('longitude',10,7)->nullable();
            $t->string('description'); $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->dateTime('estimated_arrival')->nullable(); $t->timestamps();
        });
        Schema::create('shipment_exceptions', function(Blueprint $t) {
            $t->id(); $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('type'); $t->string('severity')->default('LOW'); $t->string('status')->default('OPEN');
            $t->text('description'); $t->dateTime('detected_at'); $t->dateTime('resolved_at')->nullable(); $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('shipment_exceptions'); Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('shipments'); Schema::dropIfExists('locations'); Schema::dropIfExists('carriers');
    }
};
