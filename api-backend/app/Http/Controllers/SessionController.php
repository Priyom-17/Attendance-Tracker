<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Session;
use App\Services\SessionService;

class SessionController extends Controller
{
    protected $sessionService;

    public function __construct(SessionService $sessionService)
    {
        $this->sessionService = $sessionService;
    }

    // Fetch sessions only when the requester is enrolled or owns the course.
    public function getCoursesByCourse($id)
    {
        $course = Course::findOrFail($id);
        $user = request()->user('sanctum');

        if ($user->role === 'student') {
            abort_unless(
                Enrollment::where('course_id', $course->id)
                    ->where('student_id', $user->id)
                    ->exists(),
                403
            );
        } else {
            $this->authorizeCourseInstructor($course);
        }

        $sessions = $this->sessionService->getSessionsByCourse($id);

        return response()->json([
            'status' => true,
            'data' => $sessions,
        ]);
    }

    public function createSession(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $course = Course::findOrFail($request->input('course_id'));
        $this->authorizeCourseInstructor($course);

        $result = $this->sessionService->createSession(
            $request->only(['date', 'start_time', 'end_time', 'status', 'course_id'])
        );

        return response()->json($result, $result['code']);
    }

    public function updateSessionStatus($id)
    {
        $session = Session::findOrFail($id);
        $course = Course::findOrFail($session->course_id);
        $this->authorizeCourseInstructor($course);

        $result = $this->sessionService->updateSessionStatus($id);

        return response()->json($result, $result['code']);
    }

    private function authorizeCourseInstructor(Course $course)
    {
        $user = request()->user('sanctum');

        abort_unless(
            $user->role === 'admin' ||
            ($user->role === 'instructor' && (int) $course->instructor_id === (int) $user->id),
            403
        );
    }
}
