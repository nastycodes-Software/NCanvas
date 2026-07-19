<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

use NCanvas\Engine\Repositories\WebFormRepositoryContract;

/**
 * Which form a `form` element renders — the one rule every rendering surface
 * (Builder, preview, published page, export) resolves managed forms by.
 *
 *  - Production rendering resolves published forms only, so a draft never
 *    becomes publicly submittable by being referenced from a published page;
 *    preview surfaces resolve drafts too and render them as non-submittable
 *    previews.
 *  - A form renders only in the workspace that owns it. A document that names
 *    another workspace's form — or states no workspace at all — gets the
 *    placeholder, so nothing is ever submitted into a foreign workspace from
 *    a page that has no business with it.
 */
final class ManagedFormResolver
{
    public static function resolve(WebFormRepositoryContract $forms, string $formId, bool $preview, ?string $workspaceId): ?RenderableForm
    {
        if ($workspaceId === null || $workspaceId === '') {
            return null;
        }
        $form = $forms->findById($formId);
        if ($form === null || $form->workspaceId !== $workspaceId || (!$preview && !$form->isPublished())) {
            return null;
        }

        return $form->toRenderable();
    }
}
