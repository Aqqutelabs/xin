const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.join(__dirname, '..');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'manifest.webmanifest'), 'utf8'));
const manifestUrl = new URL('https://example.test/xing/manifest.webmanifest');
assert.equal(new URL(manifest.start_url, manifestUrl).href, 'https://example.test/xing/');
assert.equal(new URL(manifest.scope, manifestUrl).href, 'https://example.test/xing/');
for (const icon of manifest.icons) {
  assert.ok(fs.existsSync(path.join(root, icon.src)));
}

const listeners = {};
const offlineUrl = 'https://example.test/xing/offline.html';
const offlineResponse = { offline: true };
const deleted = [];
let added;
let networkResult = { status: 200 };
const context = {
  URL,
  Response,
  self: {
    registration: { scope: 'https://example.test/xing/' },
    addEventListener: (type, listener) => { listeners[type] = listener; },
  },
  caches: {
    open: async () => ({ add: async (url) => { added = url; } }),
    keys: async () => ['xinng-offline-v0', 'xinng-offline-v1', 'another-app'],
    delete: async (key) => { deleted.push(key); },
    match: async (url) => url === offlineUrl ? offlineResponse : undefined,
  },
  fetch: async () => {
    if (networkResult instanceof Error) throw networkResult;
    return networkResult;
  },
};
vm.runInNewContext(fs.readFileSync(path.join(root, 'service-worker.js'), 'utf8'), context);

async function dispatchLifecycle(type) {
  let pending;
  listeners[type]({ waitUntil: (promise) => { pending = promise; } });
  await pending;
}

function dispatchFetch(request) {
  let response;
  listeners.fetch({ request, respondWith: (promise) => { response = promise; } });
  return response;
}

(async () => {
  await dispatchLifecycle('install');
  assert.equal(added, offlineUrl);
  await dispatchLifecycle('activate');
  assert.deepEqual(deleted, ['xinng-offline-v0']);

  const navigation = { method: 'GET', mode: 'navigate' };
  assert.equal(await dispatchFetch(navigation), networkResult);
  networkResult = { status: 404 };
  assert.equal(await dispatchFetch(navigation), networkResult);
  networkResult = new Error('offline');
  assert.equal(await dispatchFetch(navigation), offlineResponse);
  assert.equal(dispatchFetch({ method: 'POST', mode: 'navigate' }), undefined);
  assert.equal(dispatchFetch({ method: 'GET', mode: 'cors' }), undefined);
  console.log('PWA checks passed.');
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
