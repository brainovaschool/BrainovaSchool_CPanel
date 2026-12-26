<?php

use App\Http\Controllers\StudentLeaveController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Library\BookController;
use App\Http\Controllers\Library\IssueBookController;
use App\Http\Controllers\StudentPanel\FeesController;
use App\Repositories\StudentPanel\AttendanceRepository;
use App\Http\Controllers\StudentPanel\ProfileController;
use App\Http\Controllers\StudentPanel\AiHelpController;
use App\Http\Controllers\StudentPanel\AvatarController;
use App\Http\Controllers\StudentPanel\ClassContentController;
use App\Http\Controllers\StudentPanel\CourseCategoryController;
use App\Http\Controllers\StudentPanel\ProgramClassQuizController;
use App\Http\Controllers\StudentPanel\IslandController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use App\Http\Controllers\StudentPanel\HomeworkController;
use App\Http\Controllers\StudentPanel\DashboardController;
use App\Http\Controllers\StudentPanel\MarksheetController;
use App\Http\Controllers\StudentPanel\AttendanceController;
use App\Http\Controllers\StudentPanel\OnlineExamController;
use App\Http\Controllers\StudentPanel\ExamRoutineController;
use App\Http\Controllers\StudentPanel\SubjectListController;
use App\Http\Controllers\StudentPanel\ClassRoutineController;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Modules\VehicleTracker\Http\Controllers\StudentPanelTransportController;


