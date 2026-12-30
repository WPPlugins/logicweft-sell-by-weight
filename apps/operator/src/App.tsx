import { canOpen, fromServer, type ServerScreen } from '@logicweft/wc-ops-core-ui';
import { Alert, Badge, UiPrefix } from '@logicweft/wc-ops-core-ui/components';
import { lazy, Suspense, useCallback, useEffect, useMemo, useState, type ComponentType } from 'react';
import { can, CAP, routeOf, t, type Config } from './config';
import { AppContext, useOnline, type AppContextValue } from './context';
import type { Registry } from './registry';
import { WeighList } from './screens/WeighList';

// The weigh list loads with the app; the other screens are their own chunks.
const Weigh = lazy(() => import('./screens/Weigh'));
const Weighed = lazy(() => import('./screens/Weighed'));
const More = lazy(() => import('./screens/More'));

export interface ScreenProps {
  /** The route after the screen's own segment, e.g. "41" for /order/41. */
  param: string;
}

const SCREENS: Record<string, ComponentType<ScreenProps>> = {
  'weigh-list': WeighList,
  weighed: Weighed,
  more: More,
};

/** The screen and parameter of a route: `/order/41` → ['order', '41']. */
export function parseRoute(route: string): [string, string] {
  const [, first = '', ...rest] = route.split('/');
  return [first, rest.join('/').split('?')[0] ?? ''];
}

export interface AppProps {
  config: Config;
  registry: Registry;
}

/**
 * The shell: the server's screens (already filtered by capability) as tabs, the current route's screen, and "no
 * permission" for a route the user cannot open, never a redirect. Shows an offline strip: weighing needs a connection.
 */
export function App({ config, registry }: AppProps) {
  return (
    <UiPrefix value="lwwp">
      <div className="lwwp-shell lwwp-app">
        <Shell config={config} registry={registry} />
      </div>
    </UiPrefix>
  );
}

function Shell({ config, registry }: AppProps) {
  const [route, setRoute] = useState(() => routeOf(window.location.pathname, config.appPath));
  const online = useOnline();
  const { bar, more } = fromServer(config.screens);

  useEffect(() => {
    const onPop = () => setRoute(routeOf(window.location.pathname, config.appPath));
    window.addEventListener('popstate', onPop);
    return () => window.removeEventListener('popstate', onPop);
  }, [config.appPath]);

  const go = useCallback(
    (path: string) => {
      window.history.pushState(null, '', config.appPath + path.replace(/^\//, ''));
      setRoute(path.startsWith('/') ? (path.split('?')[0] ?? path) : `/${path}`);
      window.scrollTo(0, 0);
    },
    [config.appPath],
  );

  const context: AppContextValue = useMemo(() => ({ config, registry, online, go }), [config, registry, online, go]);

  const first = bar[0] ?? more[0];
  const [segment, param] = parseRoute(route === '/' && first ? first.path : route);
  const screen = config.screens.find((s) => s.path === `/${segment}`);

  let body;
  if (segment === 'order' && can(config, CAP.weigh)) {
    body = <Weigh param={param} />;
  } else if (screen && canOpen(screen, config.caps) && SCREENS[screen.id]) {
    const Screen = SCREENS[screen.id] as ComponentType<ScreenProps>;
    body = <Screen param={param} />;
  } else {
    body = <Alert tone="warn" title={t(config, 'noPermission')} description={t(config, 'noPermissionText')} />;
  }

  const moreScreen = more.find((s) => s.id === 'more');
  const tabs: ServerScreen[] = [...bar, ...(moreScreen ? [moreScreen] : [])];
  const activeTab = segment === 'order' ? 'weigh-list' : screen && screen.slot === 'bar' ? screen.id : 'more';

  return (
    <AppContext.Provider value={context}>
      <div className="lwwp-op">
        {!online && (
          <div className="lwwp-op-status" role="status">
            <Badge tone="warn-filled">{t(config, 'offline')}</Badge>
            <span className="lwwp-small">{t(config, 'offlineBanner')}</span>
          </div>
        )}
        <main className="lwwp-op-main">
          <Suspense fallback={<p className="lwwp-op-loading lwwp-muted">{t(config, 'loading')}</p>}>{body}</Suspense>
        </main>
        {tabs.length > 0 && (
          <nav className="lwwp-op-tabs" aria-label={t(config, 'screens')}>
            {tabs.map((tab) => (
              <a
                key={tab.id}
                href={config.appPath + tab.path.slice(1)}
                className="lwwp-op-tab"
                aria-current={tab.id === activeTab ? 'page' : undefined}
                onClick={(event) => {
                  event.preventDefault();
                  go(tab.path);
                }}
              >
                {tab.label}
              </a>
            ))}
          </nav>
        )}
      </div>
    </AppContext.Provider>
  );
}
