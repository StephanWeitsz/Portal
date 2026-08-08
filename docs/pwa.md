# PWA Strategy

The PWA is an installable delivery shell for the Laravel portal, not a separate authorization domain.

## Runtime Pieces

- `resources/js/app.js` registers the service worker and exposes small push-notification helpers.
- `resources/js/service-worker.js` defines Workbox caching, offline fallback, background sync, push, and notification-click behavior.
- `public/manifest.webmanifest`, `public/offline.html`, and `public/images/pwa/*` provide install metadata and offline assets.
- `vite.config.js` uses `vite-plugin-pwa` with `injectManifest` to build `public/service-worker.js`.

## Access Control

Do not treat PWA installation as a permission. RBAC belongs on Laravel routes, policies, controllers, Livewire components, and API endpoints.

Use existing module permissions such as `documents.view`, `finance.view`, `vehicles.create`, or `notifications.view` to decide what a signed-in user can see or do after the app opens.

A dedicated PWA permission should only be added if the portal grows a real administrative feature for managing PWA-specific settings, such as push provider configuration, forced client update controls, cache purge operations, or device/session management.
