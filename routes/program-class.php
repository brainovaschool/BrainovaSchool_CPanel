<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebsiteSetup\ProgramClassAdminController;
use App\Http\Controllers\WebsiteSetup\ProgramClassController;
use App\Http\Controllers\WebsiteSetup\ProgramClassCoordinatorController;
use App\Http\Controllers\WebsiteSetup\ProgramClassGradeController;
use App\Http\Controllers\WebsiteSetup\ProgramClassGradingController;
use App\Http\Controllers\WebsiteSetup\ProgramProgressController;
use App\Http\Controllers\WebsiteSetup\ProgramCourseHubController;
use App\Http\Controllers\WebsiteSetup\LearningHubOverviewController;
use App\Http\Controllers\WebsiteSetup\ProgramClassMarkSubmissionController;
use App\Http\Controllers\WebsiteSetup\ProgramClassMaterialController;
use App\Http\Controllers\WebsiteSetup\ProgramClassActivityController;
use App\Http\Controllers\WebsiteSetup\ProgramClassFileController;
use App\Http\Controllers\WebsiteSetup\ProgramUnitController;
use App\Http\Controllers\WebsiteSetup\ProgramModuleController;
use App\Http\Controllers\WebsiteSetup\ProgramLiveClassController;
use App\Http\Controllers\Admin\HomeworkController;

/** The newer, simpler alternative to routes/class-content.php for
 *  program-based courses - a teacher adds/edits their own Program's
 *  classes directly (no Class/Section/Subject link needed), a Coordinator
 *  approves or sends them back. Authorization lives in the controllers
 *  (Program::teachers() / Staff::coordinatees()), not a PermissionCheck
 *  gate, since a Teacher reaching this has nothing to do with the
 *  class_content_* permission set. */
