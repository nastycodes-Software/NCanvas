<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

/**
 * One run of the website wizard: the brief while it is a draft, the plan and
 * the resulting website once it was created.
 */
final class WebWebsiteCreation
{
    public const DRAFT = 'draft';
    public const CREATED = 'created';
    public const FAILED = 'failed';
    /** A request is creating the website from this draft right now. */
    public const CREATING = 'creating';

    /**
     * @param array<string, mixed> $brief
     * @param array<string, mixed>|null $plan
     * @param array<string, mixed>|null $result
     */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly ?int $userId,
        public readonly string $status,
        public readonly string $name,
        public readonly ?string $blueprintId,
        public readonly ?string $blueprintVersion,
        public readonly array $brief,
        public readonly ?array $plan,
        public readonly ?array $result,
        public readonly ?string $websiteId,
        public readonly ?string $completedAt,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $decode = static function (mixed $json): ?array {
            if (!is_string($json) || $json === '') {
                return null;
            }
            $value = json_decode($json, true);

            return is_array($value) ? $value : null;
        };

        return new self(
            id: (string) $row['id'],
            workspaceId: (string) $row['workspace_id'],
            userId: isset($row['user_id']) ? (int) $row['user_id'] : null,
            status: (string) ($row['status'] ?? self::DRAFT),
            name: (string) ($row['name'] ?? ''),
            blueprintId: isset($row['blueprint_id']) && $row['blueprint_id'] !== '' ? (string) $row['blueprint_id'] : null,
            blueprintVersion: isset($row['blueprint_version']) && $row['blueprint_version'] !== '' ? (string) $row['blueprint_version'] : null,
            brief: $decode($row['brief_json'] ?? null) ?? [],
            plan: $decode($row['plan_json'] ?? null),
            result: $decode($row['result_json'] ?? null),
            websiteId: isset($row['website_id']) && $row['website_id'] !== '' ? (string) $row['website_id'] : null,
            completedAt: isset($row['completed_at']) && $row['completed_at'] !== '' ? (string) $row['completed_at'] : null,
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: isset($row['updated_at']) && $row['updated_at'] !== '' ? (string) $row['updated_at'] : null,
        );
    }

    /**
     * The API shape. The plan is large and only needed once, so it is left
     * out of lists and summaries.
     *
     * @return array<string, mixed>
     */
    public function toArray(bool $withPlan = false): array
    {
        $array = [
            'id' => $this->id,
            'status' => $this->status,
            'name' => $this->name,
            'blueprint_id' => $this->blueprintId,
            'blueprint_version' => $this->blueprintVersion,
            'brief' => $this->brief,
            'result' => $this->result,
            'website_id' => $this->websiteId,
            'completed_at' => $this->completedAt,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
        if ($withPlan) {
            $array['plan'] = $this->plan;
        }

        return $array;
    }
}
