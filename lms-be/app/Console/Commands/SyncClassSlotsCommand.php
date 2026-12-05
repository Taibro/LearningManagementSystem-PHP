<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class SyncClassSlotsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'lms:sync-class-slots {--school= : Optional numeric school ID filter}';

    /**
     * @var string
     */
    protected $description = 'Synchronize remaining class slots and enrolled student UUID sets from PostgreSQL to Redis';

    public function handle(
        RepositoryWrapperInterface $repositories,
        ClassSlotStoreInterface $slotStore,
    ): int {
        $schoolOption = $this->option('school');
        $schoolId = ($schoolOption !== null && $schoolOption !== '') ? (int) $schoolOption : null;

        $classes = $repositories->asSystemOwner(
            static fn () => $repositories->courseClasses()->findAllOpenClasses($schoolId)
        );

        $rows = [];
        foreach ($classes as $courseClass) {
            $enrolledUuids = [];
            /** @var Collection<int, Enrollment> $enrollments */
            $enrollments = $courseClass->enrollments;
            foreach ($enrollments as $enrollment) {
                $enrolledUuids[] = strtolower((string) $enrollment->student->students_id);
            }

            $enrolledUuids = array_values(array_unique(array_filter($enrolledUuids)));
            $availableSlots = max(0, (int) $courseClass->max_students - count($enrolledUuids));

            $slotStore->initializeClass(
                classUuid: (string) $courseClass->classes_id,
                availableSlots: $availableSlots,
                enrolledStudentUuids: $enrolledUuids,
            );

            $rows[] = [
                (string) $courseClass->classes_id,
                (string) $courseClass->code,
                (int) $courseClass->max_students,
                count($enrolledUuids),
                $availableSlots,
            ];
        }

        $this->table(
            ['Class UUID', 'Code', 'Max', 'Enrolled', 'Available Slots Synced'],
            $rows,
        );

        $this->info(sprintf('Synchronized %d open course class(es) to slot store.', count($rows)));

        return self::SUCCESS;
    }
}
