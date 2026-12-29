<?php

namespace App\Http\Controllers\ParentPanel;

use App\Http\Controllers\Controller;
use App\Models\StudentInfo\ParentGuardian;
use App\Models\StudentInfo\Student;
use App\Repositories\StudentPanel\ClassRoutineRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use PDF;

/** Reuses the same combined course+subject routine table the student sees
 *  (StudentPanel\ClassRoutineRepository was already built with "or their
 *  parent" in mind) instead of the old admin Time-Schedule-only table this
 *  controller used before - that one only ever showed rows for a class whose
 *  routine was built through Academic > Class Routine, so it rendered
 *  mostly empty and looked unaligned with what the student sees. */
class ClassRoutineController extends Controller
{
    private $repo;

    function __construct(ClassRoutineRepository $repo)
    {
        $this->repo = $repo;
    }

    public function index()
    {
        $data = $this->childPickerData();
        $data = array_merge($data, $this->routineData($data['student']));

        return view('parent-panel.class-routine', compact('data'));
    }

    public function search(Request $request)
    {
        Session::put('student_id', $request->student);

        $data = $this->childPickerData();
        $data = array_merge($data, $this->routineData($data['student']));
        $data['request'] = $request;

        return view('parent-panel.class-routine', compact('data'));
    }

    public function generatePDF($student)
    {
        $student = Student::where('id', $student)->first();
        $data    = $this->routineData($student);

        $pdf = PDF::loadView('student-panel.class-routine-pdf', $data);
        return $pdf->download('class_routine_' . date('d_m_Y') . '.pdf');
    }

    private function childPickerData(): array
    {
        $parent = ParentGuardian::where('user_id', Auth::user()->id)->first();

        return [
            'students' => Student::where('parent_guardian_id', $parent->id)->get(),
            'student'  => Student::where('id', Session::get('student_id'))->first(),
        ];
    }

    private function routineData(?Student $student): array
    {
        if (!$student) {
            return [];
        }

        request()->merge(['student_id' => $student->id]);

        return $this->repo->index() ?: [];
    }
}
