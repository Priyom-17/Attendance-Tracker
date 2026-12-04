<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddUniqueEnrollmentAttendanceConstraints extends Migration
{
    public function up()
    {
        $duplicateEnrollment = DB::table('enrollments')
            ->select('course_id', 'student_id')
            ->groupBy('course_id', 'student_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        $duplicateAttendance = DB::table('attendances')
            ->select('session_id', 'enrollment_id')
            ->groupBy('session_id', 'enrollment_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        // Fail before changing the schema; never silently discard attendance history.
        if ($duplicateEnrollment || $duplicateAttendance) {
            throw new RuntimeException(
                'Duplicate enrollment or attendance rows exist. Review and reconcile the data before applying unique constraints.'
            );
        }

        Schema::table('enrollments', function (Blueprint $table) {
            $table->unique(
                ['course_id', 'student_id'],
                'enrollments_course_student_unique'
            );
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(
                ['session_id', 'enrollment_id'],
                'attendances_session_enrollment_unique'
            );
        });
    }

    public function down()
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_session_enrollment_unique');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique('enrollments_course_student_unique');
        });
    }
}
