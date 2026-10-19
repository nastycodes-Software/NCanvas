<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Analytics\AnalyticsQueryService;
use NCanvas\Engine\Analytics\AnalyticsRepository;
use NCanvas\Engine\Analytics\AnalyticsSettingsService;
use NCanvas\Engine\Analytics\GoalRepository;
use NCanvas\Engine\Analytics\ReplayService;
use NCanvas\Engine\Services\WebPermissionService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/** The analytics screens' API: reports, settings, goals, funnels, replays. */
final class WebAnalyticsController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebPermissionService $permissions,
        private readonly AnalyticsQueryService $queries,
        private readonly AnalyticsSettingsService $settings,
        private readonly GoalRepository $goals,
        private readonly ReplayService $replays,
        private readonly AnalyticsRepository $repository,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function overview(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, fn (array $range): array => $this->queries->overview($websiteId, $range), $request);
    }

    public function realtime(Request $request, string $websiteId): Response
    {
        return $this->guarded('web.analytics.view', $websiteId, fn (): array => $this->queries->realtime($websiteId, $this->nullableQuery($request, 'environment') ?? 'production'));
    }

    public function traffic(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, fn (array $range): array => $this->queries->traffic($websiteId, $range), $request);
    }

    public function content(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, fn (array $range): array => $this->queries->content($websiteId, $range), $request);
    }

    public function behavior(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, fn (array $range): array => $this->queries->behavior($websiteId, $range), $request);
    }

    public function funnels(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, fn (array $range): array => $this->queries->funnels($websiteId, $range), $request);
    }

    public function conversions(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, fn (array $range): array => $this->queries->conversions($websiteId, $range), $request);
    }

    public function events(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, function (array $range) use ($request, $websiteId): array {
            $limit = $this->intQuery($request, 'limit', 50, 1, 200);
            $page = $this->intQuery($request, 'page', 1, 1, 100000);

            return $this->queries->events($websiteId, $range, ['type' => $this->nullableQuery($request, 'type'), 'name' => $this->nullableQuery($request, 'name'), 'path' => $this->nullableQuery($request, 'path')], $limit, ($page - 1) * $limit) + ['page' => $page, 'limit' => $limit];
        }, $request);
    }

    public function heatmap(Request $request, string $websiteId): Response
    {
        return $this->report($websiteId, fn (array $range): array => $this->queries->heatmap($websiteId, $range, $this->nullableQuery($request, 'path') ?? '/', $this->nullableQuery($request, 'device')), $request);
    }

    // ── Settings ─────────────────────────────────────────────────

    public function settings(Request $request, string $websiteId): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, function (string $workspaceId) use ($websiteId): array {
            return $this->settings->describe($workspaceId, $websiteId) + ['replay_usage' => $this->replays->usage($websiteId)];
        });
    }

    public function updateSettings(Request $request, string $websiteId): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, function (string $workspaceId, string $userId) use ($request, $websiteId): array {
            return $this->settings->update($workspaceId, $websiteId, $request->getJsonBody(), $this->httpEventContext($request, $userId));
        });
    }

    /** Everything recorded for the website, gone. */
    public function purge(Request $request, string $websiteId): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, function () use ($websiteId): array {
            $this->repository->purge($websiteId);

            return ['purged' => true];
        });
    }

    // ── Goals and funnels ────────────────────────────────────────

    public function goals(Request $request, string $websiteId): Response
    {
        return $this->guarded('web.analytics.view', $websiteId, fn (): array => ['goals' => $this->goals->goals($websiteId), 'funnels' => $this->goals->funnels($websiteId)]);
    }

    public function saveGoal(Request $request, string $websiteId, ?string $id = null): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, fn (): array => ['goal' => $this->goals->saveGoal($websiteId, $id, $request->getJsonBody())]);
    }

    public function deleteGoal(Request $request, string $websiteId, string $id): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, function () use ($websiteId, $id): array {
            $this->goals->deleteGoal($websiteId, $id);

            return ['deleted' => true];
        });
    }

    public function saveFunnel(Request $request, string $websiteId, ?string $id = null): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, fn (): array => ['funnel' => $this->goals->saveFunnel($websiteId, $id, $request->getJsonBody())]);
    }

    public function deleteFunnel(Request $request, string $websiteId, string $id): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, function () use ($websiteId, $id): array {
            $this->goals->deleteFunnel($websiteId, $id);

            return ['deleted' => true];
        });
    }

    // ── Replays ──────────────────────────────────────────────────

    public function replays(Request $request, string $websiteId): Response
    {
        return $this->guarded('web.analytics.replays.view', $websiteId, function () use ($request, $websiteId): array {
            $limit = $this->intQuery($request, 'limit', 25, 1, 100);
            $page = $this->intQuery($request, 'page', 1, 1, 100000);
            $filters = [];
            foreach (['from', 'to', 'device', 'path', 'environment'] as $key) {
                $filters[$key] = $this->nullableQuery($request, $key);
            }
            $filters['converted'] = $this->nullableQuery($request, 'converted') === '1';

            return $this->replays->list($websiteId, $filters, $limit, ($page - 1) * $limit) + ['page' => $page, 'limit' => $limit];
        });
    }

    public function replay(Request $request, string $websiteId, string $id): Response
    {
        return $this->guarded('web.analytics.replays.view', $websiteId, fn (): array => ['replay' => $this->replays->get($websiteId, $id)]);
    }

    public function deleteReplay(Request $request, string $websiteId, string $id): Response
    {
        return $this->guarded('web.analytics.manage', $websiteId, function () use ($websiteId, $id): array {
            $this->replays->delete($websiteId, $id);

            return ['deleted' => true];
        });
    }

    // ── Helpers ──────────────────────────────────────────────────

    /** @param callable(array<string, mixed>): array<string, mixed> $body */
    private function report(string $websiteId, callable $body, Request $request): Response
    {
        return $this->guarded('web.analytics.view', $websiteId, fn (): array => $body($this->queries->range($request->getQueryParams())));
    }

    /** @param callable(string, string): array<string, mixed> $body */
    private function guarded(string $permission, string $websiteId, callable $body): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission($permission);
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, $permission);

            return $this->success($body($workspaceId, (string) $user->getId()));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
