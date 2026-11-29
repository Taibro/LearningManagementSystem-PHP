<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $ddlConnection = $this->resolveDdlConnection();
        $schema = Schema::connection($ddlConnection);

        if ($schema->hasTable('students') && ! $schema->hasColumn('students', 'avatar_upload_id')) {
            $schema->table('students', function (Blueprint $table): void {
                $table->unsignedInteger('avatar_upload_id')->nullable()->after('address');
                $table->foreign('avatar_upload_id', 'fk_students_avatar_upload_id')
                    ->references('id')
                    ->on('image_uploads')
                    ->onDelete('set null');
                $table->index('avatar_upload_id', 'idx_students_avatar_upload_id');
            });
        }
    }

    public function down(): void
    {
        $ddlConnection = $this->resolveDdlConnection();
        $schema = Schema::connection($ddlConnection);

        if ($schema->hasTable('students') && $schema->hasColumn('students', 'avatar_upload_id')) {
            $schema->table('students', function (Blueprint $table): void {
                $table->dropForeign('fk_students_avatar_upload_id');
                $table->dropIndex('idx_students_avatar_upload_id');
                $table->dropColumn('avatar_upload_id');
            });
        }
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
};
