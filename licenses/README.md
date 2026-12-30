# Bundled software and licences

LogicWeft Sell by Weight is GPL-2.0-or-later. Everything bundled with it is GPL-compatible.

| Component | Where | Licence |
| --- | --- | --- |
| wc-ops-core (LogicWeft shared operations core) | vendor-prefixed/logicweft/wc-ops-core | GPL-2.0-or-later |
| wc-ops-core UI (shell, components, design tokens) | apps/wc-ops-core-ui (source), compiled into assets/operator | GPL-2.0-or-later |
| Workbox 7 | assets/operator/sw.js | MIT (workbox-MIT.txt) |
| idb | assets/operator/sw.js, through Workbox | ISC (idb-ISC.txt) |

React itself is not bundled: the app uses the copy that ships with WordPress.
