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

        // MySQL may use the composite unique index to support the session_id
        // foreign key. Keep a dedicated supporting index so rollback can safely
        // remove the composite unique index without breaking that foreign key.
        $sessionIndexExists = DB::table('information_schema.statistics')
            ->whereRaw('table_schema = DATABASE()')
            ->where('table_name', 'attendances')
            ->where('index_name', 'attendances_session_id_index')
            ->exists();

        if (!$sessionIndexExists) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->index('session_id', 'attendances_session_id_index');
            });
        }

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

        // Keep attendances_session_id_index: it supports the session foreign key
        // after the composite unique index has been rolled back.

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique('enrollments_course_student_unique');
        });
    }
}
