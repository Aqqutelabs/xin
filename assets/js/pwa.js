if ('serviceWorker' in navigator && window.isSecureContext) {
  const workerUrl = new URL('../../service-worker.js', document.currentScript.src);
  navigator.serviceWorker.register(workerUrl.href).catch((error) => {
    console.error('Xinng service worker registration failed:', error);
  });
}
