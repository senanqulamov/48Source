<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Product characteristics (SAP-style classification): grouped label/value specifications per product. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_attributes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('group', 20)->default('technical'); // identification | technical | compliance | packaging
            $t->string('label', 80);
            $t->string('value', 255);
            $t->string('uom', 20)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->index(['product_id', 'group', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attributes');
    }
};
