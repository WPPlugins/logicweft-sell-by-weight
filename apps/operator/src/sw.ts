/// <reference lib="webworker" />
/**
 * The weigh list app's service worker: wc-ops-core's Operator App worker with the plugin's cache prefix. It precaches
 * the app and keeps one signed-in shell copy for the app's scope, so a Wi-Fi drop never blanks the screen. It keeps no
 * REST data: weighing needs a live connection (ADR-005). WordPress's React scripts, which the app does not bundle,
 * are kept cache-first by their versioned URL. `self.__WB_MANIFEST` is written out here because Workbox's
 * injectManifest replaces only this literal text.
 */
import { createOperatorWorker } from '@logicweft/wc-ops-core-ui/sw';
import type { PrecacheEntry } from 'workbox-precaching';
import { registerRoute } from 'workbox-routing';
import { CacheFirst } from 'workbox-strategies';

/** WordPress's react, react-dom and react-jsx-runtime scripts. */
const WP_REACT = /\/wp-includes\/js\/dist\/vendor\/react(-dom|-jsx-runtime)?(\.min)?\.js$/;

declare const self: ServiceWorkerGlobalScope & { __WB_MANIFEST: Array<PrecacheEntry | string> };

createOperatorWorker(self, self.__WB_MANIFEST, {
  prefix: 'lwwp',
  isSnapshot: () => false,
});

registerRoute(
  ({ url }) => WP_REACT.test(url.pathname),
  new CacheFirst({ cacheName: 'lwwp-wp-react' }),
);
