<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrolledController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

// Google ID-token exchange is the only unauthenticated application API route.
Route::post('/auth/google', [GoogleAuthController::class, 'handleGoogleCallback']);

Route::middleware([Authenticate::class . ':sanctum'])->group(function () {
    Route::post('/auth/validate', [GoogleAuthController::class, 'validateToken']);

    // User directory and role management are administrator-only.
    Route::get('/users', [GoogleAuthController::class, 'getAllUsers'])
        ->middleware(RoleMiddleware::class . ':admin');
    Route::get('/users/{id}', [GoogleAuthController::class, 'getUserDetails']);
    Route::put('/users/{id}/role', [AdminController::class, 'updateUserRole'])
        ->middleware(RoleMiddleware::class . ':admin');

    // Instructor and administrator operations.
    Route::middleware(RoleMiddleware::class . ':instructor,admin')->group(function () {
        Route::post('/courses', [CourseController::class, 'store']);
        Route::get('/courses/instructor/{id}', [CourseController::class, 'getCoursesByInstructor']);
        Route::put('/courses/{course}', [CourseController::class, 'update']);
        Route::delete('/courses/{course}', [CourseController::class, 'destroy']);
        Route::put('/courses/{id}/status', [CourseController::class, 'updateCourseStatus']);

        Route::post('/sessions', [SessionController::class, 'createSession']);
        Route::put('/sessions/{id}/status', [SessionController::class, 'updateSessionStatus']);

        Route::get('/sessions/{sessionId}/attendance', [AttendanceController::class, 'getAttendanceBySession']);
        Route::get('/courses/{courseId}/attendance-report', [AttendanceController::class, 'getStudentAttendanceReportByCourse']);
        Route::get('/courses/{courseId}/students-with-attendance', [CourseController::class, 'getCourseStudentsWithAttendance']);
        Route::post('/students/{studentId}/course/{courseId}/mark', [CourseController::class, 'updateStudentMark']);
        Route::post('/courses/{courseId}/save-all-marks', [CourseController::class, 'saveAllMarks']);
    });

    // Session schedules are visible to enrolled students and course staff.
    Route::get('/sessions/course/{id}', [SessionController::class, 'getCoursesByCourse'])
        ->middleware(RoleMiddleware::class . ':student,instructor,admin');

    // Student operations.
    Route::middleware(RoleMiddleware::class . ':student')->group(function () {
        Route::post('/courses/join', [CourseController::class, 'joinCourse']);
        Route::get('/courses/enrolled/{id}', [EnrolledController::class, 'getCoursesByEnroll']);
        Route::post('/sessions/{sessionId}/attendance', [AttendanceController::class, 'markAttendance']);
        Route::get('/students/{studentId}/attendance-summary', [AttendanceController::class, 'getStudentAttendanceSummary']);
    });
});
