<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // عرض الشركة لنوع تأشيرة: السعر والمعالجة الخاصة بها
        Schema::create('visa_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visa_type_id')->constrained('visa_types')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->unsignedTinyInteger('processing_days_min')->nullable();
            $table->unsignedTinyInteger('processing_days_max')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['visa_type_id', 'partner_id']);
        });

        // مستندات مطلوبة خاصة بعرض الشركة
        Schema::create('visa_offering_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visa_offering_id')->constrained('visa_offerings')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 40)->nullable();
            $table->string('format', 20)->default('PDF');
            $table->boolean('is_required')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('visa_requests', function (Blueprint $table) {
            $table->foreignId('visa_offering_id')
                ->nullable()
                ->after('visa_type_id')
                ->constrained('visa_offerings')
                ->nullOnDelete();
        });

        // نقل البيانات الحالية: كل نوع موجود يتحول لعرض للشركة المسؤولة عن دولته
        $now = now();

        $types = DB::table('visa_types')
            ->join('visa_countries', 'visa_countries.id', '=', 'visa_types.visa_country_id')
            ->whereNotNull('visa_countries.responsible_partner_id')
            ->select('visa_types.*', 'visa_countries.responsible_partner_id as resp_partner_id')
            ->get();

        foreach ($types as $t) {
            $offeringId = DB::table('visa_offerings')->insertGetId([
                'visa_type_id' => $t->id,
                'partner_id' => $t->resp_partner_id,
                'price' => $t->price,
                'processing_days_min' => $t->processing_days_min,
                'processing_days_max' => $t->processing_days_max,
                'is_active' => $t->is_active,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $docs = DB::table('visa_type_documents')
                ->where('visa_type_id', $t->id)
                ->get()
                ->map(fn ($d) => [
                    'visa_offering_id' => $offeringId,
                    'name' => $d->name,
                    'code' => $d->code,
                    'format' => $d->format,
                    'is_required' => $d->is_required,
                    'sort_order' => $d->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all();

            if ($docs) {
                DB::table('visa_offering_documents')->insert($docs);
            }

            DB::table('visa_requests')
                ->where('visa_type_id', $t->id)
                ->where('partner_id', $t->resp_partner_id)
                ->update(['visa_offering_id' => $offeringId]);
        }
    }

    public function down(): void
    {
        Schema::table('visa_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visa_offering_id');
        });

        Schema::dropIfExists('visa_offering_documents');
        Schema::dropIfExists('visa_offerings');
    }
};