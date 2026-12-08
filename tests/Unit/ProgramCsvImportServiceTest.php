<?php

namespace Tests\Unit;

use App\Models\Role;
use App\Models\Staff\Staff;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use App\Models\WebsiteSetup\ProgramFocus;
use App\Services\ProgramCsvImportService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** 09 Program CSV Import Brief, P8. Tests ProgramCsvImportService directly
 *  (not through an HTTP route) against a throwaway in-memory sqlite
 *  database built here with just the handful of columns this service
 *  touches - NOT the real tenant migrations (there are ~190 of them, deep
 *  foreign-key chains, and this repo's own phpunit.xml had no working test
 *  database configured before this brief). This keeps the test fast and
 *  self-contained, at the cost of not catching a real-schema mismatch - see
 *  the brief's final report for how to actually run this.
 *
 *  IMPORTANT, please read before trusting these green: this was written and
 *  reviewed by hand with no PHP, Composer or artisan available in the
 *  environment that wrote it (no SSH/local PHP on this project) - it has
 *  never actually been executed. Run `php artisan test --filter=ProgramCsvImportServiceTest`
 *  (or `vendor/bin/phpunit tests/Unit/ProgramCsvImportServiceTest.php`) on a
 *  machine with PHP + Composer before relying on it. */
class ProgramCsvImportServiceTest extends TestCase
{
    private ProgramCsvImportService $service;
    private ProgramCategory $category;
    private ProgramFocus $focus;
    private Staff $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);

        foreach (['programs', 'program_internal_costs', 'program_focuses', 'program_categories', 'staff', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('program_categories', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('program_focuses', function ($table) {
            $table->id();
            $table->unsignedBigInteger('program_category_id');
            $table->string('name');
        });
        Schema::create('programs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('program_category_id');
            $table->unsignedBigInteger('program_focus_id')->nullable();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('badge')->nullable();
            $table->string('course_type', 30)->nullable();
            $table->string('status_label', 20)->nullable();
            $table->text('description')->nullable();
            $table->string('age_range')->nullable();
            $table->string('grade')->nullable();
            $table->unsignedTinyInteger('skill_level')->nullable();
            $table->string('lessons')->nullable();
            $table->unsignedSmallInteger('weeks')->nullable();
            $table->unsignedSmallInteger('total_classes')->nullable();
            $table->unsignedSmallInteger('class_minutes')->nullable();
            $table->unsignedTinyInteger('classes_per_week')->nullable();
            $table->string('class_days', 120)->nullable();
            $table->string('class_time', 60)->nullable();
            $table->string('duration')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('enrolled')->nullable();
            $table->string('price')->nullable();
            $table->decimal('price_amount', 10, 2)->nullable();
            $table->string('accent')->default('teal');
            $table->string('image_url')->nullable();
            $table->text('meta_description')->nullable();
            $table->json('overview')->nullable();
            $table->json('highlights')->nullable();
            $table->text('course_objectives')->nullable();
            $table->json('course_learning_outcomes')->nullable();
            $table->text('format')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
        Schema::create('program_internal_costs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('program_id')->unique();
            $table->decimal('complexity_factor', 8, 2)->nullable();
            $table->decimal('level_factor', 8, 2)->nullable();
            $table->decimal('teacher_pay_total', 10, 2)->nullable();
            $table->unsignedInteger('break_even_students')->nullable();
            $table->timestamps();
        });
        Schema::create('roles', function ($table) {
            $table->id();
            $table->text('permissions')->nullable();
            $table->tinyInteger('status')->default(1);
        });
        Schema::create('staff', function ($table) {
            $table->id();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->tinyInteger('status')->default(1);
        });

        // staff_program_enrollments: only the pivot table teachers()->sync()
        // writes to - needed because apply() syncs teachers on every save.
        Schema::create('staff_program_enrollments', function ($table) {
            $table->id();
            $table->unsignedBigInteger('program_id');
            $table->unsignedBigInteger('staff_id');
        });

        $this->category = ProgramCategory::create(['name' => 'Homeschooling']);
        $this->focus = ProgramFocus::create(['program_category_id' => $this->category->id, 'name' => 'Homeschooling — Core']);

        $role = Role::create(['permissions' => ['class_content_create'], 'status' => 1]);
        $this->teacher = Staff::create(['role_id' => $role->id, 'first_name' => 'Jane', 'last_name' => 'Doe', 'status' => 1]);

        $this->service = new ProgramCsvImportService();
    }

    private function cells(array $overrides = []): array
    {
        return array_merge([
            'title'    => 'Test Course',
            'category' => 'Homeschooling',
        ], $overrides);
    }

    public function test_valid_row_creates_an_unpublished_program(): void
    {
        $parsed = $this->service->parseRow($this->cells(), null);

        $this->assertSame([], $parsed['errors']);

        $program = $this->service->apply($parsed, null);

        $this->assertTrue($program->exists);
        $this->assertSame('Test Course', $program->title);
        $this->assertEquals(0, $program->status, 'a new program must default to unpublished, even though the status column itself defaults to active');
    }

    public function test_published_yes_publishes_a_new_program(): void
    {
        $parsed = $this->service->parseRow($this->cells(['published' => 'yes']), null);
        $program = $this->service->apply($parsed, null);

        $this->assertEquals(1, $program->status);
    }

    public function test_unknown_category_is_a_row_error(): void
    {
        $parsed = $this->service->parseRow($this->cells(['category' => 'Not A Real Category']), null);

        $this->assertArrayHasKey('category', $parsed['errors']);
    }

    public function test_unknown_teacher_is_a_row_error(): void
    {
        $parsed = $this->service->parseRow($this->cells(['teachers' => 'Nobody Real']), null);

        $this->assertArrayHasKey('teachers', $parsed['errors']);
    }

    public function test_known_teacher_resolves_to_its_staff_id(): void
    {
        $parsed = $this->service->parseRow($this->cells(['teachers' => 'Jane Doe']), null);

        $this->assertSame([], $parsed['errors']);
        $this->assertEquals([$this->teacher->id], $parsed['teacherIds']);
    }

    public function test_sample_row_is_rejected(): void
    {
        $parsed = $this->service->parseRow($this->cells(['title' => '[SAMPLE] Demo Course']), null);

        $this->assertArrayHasKey('title', $parsed['errors']);
        $this->assertSame([], $parsed['attrs']);
    }

    public function test_blank_cell_keeps_the_existing_value_on_update(): void
    {
        $existing = Program::create([
            'program_category_id' => $this->category->id,
            'title' => 'Existing Course',
            'slug'  => 'existing-course',
            'price' => 'PKR 5,000',
            'status' => 1,
        ]);

        // No 'price' key at all in this row - a blank/missing cell.
        $parsed = $this->service->parseRow($this->cells(['title' => 'Existing Course']), $existing);
        $this->assertArrayNotHasKey('price', $parsed['attrs']);

        $updated = $this->service->apply($parsed, $existing);
        $this->assertSame('PKR 5,000', $updated->fresh()->price);
    }

    public function test_reimporting_the_same_row_updates_in_place_without_duplicating(): void
    {
        $row = $this->cells(['title' => 'Repeat Course']);

        $first = $this->service->apply($this->service->parseRow($row, null), null);
        $existingSecondTime = $this->service->findExisting('Repeat Course');
        $second = $this->service->apply($this->service->parseRow($row, $existingSecondTime), $existingSecondTime);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Program::where('title', 'Repeat Course')->count());
    }

    public function test_internal_cost_fields_are_stored_separately_from_the_program(): void
    {
        $parsed = $this->service->parseRow($this->cells([
            'complexity_factor'   => '1.5',
            'teacher_pay_total'   => '12000',
            'break_even_students' => '4',
        ]), null);

        $this->assertArrayNotHasKey('complexity_factor', $parsed['attrs'], 'must never land on the programs table itself');

        $program = $this->service->apply($parsed, null);

        $this->assertNotNull($program->internalCost);
        $this->assertEquals('1.5', $program->internalCost->complexity_factor);
        $this->assertFalse(
            array_key_exists('complexity_factor', $program->toArray()),
            'Program::toArray() (what any public JSON response would serialise) must never contain an internal cost field'
        );
    }
}
