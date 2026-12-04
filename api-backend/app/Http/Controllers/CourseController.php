<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;
use App\Services\CourseService;
use Illuminate\Support\Str;
class CourseController extends Controller
{
    protected $courseService;

    public function __construct(CourseService $courseService)
    {
        $this->courseService = $courseService;
    }

    public function getCoursesByInstructor($id)
    {
        $user = request()->user('sanctum');
        abort_unless($user->role === 'admin' || (int) $user->id === (int) $id, 403);

        $courses = $this->courseService->getCoursesByInstructor($id);

        return response()->json([
            'status' => true,
            'data' => $courses,
        ]);
    }

    // Showing course
    public function show($id)
    {
        $course = Course::find($id);

        if (!$course) {
            return response()->json(['status' => false, 'message' => 'Course not found'], 404);
        }

        return response()->json(['status' => true, 'data' => $course]);
    }

    // Inserting course
    public function store(Request $request)
    {
        $user = $request->user('sanctum');
        $rules = [
            'course_no' => 'required|string|max:255',
            'course_title' => 'required|string|max:255',
        ];

        if ($user->role === 'admin') {
            $rules['instructor_id'] = 'required|exists:users,id';
        }

        $validated = $request->validate($rules);
        $instructorId = $user->role === 'admin'
            ? (int) $validated['instructor_id']
            : (int) $user->id;

        $instructor = User::findOrFail($instructorId);
        abort_unless($instructor->role === 'instructor', 422, 'The selected user is not an instructor.');

        do {
            $uniqueCode = 'CODE_' . Str::upper(Str::random(8));
        } while (Course::where('unique_code', $uniqueCode)->exists());

        $result = $this->courseService->store([
            'course_no' => $validated['course_no'],
            'course_title' => $validated['course_title'],
            'status' => 'active',
            'instructor_id' => $instructorId,
            'unique_code' => $uniqueCode,
        ]);

        return response()->json($result, $result['code']);
    }

    // Updating Course
    public function update(Request $request, $id)
    {
        $course = Course::findOrFail($id);
        $this->authorizeCourseInstructor($course);

        $validated = $request->validate([
            'course_no' => 'sometimes|required|string|max:255',
            'course_title' => 'sometimes|required|string|max:255',
        ]);

        if (empty($validated)) {
            return response()->json(['status' => false, 'message' => 'No course changes were provided.'], 422);
        }

        $course->update($validated);

        return response()->json(['status' => true, 'message' => 'Course updated successfully', 'data' => $course->fresh()]);
    }

    // Delete course
    public function destroy($id)
    {
        $course = Course::findOrFail($id);
        $this->authorizeCourseInstructor($course);
        $course->delete();

        return response()->json(['status' => true, 'message' => 'Course deleted successfully']);
    }

    // Join course by unique code
    public function joinCourse(Request $request)
    {
        $validated = $request->validate([
            'unique_code' => 'required|string|max:255',
        ]);

        $course = Course::where('unique_code', $validated['unique_code'])
            ->where('status', 'active')
            ->first();

        if (!$course) {
            return response()->json(['status' => false, 'message' => 'Course not found or no longer active'], 404);
        }

        $studentId = (int) $request->user('sanctum')->id;
        $existingEnrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $studentId)
            ->exists();

        if ($existingEnrollment) {
            return response()->json(['status' => false, 'message' => 'You have already joined this course'], 409);
        }

        Enrollment::create([
            'course_id' => $course->id,
            'student_id' => $studentId,
        ]);

