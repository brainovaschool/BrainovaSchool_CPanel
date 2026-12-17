<?php

namespace App\Repositories\StudentInfo;

use App\Models\Role;
use App\Models\SiblingFeesDiscount;
use App\Models\Staff\Staff;
use App\Models\StudentInfo\ParentGuardian;
use App\Models\StudentSpecialDiscount;
use App\Models\User;
use App\Enums\Settings;
use App\Models\Session;
use App\Enums\ApiStatus;
use Illuminate\Support\Str;
use App\Traits\CommonHelperTrait;
use App\Traits\ReturnFormatTrait;
use Illuminate\Support\Facades\DB;
use App\Models\StudentInfo\Student;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Builder;
use App\Models\StudentInfo\SessionClassStudent;
use App\Interfaces\StudentInfo\StudentInterface;
use App\Models\Academic\SubjectAssignChildren;

class StudentRepository implements StudentInterface
{
    use ReturnFormatTrait;
    use CommonHelperTrait;

    private $model;

    public function __construct(Student $model)
    {
        $this->model = $model;
    }

    public function all()
    {
        return $this->model->active()->get();
    }

    public function getStudents($request, ?int $teacherStaffId = null)
    {
        $query = SessionClassStudent::query()
            ->where('session_id', setting('session'))
            ->where('classes_id', $request->class)
            ->where('section_id', $request->section)
            ->when(request()->filled('gender'), function ($q) use ($request) {
                $q->whereHas('student', fn($q) => $q->where('gender_id', $request->gender));
            })
            ->with('student');

        if ($teacherStaffId !== null) {
            $this->applyTeacherClassSectionScope($query, $teacherStaffId);
        }

        return $query->get();
    }


    // Excludes disabled (status = INACTIVE) students - those belong on the
    // separate Disabled Students page, so a row left showing here after an
    // admin disables a student looked like a delete/disable that silently
    // failed.
    public function getPaginateAll()
    {
        return SessionClassStudent::whereHas('student', fn ($q) => $q->active())->where('session_id', setting('session'))->latest()->with('student', 'class', 'section')->paginate(Settings::PAGINATE);
    }

    public function getPaginateAllForTeacher(int $staffId)
    {
        $query = SessionClassStudent::whereHas('student', fn ($q) => $q->active())
            ->where('session_id', setting('session'));
        $this->applyTeacherClassSectionScope($query, $staffId);

        return $query->latest()->with('student', 'class', 'section')->paginate(Settings::PAGINATE);
    }
    public function getSessionStudent($id)
    {
        return SessionClassStudent::where('id', $id)->first();
    }

