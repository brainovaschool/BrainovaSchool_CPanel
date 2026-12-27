<?php

namespace App\Repositories\StudentPanel;

use App\Interfaces\StudentPanel\SubjectListInterface;
use App\Models\Academic\SubjectAssign;
use App\Models\StudentInfo\SessionClassStudent;
use App\Models\StudentInfo\Student;
use Illuminate\Support\Facades\Auth;

/** One combined list, same "legacy Class/Section/Subject rows + modern
 *  Program rows" merge ClassRoutineRepository::index() already does for
 *  Class Routine - a student can have a regular-school subject assignment
 *  (the old system) and/or an enrolled Program (Academics Boost, Beyond
 *  Academics...) at the same time, and this page should show both rather
 *  than only whichever one the legacy query happened to find. A Program
 *  has no subject code or Theory/Practical split of its own, so those two
 *  columns are just blank on its rows. */
class SubjectListRepository implements SubjectListInterface
{
    public function index()
    {
        try {
            $student = Student::where('user_id', Auth::user()->id)->first();
            if (!$student) {
                return collect();
            }

            $rows = collect();

            $classSection = SessionClassStudent::where('session_id', setting('session'))
                ->where('student_id', $student->id)
                ->latest()
                ->first();

            if ($classSection) {
                $subjectAssign = SubjectAssign::where('session_id', setting('session'))
                    ->where('classes_id', $classSection->classes_id)
                    ->where('section_id', $classSection->section_id)
                    ->with('subjectTeacher.subject', 'subjectTeacher.teacher')
                    ->first();

                foreach ($subjectAssign ? $subjectAssign->subjectTeacher : [] as $child) {
                    if (!$child->subject) {
                        continue;
                    }
                    $rows->push([
                        'name'         => $child->subject->name,
                        'code'         => $child->subject->code,
                        'type'         => $child->subject->type,
                        'teacherName'  => $child->teacher ? trim($child->teacher->first_name . ' ' . $child->teacher->last_name) : null,
                        'teacherEmail' => $child->teacher->email ?? null,
                    ]);
                }
            }

            $programs = $student->programs()->active()->with('teachers')->get();
            foreach ($programs as $program) {
                $teacher = $program->teachers->first();
                $rows->push([
                    'name'         => $program->title,
                    'code'         => null,
                    'type'         => null,
                    'teacherName'  => $teacher ? trim($teacher->first_name . ' ' . $teacher->last_name) : null,
                    'teacherEmail' => $teacher->email ?? null,
                ]);
            }

            return $rows;
        } catch (\Throwable $th) {
            return false;
        }
    }
}
