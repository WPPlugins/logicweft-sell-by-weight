import { createContext, useContext, useEffect, useState, useSyncExternalStore } from 'react';
import type { Config } from './config';
import type { Registry } from './registry';

export interface AppContextValue {
  config: Config;
  registry: Registry;
  online: boolean;
  /** Opens an app route, e.g. `go('/order/41')`. */
  go: (path: string) => void;
}

export const AppContext = createContext<AppContextValue | null>(null);

export function useApp(): AppContextValue {
  const value = useContext(AppContext);
  if (!value) throw new Error('AppContext is missing.');
  return value;
}

export function useOnline(): boolean {
  const [online, setOnline] = useState(() => navigator.onLine);
  useEffect(() => {
    const on = () => setOnline(true);
    const off = () => setOnline(false);
    window.addEventListener('online', on);
    window.addEventListener('offline', off);
    return () => {
      window.removeEventListener('online', on);
      window.removeEventListener('offline', off);
    };
  }, []);
  return online;
}

/** The registry's current version, so a component re-renders when a bundle registers. */
export function useRegistryVersion(registry: Registry): number {
  return useSyncExternalStore(registry.subscribe, registry.version, registry.version);
}
