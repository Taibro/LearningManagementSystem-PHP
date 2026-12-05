<?php

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $ddlConnection = $this->resolveDdlConnection();
        $schema = Schema::connection($ddlConnection);
        $db = DB::connection($ddlConnection);
        $isPgsql = $db->getDriverName() === 'pgsql';

        if ($isPgsql) {
            $db->statement('CREATE EXTENSION IF NOT EXISTS btree_gist;');
        }

        if (! $schema->hasTable('timetable_jobs')) {
            $schema->create('timetable_jobs', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('timetable_jobs_id')->unique();
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('semester_id');
                $table->string('status', 20)->default('QUEUED');
                $table->jsonb('input_payload');
                $table->jsonb('stats')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedInteger('published_by')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('semester_id')->references('id')->on('semesters')->onDelete('cascade');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('published_by')->references('id')->on('users')->onDelete('set null');

                $table->index(['school_id', 'semester_id', 'status'], 'idx_tt_jobs_school_sem');
            });

            if ($isPgsql) {
                $db->statement('ALTER TABLE timetable_jobs ALTER COLUMN timetable_jobs_id SET DEFAULT gen_random_uuid();');
                $db->statement("ALTER TABLE timetable_jobs ADD CONSTRAINT chk_timetable_jobs_status CHECK (status IN ('QUEUED', 'PROCESSING', 'COMPLETED', 'FAILED', 'PUBLISHED', 'DISCARDED'));");

                $this->applyTenantRlsAndGrants($db, 'timetable_jobs');
            }
        }

        if (! $schema->hasTable('timetable_draft_items')) {
            $schema->create('timetable_draft_items', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('job_id');
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('course_id');
                $table->string('class_code', 50);
                $table->string('class_name', 255);
                $table->integer('max_students');
                $table->unsignedInteger('teacher_id')->nullable();
                $table->unsignedInteger('room_id')->nullable();
                $table->smallInteger('day_of_week')->nullable();
                $table->smallInteger('start_period')->nullable();
                $table->smallInteger('end_period')->nullable();
                $table->string('session_type', 20)->default('THEORY');
                $table->date('effective_from');
                $table->date('effective_to');
                $table->string('status', 20)->default('PENDING');
                $table->text('conflict_reason')->nullable();
                $table->timestamps();

                $table->foreign('job_id')->references('id')->on('timetable_jobs')->onDelete('cascade');
                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
                $table->foreign('teacher_id')->references('id')->on('teachers')->onDelete('set null');
                $table->foreign('room_id')->references('id')->on('rooms')->onDelete('set null');

                $table->unique(['job_id', 'class_code'], 'uq_tt_drafts_job_class_code');
                $table->index(['job_id', 'status'], 'idx_tt_drafts_job_status');
            });

            if ($isPgsql) {
                $db->statement('ALTER TABLE timetable_draft_items ADD CONSTRAINT chk_tt_drafts_max_students CHECK (max_students > 0);');
                $db->statement('ALTER TABLE timetable_draft_items ADD CONSTRAINT chk_tt_drafts_day_of_week CHECK (day_of_week BETWEEN 2 AND 8);');
                $db->statement('ALTER TABLE timetable_draft_items ADD CONSTRAINT chk_tt_drafts_start_period CHECK (start_period >= 1);');
                $db->statement('ALTER TABLE timetable_draft_items ADD CONSTRAINT chk_tt_drafts_end_period CHECK (end_period >= start_period);');
                $db->statement("ALTER TABLE timetable_draft_items ADD CONSTRAINT chk_tt_drafts_session_type CHECK (session_type IN ('THEORY', 'PRACTICE', 'EXAM', 'OTHER'));");
                $db->statement("ALTER TABLE timetable_draft_items ADD CONSTRAINT chk_tt_drafts_status CHECK (status IN ('PENDING', 'ASSIGNED', 'UNSCHEDULED', 'CONFLICT'));");

                $this->applyTenantRlsAndGrants($db, 'timetable_draft_items');
            }
        }
    }

    public function down(): void
    {
        $ddlConnection = $this->resolveDdlConnection();
        $schema = Schema::connection($ddlConnection);

        $schema->dropIfExists('timetable_draft_items');
        $schema->dropIfExists('timetable_jobs');
    }

    private function resolveDdlConnection(): string
    {
        $conn = $this->getConnection();
        if ($conn !== null && $conn !== '') {
            return $conn;
        }

        $default = (string) config('database.default');
        if ($default === 'pgsql' && is_array(config('database.connections.pgsql_owner'))) {
            return 'pgsql_owner';
        }

        return $default;
    }

    private function applyTenantRlsAndGrants(ConnectionInterface $db, string $table): void
    {
        $db->statement("
            DO \$\$
            BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'lms_app_role') THEN
                    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE {$table} TO lms_app_role;
                    GRANT USAGE, SELECT ON SEQUENCE {$table}_id_seq TO lms_app_role;
                END IF;

                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'saas_admin_role') THEN
                    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE {$table} TO saas_admin_role;
                    GRANT USAGE, SELECT ON SEQUENCE {$table}_id_seq TO saas_admin_role;
                END IF;
            END
            \$\$;
        ");

        $hasRlsFuncs = $db->selectOne("
            SELECT EXISTS (
                SELECT 1 FROM pg_proc WHERE proname = 'current_school_id'
            ) AS has_school,
            EXISTS (
                SELECT 1 FROM pg_proc WHERE proname = 'is_saas_admin'
            ) AS has_saas
        ");

        if ($hasRlsFuncs && $hasRlsFuncs->has_school && $hasRlsFuncs->has_saas) {
            $db->statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY;");
            $db->statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY;");

            $db->statement("DROP POLICY IF EXISTS tenant_isolation_select ON {$table};");
            $db->statement("DROP POLICY IF EXISTS tenant_isolation_insert ON {$table};");
            $db->statement("DROP POLICY IF EXISTS tenant_isolation_update ON {$table};");
            $db->statement("DROP POLICY IF EXISTS tenant_isolation_delete ON {$table};");

            $db->statement("CREATE POLICY tenant_isolation_select ON {$table} FOR SELECT USING (school_id = current_school_id() OR is_saas_admin());");
            $db->statement("CREATE POLICY tenant_isolation_insert ON {$table} FOR INSERT WITH CHECK (school_id = current_school_id() OR is_saas_admin());");
            $db->statement("CREATE POLICY tenant_isolation_update ON {$table} FOR UPDATE USING (school_id = current_school_id() OR is_saas_admin()) WITH CHECK (school_id = current_school_id() OR is_saas_admin());");
            $db->statement("CREATE POLICY tenant_isolation_delete ON {$table} FOR DELETE USING (school_id = current_school_id() OR is_saas_admin());");
        }
    }
};

