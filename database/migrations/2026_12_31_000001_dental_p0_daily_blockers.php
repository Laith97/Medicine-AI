<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hospitals') && ! Schema::hasColumn('hospitals', 'tax_rate')) {
            Schema::table('hospitals', function (Blueprint $table) {
                $table->decimal('tax_rate', 5, 2)->default(0)->after('currency');
            });
        }

        if (Schema::hasTable('dental_installments')) {
            Schema::table('dental_installments', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_installments', 'description')) {
                    $table->string('description', 255)->nullable()->after('treatment_plan_id');
                }
                if (! Schema::hasColumn('dental_installments', 'tax_amount')) {
                    $table->decimal('tax_amount', 10, 2)->default(0)->after('total_amount');
                }
                if (! Schema::hasColumn('dental_installments', 'voided_at')) {
                    $table->timestamp('voided_at')->nullable()->after('paid_at');
                }
                if (! Schema::hasColumn('dental_installments', 'void_reason')) {
                    $table->string('void_reason', 255)->nullable()->after('voided_at');
                }
            });
        }

        if (Schema::hasTable('dental_installment_payments')) {
            Schema::table('dental_installment_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_installment_payments', 'entry_type')) {
                    $table->string('entry_type', 16)->default('payment')->after('amount');
                }
                if (! Schema::hasColumn('dental_installment_payments', 'refunded_payment_id')) {
                    $table->foreignId('refunded_payment_id')
                        ->nullable()
                        ->after('entry_type')
                        ->constrained('dental_installment_payments')
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('dental_schedule_blocks')) {
            Schema::create('dental_schedule_blocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->cascadeOnDelete();
                $table->date('block_date');
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->string('reason', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['hospital_id', 'block_date']);
                $table->index(['doctor_id', 'block_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_schedule_blocks');

        if (Schema::hasTable('dental_installment_payments')) {
            Schema::table('dental_installment_payments', function (Blueprint $table) {
                if (Schema::hasColumn('dental_installment_payments', 'refunded_payment_id')) {
                    $table->dropConstrainedForeignId('refunded_payment_id');
                }
                if (Schema::hasColumn('dental_installment_payments', 'entry_type')) {
                    $table->dropColumn('entry_type');
                }
            });
        }

        if (Schema::hasTable('dental_installments')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('dental_installments', 'description') ? 'description' : null,
                Schema::hasColumn('dental_installments', 'tax_amount') ? 'tax_amount' : null,
                Schema::hasColumn('dental_installments', 'voided_at') ? 'voided_at' : null,
                Schema::hasColumn('dental_installments', 'void_reason') ? 'void_reason' : null,
            ]));

            if (! empty($columns)) {
                Schema::table('dental_installments', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('hospitals') && Schema::hasColumn('hospitals', 'tax_rate')) {
            Schema::table('hospitals', function (Blueprint $table) {
                $table->dropColumn('tax_rate');
            });
        }
    }
};
