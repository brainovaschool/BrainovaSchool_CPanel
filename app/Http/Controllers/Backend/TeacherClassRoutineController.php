<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Repositories\Backend\TeacherClassRoutineRepository;
use PDF;

/** "My Class Routine" - the teacher-facing counterpart to the student's
 *  own Class Routine page (StudentPanel\ClassRoutineController), gated by
 *  its own permission rather than role_id so an admin can grant/revoke it
 *  like any other sidebar item. */
class TeacherClassRoutineController extends Controller
{
    private $repo;

    public function __construct(TeacherClassRoutineRepository $repo)
    {
        $this->repo = $repo;
    }

    public function index()
    {
        $data = $this->repo->index();

        return view('backend.teacher.class-routine', $data);
    }

    public function generatePDF()
    {
        $data = $this->repo->index();
        $pdf  = PDF::loadView('student-panel.class-routine-pdf', $data);

        return $pdf->download('class_routine_' . date('d_m_Y') . '.pdf');
    }
}
