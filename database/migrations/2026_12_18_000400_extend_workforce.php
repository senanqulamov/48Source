<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Workforce: departments, positions with an approval limit, kinds of time off, days off, documents and checklists. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->foreignId('parent_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->foreignId('head_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('positions', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->unsignedTinyInteger('grade')->nullable();
            $t->unsignedBigInteger('approval_limit_cents')->nullable();
            $t->boolean('no_limit')->default(false);
            $t->timestamps();
        });
        Schema::table('employees', function (Blueprint $t) {
            $t->string('number', 20)->nullable()->unique();
            $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $t->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $t->string('employment', 20)->default('full_permanent');
            $t->string('phone', 40)->nullable();
            $t->string('personal_phone', 40)->nullable();
            $t->string('emergency_contact', 160)->nullable();
            $t->date('probation_until')->nullable();
            $t->date('last_day')->nullable();
            $t->string('leaving_reason', 120)->nullable();
        });
        Schema::create('leave_types', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();
            $t->string('name', 60);
            $t->unsignedSmallInteger('days_per_year')->nullable();
            $t->boolean('paid')->default(true);
            $t->boolean('needs_approval')->default(true);
            $t->unsignedSmallInteger('carry_over_days')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::table('leave_requests', function (Blueprint $t) {
            $t->foreignId('leave_type_id')->nullable()->constrained('leave_types')->nullOnDelete();
            $t->unsignedSmallInteger('days')->nullable();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->string('decision_note', 200)->nullable();
            $t->foreignId('stand_in_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('from_on');
            $t->date('to_on');
            $t->string('name', 80);
            $t->timestamps();
        });
        Schema::create('employee_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 20)->default('other');
            $t->string('name', 160);
            $t->string('path');
            $t->string('original_name')->nullable();
            $t->unsignedInteger('size')->default(0);
            $t->date('valid_until')->nullable();
            $t->boolean('restricted')->default(false);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('valid_until');
        });
        Schema::create('checklists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);
            $t->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('checklist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('checklist_id')->constrained()->cascadeOnDelete();
            $t->string('text', 160);
            $t->string('owner', 20)->default('hr');
            $t->string('auto', 20)->nullable();
            $t->date('due_on')->nullable();
            $t->timestamp('done_at')->nullable();
            $t->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
        });

        // What exists today is kept: the department and position written on each employee become records of their own.
        $now = now();
        foreach (['department' => 'departments', 'position' => 'positions'] as $column => $table) {
            foreach (DB::table('employees')->whereNotNull($column)->where($column, '!=', '')->distinct()->pluck($column) as $name) {
                $id = DB::table($table)->insertGetId(['name' => $name, 'created_at' => $now, 'updated_at' => $now]);
                DB::table('employees')->where($column, $name)->update([$column.'_id' => $id]);
            }
        }
        foreach (DB::table('employees')->orderBy('id')->pluck('id') as $id) {
            DB::table('employees')->where('id', $id)->update(['number' => 'E-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT)]);
        }
        DB::table('employees')->where('status', 'on_leave')->update(['status' => 'active']);
        foreach ([['annual', 'Annual', 21, true, true, 5], ['sick', 'Sick', null, true, false, 0], ['unpaid', 'Unpaid', 14, false, true, 0], ['trip', 'Business trip', null, true, true, 0]] as [$code, $name, $days, $paid, $approval, $carry]) {
            $id = DB::table('leave_types')->insertGetId(['code' => $code, 'name' => $name, 'days_per_year' => $days, 'paid' => $paid, 'needs_approval' => $approval, 'carry_over_days' => $carry, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('leave_requests')->where('kind', $code)->update(['leave_type_id' => $id]);
        }
        foreach (DB::table('leave_requests')->get(['id', 'from_on', 'to_on']) as $row) {
            $days = 0;
            for ($d = strtotime((string) $row->from_on), $end = strtotime((string) $row->to_on); $d <= $end && $days < 400; $d += 86400) {
                $days += (int) date('N', $d) <= 5 ? 1 : 0;
            }
            DB::table('leave_requests')->where('id', $row->id)->update(['days' => $days]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_items');
        Schema::dropIfExists('checklists');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('holidays');
        Schema::table('leave_requests', function (Blueprint $t) {
            foreach (['leave_type_id', 'requested_by', 'decided_by', 'stand_in_id'] as $c) {
                $t->dropConstrainedForeignId($c);
            }
            $t->dropColumn(['days', 'decided_at', 'decision_note']);
        });
        Schema::dropIfExists('leave_types');
        Schema::table('employees', function (Blueprint $t) {
            foreach (['department_id', 'position_id', 'site_id'] as $c) {
                $t->dropConstrainedForeignId($c);
            }
            $t->dropUnique(['number']);
            $t->dropColumn(['number', 'employment', 'phone', 'personal_phone', 'emergency_contact', 'probation_until', 'last_day', 'leaving_reason']);
        });
        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
    }
};
