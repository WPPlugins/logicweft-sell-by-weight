import type { Config } from './config';

/** An error the server answered with (docs/rest.md "Errors"). */
export class ApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
    readonly code: string = '',
    readonly data: Record<string, unknown> = {},
  ) {
    super(message);
  }
}

export type ApiConfig = Pick<Config, 'restRoot' | 'nonce'>;

export interface Request {
  method?: string;
  body?: unknown;
}

/** A REST request with the REST nonce, under the REST root. Network failures reject with a TypeError. */
export async function api<T>(config: ApiConfig, path: string, init: Request = {}): Promise<T> {
  const url = new URL(config.restRoot + path.replace(/^\//, ''), window.location.href);
  const response = await fetch(url.toString(), {
    method: init.method ?? 'GET',
    credentials: 'same-origin',
    headers: {
      ...(config.nonce ? { 'X-WP-Nonce': config.nonce } : {}),
      ...(init.body === undefined ? {} : { 'Content-Type': 'application/json' }),
    },
    body: init.body === undefined ? null : JSON.stringify(init.body),
  });
  const json = (await response.json().catch(() => null)) as
    | ({ message?: string; code?: string; data?: Record<string, unknown> } & Record<string, unknown>)
    | null;
  if (!response.ok) {
    throw new ApiError(json?.message ?? response.statusText, response.status, json?.code ?? '', json?.data ?? {});
  }
  return json as T;
}

/** `lwwp/v1/<path>`. */
export const ns = (path: string): string => `lwwp/v1/${path.replace(/^\//, '')}`;
