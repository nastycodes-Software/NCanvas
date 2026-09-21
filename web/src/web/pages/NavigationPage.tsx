import { useState, useEffect, useCallback, useMemo, type ReactNode } from 'react';
import { DndContext, KeyboardSensor, PointerSensor, closestCenter, useSensor, useSensors, type CollisionDetection, type DragEndEvent } from '@dnd-kit/core';
import { SortableContext, arrayMove, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { useParams } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { Badge } from '@/components/ui/badge';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { StatusBadge } from '@/components/StatusBadge';
import { useConfirm } from '@/components/useConfirm';
import { cn } from '@/lib/utils';
import { webApi, type WebMenu, type WebMenuItem, type MenuItemTree, type WebPage, type Website } from '../lib/webApi';
import { flattenMenuTree, linkSummary, menuTreeWording, normalizeMenuTree, siblingsOf, subtreeIds } from '../lib/menuTree';
import { readMenuItemTranslations, writeMenuItemTranslations } from '../lib/menuTranslations';
import {
  ChevronUp, ChevronDown, Plus, Trash2,
  Menu, MoreHorizontal, Pencil, ListTree, GripVertical,
} from 'lucide-react';
import { SectionHeading } from '@/components/PageHeader';
import {
  EmptyState, ListSkeleton, ResourceError,
} from '@/components/layout/ResourceLayout';
import { WebsiteSettingsFrame } from '../components/layout/WebsiteSettingsFrame';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger,
  DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Field, FieldRow, SwitchField } from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

interface MenuFormValues {
  name: string;
  identifier: string;
  description: string;
}

const EMPTY_MENU_FORM: MenuFormValues = {
  name: '',
  identifier: '',
  description: '',
};

type LinkType = 'page' | 'url';

interface MenuItemFormValues {
  label: string;
  link_type: LinkType;
  url: string;
  page_id: string;
  parent_id: string;
  target: string;
  css_class: string;
  is_active: boolean;
  /** Label per non-default locale, keyed by locale code. Empty means "not translated". */
  translations: Record<string, string>;
}

const EMPTY_ITEM_FORM: MenuItemFormValues = {
  label: '',
  link_type: 'page',
  url: '',
  page_id: '',
  parent_id: '',
  target: '_self',
  css_class: '',
  is_active: true,
  translations: {},
};

const NO_PAGE = '__none__';
const ROOT_PARENT = '__root__';

/** An item only trades places with its siblings; the parent is chosen in the item's form. */
const closestSibling: CollisionDetection = (args) => closestCenter({
  ...args,
  droppableContainers: args.droppableContainers.filter((entry) => entry.data.current?.sortable?.containerId === args.active.data.current?.sortable?.containerId),
});

/** Moves together with everything nested under it. */
function SortableItem({ id, label, children }: { id: string; label: string; children: (handle: ReactNode) => ReactNode }) {
  const { attributes, listeners, setNodeRef, setActivatorNodeRef, transform, transition, isDragging } = useSortable({ id });

  return (
    <div ref={setNodeRef} style={{ transform: CSS.Translate.toString(transform), transition }} className={cn(isDragging && 'relative z-10 rounded-lg shadow-lg')}>
      {children(
        <button type="button" ref={setActivatorNodeRef} {...attributes} {...listeners} aria-label={label} className="-m-1 shrink-0 cursor-grab touch-none rounded p-1 text-[var(--color-fg-subtle)] hover:text-[var(--color-fg)]">
          <GripVertical className="h-4 w-4" />
        </button>,
      )}
    </div>
  );
}