    /** All of a student's current enrollments this session, primary
     *  first — used by the "Enroll in another class" screen to show
     *  what they're already in. */
    public function getEnrollments(int $studentId)
    {
        return SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $studentId)
            ->with(['class', 'section'])
            ->orderByRaw("enrollment_type = 'primary' desc")
            ->get();
    }

    /** Adds a SECONDARY (short-course) enrollment alongside whatever the
     *  student already has — never touches their primary enrollment. A
     *  student can hold any number of these at once. */
    public function addSecondaryEnrollment($request, int $studentId): array
    {
        try {
            $row                 = new SessionClassStudent();
            $row->session_id     = setting('session');
            $row->student_id     = $studentId;
            $row->classes_id     = $request->class;
            $row->section_id     = $request->section ?: null;
            $row->shift_id       = $request->shift ?: null;
            $row->roll           = $request->roll_no;
            $row->enrollment_type = SessionClassStudent::SECONDARY;
            $row->save();

            return $this->responseWithSuccess(___('alert.created_successfully'), []);
        } catch (\Throwable $th) {
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    /** Removes one short-course enrollment only — the row must already
     *  be marked 'secondary', so this can never be used to delete a
     *  student's primary/main enrollment (use the full student delete
     *  for that). Past homework/attendance/exam records for that class
     *  are left as-is — this only stops it showing up going forward. */
    public function removeSecondaryEnrollment(int $sessionClassStudentId): array
    {
        try {
            $row = SessionClassStudent::where('id', $sessionClassStudentId)->secondary()->first();
            if (!$row) {
                return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
            }
            $row->delete();

            return $this->responseWithSuccess(___('alert.deleted_successfully'), []);
        } catch (\Throwable $th) {
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }


    public function searchStudents($request, ?int $teacherStaffId = null)
    {
        $students = SessionClassStudent::query();
        $students = $students->whereHas('student', fn ($q) => $q->active())->where('session_id', setting('session'));

        if ($teacherStaffId !== null) {
            $this->applyTeacherClassSectionScope($students, $teacherStaffId);
        }

        if ($request->class != "") {
            $students = $students->where('classes_id', $request->class);
        }
        if ($request->section != "") {
            $students = $students->where('section_id', $request->section);
        }
        if ($request->keyword != "") {
            $students = $students->whereHas('student', function ($query) use ($request) {
                $query->where('admission_no', 'LIKE', "%{$request->keyword}%")
                    ->orWhere('first_name', 'LIKE', "%{$request->keyword}%")
                    ->orWhere('last_name', 'LIKE', "%{$request->keyword}%")
                    ->orWhere('roll_no', 'LIKE', "%{$request->keyword}%")
                    ->orWhere('dob', 'LIKE', "%{$request->keyword}%");
            });
        }
        if ($request->department != "") {
            $students = $students->whereHas('student', function ($query) use ($request) {
                $query->where('department_id', $request->department);
            });
        }
        if ($request->age != "") {
            $students = $students->whereHas('student.user', function ($query) use ($request) {
                $query->whereRaw('TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) = ?', [$request->age]);
            });
        }
        if ($request->parent_name != "") {
            $students = $students->whereHas('student.parent', function ($query) use ($request) {
                $query->where('guardian_name', 'LIKE', "%{$request->parent_name}%");
            });
        }

        return $students->paginate(Settings::PAGINATE);
    }

    public function store($request)
    {
        DB::beginTransaction();
        try {
            // if($this->model->count() >= setting('student_limit'))
            if ($this->model->count() >= activeSubscriptionStudentLimit() && env('APP_SAAS'))
                return $this->responseWithError(___('alert.Student limit is over.'), []);

            $role                     = Role::find(6); // student role id 6

            $user                    = new User();
            $user->name              = $request->first_name . ' ' . $request->last_name;
            $user->email             = $request->email  != "" ? $request->email :  NULL;
            $user->phone             = $request->mobile != "" ? $request->mobile :  NULL;
            $user->admission_no      = $request->admission_no;
            $user->password          = $request->password_type == 'default' ? Hash::make('123456') : Hash::make($request->password);
            $user->email_verified_at = now();
            $user->role_id           = $role->id;
            $user->permissions       = $role->permissions;
            $user->date_of_birth     = $request->date_of_birth;
            $user->username          = $request->username;
            $user->upload_id         = $request->image ? $this->UploadImageCreate($request->image, 'backend/uploads/students') : createAvatarAndUpload($request->first_name, $request->last_name);;
            $user->uuid              = Str::uuid();
            $user->save();

            $row                       = new $this->model;
            $row->user_id              = $user->id;
            $row->first_name           = $request->first_name;
            $row->last_name            = $request->last_name;
            $row->admission_no         = $request->admission_no;
            $row->roll_no              = $request->roll_no != "" ? $request->roll_no :  NULL;
            $row->mobile               = $request->mobile;
            $row->image_id             = $user->upload_id;
            $row->email                = $request->email;
            $row->dob                  = $request->date_of_birth;
            $row->religion_id          = $request->religion != "" ? $request->religion :  NULL;
            $row->gender_id            = $request->gender != "" ? $request->gender :  NULL;
            $row->blood_group_id       = $request->blood != "" ? $request->blood :  NULL;
            $row->admission_date       = $request->admission_date;
            $row->parent_guardian_id   = $request->parent != "" ? $request->parent :  NULL;
            $row->student_category_id  = $request->category != "" ? $request->category :  NULL;

            $row->previous_school = $request->previous_school ?? 0;
            $row->previous_school_info = $request->previous_school_info;
            $row->previous_school_image_id = $this->UploadImageCreate($request->previous_school_image, 'backend/uploads/students');
            $row->place_of_birth = $request->place_of_birth;
            $row->nationality = $request->nationality;
            $row->cpr_no = $request->cpr_no;
            $row->spoken_lang_at_home = $request->spoken_lang_at_home;
            $row->residance_address = $request->residance_address;

            $row->status               = $request->status;
            $row->siblings_discount   = $request->siblings_discount;
            $row->upload_documents     = $this->uploadDocuments($request);
            $row->place_of_birth = $request->place_of_birth;
            $row->nationality = $request->nationality;

            $row->health_status = $request->health_status;
            $row->rank_in_family = !empty($request->rank_in_family) ? $request->rank_in_family : 0;
            $row->siblings = !empty($request->siblings) ? $request->siblings : 0;

            $row->cpr_no = $request->cpr_no;
            $row->spoken_lang_at_home = $request->spoken_lang_at_home;
            $row->residance_address = $request->residance_address;
            $row->department_id = $request->department_id;
            $row->save();

            $session_class                      = new SessionClassStudent();
            $session_class->session_id          = setting('session');
            $session_class->classes_id          = $request->class;
            $session_class->section_id          = $request->section != "" ? $request->section :  NULL;
            $session_class->shift_id            = $request->shift != "" ? $request->shift :  NULL;
            $session_class->student_id          = $row->id;
            $session_class->roll                = $request->roll_no;
            $session_class->enrollment_type      = SessionClassStudent::PRIMARY;
            $session_class->save();

            DB::commit();
            return $this->responseWithSuccess(___('alert.created_successfully'), []);
        } catch (\Throwable $th) {
            DB::rollback();
            \Illuminate\Support\Facades\Log::error('Student store failed: ' . $th->getMessage());
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }




    public function show($id)
    {
        return $this->model->find($id);
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $row                      = $this->model->find($id);

            $user                     = User::where('id', $row->user_id)->first();

            $role                     = Role::find($user->role_id);

            $user->name               = $request->first_name . ' ' . $request->last_name;
            $user->email              = $request->email != "" ? $request->email :  NULL;
            $user->phone              = $request->mobile != "" ? $request->mobile :  NULL;
            $user->date_of_birth      = $request->date_of_birth;
            $user->admission_no       = $request->admission_no;
            $user->upload_id          = $this->UploadImageUpdate($request->image, 'backend/uploads/students', $user->upload_id);
            $user->permissions        = $role->permissions;
            $user->username          = $request->username;
            $user->save();

            $row->first_name           = $request->first_name;
            $row->last_name            = $request->last_name;
            $row->admission_no         = $request->admission_no;
            $row->roll_no              = $request->roll_no != "" ? $request->roll_no :  NULL;
            $row->mobile               = $request->mobile;
            $row->image_id             = $user->upload_id;
            $row->email                = $request->email;
            $row->dob                  = $request->date_of_birth;
            $row->religion_id          = $request->religion != "" ? $request->religion :  NULL;
            $row->gender_id            = $request->gender != "" ? $request->gender :  NULL;
            $row->blood_group_id       = $request->blood != "" ? $request->blood :  NULL;
            $row->admission_date       = $request->admission_date;
            $row->parent_guardian_id   = $request->parent != "" ? $request->parent :  NULL;
            $row->student_category_id  = $request->category != "" ? $request->category :  NULL;

            $row->previous_school = $request->previous_school ?? 0;
            $row->previous_school_info = $request->previous_school ? $request->previous_school_info : null;
            $row->previous_school_image_id = $request->previous_school ? $this->UploadImageCreate($request->previous_school_image, 'backend/uploads/students') : null;
            $row->place_of_birth = $request->place_of_birth;
            $row->nationality = $request->nationality;
            $row->cpr_no = $request->cpr_no;
            $row->spoken_lang_at_home = $request->spoken_lang_at_home;
            $row->residance_address = $request->residance_address;

            $row->health_status = $request->health_status;
            $row->rank_in_family = !empty($request->rank_in_family) ? $request->rank_in_family : 0;
            $row->siblings = !empty($request->siblings) ? $request->siblings : 0;

            $row->status               = $request->status;
            $row->upload_documents     = $row->upload_documents ?? $this->uploadDocuments($request, $row->upload_documents);
            $row->department_id        = $request->department_id;
            $row->save();

            // Edit always targets the student's PRIMARY enrollment only —
            // never a secondary (short-course) row, which a student can
            // have any number of alongside this one. Falls back to
            // creating the primary row if one is somehow missing, rather
            // than fatal-erroring on null.
            $session_class = SessionClassStudent::where('session_id', setting('session'))
                ->where('student_id', $row->id)
                ->primary()
                ->latest('id')
                ->first() ?? new SessionClassStudent();
            $session_class->session_id          = setting('session');
            $session_class->classes_id          = $request->class;
            $session_class->section_id          = $request->section != "" ? $request->section :  NULL;
            $session_class->shift_id            = $request->shift != "" ? $request->shift :  NULL;
            $session_class->student_id          = $row->id;
            $session_class->roll                = $request->roll_no;
            $session_class->enrollment_type      = SessionClassStudent::PRIMARY;
            $session_class->save();

            DB::commit();
            return $this->responseWithSuccess(___('alert.updated_successfully'), []);
        } catch (\Throwable $th) {
            DB::rollback();
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $row  = $this->model->find($id);
            $user = User::find($row->user_id);
            if ($user) {
                $this->UploadImageDelete($user->upload_id);
                foreach ($row->upload_documents ?? [] as $doc) {
                    $this->UploadImageDelete($doc['file']);
                }
                $user->delete(); // when user delete auto delete student, session class student table's row
            }
            SessionClassStudent::where('student_id', $row->id)->delete();
            $row->delete();

            DB::commit();
            return $this->responseWithSuccess(___('alert.deleted_successfully'), []);
        } catch (\Throwable $th) {
            DB::rollback();
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    /** Bulk delete — just calls the same destroy() as the single-row delete, once per id. */
    public function bulkDestroy(array $ids): int
    {
        $deleted = 0;
        foreach ($ids as $id) {
            if ($this->destroy($id)['status']) {
                $deleted++;
            }
        }
        return $deleted;
    }

    public function bulkStatus(array $ids, int $status)
    {
        try {
            $this->model->whereIn('id', $ids)->update(['status' => $status]);
            return $this->responseWithSuccess(___('alert.updated_successfully'), []);
        } catch (\Throwable $th) {
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function getSiblingsDiscount($parentId)
    {
        $students =  Student::select('id')
            ->where('parent_guardian_id', $parentId)
            ->get();

        $siblingsCount =  $students->count();
        return SiblingFeesDiscount::where('siblings_number', '<=', $siblingsCount)
            ->orderByDesc('siblings_number')
            ->first();
    }

    public function getStudentsByClass($class)
    {
        return SessionClassStudent::query()
            ->where('session_id', setting('session'))
            ->where('classes_id', $class)
            ->with('student')
            ->get();
    }

    public function getFilteredStudents(array $filters, $paginate = 10)
    {
        $guardianId = null;

        if (!empty($filters['staff'])) {
            $guardian = ParentGuardian::select('id', 'user_id')->where('staff_id', $filters['staff'])->first();
            $guardianId = $guardian?->id;
        }

        return SessionClassStudent::query()
            ->with(['student.parent', 'class', 'section'])
            ->where('session_id', setting('session'))
            ->when($filters['class'] ?? null, fn($q) => $q->where('classes_id', $filters['class']))
            ->when($filters['section'] ?? null, fn($q) => $q->where('section_id', $filters['section']))
            ->when($filters['gender'] ?? null, fn($q) =>
            $q->whereHas('student', fn($q2) => $q2->where('gender_id', $filters['gender']))
            )
            ->when($filters['student_category'] ?? null, fn($q) =>
            $q->whereHas('student', fn($q2) => $q2->where('student_category_id', $filters['student_category']))
            )
            ->when($filters['staff'] ?? null && $guardianId, fn($q) =>
            $q->whereHas('student.parent', fn($q2) => $q2->where('parent_guardian_id', $guardianId))
            )
            ->when($filters['parent'] ?? null, fn($q) =>
            $q->whereHas('student.parent', fn($q2) => $q2->where('parent_guardian_id', $filters['parent']))
            )
            ->latest()
            ->paginate($paginate);
    }

    public function getAssignedDiscounts(array $studentIds)
    {
        return StudentSpecialDiscount::whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');
    }

    public function sessionClassStudentVisibleToTeacher(int $sessionClassStudentId, int $staffId): bool
    {
        $query = SessionClassStudent::query()
            ->where('id', $sessionClassStudentId)
            ->where('session_id', setting('session'));
        $this->applyTeacherClassSectionScope($query, $staffId);

        return $query->exists();
    }

    public function studentVisibleToTeacher(int $studentId, int $staffId): bool
    {
        $query = SessionClassStudent::query()
            ->where('student_id', $studentId)
            ->where('session_id', setting('session'));
        $this->applyTeacherClassSectionScope($query, $staffId);

        return $query->exists();
    }

    /** user_ids of every student primarily enrolled in a class/section this
     *  teacher is assigned to teach this session — used to scope records
     *  (e.g. leave requests) to "my class students". */
    public function getStudentUserIdsForTeacher(int $staffId): array
    {
        $query = SessionClassStudent::primary()
            ->whereHas('student')
            ->where('session_id', setting('session'));
        $this->applyTeacherClassSectionScope($query, $staffId);

        return $query->with('student:id,user_id')->get()
            ->pluck('student.user_id')->filter()->unique()->values()->toArray();
    }

    private function applyTeacherClassSectionScope(Builder $query, int $staffId): void
    {
        $sessionId = setting('session');
        $childTable = (new SubjectAssignChildren())->getTable();
        $pairs = SubjectAssignChildren::query()
            ->where($childTable . '.staff_id', $staffId)
            ->join('subject_assigns', 'subject_assigns.id', '=', $childTable . '.subject_assign_id')
            ->where('subject_assigns.session_id', $sessionId)
            ->selectRaw('DISTINCT subject_assigns.classes_id, subject_assigns.section_id')
            ->get();

        if ($pairs->isEmpty()) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where(function ($q) use ($pairs) {
            foreach ($pairs as $p) {
                $q->orWhere(function ($qq) use ($p) {
                    $qq->where('classes_id', $p->classes_id)
                        ->where('section_id', $p->section_id);
                });
            }
        });
    }

}