        return response()->json(['status' => true, 'message' => 'Successfully joined the course'], 201);
    }


    public function updateCourseStatus($id)
    {
        $course = Course::findOrFail($id);
        $this->authorizeCourseInstructor($course);
        $result = $this->courseService->updateCourseStatus($id);
        return response()->json($result, $result['code']);
    }


    public function getCourseStudentsWithAttendance($courseId)
    {
        try {
            // Get the course
            $course = \App\Models\Course::find($courseId);

            if (!$course) {
                return response()->json([
                    'status' => false,
                    'message' => 'Course not found'
                ], 404);
            }

            $this->authorizeCourseInstructor($course);

            // Get all enrollments for this course with user data
            $enrollments = Enrollment::with(['user'])
                ->where('course_id', $courseId)
                ->get();

            $studentsData = [];

            foreach ($enrollments as $enrollment) {
                $user = $enrollment->user;
                $studentId = $enrollment->student_id;

                // Calculate attendance percentage for this student in this course
                $totalSessions = \App\Models\Session::where('course_id', $courseId)->count();

                $presentSessions = 0;
                if ($totalSessions > 0) {
                    $sessions = \App\Models\Session::where('course_id', $courseId)->get();

                    foreach ($sessions as $session) {
                        $attendance = \App\Models\Attendance::where([
                            'session_id' => $session->id,
                            'enrollment_id' => $enrollment->id,
                            'present' => true
                        ])->first();

                        if ($attendance) {
                            $presentSessions++;
                        }
                    }
                }

                $attendancePercentage = $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 1) : 0;

                // Get existing mark if any
                $existingMark = \App\Models\StudentMark::where([
                    'student_id' => $studentId,
                    'course_id' => $courseId
                ])->first();

                $studentsData[] = [
                    'id' => $studentId,
                    'student_id' => $studentId,
                    'name' => $user ? $user->name : 'N/A',
                    'email' => $user ? $user->email : 'N/A',
                    'total_sessions' => $totalSessions,
                    'present_sessions' => $presentSessions,
                    'attendance_percentage' => $attendancePercentage,
                    'manual_mark' => $existingMark ? $existingMark->mark : null,
                    'mark_out_of' => $existingMark ? $existingMark->mark_out_of : null
                ];
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'course' => [
                        'id' => $course->id,
                        'course_title' => $course->course_title,
                        'course_code' => $course->course_code ?? null
                    ],
                    'students' => $studentsData
                ]
            ]);

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error fetching course students: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update student mark for a specific course
     */
    public function updateStudentMark(Request $request, $studentId, $courseId)
    {
        try {
            $request->validate([
                'mark' => 'required|numeric|min:0',
                'mark_out_of' => 'required|numeric|min:1'
            ]);

            // Check if course exists
            $course = \App\Models\Course::find($courseId);
            if (!$course) {
                return response()->json([
                    'status' => false,
                    'message' => 'Course not found'
                ], 404);
            }

            $this->authorizeCourseInstructor($course);

            // Check if student is enrolled
            $enrollment = Enrollment::where([
                'student_id' => $studentId,
                'course_id' => $courseId
            ])->first();

            if (!$enrollment) {
                return response()->json([
                    'status' => false,
                    'message' => 'Student is not enrolled in this course'
                ], 400);
            }

            // Validate mark is within range
            if ($request->mark > $request->mark_out_of) {
                return response()->json([
                    'status' => false,
                    'message' => 'Mark cannot be greater than mark_out_of'
                ], 400);
            }

            // Update or create student mark
            $studentMark = \App\Models\StudentMark::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'course_id' => $courseId
                ],
                [
                    'mark' => $request->mark,
                    'mark_out_of' => $request->mark_out_of,
                    'updated_at' => now()
                ]
            );

            return response()->json([
                'status' => true,
                'message' => 'Student mark updated successfully',
                'data' => $studentMark
            ]);

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error updating student mark: ' . $e->getMessage()
            ], 500);
        }
    }

    public function saveAllMarks(Request $request, $courseId)
{
    try {
        $request->validate([
            'marks' => 'required|array|min:1',
            'marks.*.student_id' => 'required|exists:users,id',
            'marks.*.mark' => 'required|numeric|min:0',
            'marks.*.mark_out_of' => 'required|numeric|min:1'
        ]);

        // Check if course exists
        $course = \App\Models\Course::find($courseId);
        if (!$course) {
            return response()->json([
                'status' => false,
                'message' => 'Course not found'
            ], 404);
        }

        $this->authorizeCourseInstructor($course);

        $savedMarks = [];
        $errors = [];

        foreach ($request->marks as $index => $markData) {
            try {
                $studentId = $markData['student_id'];
                $mark = $markData['mark'];
                $markOutOf = $markData['mark_out_of'];

                // Check if student is enrolled in this course
                $enrollment = Enrollment::where([
                    'student_id' => $studentId,
                    'course_id' => $courseId
                ])->first();

                if (!$enrollment) {
                    $errors[] = "Student ID {$studentId} is not enrolled in this course";
                    continue;
                }

                // Validate mark is within range
                if ($mark > $markOutOf) {
                    $errors[] = "Mark for student ID {$studentId} cannot be greater than {$markOutOf}";
                    continue;
                }

                // Update or create student mark
                $studentMark = \App\Models\StudentMark::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'course_id' => $courseId
                    ],
                    [
                        'mark' => $mark,
                        'mark_out_of' => $markOutOf,
                        'updated_at' => now()
                    ]
                );

                $savedMarks[] = [
                    'student_id' => $studentId,
                    'mark' => $studentMark->mark,
                    'mark_out_of' => $studentMark->mark_out_of
                ];

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
            } catch (\Exception $e) {
                $errors[] = "Error saving mark for student index {$index}: " . $e->getMessage();
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Bulk mark save completed',
            'data' => [
                'course_id' => $courseId,
                'saved_count' => count($savedMarks),
                'error_count' => count($errors),
                'saved_marks' => $savedMarks,
                'errors' => $errors
            ]
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'status' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Error saving marks: ' . $e->getMessage()
        ], 500);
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
