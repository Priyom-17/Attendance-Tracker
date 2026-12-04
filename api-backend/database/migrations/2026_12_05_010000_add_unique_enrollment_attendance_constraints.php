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

        // Keep standalone indexes for each foreign-key column. MySQL may otherwise
        // rely on a composite unique index and refuse to drop it during rollback.
        $this->ensureLeadingIndex('enrollments', 'course_id', 'enrollments_course_id_supporting_index');
        $this->ensureLeadingIndex('enrollments', 'student_id', 'enrollments_student_id_supporting_index');
        $this->ensureLeadingIndex('attendances', 'session_id', 'attendances_session_id_supporting_index');
        $this->ensureLeadingIndex('attendances', 'enrollment_id', 'attendances_enrollment_id_supporting_index');

        // Recreate foreign keys after the supporting single-column indexes exist,
        // so MySQL does not bind them to the composite unique indexes being added.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
            $table->dropForeign(['student_id']);
        });
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['session_id']);
            $table->dropForeign(['enrollment_id']);
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreign('session_id')->references('id')->on('sessions')->onDelete('cascade');
            $table->foreign('enrollment_id')->references('id')->on('enrollments')->onDelete('cascade');
        });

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
            $table->dropForeign(['session_id']);
            $table->dropForeign(['enrollment_id']);
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_session_enrollment_unique');
            $table->foreign('session_id')->references('id')->on('sessions')->onDelete('cascade');
            $table->foreign('enrollment_id')->references('id')->on('enrollments')->onDelete('cascade');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
            $table->dropForeign(['student_id']);
        });
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique('enrollments_course_student_unique');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
        });

        // Supporting indexes intentionally remain for the restored foreign keys.
    }

    private function ensureLeadingIndex($tableName, $column, $indexName)
    {
        $indexExists = DB::table('information_schema.statistics')
            ->whereRaw('table_schema = DATABASE()')
            ->where('table_name', $tableName)
            ->where('column_name', $column)
            ->where('seq_in_index', 1)
            ->exists();

        if (!$indexExists) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $indexName) {
                $table->index($column, $indexName);
            });
        }
    }
}