Route::middleware(saasMiddleware())->group(function () {
    Route::group(['middleware' => ['XssSanitizer']], function () {
        Route::group(['middleware' => ['lang', 'CheckSubscription']], function () {

            // Same deliberately-outside-AdminPanel pattern as
            // class-content-material.download - the signed URL is the
            // access control.
            Route::get('/program-class/materials/{material}/download', [ProgramClassMaterialController::class, 'download'])
                ->name('program-class-material.download')
                ->middleware('signed');

            // A student needs this too (to open what they submitted), so
            // it sits outside AdminPanel the same way - the signed URL
            // itself is the access control. {index} is only given for a
            // 'material_{id}' mark's submission_files (possibly several
            // attachments) - omitted, this resolves the old single
            // submission_link_url/submission_storage_key pair instead.
            Route::get('/program-class/mark-submissions/{mark}/download/{index?}', [ProgramClassMarkSubmissionController::class, 'download'])
                ->name('program-class-mark-submission.download')
                ->middleware('signed');

            // Same pattern as program-class-material.download above.
            Route::get('/program-class/activities/{activity}/download', [ProgramClassActivityController::class, 'download'])
                ->name('program-class-activity.download')
                ->middleware('signed');

            // Project/Quiz/Worksheet/Assignment's own uploaded file - keyed
            // by {id, type} rather than a child row id, since these four are
            // single fields directly on the ProgramClass itself.
            Route::get('/program-class/{id}/file/{type}/download', [ProgramClassFileController::class, 'download'])
                ->name('program-class-file.download')
                ->middleware('signed');

            Route::group(['middleware' => ['auth.routes', 'AdminPanel']], function () {

                Route::controller(ProgramClassController::class)->prefix('program-class')->name('program-class.')->group(function () {
                    Route::get('/{programId}/create',    'create')->name('create');
                    Route::post('/{programId}/store',     'store')->name('store')->middleware('DemoCheck');
                    // Bulk-import a whole course's lessons (+ their materials)
                    // from one zip in a single go - see ProgramClassRepository::
                    // bulkStore() for the lessons.csv/materials.csv/files
                    // format this expects.
                    Route::get('/{programId}/bulk-create', 'bulkCreate')->name('bulk-create');
                    Route::post('/{programId}/bulk-store',  'bulkStore')->name('bulk-store')->middleware('DemoCheck');
                    Route::get('/bulk-sample-zip',           'downloadBulkSample')->name('bulk-sample-zip');
                    Route::get('/edit/{id}',               'edit')->name('edit');
                    Route::put('/update/{id}',              'update')->name('update')->middleware('DemoCheck');
                    Route::delete('/delete/{id}',           'delete')->name('delete')->middleware('DemoCheck');
                    Route::post('/submit/{id}',             'submit')->name('submit')->middleware('DemoCheck');
                    Route::get('/{id}/quiz-analytics',      'quizAnalytics')->name('quiz-analytics');
                    // Lets a teacher/admin download this quiz's current CSV
                    // question set - see ProgramClassController::downloadQuizCsv().
                    Route::get('/{id}/quiz-csv',            'downloadQuizCsv')->name('quiz-csv');
                    // Same static Quiz_Template.csv as Homework's own sample
                    // download (homework.download-sample) - a separate route
                    // only because that one sits behind FeatureCheck:homework,
                    // which has nothing to do with whether this school uses
                    // Program Class quizzes at all.
                    Route::get('/quiz-sample-csv', [HomeworkController::class, 'downloadSample'])->name('quiz-sample-csv');
                });

                // Grade is scoped to a Program (every lesson in it,
                // filterable by student), not a single lesson - the
                // {programId} here is a program_id.
                Route::controller(ProgramClassGradeController::class)->prefix('program-class')->name('program-class.')->group(function () {
                    Route::get('/{programId}/grade',  'edit')->name('grade.edit');
                    Route::post('/{programId}/grade', 'update')->name('grade.update')->middleware('DemoCheck');
                });

                // Learning Hub > Overview - one browse/catalog page across
                // all 4 Course Catalogue categories, replacing the need to
                // open each category's own separate Overview page - see
                // LearningHubOverviewController.
                Route::get('/learning-hub/overview', [LearningHubOverviewController::class, 'index'])->name('learning-hub.overview');

                // "Courses" - the Learning Hub front door for Program-based
                // courses (lists whichever ones this viewer can manage, each
                // linking into Units & Modules/Grading/Progress Reports/
                // Course Details) - see ProgramCourseHubController.
                Route::get('/program-courses', [ProgramCourseHubController::class, 'index'])->name('program-course-hub.index');

                Route::get('/program-class-grading', [ProgramClassGradingController::class, 'index'])->name('program-class-grading.index');

                Route::get('/program-class-progress', [ProgramProgressController::class, 'index'])->name('program-class-progress.index');

                // Course Details' "Preview" button calls this via fetch() -
                // see ProgramClassMaterialController::previewUrl().
                Route::get('/program-class/materials/{material}/preview-url', [ProgramClassMaterialController::class, 'previewUrl'])
                    ->name('program-class-material.preview-url');

                // Course Details' own "Add a resource" mini-form - see
                // ProgramClassMaterialController::quickAdd().
                Route::post('/program-class/{programClass}/materials/quick-add', [ProgramClassMaterialController::class, 'quickAdd'])
                    ->name('program-class-material.quick-add')->middleware('DemoCheck');
                // Same, for a Resource attached to a whole Module/Unit
                // instead of one Lesson - see ProgramClassMaterialController::
                // quickAddToModule()/quickAddToUnit().
                Route::post('/program-class-modules/{module}/materials/quick-add', [ProgramClassMaterialController::class, 'quickAddToModule'])
                    ->name('program-module-material.quick-add')->middleware('DemoCheck');
                Route::post('/program-class-units/{unit}/materials/quick-add', [ProgramClassMaterialController::class, 'quickAddToUnit'])
                    ->name('program-unit-material.quick-add')->middleware('DemoCheck');

                Route::delete('/program-class/materials/{material}', [ProgramClassMaterialController::class, 'destroy'])
                    ->name('program-class-material.destroy')->middleware('DemoCheck');

                // Visibility toggle + "pick the number" reorder - both
                // called via fetch() from Units & Modules' Resources panel
                // (and Course Details' own Resources list, for the toggle).
                Route::post('/program-class/materials/{material}/toggle-visibility', [ProgramClassMaterialController::class, 'toggleVisibility'])
                    ->name('program-class-material.toggle-visibility')->middleware('DemoCheck');
                Route::post('/program-class/materials/bulk-visibility', [ProgramClassMaterialController::class, 'bulkSetVisibility'])
                    ->name('program-class-material.bulk-visibility')->middleware('DemoCheck');
                Route::post('/program-class/materials/{material}/order', [ProgramClassMaterialController::class, 'updateOrder'])
                    ->name('program-class-material.update-order')->middleware('DemoCheck');
                Route::post('/program-class/materials/{material}/gradable', [ProgramClassMaterialController::class, 'setGradable'])
                    ->name('program-class-material.set-gradable')->middleware('DemoCheck');
                Route::post('/program-class/materials/{material}/label', [ProgramClassMaterialController::class, 'updateLabel'])
                    ->name('program-class-material.update-label')->middleware('DemoCheck');

                // Teacher uploads a replacement file/link for a Resource (stays
                // pending - the live one keeps serving students) - Coordinator
                // review (optional, if one is assigned) then Admin approval.
                // See ProgramClassMaterialController::uploadRevision() and the
                // two decide* methods below.
                Route::post('/program-class/materials/{material}/revision', [ProgramClassMaterialController::class, 'uploadRevision'])
                    ->name('program-class-material.upload-revision')->middleware('DemoCheck');
                Route::post('/program-class/materials/{material}/revision/coordinator-decide', [ProgramClassMaterialController::class, 'coordinatorDecideRevision'])
                    ->name('program-class-material.coordinator-decide-revision')->middleware('DemoCheck');
                Route::post('/program-class/materials/{material}/revision/admin-decide', [ProgramClassMaterialController::class, 'adminDecideRevision'])
                    ->name('program-class-material.admin-decide-revision')->middleware('DemoCheck');
                // Course Details' "Preview update" link opens this for a pending
                // (not-yet-approved) resource - see ProgramClassMaterialController::pendingPreview().
                Route::get('/program-class/materials/{material}/pending-preview', [ProgramClassMaterialController::class, 'pendingPreview'])
                    ->name('program-class-material.pending-preview');

                // Same upload -> Coordinator (optional) -> Admin review chain as
                // the materials.* routes above, for a lesson's Project/Quiz/
                // Worksheet/Assignment instead - see ProgramClassFileController.
                Route::post('/program-class/{id}/file/{type}/revision', [ProgramClassFileController::class, 'uploadRevision'])
                    ->name('program-class-file.upload-revision')->middleware('DemoCheck');
                Route::post('/program-class/{id}/file/{type}/revision/coordinator-decide', [ProgramClassFileController::class, 'coordinatorDecideRevision'])
                    ->name('program-class-file.coordinator-decide-revision')->middleware('DemoCheck');
                Route::post('/program-class/{id}/file/{type}/revision/admin-decide', [ProgramClassFileController::class, 'adminDecideRevision'])
                    ->name('program-class-file.admin-decide-revision')->middleware('DemoCheck');
                Route::get('/program-class/{id}/file/{type}/pending-preview', [ProgramClassFileController::class, 'pendingPreview'])
                    ->name('program-class-file.pending-preview');

                // Release-to-students switch for this gradable item - see
                // ProgramClassFileController::toggleVisibility().
                Route::post('/program-class/{id}/file/{type}/toggle-visibility', [ProgramClassFileController::class, 'toggleVisibility'])
                    ->name('program-class-file.toggle-visibility')->middleware('DemoCheck');

                Route::controller(ProgramClassCoordinatorController::class)->prefix('program-class-coordinator')->name('program-class-coordinator.')->group(function () {
                    Route::get('/',             'index')->name('index')->middleware('PermissionCheck:class_content_coordinator_review');
                    Route::get('/show/{id}',    'show')->name('show')->middleware('PermissionCheck:class_content_coordinator_review');
                    Route::post('/decide/{id}', 'decide')->name('decide')->middleware('PermissionCheck:class_content_coordinator_review', 'DemoCheck');
                });

                Route::post('/program-class-admin/decide/{id}', [ProgramClassAdminController::class, 'decide'])
                    ->name('program-class-admin.decide')->middleware('DemoCheck');

                // Units & Modules - see ProgramUnitController/ProgramModuleController.
                // One page per Program (program-unit.index); units and
                // modules are created/edited/deleted from forms on that same
                // page, so there's no separate create/edit view for either.
                Route::controller(ProgramUnitController::class)->prefix('program-class-units')->name('program-unit.')->group(function () {
                    Route::get('/sample-csv',       'downloadSample')->name('sample-csv');
                    Route::get('/{programId}',      'index')->name('index');
                    Route::post('/{programId}',     'store')->name('store')->middleware('DemoCheck');
                    Route::post('/{programId}/import', 'importCsv')->name('import')->middleware('DemoCheck');
                    // Checkbox "Delete selected" on this page - see
                    // ProgramUnitController::bulkDeleteLessons().
                    Route::post('/{programId}/bulk-delete-lessons', 'bulkDeleteLessons')->name('bulk-delete-lessons')->middleware('DemoCheck');
                    // Academic curriculum only - a zip scoped to one of the
                    // program's 6 Terms (see ProgramUnitController::importTermZip()).
                    Route::post('/term/{termId}/import', 'importTermZip')->name('term.import')->middleware('DemoCheck');
                    Route::put('/unit/{id}',        'update')->name('update')->middleware('DemoCheck');
                    Route::delete('/unit/{id}',     'destroy')->name('destroy')->middleware('DemoCheck');
                    // "Pick the number" reorder for a lesson - see
                    // ProgramUnitController::updateLessonOrder().
                    Route::post('/lesson/{lessonId}/order', 'updateLessonOrder')->name('update-lesson-order')->middleware('DemoCheck');
                    // One-click fix for lessons stuck in Draft/review from
                    // before admin-created content auto-approved - see
                    // ProgramUnitController::approveAllLessons().
                    Route::post('/{programId}/approve-all-lessons', 'approveAllLessons')->name('approve-all-lessons')->middleware('DemoCheck');
                });

                Route::controller(ProgramModuleController::class)->prefix('program-class-modules')->name('program-module.')->group(function () {
                    Route::post('/{unitId}',    'store')->name('store')->middleware('DemoCheck');
                    Route::put('/{id}',         'update')->name('update')->middleware('DemoCheck');
                    Route::delete('/{id}',      'destroy')->name('destroy')->middleware('DemoCheck');
                });

                // Course Details' "Live classes" mini-form - see
                // ProgramLiveClassController. Scheduling one notifies every
                // student enrolled in that Program (Program::students()).
                Route::controller(ProgramLiveClassController::class)->prefix('program-live-class')->name('program-live-class.')->group(function () {
                    Route::post('/{programId}', 'store')->name('store')->middleware('DemoCheck');
                    Route::delete('/{id}',      'destroy')->name('destroy')->middleware('DemoCheck');
                });

            });
        });
    });
});
