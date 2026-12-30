/**
 * The weigh screen's panel registry on `window.LwwpOps` (ADR-004, docs/hooks.md). The shell prints a small classic
 * script (Operator\Registry::bootstrap) that defines registerWeighPanel as a queue before any bundle runs;
 * installRegistry() drains the queue when the app starts and swaps in a live function, so a bundle that registers
 * later still shows. A bad registration is skipped with a console warning. The plugin's own panels register this way
 * from panels.tsx.
 */
import type { ComponentType } from 'react';
import type { Detail, Panel } from './types';

export interface WeighPanelProps {
  order: Detail;
  panel: Panel;
  /** Translated word lookup for the panel's own words. */
  word: (key: string, ...args: (string | number)[]) => string;
}

export interface WeighPanel {
  /** Same id as a panel from `lwwp_weigh_panels`; that panel's data is passed in. */
  id: string;
  component: ComponentType<WeighPanelProps>;
}

export interface OpsGlobal {
  __queue?: { weighPanels: unknown[] };
  registerWeighPanel: (panel: WeighPanel) => void;
  [extra: string]: unknown;
}

export interface Registry {
  weighPanels(): WeighPanel[];
  subscribe(listener: () => void): () => void;
  version(): number;
}

const ID = /^[a-z][a-z0-9_-]{0,63}$/;
const isObject = (value: unknown): value is Record<string, unknown> => typeof value === 'object' && value !== null;
const isComponent = (value: unknown): boolean => typeof value === 'function' || (isObject(value) && '$$typeof' in value);
const validPanel = (v: unknown): v is WeighPanel => isObject(v) && typeof v.id === 'string' && ID.test(v.id) && isComponent(v.component);

/** Installs the live registry on `host[name]` and returns it. Safe without the bootstrap (tests): the global is created. */
export function installRegistry(
  host: object = window,
  name = 'LwwpOps',
  extras: Record<string, unknown> = {},
  warn: (message: string) => void = (message) => console.warn(message),
): Registry {
  const target = host as Record<string, OpsGlobal | undefined>;
  const ops = (target[name] ??= {} as OpsGlobal);
  const queued = ops.__queue?.weighPanels ?? [];
  const panels = new Map<string, WeighPanel>();
  const listeners = new Set<() => void>();
  let version = 0;

  const add = (value: unknown): void => {
    if (!validPanel(value)) {
      warn(`${name}.registerWeighPanel: skipped an invalid registration.`);
      return;
    }
    panels.set(value.id, value);
    version++;
    listeners.forEach((listener) => listener());
  };
  queued.forEach(add);
  queued.length = 0;
  Object.assign(ops, extras, { __queue: { weighPanels: queued }, registerWeighPanel: add });

  return {
    weighPanels: () => [...panels.values()],
    subscribe: (listener) => {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    version: () => version,
  };
}
