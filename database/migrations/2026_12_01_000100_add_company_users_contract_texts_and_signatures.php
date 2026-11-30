<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which buyers may use which company; a clause library and contract templates; confirmations of contract documents. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['company_id', 'user_id']);
        });
        Schema::create('contract_clauses', function (Blueprint $t) {
            $t->id();
            $t->string('category', 60)->default('General');
            $t->string('title', 160);
            $t->text('body');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('contract_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name', 160);
            $t->string('description', 300)->nullable();
            $t->json('clause_ids');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('contract_signatures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('contract_document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('party', 10); // buyer, supplier
            $t->string('name', 160);
            $t->string('file_hash', 64);
            $t->string('ip', 45)->nullable();
            $t->timestamp('signed_at');
            $t->timestamps();
            $t->unique(['contract_document_id', 'party']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_signatures');
        Schema::dropIfExists('contract_templates');
        Schema::dropIfExists('contract_clauses');
        Schema::dropIfExists('company_user');
    }
};
