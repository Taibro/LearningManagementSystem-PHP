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

        if (! $schema->hasTable('user_devices')) {
            $schema->create('user_devices', function (Blueprint $table) use ($isPgsql): void {
                $table->bigIncrements('id');
                $table->uuid('user_devices_id')->unique();
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('user_id');
                $table->string('device_id', 128);
                $table->string('platform', 20);
                $table->string('push_token', 255);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_active_at')->useCurrent();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

                $table->unique(['school_id', 'user_id', 'device_id'], 'uq_user_devices_school_user_device');

                if (! $isPgsql) {
                    $table->index(['school_id', 'user_id', 'is_active'], 'idx_user_devices_active');
                }
            });

            if ($isPgsql) {
                $db->statement('ALTER TABLE user_devices ALTER COLUMN user_devices_id SET DEFAULT gen_random_uuid();');
                $db->statement("ALTER TABLE user_devices ADD CONSTRAINT chk_user_devices_platform CHECK (platform IN ('ANDROID', 'IOS', 'WEB'));");
                $db->statement('CREATE INDEX IF NOT EXISTS idx_user_devices_active ON user_devices (school_id, user_id) WHERE is_active = TRUE;');

                $this->applyTenantRlsAndGrants($db, 'user_devices');
            }
        }
    }

    public function down(): void
    {
        $ddlConnection = $this->resolveDdlConnection();
        Schema::connection($ddlConnection)->dropIfExists('user_devices');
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
