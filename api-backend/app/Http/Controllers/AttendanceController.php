<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Session;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    protected $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    // Mark attendance
    public function markAttendance(Request $request, $sessionId)
    {
        $request->validate([
            'students_id' => 'required|string|max:255',
        ]);

        $session = Session::find($sessionId);
        if (!$session || $session->status !== 'active') {
            return response()->json(['status' => false, 'message' => 'Session not found or inactive'], 400);
        }

        // The authenticated account is the source of truth for student identity.
        $student = $request->user('sanctum');
        $enrollment = Enrollment::where('course_id', $session->course_id)
            ->where('student_id', $student->id)
            ->first();

        if (!$enrollment) {
            return response()->json(['status' => false, 'message' => 'Student is not enrolled in this course'], 403);
        }

        $existingAttendance = Attendance::where([
            'session_id' => $sessionId,
            'enrollment_id' => $enrollment->id,
        ])->first();

        if ($existingAttendance) {
            return response()->json(['status' => false, 'message' => 'Attendance already marked'], 409);
        }

        $attendance = $this->attendanceService->markAttendance(
            $sessionId,
            $enrollment->id,
            $request->input('students_id'),
            true
        );

        if (!$attendance->wasRecentlyCreated) {
            return response()->json(['status' => false, 'message' => 'Attendance already marked'], 409);
        }

        return response()->json([
            'status' => true,
            'message' => 'Attendance marked successfully',
            'data' => $attendance,
        ], 201);
    }


    // Get attendance by session
    public function getAttendanceBySession($sessionId)
    {
        $session = Session::findOrFail($sessionId);
        $course = Course::findOrFail($session->course_id);
        $this->authorizeCourseInstructor($course);

        $attendance = $this->attendanceService->getAttendanceBySession($sessionId);

        return response()->json([
            'status' => true,
            'data' => $attendance,
        ]);
    }


    public function getStudentAttendanceReportByCourse($courseId)
    {
        $course = Course::with('sessions.attendances')->find($courseId);

        if (!$course) {
            return response()->json([
                'status' => false,
                'message' => 'Course not found'
            ], 404);
        }

        $this->authorizeCourseInstructor($course);
        $studentsAttendance = [];

        foreach ($course->sessions as $session) {
            foreach ($session->attendances as $attendance) {
                if (!isset($studentsAttendance[$attendance->students_id])) {
                    $studentsAttendance[$attendance->students_id] = 0;
                }

                if ($attendance->present) {
                    $studentsAttendance[$attendance->students_id] += 1;
                }
            }
        }

        ksort($studentsAttendance);

        return response()->json([
            'status' => true,
            'data' => [
                'course_id' => $course->id,
                'course_title' => $course->course_title,
                'students' => $studentsAttendance
            ]
        ]);
    }


    public function getStudentAttendanceSummary($studentId)
    {
        abort_unless((int) request()->user('sanctum')->id === (int) $studentId, 403);

        try {
            // Get all enrollments for the student
            $enrollments = Enrollment::with(['course.sessions.attendances'])
                ->where('student_id', $studentId)
                ->get();

            if ($enrollments->isEmpty()) {
                return response()->json([
                    'status' => true,
                    'message' => 'No enrollments found for this student',
                    'data' => [
                        'student_id' => $studentId,
                        'courses' => []
                    ]
                ]);
            }

            $coursesData = [];

            foreach ($enrollments as $enrollment) {
                $course = $enrollment->course;

                // Get total sessions for this course
                $totalSessions = $course->sessions->count();

                // Count present sessions for this student using enrollment_id
                $presentSessions = 0;

                foreach ($course->sessions as $session) {
                    // Use enrollment_id to match attendance records (more reliable)
                    $attendance = $session->attendances->where('enrollment_id', $enrollment->id)->first();

                    if ($attendance && $attendance->present) {
                        $presentSessions++;
                    }
                }

                // Calculate attendance percentage
                $attendancePercentage = $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 1) : 0;

                $coursesData[] = [
                    'course_id' => $course->id,
                    'course_title' => $course->course_title,
                    'course_code' => $course->course_code ?? null,
                    'total_sessions' => $totalSessions,
                    'present_sessions' => $presentSessions,
                    'absent_sessions' => $totalSessions - $presentSessions,
                    'attendance_percentage' => $attendancePercentage,
                    'status' => $this->getAttendanceStatus($attendancePercentage)
                ];
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'student_id' => $studentId,
                    'total_courses' => count($coursesData),
                    'courses' => $coursesData
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                    'message' => 'Unable to fetch the attendance summary at this time.'
            ], 500);
        }
    }

    /**
     * Helper method to determine attendance status based on percentage
     */
    private function getAttendanceStatus($percentage)
    {
        if ($percentage >= 80) {
            return 'excellent';
        } elseif ($percentage >= 60) {
            return 'good';
        } elseif ($percentage >= 40) {
            return 'average';
        } else {
            return 'poor';
        }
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
