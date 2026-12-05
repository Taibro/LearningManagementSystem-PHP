<?php

namespace App\Services\Ai\Contracts;

interface RoleAiToolsInterface
{
    public function role(): string;

    public function systemPrompt(string $todayYmd, int $systemDayOfWeek): string;

    /**
     * @return list<array<string, mixed>>
     */
    public function toolDeclarations(): array;

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function execute(string $toolName, array $args, int $schoolId, int $userId): array;
}
