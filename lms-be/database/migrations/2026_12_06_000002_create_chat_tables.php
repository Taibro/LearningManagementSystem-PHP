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

        if (! $schema->hasTable('conversations')) {
            $schema->create('conversations', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('conversations_id')->unique();
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('class_id')->nullable();
                $table->string('type', 20);
                $table->string('name', 255)->nullable();
                $table->unsignedBigInteger('last_message_id')->nullable();
                $table->string('last_message_preview', 255)->nullable();
                $table->timestampTz('last_message_at')->nullable();
                $table->timestampsTz();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
            });

            if ($isPgsql) {
                $db->statement('ALTER TABLE conversations ALTER COLUMN conversations_id SET DEFAULT gen_random_uuid();');
                $db->statement("ALTER TABLE conversations ADD CONSTRAINT chk_conversations_type CHECK (type IN ('class_group', 'direct'));");
                $db->statement("CREATE UNIQUE INDEX IF NOT EXISTS uq_conversations_class_group ON conversations (school_id, class_id) WHERE type = 'class_group' AND class_id IS NOT NULL;");

                $this->applyTenantRlsAndGrants($db, 'conversations', true);
            }
        }

        if (! $schema->hasTable('conversation_members')) {
            $schema->create('conversation_members', function (Blueprint $table) use ($isPgsql): void {
                $table->unsignedInteger('school_id');
                $table->unsignedBigInteger('conversation_id');
                $table->unsignedInteger('user_id');
                $table->string('role', 20)->default('student');
                $table->boolean('is_muted')->default(false);
                $table->timestampTz('joined_at')->useCurrent();
                $table->timestampTz('left_at')->nullable();

                $table->primary(['conversation_id', 'user_id']);
                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

                if (! $isPgsql) {
                    $table->index(['school_id', 'user_id', 'conversation_id'], 'idx_conv_members_user_active');
                }
            });

            if ($isPgsql) {
                $db->statement("ALTER TABLE conversation_members ADD CONSTRAINT chk_conversation_members_role CHECK (role IN ('teacher', 'student', 'admin'));");
                $db->statement('CREATE INDEX IF NOT EXISTS idx_conv_members_user_active ON conversation_members (school_id, user_id, conversation_id) WHERE left_at IS NULL;');

                $this->applyTenantRlsAndGrants($db, 'conversation_members', false);
            }
        }

        if (! $schema->hasTable('messages')) {
            $schema->create('messages', function (Blueprint $table) use ($isPgsql): void {
                $table->bigIncrements('id');
                $table->unsignedInteger('school_id');
                $table->unsignedBigInteger('conversation_id');
                $table->unsignedInteger('sender_id');
                $table->uuid('client_message_id');
                $table->unsignedBigInteger('reply_to_message_id')->nullable();
                $table->string('message_type', 20)->default('text');
                $table->text('content')->nullable();
                $table->timestampTz('edited_at')->nullable();
                $table->timestampTz('deleted_at')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');
                $table->foreign('sender_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('reply_to_message_id')->references('id')->on('messages')->onDelete('set null');

                $table->unique(['conversation_id', 'sender_id', 'client_message_id'], 'uq_messages_idempotency');

                if (! $isPgsql) {
                    $table->index(['conversation_id', 'id'], 'idx_messages_conv_id_desc');
                }
            });

            if ($isPgsql) {
                $db->statement("ALTER TABLE messages ADD CONSTRAINT chk_messages_type CHECK (message_type IN ('text', 'image', 'file', 'system'));");
                $db->statement('CREATE INDEX IF NOT EXISTS idx_messages_conv_id_desc ON messages (conversation_id, id DESC);');

                $this->applyTenantRlsAndGrants($db, 'messages', true);
            }
        }

        if (! $schema->hasTable('message_attachments')) {
            $schema->create('message_attachments', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedInteger('school_id');
                $table->unsignedBigInteger('message_id');
                $table->unsignedInteger('file_upload_id');
                $table->timestampTz('created_at')->useCurrent();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('message_id')->references('id')->on('messages')->onDelete('cascade');
                $table->foreign('file_upload_id')->references('id')->on('image_uploads')->onDelete('cascade');

                $table->index('message_id', 'idx_msg_attachments_message');
            });

            if ($isPgsql) {
                $this->applyTenantRlsAndGrants($db, 'message_attachments', true);
            }
        }

        if (! $schema->hasTable('conversation_read_states')) {
            $schema->create('conversation_read_states', function (Blueprint $table): void {
                $table->unsignedInteger('school_id');
                $table->unsignedBigInteger('conversation_id');
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('last_read_message_id')->default(0);
                $table->integer('unread_count')->default(0);
                $table->timestampTz('last_read_at')->nullable();

                $table->primary(['conversation_id', 'user_id']);
                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });

            if ($isPgsql) {
                $db->statement('ALTER TABLE conversation_read_states ADD CONSTRAINT chk_conv_read_states_unread CHECK (unread_count >= 0);');

                $this->applyTenantRlsAndGrants($db, 'conversation_read_states', false);
            }
        }
    }

    public function down(): void
    {
        $ddlConnection = $this->resolveDdlConnection();
        $schema = Schema::connection($ddlConnection);

        $schema->dropIfExists('conversation_read_states');
        $schema->dropIfExists('message_attachments');
        $schema->dropIfExists('messages');
        $schema->dropIfExists('conversation_members');
        $schema->dropIfExists('conversations');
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

    private function applyTenantRlsAndGrants(ConnectionInterface $db, string $table, bool $hasIdSequence): void
    {
        $seqGrantApp = $hasIdSequence
            ? "GRANT USAGE, SELECT ON SEQUENCE {$table}_id_seq TO lms_app_role;"
            : '';
        $seqGrantAdmin = $hasIdSequence
            ? "GRANT USAGE, SELECT ON SEQUENCE {$table}_id_seq TO saas_admin_role;"
            : '';

        $db->statement("
            DO \$\$
            BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'lms_app_role') THEN
                    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE {$table} TO lms_app_role;
                    {$seqGrantApp}
                END IF;

                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'saas_admin_role') THEN
                    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE {$table} TO saas_admin_role;
                    {$seqGrantAdmin}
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
