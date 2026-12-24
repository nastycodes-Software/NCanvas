import { Component, lazy, StrictMode, Suspense, useEffect, useLayoutEffect, type ComponentType, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import { HashRouter, Navigate, Outlet, Route, Routes, useLocation } from 'react-router-dom';
import { I18nProvider, useTranslation } from '@/i18n/I18nProvider';
import { showLocale } from '@/i18n/translations';
import { MadeBy } from '@/components/Credits';
import { ResourceError } from '@/components/layout/ResourceLayout';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { host } from '@/lib/host';
import { WebsiteNav } from './web/components/layout/WebsiteNav';
import { TriangleAlert } from 'lucide-react';
import './index.css';

// Browsers offer randomUUID only over HTTPS; many WordPress sites under development have none.
crypto.randomUUID ??= () => '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (Number(c) ^ (crypto.getRandomValues(new Uint8Array(1))[0]! & (15 >> (Number(c) / 4)))).toString(16)) as ReturnType<Crypto['randomUUID']>;

type Page = () => Promise<{ default: ComponentType }>;

/** Ordinary screens keep the WordPress menu beside them. */
const PAGES: Record<string, Page> = {
  '/web/themes': () => import('./web/pages/ThemesPage'),
  '/web/templates': () => import('./web/pages/TemplatesPage'),
  '/web/components': () => import('./web/pages/ComponentsPage'),
  '/web/forms/:formId/submissions': () => import('./web/pages/FormSubmissionsPage'),
  '/web/:id': () => import('./web/pages/WebsiteDetailPage'),
  '/web/:id/pages': () => import('./web/pages/PagesPage'),
  '/web/:id/forms': () => import('./web/pages/FormsPage'),
  '/web/:id/settings': () => import('./web/pages/SettingsPage'),
  '/web/:id/settings/theme': () => import('./web/pages/ThemeSettingsPage'),
  '/web/:id/settings/fonts': () => import('./web/pages/FontsPage'),
  '/web/:id/settings/seo': () => import('./web/pages/SeoPage'),
  '/web/:id/settings/navigation': () => import('./web/pages/NavigationPage'),
  '/web/:id/settings/content': () => import('./web/pages/DataPage'),
  '/web/:id/settings/routing': () => import('./web/pages/RoutingPage'),
  '/web/:id/analytics': () => import('./web/pages/AnalyticsPage'),
  '/web/:id/analytics/:section': () => import('./web/pages/AnalyticsPage'),
  '/web/:id/analytics/:section/:itemId': () => import('./web/pages/AnalyticsPage'),
  '/web/:id/versions': () => import('./web/pages/VersionsPage'),
  '/web/:id/preview/:pageId': () => import('./web/pages/PreviewPage'),
};

/** Builders and studios take the whole window. */
const SURFACES: Record<string, Page> = {
  '/web/websites/new': () => import('./web/pages/WebsiteWizardPage'),
  '/web/websites/new/:creationId': () => import('./web/pages/WebsiteWizardPage'),
  '/web/themes/:themeId/studio': () => import('./web/pages/ThemeStudioPage'),
  '/web/forms/:formId/studio': () => import('./web/pages/FormStudioPage'),
  '/web/components/:componentId/builder': () => import('./web/pages/ComponentBuilderPage'),
  '/web/templates/:templateId/builder': () => import('./web/pages/TemplateBuilderPage'),
  '/web/:id/builder/:pageId': () => import('./web/pages/VisualBuilderPage'),
};

const routes = (pages: Record<string, Page>) => Object.entries(pages).map(([path, load]) => {
  const Screen = lazy(load);
  return <Route key={path} path={path} element={<Screen />} />;
});
const pageRoutes = routes(PAGES);
const surfaceRoutes = routes(SURFACES);

const frame = (window.parent as Window).ncanvasFrame;

/** Tells the WordPress screen around this document which address is open. */
function AddressSync() {
  const location = useLocation();
  useEffect(() => { frame?.route(`#${location.pathname}${location.search}`); }, [location.pathname, location.search]);
  return null;
}

function Shell({ focus }: { focus: boolean }) {
  useLayoutEffect(() => { frame?.focus(focus); }, []);
  return (
    <div className="flex h-full min-h-0 flex-col">
      {!focus && <WebsiteNav />}
      <main className={focus ? 'flex min-h-0 flex-1 flex-col' : 'min-h-0 flex-1 overflow-y-auto print:overflow-visible'}>
        <Failure><Suspense fallback={<div className="p-8" aria-busy="true" />}><Outlet /></Suspense></Failure>
      </main>
      {!focus && <MadeBy />}
    </div>
  );
}

class Failure extends Component<{ children: ReactNode }, { failed: boolean }> {
  state = { failed: false };
  static getDerivedStateFromError() { return { failed: true }; }
  render() { return this.state.failed ? <FailureNotice /> : this.props.children; }
}

function FailureNotice() {
  const { t } = useTranslation();
  return <ResourceError icon={TriangleAlert} title={t('common.error')} message={t('ncanvas.screen_failed')} onRetry={() => window.location.reload()} />;
}

function App() {
  const home = <Navigate to={`/web/${host.website}`} replace />;
  return (
    <HashRouter>
      <AddressSync />
      <Routes>
        <Route path="/web" element={home} />
        <Route element={<Shell key="surface" focus />}>{surfaceRoutes}</Route>
        <Route element={<Shell key="page" focus={false} />}>{pageRoutes}</Route>
        <Route path="*" element={home} />
      </Routes>
    </HashRouter>
  );
}

void showLocale(host.locale).then(() => {
  document.documentElement.lang = host.locale;
  createRoot(document.getElementById('ncanvas')!).render(
    <StrictMode>
      <I18nProvider>
        <TooltipProvider>
          <App />
          <Toaster />
        </TooltipProvider>
      </I18nProvider>
    </StrictMode>,
  );
});
