import type { ServerScreen } from '@logicweft/wc-ops-core-ui';
import { WORDS, type WordKey } from './words';

/** `LWWP_OPERATOR`, printed by the shell: wc-ops-core's keys plus LogicWeft\SellByWeight\Operator\App::config(). */
export interface Config {
  siteUrl: string;
  restRoot: string;
  nonce: string;
  appPath: string;
  appUrl: string;
  swUrl: string | null;
  version: string;
  screens: ServerScreen[];
  user: { id: number; name: string; role: string };
  caps: string[];
  logoutUrl: string;
  ordersUrl: string | null;
  settingsUrl: string | null;
  locale: string;
  today: string;
  decimalPoint: string;
  pollMs: number;
  registryGlobal: string;
  /** Words, translated on the server in the user's locale. */
  strings: Partial<Record<WordKey, string>>;
}

export const CAP = {
  weigh: 'lwwp_weigh_orders',
  waive: 'lwwp_waive_balances',
} as const;

export function readConfig(host: object = window): Config {
  const config = (host as { LWWP_OPERATOR?: Config }).LWWP_OPERATOR;
  if (!config) throw new Error('LWWP_OPERATOR is missing.');
  return config;
}

export function can(config: Pick<Config, 'caps'>, cap: string): boolean {
  return config.caps.includes(cap);
}

/** A translated word (the English default when the server sent none), with %s / %d / %1$s replaced in order. */
export function t(config: Pick<Config, 'strings'>, key: WordKey, ...args: (string | number)[]): string {
  return format(config.strings[key] ?? WORDS[key], args);
}

export function format(template: string, args: readonly (string | number)[]): string {
  let next = 0;
  return template.replace(/%(?:(\d+)\$)?([sd])/g, (_match, position: string | undefined) => {
    const index = position ? Number(position) - 1 : next++;
    return String(args[index] ?? '');
  });
}

/** The app route of a URL path: `/weigh-list/order/41` → `/order/41`; the app root → `/`. */
export function routeOf(pathname: string, appPath: string): string {
  if (!pathname.startsWith(appPath)) return '/';
  const rest = pathname.slice(appPath.length).replace(/\/+$/, '');
  return `/${rest}`;
}
