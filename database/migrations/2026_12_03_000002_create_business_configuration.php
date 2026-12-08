<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table): void {
            $table->char('code', 2)->primary();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
        });
        $countries = require database_path('data/countries.php');
        foreach (array_chunk($countries, 100, true) as $chunk) {
            DB::table('countries')->insert(array_map(
                fn ($code, $name) => ['code' => $code, 'name' => $name, 'is_active' => true],
                array_keys($chunk), array_values($chunk)
            ));
        }
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->char('country_code', 2);
            $table->foreign('country_code')->references('code')->on('countries')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 120);
            $table->string('timezone', 64)->default('UTC');
            $table->char('currency_code', 3);
            $table->boolean('district_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'id']);
            $table->unique(['company_id', 'slug']);
            $table->index(['company_id', 'is_active']);
        });
        Schema::create('districts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('city_id');
            $table->string('name', 160);
            $table->string('slug', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign(['company_id', 'city_id'])->references(['company_id', 'id'])->on('cities')->restrictOnDelete();
            $table->unique(['company_id', 'city_id', 'id']);
            $table->unique(['company_id', 'city_id', 'slug']);
            $table->index(['company_id', 'city_id', 'is_active']);
        });
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'id']);
            $table->unique(['company_id', 'slug']);
        });
        Schema::create('city_categories', function (Blueprint $table): void {
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('city_id');
            $table->unsignedBigInteger('category_id');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->primary(['company_id', 'city_id', 'category_id']);
            $table->foreign(['company_id', 'city_id'])->references(['company_id', 'id'])->on('cities')->restrictOnDelete();
            $table->foreign(['company_id', 'category_id'])->references(['company_id', 'id'])->on('categories')->restrictOnDelete();
            $table->index(['company_id', 'category_id', 'is_active']);
        });
        Schema::create('contractors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->char('public_id', 26);
            $table->string('display_name', 160);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(true);
            $table->string('distribution_pool', 20)->default('main');
            $table->unsignedTinyInteger('distribution_weight')->default(100);
            $table->string('notification_locale', 16)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'id']);
            $table->unique(['company_id', 'public_id']);
            $table->index(['company_id', 'is_active', 'is_available', 'distribution_pool'], 'contractors_eligibility_index');
        });
        Schema::create('contractor_coverages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('contractor_id');
            $table->unsignedBigInteger('city_id');
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('district_id')->nullable();
            $table->unsignedBigInteger('district_key')->storedAs('coalesce(district_id, 0)');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign(['company_id', 'contractor_id'])->references(['company_id', 'id'])->on('contractors')->restrictOnDelete();
            $table->foreign(['company_id', 'city_id', 'category_id'])->references(['company_id', 'city_id', 'category_id'])->on('city_categories')->restrictOnDelete();
            $table->foreign(['company_id', 'city_id', 'district_id'])->references(['company_id', 'city_id', 'id'])->on('districts')->restrictOnDelete();
            $table->unique(['company_id', 'contractor_id', 'city_id', 'category_id', 'district_key'], 'coverage_unique_scope');
            $table->index(['company_id', 'city_id', 'category_id', 'district_id'], 'coverage_lookup');
        });
        Schema::create('contractor_changes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('contractor_id');
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('field', 50);
            $table->string('old_value', 191)->nullable();
            $table->string('new_value', 191)->nullable();
            $table->timestamp('created_at');
            $table->foreign(['company_id', 'contractor_id'])->references(['company_id', 'id'])->on('contractors')->restrictOnDelete();
            $table->index(['company_id', 'contractor_id', 'created_at']);
        });
        Schema::create('company_policy_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->unsignedInteger('personal_ttl_seconds');
            $table->unsignedSmallInteger('reopen_cutoff_minutes');
            $table->unsignedTinyInteger('initial_weight');
            $table->unsignedTinyInteger('accept_delta');
            $table->smallInteger('personal_expiry_delta');
            $table->unsignedTinyInteger('work_completion_delta');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'version']);
            $table->unique(['company_id', 'id']);
        });
        Schema::create('company_policies', function (Blueprint $table): void {
            $table->foreignId('company_id')->primary()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('current_version_id');
            $table->timestamps();
            $table->foreign(['company_id', 'current_version_id'])->references(['company_id', 'id'])->on('company_policy_versions')->restrictOnDelete();
        });
        DB::statement("ALTER TABLE contractors ADD CONSTRAINT contractors_pool_check CHECK (distribution_pool IN ('main', 'reserve'))");
        DB::statement('ALTER TABLE company_policy_versions ADD CONSTRAINT policy_ttl_check CHECK (personal_ttl_seconds BETWEEN 1 AND 86400)');
        DB::statement('ALTER TABLE company_policy_versions ADD CONSTRAINT policy_cutoff_check CHECK (reopen_cutoff_minutes <= 1440)');
        DB::statement('ALTER TABLE company_policy_versions ADD CONSTRAINT policy_expiry_check CHECK (personal_expiry_delta BETWEEN -100 AND 0)');
        foreach (DB::table('companies')->select('id')->cursor() as $company) {
            $versionId = DB::table('company_policy_versions')->insertGetId([
                'company_id'=>$company->id,'version'=>1,'personal_ttl_seconds'=>60,
                'reopen_cutoff_minutes'=>30,'initial_weight'=>100,'accept_delta'=>1,
                'personal_expiry_delta'=>-3,'work_completion_delta'=>2,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            DB::table('company_policies')->insert(['company_id'=>$company->id,
                'current_version_id'=>$versionId,'created_at'=>now(),'updated_at'=>now()]);
        }
    }

    public function down(): void
    {
        foreach (['company_policies', 'company_policy_versions', 'contractor_changes',
            'contractor_coverages', 'contractors', 'city_categories', 'categories',
            'districts', 'cities', 'countries'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