Route::middleware(saasMiddleware())->group(function () {
    Route::group(['middleware' => ['XssSanitizer']], function () {
        Route::group(['middleware' => ['lang', 'CheckSubscription']], function () {
            Route::group(['middleware' => 'StudentPanel'], function () {
                Route::group(['middleware' => ['auth.routes']], function () {

                    Route::controller(DashboardController::class)->prefix('student-panel-dashboard')->group(function () {
                        Route::get('/', 'index')->name('student-panel-dashboard.index');
                        Route::get('/guide', 'guide')->name('student-panel-dashboard.guide');
                        Route::post('search-student-menu-data', 'searchStudentMenuData')->name('search-student-menu-data');
                        Route::post('daily-goals', 'saveDailyGoals')->name('student-panel-dashboard.save-daily-goals');
                        Route::post('reflection', 'saveReflection')->name('student-panel-dashboard.save-reflection');
                    });

                    Route::controller(AiHelpController::class)->prefix('student-panel-ai-help')->group(function () {
                        Route::get('/',            'index')->name('student-panel-ai-help.index');
                        Route::post('/ask',        'ask')->name('student-panel-ai-help.ask');
                        Route::post('/teach-kea',  'teachKea')->name('student-panel-ai-help.teach-kea');
                        Route::post('/fact-check', 'factCheck')->name('student-panel-ai-help.fact-check');
                    });

                    Route::controller(AvatarController::class)->prefix('student-panel-avatar')->name('student-panel-avatar.')->group(function () {
                        Route::get('/',                  'index')->name('index');
                        Route::post('/purchase',         'purchase')->name('purchase');
                        Route::post('/select-avatar',    'selectAvatar')->name('select-avatar');
                        Route::post('/select-outfit',    'selectOutfit')->name('select-outfit');
                        Route::post('/select-hat',       'selectHat')->name('select-hat');
                        Route::post('/toggle-accessory', 'toggleAccessory')->name('toggle-accessory');
                        Route::post('/save-profile',     'saveProfile')->name('save-profile');
                    });

                    Route::controller(IslandController::class)->prefix('student-panel-island')->name('student-panel-island.')->group(function () {
                        Route::get('/',                  'index')->name('index');
                        Route::post('/purchase',         'purchase')->name('purchase');
                        Route::post('/place-item',       'placeItem')->name('place-item');
                        Route::post('/place-avatar',     'placeAvatar')->name('place-avatar');
                        Route::post('/choose-theme',     'chooseTheme')->name('choose-theme');
                        Route::get('/room/{buildingId}', 'room')->name('room');
                    });

                    Route::controller(ClassContentController::class)->prefix('student-panel-class-content')->name('student-panel-class-content.')->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::post('/complete', 'complete')->name('complete');
                        Route::get('/lesson/{id}', 'lesson')->name('lesson');
                        Route::get('/{id}', 'show')->name('show');
                    });

                    Route::controller(CourseCategoryController::class)->prefix('student-panel-course')->name('student-panel-course.')->group(function () {
                        Route::get('/learning-hub/overview', 'learningHubOverview')->name('learning-hub-overview');
                        Route::get('/learning-hub/courses', 'learningHubCourses')->name('learning-hub-courses');
                        Route::get('/learning-hub/progress', 'learningHubProgress')->name('learning-hub-progress');
                        Route::get('/{category}/overview', 'overview')->name('overview')->where('category', 'homeschooling|academics-boost|beyond-academics|beyond-screens');
                        Route::get('/{category}/course-details', 'courseDetails')->name('course-details')->where('category', 'homeschooling|academics-boost|beyond-academics|beyond-screens');
                        Route::get('/{category}/progress-report', 'progressReport')->name('progress-report')->where('category', 'homeschooling|academics-boost|beyond-academics|beyond-screens');
                        Route::post('/submit', 'submit')->name('submit')->middleware('DemoCheck');
                        Route::get('/materials/{material}/preview-url', 'materialPreviewUrl')->name('material-preview-url');
                    });

                    /** The Program-Class-lesson counterpart to
                     *  student-panel-homework.take-quiz / .submit-interactive-quiz
                     *  (routes/web.php) - same quiz engine, different owner.
                     *  See ProgramClassQuizController. */
                    Route::controller(ProgramClassQuizController::class)->prefix('student-panel-program-class-quiz')->name('student-panel-program-class-quiz.')->group(function () {
                        Route::get('/take/{id}', 'takeQuiz')->name('take-quiz');
                        // No DemoCheck here, matching the Homework quiz's own
                        // submit-interactive-quiz route (routes/web.php) -
                        // taking a quiz isn't the kind of destructive action
                        // DemoCheck exists to block.
                        Route::post('/submit', 'submitInteractiveQuiz')->name('submit-interactive-quiz');
                    });

                    Route::controller(ProfileController::class)->prefix('student-panel')->group(function () {
                        Route::get('/profile',              'profile')->name('student-panel.profile');
                        Route::get('/profile/edit',         'edit')->name('student-panel.profile.edit');
                        Route::put('/profile/update',       'update')->name('student-panel.profile.update')->middleware('DemoCheck');

                        Route::get('/password/update',      'passwordUpdate')->name('student-panel.password-update');
                        Route::put('/password/update/store', 'passwordUpdateStore')->name('student-panel.password-update-store')->middleware('DemoCheck');
                    });

                    Route::group(['middleware' => ['FeatureCheck:academic', 'PermissionCheck:student_panel_subject_list_view']], function () {
                        Route::controller(SubjectListController::class)->prefix('student-panel-subject-list')->group(function () {
                            Route::get('/', 'index')->name('student-panel-subject-list.index');
                        });
                    });

                    Route::group(['middleware' => ['FeatureCheck:routine', 'PermissionCheck:student_panel_class_routine_view']], function () {
                        Route::controller(ClassRoutineController::class)->prefix('student-panel-class-routine')->group(function () {
                            Route::get('/', 'index')->name('student-panel-class-routine.index');
                            Route::get('/pdf-generate', 'generatePDF')->name('student-panel-class-routine.pdf-generate');
                        });
                    });
                    Route::group(['middleware' => ['FeatureCheck:routine', 'PermissionCheck:student_panel_exam_routine_view']], function () {
                        Route::controller(ExamRoutineController::class)->prefix('student-panel-exam-routine')->group(function () {
                            Route::get('/', 'index')->name('student-panel-exam-routine.index');
                            Route::post('/search', 'search')->name('student-panel-exam-routine.search');
                            Route::get('/pdf-generate/{type}', 'generatePDF')->name('student-panel-exam-routine.pdf-generate');
                        });
                    });

                    Route::group(['middleware' => ['FeatureCheck:online_examination', 'PermissionCheck:student_panel_online_examination_view']], function () {
                        Route::controller(OnlineExamController::class)->prefix('student-panel-online-examination')->group(function () {
                            Route::get('/', 'index')->name('student-panel-online-examination.index');
                            Route::get('/view/{id}', 'view')->name('student-panel-online-examination.view');
                            Route::get('/result-view/{id}', 'resultView')->name('student-panel-online-examination.result-view');
                            Route::post('/answer-submit', 'answerSubmit')->name('student-panel-online-examination.answer-submit');
                        });
                    });

                    Route::group(['middleware' => ['FeatureCheck:report', 'PermissionCheck:student_panel_marksheet_view']], function () {
                        Route::controller(MarksheetController::class)->prefix('student-panel-marksheet')->group(function () {
                            Route::get('/', 'index')->name('student-panel-marksheet.index');
                            Route::post('/search', 'search')->name('student-panel-marksheet.search');
                            Route::get('/pdf-generate/{type}', 'generatePDF')->name('student-panel-marksheet.pdf-generate');
                        });
                    });

                    Route::group(['middleware' => ['FeatureCheck:attendance', 'PermissionCheck:student_panel_attendance_view']], function () {
                        Route::controller(AttendanceController::class)->prefix('student-panel-attendance')->group(function () {
                            Route::get('/', 'index')->name('student-panel-attendance.index');
                            Route::any('/search', 'search')->name('student-panel-attendance.search');
                            Route::post('/attendance', 'attendance')->name('student-panel-attendance.attendance');
                        });
                    });

                    Route::group(['middleware' => ['FeatureCheck:fees', 'PermissionCheck:student_panel_fees_view']], function () {
                        Route::controller(FeesController::class)->prefix('student-panel-fees')->group(function () {
                            Route::get('/', 'index')->name('student-panel-fees.index');
                            Route::get('pay-modal', 'payModal');
                            Route::post('pay-with-stripe', 'payWithStripe')->name('student-panel-fees.pay-with-stripe');
                            Route::get('pay-with-paypal', 'payWithPaypal')->name('student-panel-fees.pay-with-paypal');
                            Route::get('payment-success', 'paymentSuccess')->name('student-panel-fees.payment.success');
                            Route::get('payment-cancel', 'paymentCancel')->name('student-panel-fees.payment.cancel');
                            Route::get('proof-modal', 'proofModal');
                            Route::post('submit-payment-proof', 'submitPaymentProof')->name('student-panel-fees.submit-payment-proof');
                        });
                    });

                    Route::group(['middleware' => ['PermissionCheck:student_panel_homeworks_view']], function () {
                        Route::controller(HomeworkController::class)->group(function () {
                            Route::get('stundet/panel/homeworks', 'index')->name('student-panel-homeworks.index');
                            Route::post('stundet/panel/homework/submit/', 'submit')->name('student-panel.homework.submit');

                            Route::get('stundet/panel/homework-answer/{id}', 'homeworkAnswer')->name('student-panel-homeworks.answer');
                            Route::post('stundet/panel/homework-answer-submit', 'homeworkAnswerSubmit')->name('student-panel-homeworks.answer-submit');
                        });
                    });

                    Route::group(['middleware' => ['PermissionCheck:student_panel_library_view']], function () {
                        Route::controller(BookController::class)->group(function () {
                            Route::get('stundet/panel/books', 'indexStudent')->name('student-panel-book.index');
                        });

                        Route::controller(IssueBookController::class)->group(function () {
                            Route::get('stundet/panel/issue-books', 'indexStudent')->name('student-panel-issue-books.index');
                        });
                    });

                    Route::group(['middleware' => ['PermissionCheck:student_panel_gmeet_view']], function () {
                        Route::controller(DashboardController::class)->group(function () {
                            Route::get('student-panel-gmeet/', 'gmeet')->name('student-panel-gmeet.index');
                        });
                    });

                    Route::group(['middleware' => ['PermissionCheck:student_panel_notices_view']], function () {
                        Route::controller(DashboardController::class)->group(function () {
                            Route::get('student-panel-notices/', 'notices')->name('student-panel-notices.index');
                        });
                    });

                    Route::group(['middleware' => ['PermissionCheck:student_panel_leave_view']], function () {
                        Route::controller(StudentLeaveController::class)->group(function () {
                            Route::get('student-panel-leave/', 'index')->name('student-panel-leave.index');
                        });

                        Route::prefix('student')->name('student.')->group(function () {
                            Route::prefix('leave')->controller(StudentLeaveController::class)->name('leave.')->group(function () {
                                Route::get('/', 'index')->name('index');
                                Route::post('/store', 'store')->name('store');
                                Route::get('/edit/{id}', 'edit')->name('edit');
                                Route::delete('/delete/{id}', 'destroy')->name('destroy');
                            });
                        });
                    });



                    Route::group(['middleware' => ['PermissionCheck:student_panel_transport_view']], function () {
                        Route::controller(StudentPanelTransportController::class)->prefix('student-panel-transport')->group(function () {
                            Route::get('/schdule', 'schdule')->name('student-panel-transport.schdule');
                            Route::get('/report', 'report')->name('student-panel-transport.report');
                            Route::get('/report-details/{id}', 'reportDetails')->name('student-panel-transport.report-details');
                            Route::get('/livetrack', 'livetrack')->name('student-panel-transport.livetrack');
                        });
                    });

                });
            });
        });
    });
});


