<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prompt_templates', function (Blueprint $table) {
            $table->unsignedInteger('revision')->nullable()->after('type');
            $table->foreignUlid('source_template_id')
                ->nullable()
                ->after('revision')
                ->constrained('prompt_templates')
                ->nullOnDelete();
        });

        DB::table('prompt_templates')
            ->orderBy('type')
            ->orderBy('created_at')
            ->get(['id', 'type', 'version'])
            ->groupBy('type')
            ->each(function ($templates): void {
                $nextRevision = 1;
                $usedRevisions = [];

                foreach ($templates as $template) {
                    preg_match('/-v(\d+)$/', $template->version, $matches);
                    $revision = isset($matches[1]) ? (int) $matches[1] : $nextRevision;

                    while ($revision < 1 || in_array($revision, $usedRevisions, true)) {
                        $revision = $nextRevision++;
                    }

                    DB::table('prompt_templates')
                        ->where('id', $template->id)
                        ->update(['revision' => $revision]);

                    $usedRevisions[] = $revision;
                    $nextRevision = max($nextRevision, $revision + 1);
                }
            });

        Schema::table('prompt_templates', function (Blueprint $table) {
            $table->unique(['type', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::table('prompt_templates', function (Blueprint $table) {
            $table->dropUnique(['type', 'revision']);
            $table->dropConstrainedForeignId('source_template_id');
            $table->dropColumn('revision');
        });
    }
};
