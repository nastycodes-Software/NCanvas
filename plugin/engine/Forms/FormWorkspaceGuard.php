<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Forms;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Engine\Repositories\WebFormRepositoryContract;
use NCanvas\Engine\Services\WebFormUsageService;

/**
 * A Page, a Page Template or a Component may name forms of its own workspace
 * only — the one rule every place that saves such content applies.
 *
 * A form of another workspace would render nowhere ({@see ManagedFormResolver}
 * resolves forms in the document's own workspace) and its submissions would
 * belong to someone else; a template or Component naming one would carry the
 * reference into every page made from it and along wherever it is copied or
 * transferred. Saving such a reference is refused with 422
 * `WEB_FORM_OTHER_WORKSPACE`. A form that no longer exists is not a reason
 * to refuse: the document shows the placeholder until it is fixed.
 */
final class FormWorkspaceGuard
{
    /**
     * @param array<mixed> $content a document, or everything of an artifact that can name a form
     *     (a Component's document, props, slots and variants; a template's configuration)
     */
    public static function assertOwn(?WebFormRepositoryContract $forms, array $content, string $workspaceId): void
    {
        if ($forms === null) {
            return;
        }
        foreach (WebFormUsageService::referencedIn($content) as $formId) {
            $form = $forms->findById($formId);
            if ($form !== null && $form->workspaceId !== $workspaceId) {
                throw UserFacingException::invalid('web.errors.form_other_workspace', ['id' => $formId], 'WEB_FORM_OTHER_WORKSPACE');
            }
        }
    }
}
