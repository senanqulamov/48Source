<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Files on a contract with their versions, and amendments that change its dates, ceiling or prices while keeping the old values. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', fn (Blueprint $t) => $t->unsignedInteger('version')->default(1));
        Schema::create('contract_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('group_id')->nullable(); // the first version of the same document
            $t->unsignedInteger('version')->default(1);
            $t->string('kind', 12)->default('draft'); // draft, signed, annex, other
            $t->string('title', 160);
            $t->string('path', 255);
            $t->string('original_name', 255);
            $t->unsignedBigInteger('size')->default(0);
            $t->string('note', 300)->nullable();
            $t->boolean('is_current')->default(true);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['contract_id', 'group_id']);
        });
        Schema::create('contract_amendments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('sequence');
            $t->string('status', 12)->default('draft'); // draft, applied, cancelled
            $t->string('reason', 500);
            $t->json('changes');           // what the amendment sets
            $t->json('before')->nullable(); // what the contract said before it was applied
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('applied_at')->nullable();
            $t->timestamps();
            $t->unique(['contract_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_amendments');
        Schema::dropIfExists('contract_documents');
        Schema::table('contracts', fn (Blueprint $t) => $t->dropColumn('version'));
    }
};
