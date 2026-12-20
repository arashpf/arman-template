// Arman PWA registration (v6, vanilla JS).
// Registers /sw.js only when the page advertises a manifest (PWA on);
// otherwise unregisters any worker installed earlier (PWA switched off).
(function () {
  if (!('serviceWorker' in navigator)) return;
  var hasManifest = !!document.querySelector('link[rel="manifest"]');
  window.addEventListener('load', function () {
    if (hasManifest) {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
        // PWA is progressive enhancement; failure must never break the site.
      });
    } else {
      navigator.serviceWorker.getRegistrations().then(function (registrations) {
        registrations.forEach(function (registration) { registration.unregister(); });
      }).catch(function () {});
      if ('caches' in window) {
        caches.keys().then(function (keys) {
          keys.filter(function (k) { return k.indexOf('arman-pwa-') === 0; })
            .forEach(function (k) { caches.delete(k); });
        }).catch(function () {});
      }
    }
  });
})();