Route::get('student-class-routine-pdf',                     [ClassRoutineController::class, 'generatePDF']);
Route::get('student-exam-routine-pdf/{exam_type_id}',       [ExamRoutineController::class, 'examRoutinePDF']);
Route::get('student-marksheet-pdf/{exam_type_id}',          [MarksheetController::class, 'generatePDF'])->name('student.marksheet-pdf');

Route::get('student-fees/pay-with-stripe/{fee_assign_children_id}', [FeesController::class, 'studentFeesPayWithStripe'])->name('student-fees.pay-with-stripe');
Route::post('student-fees/pay-with-stripe/store', [FeesController::class, 'studentFeesPayWithStripeStore'])->name('student-fees.pay-with-stripe.store');

Route::get('student-fees/pay-with-paypal/{fee_assign_children_id}', [FeesController::class, 'studentFeesPayWithPayPal'])->name('student-fees.pay-with-paypal');
Route::get('student-fees/paypal-payment-success',   [FeesController::class, 'studentFeesPayPalPaymentSuccess'])->name('student-fees.paypal-payment-success');
Route::get('student-fees/payment-success',   [FeesController::class, 'studentFeesPaymentSuccess'])->name('student-fees.payment-success');
Route::get('student-fees/payment-cancel',    [FeesController::class, 'studentFeesPaymentCancel'])->name('student-fees.payment-cancel');
Route::get('student-fees/payment-error',     [FeesController::class, 'studentFeesPaymentError'])->name('student-fees.payment-error');
