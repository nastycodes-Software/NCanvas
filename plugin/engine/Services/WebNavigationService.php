<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\WebMenu;
use NCanvas\Engine\Domain\WebMenuItem;
use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Repositories\WebMenuItemRepositoryContract;
use NCanvas\Engine\Repositories\WebMenuRepositoryContract;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\WebLocalization;

/**
 * Menus, their items, and the two shapes those items are read in.
 *
 * A menu item points at an internal page by id, never by a copied path, so a
 * page that is renamed or moved keeps every menu correct. The two readers want
 * different things from that: the management screen needs to see every item —
 * including the ones whose page is gone, so a person can fix them — while the
 * renderer needs only links that actually resolve. Hence two builders:
 * `getMenuTree()` shows everything and annotates, `renderableMenu()` drops.
 */
final class WebNavigationService
{
    use BuildsEventPayloads;

    /** Menu items may not nest deeper than this; it also bounds recursion. */
    private const MAX_DEPTH = 10;

    /** @var list<string> */
    private const TARGETS = ['_self', '_blank'];

    /** @var array{0: string, 1: string} locale and default locale of the menu being rendered */
    private array $renderLocale = ['en', 'en'];

    public function __construct(
        private readonly WebMenuRepositoryContract $menus,
        private readonly WebMenuItemRepositoryContract $menuItems,
        private readonly WebPageRepositoryContract $pages,
        private readonly WebsiteRepositoryContract $websites,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listMenus(string $workspaceId, string $websiteId): array
    {
        $this->requireWebsite($workspaceId, $websiteId);
        $menus = array_filter(
            $this->menus->findByWebsite($websiteId),
            static fn (WebMenu $menu): bool => $menu->workspaceId === $workspaceId,
        );

        return array_values(array_map(static fn (WebMenu $menu): array => $menu->toArray(), $menus));
    }

    public function getMenu(string $workspaceId, string $menuId): WebMenu
    {
        $menu = $this->menus->findById($menuId);
        if ($menu === null || $menu->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.menu_not_found', ['id' => $menuId], 'WEB_MENU_NOT_FOUND');
        }

        return $menu;
    }

    /**
     * A menu of a website as it renders, asked for from a workspace: only a
     * website of that workspace answers.
     *
     * @return array<string, mixed>|null
     */
    public function renderableMenuFor(string $workspaceId, string $websiteId, string $identifier, ?string $locale = null): ?array
    {
        $this->requireWebsite($workspaceId, $websiteId);

        return $this->renderableMenu($websiteId, $identifier, $locale);
    }

    /** The website, when it belongs to the workspace; the same "not found" otherwise. */
    private function requireWebsite(string $workspaceId, string $websiteId): Website
    {
        $website = $this->websites->findById($websiteId);
        if ($website === null || $website->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.website_not_found', ['id' => $websiteId], 'WEB_WEBSITE_NOT_FOUND');
        }

        return $website;
    }

    /**
     * The website's menu with this identifier that the given workspace owns.
     * The identifier is what a nav element names; a row naming the website
     * from another workspace (written before menus checked their website)
     * neither answers to it nor blocks it.
     */
    private function menuByIdentifier(string $websiteId, string $workspaceId, string $identifier): ?WebMenu
    {
        foreach ($this->menus->findByWebsite($websiteId) as $menu) {
            if ($menu->identifier === $identifier && $menu->workspaceId === $workspaceId) {
                return $menu;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createMenu(string $workspaceId, string $websiteId, array $payload, ?EventContext $context = null): WebMenu
    {
        // A menu renders on the website it names, so only the website's own
        // workspace may give it one.
        $this->requireWebsite($workspaceId, $websiteId);
        $name = $this->requiredString($payload['name'] ?? '', 'web.errors.menu_name_required');
        $identifier = $this->normalizeIdentifier($payload['identifier'] ?? null, $name);

        if ($this->menuByIdentifier($websiteId, $workspaceId, $identifier) !== null) {
            throw UserFacingException::conflict('web.errors.menu_identifier_taken', ['identifier' => $identifier], 'WEB_IDENTIFIER_TAKEN');
        }

        $menu = new WebMenu(
            id: $this->ids->generate('menu'),
            websiteId: $websiteId,
            workspaceId: $workspaceId,
            name: $name,
            identifier: $identifier,
            description: $this->nullableString($payload['description'] ?? null),
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $this->now(),
            updatedAt: null,
        );

        $created = $this->menus->create($menu);
        $this->emit('web.menu.created', ['menu' => $created->toArray()], $context, $created->id, 'menu');

        return $created;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function updateMenu(string $workspaceId, string $menuId, array $payload, ?EventContext $context = null): WebMenu
    {
        $menu = $this->getMenu($workspaceId, $menuId);
        $updates = [];

        if (array_key_exists('name', $payload)) {
            $updates['name'] = $this->requiredString($payload['name'], 'web.errors.menu_name_required');
        }

        if (array_key_exists('description', $payload)) {
            $updates['description'] = $this->nullableString($payload['description']);
        }

        // The identifier is what a nav element binds to, so renaming it is a
        // real edit rather than something to quietly ignore — the form offers
        // the field, and a saved value has to survive the round trip.
        if (array_key_exists('identifier', $payload)) {
            $identifier = $this->normalizeIdentifier($payload['identifier'], $updates['name'] ?? $menu->name);
            $clash = $this->menuByIdentifier($menu->websiteId, $menu->workspaceId, $identifier);
            if ($clash !== null && $clash->id !== $menu->id) {
                throw UserFacingException::conflict('web.errors.menu_identifier_taken', ['identifier' => $identifier], 'WEB_IDENTIFIER_TAKEN');
            }
            $updates['identifier'] = $identifier;
        }

        if (array_key_exists('metadata', $payload) && is_array($payload['metadata'])) {
            $updates['metadata_json'] = $payload['metadata'];
        }

        $updated = $this->menus->update($menuId, $updates);
        $this->emit('web.menu.updated', ['menu' => $updated->toArray()], $context, $menuId, 'menu', array_keys($updates));

        return $updated;
    }

    public function deleteMenu(string $workspaceId, string $menuId, ?EventContext $context = null): void
    {
        $this->getMenu($workspaceId, $menuId);
        $this->menuItems->deleteByMenu($menuId);
        $this->menus->delete($menuId);
        $this->emit('web.menu.deleted', ['menu_id' => $menuId], $context, $menuId, 'menu');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listMenuItems(string $workspaceId, string $menuId): array
    {
        $menu = $this->getMenu($workspaceId, $menuId);

        return array_map(
            static fn (WebMenuItem $item): array => $item->toArray(),
            $this->menuItems->findByMenu($menu->id),
        );
    }

    /**
     * The management view of a menu: every item, nested, each one annotated
     * with the page it points at.
     *
     * Every stored item appears exactly once. An item whose parent is missing
     * (the parent was deleted, or the row predates a constraint) is surfaced at
     * the root instead of vanishing, and a parent cycle is broken rather than
     * followed — navigation a person cannot see is navigation they cannot fix,
     * and a screen that throws on bad data is worse than one that shows it.
     *
     * A node is `{item, page, children}`: the item as stored, the page it
     * resolves to (null when it links to a URL, and null when the page is
     * gone — which the editor shows as a broken link), and its children.
     *
     * @return list<array{item: array<string, mixed>, page: array<string, mixed>|null, children: list<mixed>}>
     */
    public function getMenuTree(string $workspaceId, string $menuId): array
    {
        $menu = $this->getMenu($workspaceId, $menuId);
        $items = $this->menuItems->findByMenu($menu->id);

        $byId = [];
        foreach ($items as $item) {
            $byId[$item->id] = $item;
        }

        $childIds = [];
        $rootIds = [];
        foreach ($items as $item) {
            $parentId = $item->parentId;
            if ($parentId !== null && $parentId !== $item->id && isset($byId[$parentId])) {
                $childIds[$parentId][] = $item->id;
            } else {
                $rootIds[] = $item->id;
            }
        }

        $pages = $this->pageRefs($menu->websiteId);
        $seen = [];

        $build = function (string $itemId, int $depth) use (&$build, $byId, $childIds, $pages, &$seen): array {
            $seen[$itemId] = true;
            $item = $byId[$itemId];

            $children = [];
            if ($depth < self::MAX_DEPTH) {
                foreach ($childIds[$itemId] ?? [] as $childId) {
                    if (isset($seen[$childId])) {
                        continue;
                    }
                    $children[] = $build($childId, $depth + 1);
                }
            }

            return [
                'item' => $item->toArray(),
                'page' => $item->pageId !== null ? ($pages[$item->pageId] ?? null) : null,
                'children' => $children,
            ];
        };

        $tree = [];
        foreach ($rootIds as $rootId) {
            $tree[] = $build($rootId, 0);
        }

        // Items caught in a parent cycle belong to no root. They still have to
        // show up, or the only way to repair them would be the database.
        foreach ($items as $item) {
            if (!isset($seen[$item->id])) {
                $tree[] = $build($item->id, 0);
            }
        }

        return $tree;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createMenuItem(string $workspaceId, string $menuId, array $payload, ?EventContext $context = null): WebMenuItem
    {
        $menu = $this->getMenu($workspaceId, $menuId);

        $label = $this->requiredString($payload['label'] ?? '', 'web.errors.menu_item_label_required');
        $parentId = $this->resolveParentId($menu, $this->nullableString($payload['parent_id'] ?? null), null);
        $link = $this->resolveLink($menu, $payload, null);
        $position = array_key_exists('position', $payload)
            ? (int) $payload['position']
            : $this->menuItems->maxPosition($menuId, $parentId) + 1;

        $item = new WebMenuItem(
            id: $this->ids->generate('mi'),
            menuId: $menuId,
            websiteId: $menu->websiteId,
            workspaceId: $workspaceId,
            parentId: $parentId,
            label: $label,
            url: $link['url'],
            pageId: $link['page_id'],
            position: $position,
            target: $this->normalizeTarget($payload['target'] ?? null),
            cssClass: $this->nullableString($payload['css_class'] ?? null),
            isActive: (bool) ($payload['is_active'] ?? true),
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $this->now(),
            updatedAt: null,
        );

        $created = $this->menuItems->create($item);
        $this->emit('web.menu_item.created', ['menu_item' => $created->toArray()], $context, $created->id, 'menu_item');

        return $created;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function updateMenuItem(string $workspaceId, string $itemId, array $payload, ?EventContext $context = null): WebMenuItem
    {
        $item = $this->requireMenuItem($workspaceId, $itemId);
        $menu = $this->getMenu($workspaceId, $item->menuId);
        $updates = [];

        if (array_key_exists('label', $payload)) {
            $updates['label'] = $this->requiredString($payload['label'], 'web.errors.menu_item_label_required');
        }

        if (array_key_exists('parent_id', $payload)) {
            $updates['parent_id'] = $this->resolveParentId($menu, $this->nullableString($payload['parent_id']), $item);
        }

        // `url` and `page_id` are one decision, not two fields: an item links to
        // a page or to a URL. Writing them independently is how an item ends up
        // holding both, which no editor can then show back as a single choice.
        if (array_key_exists('url', $payload) || array_key_exists('page_id', $payload)) {
            $link = $this->resolveLink($menu, $payload, $item);
            $updates['url'] = $link['url'];
            $updates['page_id'] = $link['page_id'];
        }

        if (array_key_exists('position', $payload)) {
            $updates['position'] = (int) $payload['position'];
        }

        if (array_key_exists('target', $payload)) {
            $updates['target'] = $this->normalizeTarget($payload['target']);
        }

        if (array_key_exists('css_class', $payload)) {
            $updates['css_class'] = $this->nullableString($payload['css_class']);
        }

        if (array_key_exists('is_active', $payload)) {
            $updates['is_active'] = (bool) $payload['is_active'];
        }

        if (array_key_exists('metadata', $payload) && is_array($payload['metadata'])) {
            $updates['metadata_json'] = $payload['metadata'];
        }

        $updated = $this->menuItems->update($itemId, $updates);
        $this->emit('web.menu_item.updated', ['menu_item' => $updated->toArray()], $context, $itemId, 'menu_item', array_keys($updates));

        return $updated;
    }

    /**
     * Deletes the item and everything under it.
     *
     * Leaving the children behind would orphan them: rows still in the table,
     * pointing at a parent that no longer exists. The confirmation the user
     * answers says "and all its children", and this is what makes that true.
     */
    public function deleteMenuItem(string $workspaceId, string $itemId, ?EventContext $context = null): void
    {
        $item = $this->requireMenuItem($workspaceId, $itemId);
        $ids = $this->subtreeIds($item);

        foreach ($ids as $id) {
            $this->menuItems->delete($id);
        }

        $this->emit(
            'web.menu_item.deleted',
            ['menu_item_id' => $itemId, 'menu_item_ids' => $ids],
            $context,
            $itemId,
            'menu_item',
        );
    }

    /**
     * Rewrites the position of the given items, in the order given.
     *
     * Ids that do not belong to this menu are ignored rather than trusted: the
     * endpoint takes a list of ids straight from the client, and an item in
     * another menu must not be reorderable through it.
     *
     * @param array<int|string, mixed> $itemIds
     */
    public function reorderMenuItems(string $workspaceId, string $menuId, array $itemIds, ?EventContext $context = null): void
    {
        $menu = $this->getMenu($workspaceId, $menuId);

        $known = [];
        foreach ($this->menuItems->findByMenu($menu->id) as $item) {
            $known[$item->id] = true;
        }

        $position = 0;
        $ordered = [];
        foreach ($itemIds as $itemId) {
            $itemId = is_scalar($itemId) ? (string) $itemId : '';
            if ($itemId === '' || !isset($known[$itemId]) || isset($ordered[$itemId])) {
                continue;
            }
            $ordered[$itemId] = true;
            $this->menuItems->update($itemId, ['position' => ++$position]);
        }

        $this->emit(
            'web.menu.reordered',
            ['menu_id' => $menu->id, 'item_ids' => array_keys($ordered)],
            $context,
            $menu->id,
            'menu',
        );
    }

    public function moveMenuItem(string $workspaceId, string $itemId, ?string $newParentId, int $position, ?EventContext $context = null): WebMenuItem
    {
        $item = $this->requireMenuItem($workspaceId, $itemId);
        $menu = $this->getMenu($workspaceId, $item->menuId);

        $updated = $this->menuItems->update($itemId, [
            'parent_id' => $this->resolveParentId($menu, $newParentId, $item),
            'position' => $position,
        ]);
        $this->emit('web.menu_item.moved', ['menu_item' => $updated->toArray()], $context, $itemId, 'menu_item');

        return $updated;
    }

    /**
     * Builds (or rebuilds) a menu that mirrors the website's page tree.
     *
     * Pages are walked parent-first so a child page becomes a child item, which
     * ordering by position alone does not guarantee. Each item links by page id
     * and carries no url of its own — the path is resolved at render time, so
     * the generated menu stays correct when a page is later renamed or moved,
     * and the editor can show the link as the single "page" choice it is.
     */
    public function generateFromPages(string $workspaceId, string $websiteId, string $menuIdentifier = 'main', ?EventContext $context = null): WebMenu
    {
        $menuIdentifier = $this->normalizeIdentifier($menuIdentifier, 'main');
        $this->requireWebsite($workspaceId, $websiteId);
        $existingMenu = $this->menuByIdentifier($websiteId, $workspaceId, $menuIdentifier);

        if ($existingMenu !== null) {
            $this->menuItems->deleteByMenu($existingMenu->id);
            $menu = $existingMenu;
        } else {
            $menu = $this->menus->create(new WebMenu(
                id: $this->ids->generate('menu'),
                websiteId: $websiteId,
                workspaceId: $workspaceId,
                name: ucfirst($menuIdentifier),
                identifier: $menuIdentifier,
                description: 'Auto-generated from pages',
                metadata: ['auto_generated' => true],
                createdAt: $this->now(),
                updatedAt: null,
            ));
        }

        $pagesByParent = [];
        foreach ($this->pages->findByWebsite($websiteId) as $page) {
            $pagesByParent[$page->parentId ?? '__root__'][] = $page;
        }

        $now = $this->now();
        $itemIdByPageId = [];

        $create = function (string $parentKey, ?string $parentItemId, int $depth) use (&$create, $pagesByParent, &$itemIdByPageId, $menu, $websiteId, $workspaceId, $now): void {
            if ($depth >= self::MAX_DEPTH) {
                return;
            }
            $position = 0;
            foreach ($pagesByParent[$parentKey] ?? [] as $page) {
                // A page that is reached through a flow, not the menu (the
                // checkout, a product template), says so in its routing meta.
                if (isset($itemIdByPageId[$page->id]) || ($page->routingMeta['in_navigation'] ?? true) === false || \NCanvas\Templates::target($page->routingMeta) !== null) {
                    continue;
                }
                $created = $this->menuItems->create(new WebMenuItem(
                    id: $this->ids->generate('mi'),
                    menuId: $menu->id,
                    websiteId: $websiteId,
                    workspaceId: $workspaceId,
                    parentId: $parentItemId,
                    label: $page->title,
                    url: null,
                    pageId: $page->id,
                    position: ++$position,
                    target: '_self',
                    cssClass: null,
                    isActive: true,
                    metadata: ['generated_from_page' => $page->id],
                    createdAt: $now,
                    updatedAt: null,
                ));
                $itemIdByPageId[$page->id] = $created->id;
                $create($page->id, $created->id, $depth + 1);
            }
        };

        $create('__root__', null, 0);

        // A page whose parent is not itself a page of this website (deleted, or
        // living elsewhere) is still a page of this site: it becomes a
        // top-level item rather than being left out of the generated menu.
        foreach (array_keys($pagesByParent) as $parentKey) {
            $parentKey = (string) $parentKey;
            if ($parentKey !== '__root__' && !isset($itemIdByPageId[$parentKey])) {
                $create($parentKey, null, 0);
            }
        }

        $this->emit('web.menu.generated', ['menu' => $menu->toArray(), 'website_id' => $websiteId], $context, $menu->id, 'menu');

        return $menu;
    }

    /**
     * The one shape a renderer sees a menu in.
     *
     * Internal page links are stored as a page id, never as a copied path, so a
     * page that is renamed or moved keeps every menu that points at it correct.
     * The path is resolved here, at render time, from the page itself. Items
     * marked inactive, and links to pages that no longer exist, are dropped
     * rather than rendered as dead links.
     *
     * A missing menu returns null so the caller can tell "no such menu" from
     * "a menu with nothing in it".
     *
     * @return array{id: string, identifier: string, name: string, items: list<array<string, mixed>>}|null
     */
    public function renderableMenu(string $websiteId, string $identifier, ?string $locale = null): ?array
    {
        // Only a menu the website's own workspace made renders on it.
        $website = $this->websites->findById($websiteId);
        if ($website === null) {
            return null;
        }
        $menu = $this->menuByIdentifier($websiteId, $website->workspaceId, $identifier);
        if ($menu === null) {
            return null;
        }

        // In a locale other than the website's default, links point at the
        // locale's copy of the page and labels come from the item's own
        // `metadata.i18n.<locale>.label`, so one menu serves every language.
        $defaultLocale = WebLocalization::defaultLocale($website);
        $locale = WebLocalization::resolve($website, $locale);
        $this->renderLocale = [$locale, $defaultLocale];

        $pathsByPageId = [];
        foreach ($this->pageRefs($websiteId) as $pageId => $page) {
            $pathsByPageId[$pageId] = WebLocalization::localizePath((string) $page['path'], $locale, $defaultLocale);
        }

        $byParent = [];
        $ids = [];
        foreach ($this->menuItems->findByMenu($menu->id) as $item) {
            $ids[$item->id] = true;
            if (!$item->isActive) {
                continue;
            }
            $byParent[$item->parentId ?? '__root__'][] = $item;
        }

        // An item pointing at a parent that is gone is a root item here too, so
        // a half-deleted subtree still renders instead of disappearing.
        foreach ($byParent as $parentKey => $group) {
            if ($parentKey !== '__root__' && !isset($ids[$parentKey])) {
                $byParent['__root__'] = array_merge($byParent['__root__'] ?? [], $group);
                unset($byParent[$parentKey]);
            }
        }

        foreach ($byParent as &$group) {
            usort($group, static fn (WebMenuItem $a, WebMenuItem $b): int => $a->position <=> $b->position);
        }
        unset($group);

        return [
            'id' => $menu->id,
            'identifier' => $menu->identifier,
            'name' => $menu->name,
            'items' => $this->renderableItems('__root__', $byParent, $pathsByPageId, 0, []),
        ];
    }

    /**
     * @param array<string, list<WebMenuItem>> $byParent
     * @param array<string, string> $pathsByPageId
     * @param array<string, true> $seen
     * @return list<array<string, mixed>>
     */
    private function renderableItems(string $parentKey, array $byParent, array $pathsByPageId, int $depth, array $seen): array
    {
        if ($depth > 5) {
            return [];
        }

        $items = [];
        foreach ($byParent[$parentKey] ?? [] as $item) {
            if (isset($seen[$item->id])) {
                continue;
            }
            if ($item->pageId !== null && !isset($pathsByPageId[$item->pageId])) {
                continue;
            }
            [$locale, $defaultLocale] = $this->renderLocale;
            $translation = WebLocalization::translation($item->metadata, $locale);
            $url = $item->pageId !== null ? $pathsByPageId[$item->pageId] : $item->url;
            if (is_string($translation['url'] ?? null) && $translation['url'] !== '') {
                $url = $translation['url'];
            } elseif ($item->pageId === null && is_string($url)) {
                $url = WebLocalization::localizePath($url, $locale, $defaultLocale);
            }
            if ($url === null || $url === '') {
                continue;
            }
            $label = is_string($translation['label'] ?? null) && trim($translation['label']) !== '' ? $translation['label'] : $item->label;
            $items[] = [
                'id' => $item->id,
                'label' => $label,
                'url' => $url,
                'page_id' => $item->pageId,
                'target' => $item->target,
                'css_class' => $item->cssClass,
                'children' => $this->renderableItems(
                    $item->id,
                    $byParent,
                    $pathsByPageId,
                    $depth + 1,
                    $seen + [$item->id => true],
                ),
            ];
        }

        return $items;
    }

    /**
     * Every page of a website, keyed by id, in the shape a menu item needs to
     * describe what it points at. Resolving them once keeps the tree from
     * issuing a query per item, and a page that is gone is simply absent.
     *
     * @return array<string, array{id: string, title: string, slug: string, path: string, status: string}>
     */
    private function pageRefs(string $websiteId): array
    {
        $refs = [];
        foreach ($this->pages->findByWebsite($websiteId) as $page) {
            $refs[$page->id] = [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'path' => $page->path ?? '/' . ltrim($page->slug, '/'),
                'status' => $page->status,
            ];
        }

        return $refs;
    }

    private function requireMenuItem(string $workspaceId, string $itemId): WebMenuItem
    {
        $item = $this->menuItems->findById($itemId);
        if ($item === null || $item->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.menu_item_not_found', ['id' => $itemId], 'WEB_MENU_ITEM_NOT_FOUND');
        }

        return $item;
    }

    /**
     * The item plus every descendant, deepest first, so deleting the list in
     * order never leaves a row pointing at one already gone.
     *
     * @return list<string>
     */
    private function subtreeIds(WebMenuItem $item): array
    {
        $childIds = [];
        foreach ($this->menuItems->findByMenu($item->menuId) as $sibling) {
            if ($sibling->parentId !== null && $sibling->parentId !== $sibling->id) {
                $childIds[$sibling->parentId][] = $sibling->id;
            }
        }

        $ids = [];
        $seen = [];
        $stack = [$item->id];
        while ($stack !== []) {
            $id = array_pop($stack);
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $ids[] = $id;
            foreach ($childIds[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return array_reverse($ids);
    }

    /**
     * A parent id that is safe to store: it exists, it belongs to this menu,
     * and it is not the item itself or one of its own descendants — a cycle
     * would make the whole branch unreachable from any root.
     */
    private function resolveParentId(WebMenu $menu, ?string $parentId, ?WebMenuItem $item): ?string
    {
        $parentId = $this->nullableString($parentId);
        if ($parentId === null) {
            return null;
        }

        $parent = $this->menuItems->findById($parentId);
        if ($parent === null || $parent->menuId !== $menu->id) {
            throw UserFacingException::invalid('web.errors.menu_parent_other_menu', ['id' => $parentId]);
        }

        if ($item !== null && in_array($parentId, $this->subtreeIds($item), true)) {
            throw UserFacingException::invalid('web.errors.menu_item_self_nesting');
        }

        if ($this->depthOf($parent) + 1 >= self::MAX_DEPTH) {
            throw UserFacingException::invalid('web.errors.menu_too_deep');
        }

        return $parentId;
    }

    private function depthOf(WebMenuItem $item): int
    {
        $byId = [];
        foreach ($this->menuItems->findByMenu($item->menuId) as $sibling) {
            $byId[$sibling->id] = $sibling;
        }

        $depth = 0;
        $seen = [$item->id => true];
        $current = $item;
        while ($current->parentId !== null && isset($byId[$current->parentId]) && !isset($seen[$current->parentId])) {
            $seen[$current->parentId] = true;
            $current = $byId[$current->parentId];
            $depth++;
        }

        return $depth;
    }

    /**
     * One link, expressed as exactly one of a page id or a url.
     *
     * @param array<string, mixed> $payload
     * @return array{url: ?string, page_id: ?string}
     */
    private function resolveLink(WebMenu $menu, array $payload, ?WebMenuItem $item): array
    {
        $pageGiven = array_key_exists('page_id', $payload);
        $urlGiven = array_key_exists('url', $payload);

        $pageId = $pageGiven ? $this->nullableString($payload['page_id']) : $item?->pageId;
        $url = $urlGiven ? $this->nullableString($payload['url']) : $item?->url;

        // An explicit page wins: it is the reference that survives a rename.
        if ($pageGiven && $pageId !== null) {
            $url = null;
        } elseif ($urlGiven && $url !== null) {
            $pageId = null;
        }

        if ($pageId !== null) {
            $page = $this->pages->findById($pageId);
            if ($page === null || $page->websiteId !== $menu->websiteId) {
                throw UserFacingException::invalid('web.errors.page_other_website', ['id' => $pageId]);
            }

            return ['url' => null, 'page_id' => $pageId];
        }
        // WordPress would drop such an address without a word.
        if ($urlGiven && $url !== null && sanitize_url($url) === '') {
            throw UserFacingException::invalid('web.errors.menu_url_invalid');
        }

        return ['url' => $url, 'page_id' => null];
    }

    private function normalizeTarget(mixed $target): string
    {
        $target = is_string($target) ? trim($target) : '';

        return in_array($target, self::TARGETS, true) ? $target : '_self';
    }

    private function normalizeIdentifier(mixed $identifier, string $fallback): string
    {
        $slug = $this->slug(is_scalar($identifier) ? (string) $identifier : '');
        if ($slug === '') {
            $slug = $this->slug($fallback);
        }
        if ($slug === '') {
            throw UserFacingException::invalid('web.errors.menu_identifier_required');
        }

        return $slug;
    }

    private function slug(string $value): string
    {
        return strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', remove_accents($value, 'de_DE')), '-'));
    }

    /**
     * @param array<string, mixed> $payload
     * @param list<string> $changed
     */
    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }

    private function requiredString(mixed $value, string $key): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            throw UserFacingException::invalid($key);
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = isset($value) ? trim((string) $value) : '';

        return $value !== '' ? $value : null;
    }
}