export default function NavigationPage() {
  const { t } = useTranslation();
  const { confirm, dialog: confirmDialog } = useConfirm();
  const { id: websiteId } = useParams<{ id: string }>();
  // What the tree says where data is missing, in the interface language.
  const wording = useMemo(() => menuTreeWording(t), [t]);

  const [menus, setMenus] = useState<WebMenu[]>([]);
  const [pages, setPages] = useState<WebPage[]>([]);
  const [website, setWebsite] = useState<Website | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);

  // The languages a label can be written in besides the one the item's own
  // `label` field already holds. A single-language website has none, and the
  // form then looks exactly as it did before.
  const translationLocales = useMemo(() => {
    if (!website) return [];
    return (website.supported_languages ?? []).filter((locale) => locale !== website.default_language);
  }, [website]);

  const [selectedMenuId, setSelectedMenuId] = useState<string | null>(null);
  const [menuItems, setMenuItems] = useState<WebMenuItem[]>([]);
  const [menuTree, setMenuTree] = useState<MenuItemTree[]>([]);
  const [loadingItems, setLoadingItems] = useState(false);

  const [menuFormOpen, setMenuFormOpen] = useState(false);
  const [menuFormValues, setMenuFormValues] = useState<MenuFormValues>(EMPTY_MENU_FORM);
  const [editingMenu, setEditingMenu] = useState<WebMenu | null>(null);
  const [savingMenu, setSavingMenu] = useState(false);

  const [itemFormOpen, setItemFormOpen] = useState(false);
  const [itemFormValues, setItemFormValues] = useState<MenuItemFormValues>(EMPTY_ITEM_FORM);
  const [editingItem, setEditingItem] = useState<WebMenuItem | null>(null);
  const [savingItem, setSavingItem] = useState(false);

  const [deleteMenuConfirm, setDeleteMenuConfirm] = useState<string | null>(null);
  const [deletingMenu, setDeletingMenu] = useState(false);

  const [deleteItemConfirm, setDeleteItemConfirm] = useState<string | null>(null);
  const [deletingItem, setDeletingItem] = useState(false);

  const [generating, setGenerating] = useState(false);

  // The selected menu is held by id, not by value: a menu that was just
  // renamed, or reloaded from the server, must not leave a stale copy behind.
  const selectedMenu = useMemo(
    () => menus.find((menu) => menu.id === selectedMenuId) ?? null,
    [menus, selectedMenuId],
  );

  const loadMenus = useCallback(async () => {
    if (!websiteId) return;
    setLoading(true);
    setLoadError(null);
    try {
      const [menusRes, pagesRes, websiteRes] = await Promise.all([
        webApi.listMenus(websiteId),
        webApi.listPages(websiteId),
        webApi.getWebsite(websiteId),
      ]);
      setMenus(menusRes.menus ?? []);
      setPages(pagesRes.pages ?? []);
      setWebsite(websiteRes.website);
    } catch (e) {
      setLoadError(errorMessage(e, t, { fallback: 'web.navigation.failed_load_menus' }));
    } finally {
      setLoading(false);
    }
  }, [websiteId]);

  useEffect(() => { loadMenus(); }, [loadMenus]);

  const loadMenuItems = useCallback(async (menuId: string) => {
    if (!websiteId) return;
    setSelectedMenuId(menuId);
    setLoadingItems(true);
    try {
      const [itemsRes, treeRes] = await Promise.all([
        webApi.listMenuItems(websiteId, menuId),
        webApi.getMenuTree(websiteId, menuId),
      ]);
      setMenuItems(itemsRes.items ?? []);
      setMenuTree(normalizeMenuTree(treeRes.tree, wording));
    } catch (e) {
      setMenuItems([]);
      setMenuTree([]);
      toast.error(errorMessage(e, t, { fallback: 'web.navigation.failed_load_menu_items' }));
    } finally {
      setLoadingItems(false);
    }
  }, [websiteId, wording]);

  // Opening the screen on a website that already has menus should show one,
  // rather than an empty pane the user has to click before anything happens.
  useEffect(() => {
    if (selectedMenuId === null && menus.length > 0) {
      loadMenuItems(menus[0].id);
    }
  }, [menus, selectedMenuId, loadMenuItems]);

  const openCreateMenu = () => {
    setEditingMenu(null);
    setMenuFormValues(EMPTY_MENU_FORM);
    setMenuFormOpen(true);
  };

  const openEditMenu = (menu: WebMenu) => {
    setEditingMenu(menu);
    setMenuFormValues({
      name: menu.name,
      identifier: menu.identifier,
      description: menu.description ?? '',
    });
    setMenuFormOpen(true);
  };

  const saveMenu = async () => {
    if (!websiteId || !menuFormValues.name.trim()) {
      toast.error(t('web.navigation.menu_name_required'));
      return;
    }
    setSavingMenu(true);
    try {
      const payload = {
        name: menuFormValues.name,
        identifier: menuFormValues.identifier,
        description: menuFormValues.description || null,
      };
      if (editingMenu) {
        const res = await webApi.updateMenu(websiteId, editingMenu.id, payload);
        setMenus((prev) => prev.map((m) => (m.id === res.menu.id ? res.menu : m)));
        toast.success(t('web.navigation.menu_updated'));
      } else {
        const res = await webApi.createMenu(websiteId, payload);
        setMenus((prev) => [res.menu, ...prev]);
        await loadMenuItems(res.menu.id);
        toast.success(t('web.navigation.menu_created'));
      }
      setMenuFormOpen(false);
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.navigation.failed_save_menu' }));
    } finally {
      setSavingMenu(false);
    }
  };

  const deleteMenu = async (id: string) => {
    if (!websiteId) return;
    setDeletingMenu(true);
    try {
      await webApi.deleteMenu(websiteId, id);
      setMenus((prev) => prev.filter((m) => m.id !== id));
      if (selectedMenuId === id) {
        setSelectedMenuId(null);
        setMenuItems([]);
        setMenuTree([]);
      }
      toast.success(t('web.navigation.menu_deleted'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.navigation.failed_delete_menu' }));
    } finally {
      setDeletingMenu(false);
      setDeleteMenuConfirm(null);
    }
  };

  const openCreateItem = (parentId?: string) => {
    setEditingItem(null);
    setItemFormValues({
      ...EMPTY_ITEM_FORM,
      link_type: pages.length > 0 ? 'page' : 'url',
      parent_id: parentId ?? '',
    });
    setItemFormOpen(true);
  };

  const openEditItem = (item: WebMenuItem) => {
    // An item whose parent was deleted is drawn at the root, and saving it back
    // with that dangling id would be refused — so the form offers what the
    // screen shows: a root item the user can re-parent if they want to.
    const parentExists =
      item.parent_id !== null &&
      flattenMenuTree(menuTree).some(({ node }) => node.item.id === item.parent_id);

    setEditingItem(item);
    setItemFormValues({
      label: item.label,
      // A stored item holds exactly one of the two; an item that holds neither
      // (older data) opens as a URL link so the field it needs is visible.
      link_type: item.page_id ? 'page' : 'url',
      url: item.url ?? '',
      page_id: item.page_id ?? '',
      parent_id: parentExists ? (item.parent_id ?? '') : '',
      target: item.target,
      css_class: item.css_class ?? '',
      is_active: item.is_active,
      translations: readMenuItemTranslations(item.metadata),
    });
    setItemFormOpen(true);
  };

  const saveItem = async () => {
    if (!websiteId || !selectedMenu || !itemFormValues.label.trim()) {
      toast.error(t('web.navigation.label_required'));
      return;
    }
    const isPageLink = itemFormValues.link_type === 'page';
    // Saving a page id the website no longer has is refused by the API. Say so
    // here, where the fix is one field away, rather than as a failed request.
    if (isPageLink && itemFormValues.page_id && !pages.some((p) => p.id === itemFormValues.page_id)) {
      toast.error(t('web.navigation.page_no_longer_exists'));
      return;
    }

    setSavingItem(true);
    try {
      const payload: Record<string, unknown> = {
        label: itemFormValues.label,
        url: isPageLink ? null : itemFormValues.url || null,
        page_id: isPageLink ? itemFormValues.page_id || null : null,
        parent_id: itemFormValues.parent_id || null,
        target: itemFormValues.target,
        css_class: itemFormValues.css_class || null,
        is_active: itemFormValues.is_active,
      };
      // Sending `metadata` replaces it, so it is only sent when this form
      // actually offered the fields — and always merged onto what the item
      // already carries, never rebuilt from the form alone.
      if (translationLocales.length > 0) {
        payload.metadata = writeMenuItemTranslations(
          editingItem?.metadata ?? {},
          translationLocales,
          itemFormValues.translations,
        );
      }
      if (editingItem) {
        await webApi.updateMenuItem(websiteId, selectedMenu.id, editingItem.id, payload);
        toast.success(t('web.navigation.menu_item_updated'));
      } else {
        await webApi.createMenuItem(websiteId, selectedMenu.id, payload);
        toast.success(t('web.navigation.menu_item_created'));
      }
      await loadMenuItems(selectedMenu.id);
      setItemFormOpen(false);
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.navigation.failed_save_menu_item' }));
    } finally {
      setSavingItem(false);
    }
  };

  const deleteItem = async (id: string) => {
    if (!websiteId || !selectedMenu) return;
    setDeletingItem(true);
    try {
      await webApi.deleteMenuItem(websiteId, selectedMenu.id, id);
      await loadMenuItems(selectedMenu.id);
      toast.success(t('web.navigation.menu_item_deleted'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.navigation.failed_delete_menu_item' }));
    } finally {
      setDeletingItem(false);
      setDeleteItemConfirm(null);
    }
  };

  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 5 } }), useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }));

  /** Puts an item where one of its siblings is. */
  const moveItem = async (itemId: string, target: string | undefined) => {
    if (!websiteId || !selectedMenu) return;
    // Siblings come from the tree, which is where an item whose parent is gone
    // has already been resolved to the root — the flat list still claims a
    // parent that nothing renders under.
    const siblings = siblingsOf(menuTree, itemId);
    const from = siblings.findIndex((node) => node.item.id === itemId);
    const to = siblings.findIndex((node) => node.item.id === target);
    if (from < 0 || to < 0 || from === to) return;

    const before = menuTree;
    const moved = arrayMove(siblings, from, to);
    const replaced = (nodes: MenuItemTree[]): MenuItemTree[] =>
      nodes === siblings ? moved : nodes.map((node) => ({ ...node, children: replaced(node.children) }));
    setMenuTree(replaced(menuTree));
    try {
      await webApi.reorderMenuItems(websiteId, selectedMenu.id, moved.map((node) => node.item.id));
      await loadMenuItems(selectedMenu.id);
      toast.success(t('web.navigation.item_moved'));
    } catch (e) {
      setMenuTree(before);
      toast.error(errorMessage(e, t, { fallback: 'web.navigation.failed_move_item' }));
    }
  };
  const onDragEnd = ({ active, over }: DragEndEvent) => void moveItem(String(active.id), over ? String(over.id) : undefined);

  const generateFromPages = async () => {
    if (!websiteId) return;
    const existing = menus.find((menu) => menu.identifier === 'main');
    if (existing && !(await confirm({ title: t('ncanvas.replace_menu'), description: t('ncanvas.replace_menu_hint', { name: existing.name }) }))) return;
    setGenerating(true);
    try {
      const res = await webApi.generateMenuFromPages(websiteId);
      setMenus((prev) => {
        const exists = prev.some((m) => m.id === res.menu.id);
        return exists ? prev.map((m) => (m.id === res.menu.id ? res.menu : m)) : [res.menu, ...prev];
      });
      await loadMenuItems(res.menu.id);
      toast.success(t('web.navigation.menu_generated_pages'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.navigation.failed_generate_menu' }));
    } finally {
      setGenerating(false);
    }
  };

  /**
   * The items an item may be nested under: everything in this menu except
   * itself and its own descendants, which would detach the branch entirely.
   */
  const parentOptions = useMemo(() => {
    const excluded = new Set(
      editingItem
        ? flattenMenuTree(menuTree)
            .filter(({ node }) => node.item.id === editingItem.id)
            .flatMap(({ node }) => subtreeIds(node))
        : [],
    );

    return flattenMenuTree(menuTree)
      .filter(({ node }) => !excluded.has(node.item.id))
      .map(({ node, depth }) => ({
        id: node.item.id,
        label: `${'— '.repeat(depth)}${node.item.label}`,
      }));
  }, [menuTree, editingItem]);

  const renderList = (nodes: MenuItemTree[], depth = 0): ReactNode => (
    <SortableContext items={nodes.map((node) => node.item.id)} strategy={verticalListSortingStrategy}>
      {nodes.map((node) => renderTreeItem(node, depth))}
    </SortableContext>
  );

  const renderTreeItem = (node: MenuItemTree, depth: number = 0) => {
    const { item, children, page } = node;
    const link = linkSummary(node, wording);
    const siblings = siblingsOf(menuTree, item.id);
    const index = siblings.findIndex((sibling) => sibling.item.id === item.id);

    return (
      <SortableItem key={item.id} id={item.id} label={t('web.studio.structure.drag', { name: item.label })}>{(handle) => <>
        <div
          className="flex items-center gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 py-2"
          style={{ marginLeft: depth * 24 }}
        >
          {handle}
          <div className="min-w-0 flex-1">
            <div className="flex flex-wrap items-center gap-1.5">
              <span className="text-sm font-medium text-[var(--color-fg)]">{item.label}</span>
              {!item.is_active && <StatusBadge status="inactive" label={t('common.inactive')} />}
              {item.page_id && page && <Badge variant="info">{t('common.page')}</Badge>}
              {item.page_id && !page && <StatusBadge status="warning" label={t('web.navigation.broken_link')} />}
              {!item.page_id && item.url && <Badge>URL</Badge>}
            </div>
            <div
              className={cn('mt-0.5 truncate text-xs', link.broken ? 'text-[var(--color-warning)]' : 'text-[var(--color-fg-muted)]')}
            >
              {link.text}
              {item.target !== '_self' && <span className="ml-2">({item.target})</span>}
            </div>
          </div>
          <div className="flex shrink-0 items-center gap-0.5">
            <Button variant="ghost" size="icon-xs" aria-label={t('web.navigation.move_label', { label: item.label })} disabled={index <= 0} onClick={() => moveItem(item.id, siblings[index - 1]?.item.id)}>
              <ChevronUp />
            </Button>
            <Button variant="ghost" size="icon-xs" aria-label={t('web.navigation.move_label_down', { label: item.label })} disabled={index < 0 || index >= siblings.length - 1} onClick={() => moveItem(item.id, siblings[index + 1]?.item.id)}>
              <ChevronDown />
            </Button>
            <Button variant="ghost" size="icon-xs" aria-label={t('web.navigation.edit_label', { label: item.label })} onClick={() => openEditItem(item)}>
              <Pencil />
            </Button>
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon-xs" aria-label={t('web.navigation.more_actions_label', { label: item.label })}>
                  <MoreHorizontal />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem onClick={() => openCreateItem(item.id)}>
                  <Plus />{t('web.navigation.add_item_under')}
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem destructive onClick={() => setDeleteItemConfirm(item.id)}>
                  <Trash2 />{t('common.delete')}
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </div>
        </div>
        {children.length > 0 && (
          <div className="mt-1 space-y-1">
            {renderList(children, depth + 1)}
          </div>
        )}
      </>}</SortableItem>
    );
  };

  const generateButton = (
    <Button variant="outline" onClick={generateFromPages} loading={generating}>
      {!generating && <ListTree />}
      {t('web.navigation.generate_pages')}
    </Button>
  );
  const createButton = (
    <Button onClick={openCreateMenu}>
      <Plus />{t('web.navigation.create_menu')}
    </Button>
  );

  return (
    <WebsiteSettingsFrame
      websiteId={websiteId ?? ''}
      section="navigation"
      title={t('web.navigation.title')}
      actions={
        <>
          {generateButton}
          {createButton}
        </>
      }
    >

      {loading ? (
        <ListSkeleton bare />
      ) : loadError ? (
        <ResourceError icon={Menu} title={t('web.navigation.navigation_not_loaded')} message={loadError} onRetry={() => void loadMenus()} />
      ) : menus.length === 0 ? (
        <EmptyState
          icon={Menu}
          title={t('web.navigation.no_menus')}
          description={t('web.navigation.menu_named_list_links')}
          action={createButton}
          secondaryAction={generateButton}
        />
      ) : (
      <div className="grid grid-cols-1 gap-5 lg:grid-cols-[240px_minmax(0,1fr)]">
        {/* Menus List */}
        <nav aria-label={t('web.navigation.menus')} className="space-y-2 self-start rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-2 pt-3">
          <h2 className="mono-label px-1 text-[var(--color-fg-subtle)]">{t('web.navigation.menus')}</h2>
          <div className="space-y-1">
            {menus.map((menu) => (
              <div
                key={menu.id}
                className={cn(
                  'flex items-center gap-1 rounded-md border pr-1 transition-colors',
                  selectedMenuId === menu.id
                    ? 'border-[var(--color-border)] bg-[var(--color-bg-muted)]'
                    : 'border-transparent hover:bg-[var(--color-bg-subtle)]',
                )}
              >
                <button
                  type="button"
                  aria-current={selectedMenuId === menu.id ? 'true' : undefined}
                  className="min-w-0 flex-1 rounded-md px-2.5 py-2 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]"
                  onClick={() => loadMenuItems(menu.id)}
                >
                  <p className="truncate text-sm font-medium text-[var(--color-fg)]">{menu.name}</p>
                  <code className="block truncate font-mono text-2xs text-[var(--color-fg-muted)]">{menu.identifier}</code>
                </button>
                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon-xs" className="shrink-0" aria-label={t('web.navigation.more_actions_name', { name: menu.name })}>
                      <MoreHorizontal />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end">
                    <DropdownMenuItem onClick={() => openEditMenu(menu)}>
                      <Pencil />{t('common.edit')}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem destructive onClick={() => setDeleteMenuConfirm(menu.id)}>
                      <Trash2 />{t('common.delete')}
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              </div>
            ))}
          </div>
        </nav>

        {/* Menu Items */}
        <div className="space-y-3">
          {selectedMenu ? (
            <>
              <SectionHeading
                title={selectedMenu.name}
                description={t('web.websites.items_count', { count: menuItems.length })}
                actions={
                  <Button size="sm" variant="outline" onClick={() => openCreateItem()}>
                    <Plus />{t('web.navigation.add_item')}
                  </Button>
                }
              />

              {loadingItems ? (
                <ListSkeleton bare rows={3} />
              ) : menuTree.length === 0 ? (
                <EmptyState
                  icon={ListTree}
                  title={t('web.navigation.menu_empty')}
                  description={t('web.navigation.add_link_page_website')}
                  action={<Button size="sm" onClick={() => openCreateItem()}><Plus />{t('web.navigation.add_item')}</Button>}
                />
              ) : (
                <div className="space-y-1">
                  <DndContext sensors={sensors} collisionDetection={closestSibling} onDragEnd={onDragEnd}>{renderList(menuTree)}</DndContext>
                </div>
              )}
            </>
          ) : (
            <EmptyState icon={Menu} title={t('web.navigation.select_menu')} description={t('web.navigation.pick_menu_left_manage')} compact />
          )}
        </div>
      </div>
      )}

      <Dialog open={menuFormOpen} onOpenChange={setMenuFormOpen}>
        <DialogContent size="md">
          <DialogHeader>
            <DialogTitle>{editingMenu ? t('web.navigation.edit_menu') : t('web.navigation.create_menu')}</DialogTitle>
          </DialogHeader>
          <DialogBody>
            <form id="web-menu-form" className="space-y-4" onSubmit={(event) => { event.preventDefault(); if (!savingMenu && menuFormValues.name.trim()) void saveMenu(); }}>
              <Field label={t('common.name')} htmlFor="menu-name" required>
                <Input
                  id="menu-name"
                  autoFocus
                  value={menuFormValues.name}
                  onChange={(e) => setMenuFormValues((v) => ({ ...v, name: e.target.value }))}
                  placeholder={t('web.navigation.main_navigation')}
                />
              </Field>
              <Field label={t('web.navigation.identifier')} htmlFor="menu-identifier" hint={t('web.navigation.nav_element_binds_changing')}>
                <Input
                  id="menu-identifier"
                  className="font-mono text-xs"
                  value={menuFormValues.identifier}
                  onChange={(e) => setMenuFormValues((v) => ({ ...v, identifier: e.target.value }))}
                  placeholder="main-nav"
                />
              </Field>
              <Field label={t('common.description')} htmlFor="menu-description">
                <Textarea
                  id="menu-description"
                  value={menuFormValues.description}
                  onChange={(e) => setMenuFormValues((v) => ({ ...v, description: e.target.value }))}
                  rows={2}
                  placeholder={t('web.navigation.primary_website_navigation')}
                />
              </Field>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setMenuFormOpen(false)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-menu-form" loading={savingMenu} disabled={!menuFormValues.name.trim()}>
              {savingMenu ? t('common.saving') : editingMenu ? t('common.save') : t('common.create')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <Dialog open={itemFormOpen} onOpenChange={setItemFormOpen}>
        <DialogContent size="md">
          <DialogHeader>
            <DialogTitle>{editingItem ? t('web.navigation.edit_menu_item') : t('web.navigation.add_menu_item')}</DialogTitle>
          </DialogHeader>
          <DialogBody>
            <form id="web-menu-item-form" className="space-y-4" onSubmit={(event) => { event.preventDefault(); if (!savingItem && itemFormValues.label.trim()) void saveItem(); }}>
              <Field
                label={translationLocales.length > 0 && website ? t('web.navigation.label_value', { value: website.default_language.toUpperCase() }) : t('common.label')}
                htmlFor="item-label"
                required
              >
                <Input
                  id="item-label"
                  autoFocus
                  value={itemFormValues.label}
                  onChange={(e) => setItemFormValues((v) => ({ ...v, label: e.target.value }))}
                  placeholder={t('web.navigation.home')}
                />
              </Field>
              {translationLocales.map((locale) => (
                <Field
                  key={locale}
                  label={t('web.navigation.label_value', { value: locale.toUpperCase() })}
                  htmlFor={`item-label-${locale}`}
                  hint={t('web.navigation.shown_value_version_site', { value: locale.toUpperCase() })}
                >
                  <Input
                    id={`item-label-${locale}`}
                    value={itemFormValues.translations[locale] ?? ''}
                    onChange={(e) =>
                      setItemFormValues((v) => ({
                        ...v,
                        translations: { ...v.translations, [locale]: e.target.value },
                      }))
                    }
                    placeholder={itemFormValues.label || t('web.navigation.home')}
                  />
                </Field>
              ))}
              <FieldRow>
                <Field label={t('web.navigation.link_type')} htmlFor="item-link-type">
                  <Select
                    value={itemFormValues.link_type}
                    onValueChange={(v) =>
                      setItemFormValues((f) => ({ ...f, link_type: v === 'page' ? 'page' : 'url' }))
                    }
                  >
                    <SelectTrigger id="item-link-type"><SelectValue /></SelectTrigger>
                    <SelectContent>
                      <SelectItem value="page">{t('common.page')}</SelectItem>
                      <SelectItem value="url">{t('web.navigation.external_url')}</SelectItem>
                    </SelectContent>
                  </Select>
                </Field>
                <Field label={t('web.navigation.target')} htmlFor="item-target">
                  <Select
                    value={itemFormValues.target}
                    onValueChange={(v) => setItemFormValues((f) => ({ ...f, target: v }))}
                  >
                    <SelectTrigger id="item-target"><SelectValue /></SelectTrigger>
                    <SelectContent>
                      <SelectItem value="_self">{t('web.navigation.same_window')}</SelectItem>
                      <SelectItem value="_blank">{t('web.navigation.new_tab')}</SelectItem>
                    </SelectContent>
                  </Select>
                </Field>
              </FieldRow>
              {itemFormValues.link_type === 'page' ? (
                <Field
                  label={t('common.page')}
                  htmlFor="item-page"
                  error={itemFormValues.page_id && !pages.some((p) => p.id === itemFormValues.page_id)
                    ? 'This item points at a page that no longer exists. Pick another page, or switch it to a URL.'
                    : undefined}
                >
                  <Select
                    value={itemFormValues.page_id || NO_PAGE}
                    onValueChange={(v) => setItemFormValues((f) => ({ ...f, page_id: v === NO_PAGE ? '' : v }))}
                  >
                    <SelectTrigger id="item-page"><SelectValue placeholder={t('web.navigation.select_page')} /></SelectTrigger>
                    <SelectContent>
                      <SelectItem value={NO_PAGE}>{t('web.navigation.select_page')}</SelectItem>
                      {pages.map((p) => (
                        <SelectItem key={p.id} value={p.id}>{p.title}</SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                </Field>
              ) : (
                <Field label="URL" htmlFor="item-url">
                  <Input
                    id="item-url"
                    value={itemFormValues.url}
                    onChange={(e) => setItemFormValues((v) => ({ ...v, url: e.target.value }))}
                    placeholder="https://example.com"
                  />
                </Field>
              )}
              <Field label={t('web.navigation.parent_item')} htmlFor="item-parent">
                <Select
                  value={itemFormValues.parent_id || ROOT_PARENT}
                  onValueChange={(v) => setItemFormValues((f) => ({ ...f, parent_id: v === ROOT_PARENT ? '' : v }))}
                >
                  <SelectTrigger id="item-parent"><SelectValue placeholder={t('web.navigation.root_top_level')} /></SelectTrigger>
                  <SelectContent>
                    <SelectItem value={ROOT_PARENT}>{t('web.navigation.root_top_level')}</SelectItem>
                    {parentOptions.map((option) => (
                      <SelectItem key={option.id} value={option.id}>{option.label}</SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </Field>
              <Field label={t('web.navigation.css_class')} htmlFor="item-css">
                <Input
                  id="item-css"
                  className="font-mono text-xs"
                  value={itemFormValues.css_class}
                  onChange={(e) => setItemFormValues((v) => ({ ...v, css_class: e.target.value }))}
                  placeholder="nav-link"
                />
              </Field>
              <SwitchField label={t('common.active')} htmlFor="item-active" hint={t('web.navigation.inactive_item_stays_menu')}>
                <Switch
                  id="item-active"
                  checked={itemFormValues.is_active}
                  onCheckedChange={(checked) => setItemFormValues((f) => ({ ...f, is_active: checked }))}
                />
              </SwitchField>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setItemFormOpen(false)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-menu-item-form" loading={savingItem} disabled={!itemFormValues.label.trim()}>
              {savingItem ? t('common.saving') : editingItem ? t('common.save') : t('web.navigation.add_item')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!deleteMenuConfirm}
        onOpenChange={() => setDeleteMenuConfirm(null)}
        title={t('web.navigation.delete_menu')}
        description={t('web.navigation.menu_all_items_removed')}
        onConfirm={() => deleteMenuConfirm && deleteMenu(deleteMenuConfirm)}
        loading={deletingMenu}
      />

      <ConfirmDialog
        open={!!deleteItemConfirm}
        onOpenChange={() => setDeleteItemConfirm(null)}
        title={t('web.navigation.delete_menu_item')}
        description={t('web.navigation.item_every_item_nested')}
        onConfirm={() => deleteItemConfirm && deleteItem(deleteItemConfirm)}
        loading={deletingItem}
      />
      {confirmDialog}
    </WebsiteSettingsFrame>
  );
}
