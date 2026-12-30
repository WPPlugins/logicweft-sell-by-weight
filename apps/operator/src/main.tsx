import '../../ui/tokens.css';
import '../../ui/components.css';
import './app.css';
import { workerNames, warmWhenControlled } from '@logicweft/wc-ops-core-ui';
import * as React from 'react';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { App } from './App';
import { readConfig } from './config';
import { installRegistry } from './registry';

const config = readConfig();
// Panels registered on window.LwwpOps before this module ran are drained; later ones register live.
const registry = installRegistry(window, config.registryGlobal, { React });

const root = document.getElementById('lwwp-operator');
if (root) {
  createRoot(root).render(
    <StrictMode>
      <App config={config} registry={registry} />
    </StrictMode>,
  );
}

if (config.swUrl && 'serviceWorker' in navigator) {
  void navigator.serviceWorker.register(config.swUrl, { scope: config.appPath }).then(() => {
    // Once the worker controls the page, fetch WordPress's React through it so a cold start offline has it.
    warmWhenControlled(navigator.serviceWorker, workerNames('lwwp'), () => {
      document.querySelectorAll<HTMLScriptElement>('script[src*="/wp-includes/js/dist/vendor/react"]').forEach((script) => {
        void fetch(script.src, { credentials: 'same-origin' }).catch(() => undefined);
      });
    });
  });
}
