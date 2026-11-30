import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const adminSrcDir = path.resolve(__dirname, '../PaymosPayments/src/Resources/app/administration/src');
const mainJsPath = path.join(adminSrcDir, 'main.js');
const mainJsSource = fs.readFileSync(mainJsPath, 'utf8');

function loadAdminModule({ token = 'jwt-token-123', postImpl, getImpl } = {}) {
    const components = new Map();
    const modules = new Map();
    const requests = [];
    const timers = new Map();
    const clearedTimers = [];
    let nextTimerId = 1;
    const storage = new Map();

    const httpClient = {
        async post(url, body, config) {
            requests.push({ method: 'POST', url, body, config });
            if (postImpl) {
                return postImpl(url, body, config);
            }
            return { data: {} };
        },
        async get(url, config) {
            requests.push({ method: 'GET', url, config });
            if (getImpl) {
                return getImpl(url, config);
            }
            return { data: {} };
        },
    };

    const Shopware = {
        Component: {
            register(name, def) {
                components.set(name, def);
            },
        },
        Module: {
            register(name, def) {
                modules.set(name, def);
            },
        },
        Application: {
            getContainer(name) {
                assert.equal(name, 'init');
                return { httpClient };
            },
        },
        Service(name) {
            if (name === 'loginService') {
                return { getToken: () => token };
            }
            return null;
        },
    };

    const openedTabs = [];
    const windowObj = {
        location: { href: 'https://shop.example/admin#/paymos/connect/index' },
        localStorage: {
            getItem: (k) => (storage.has(k) ? storage.get(k) : null),
            setItem: (k, v) => storage.set(k, String(v)),
            removeItem: (k) => storage.delete(k),
        },
        crypto: {
            getRandomValues(arr) {
                for (let i = 0; i < arr.length; i++) {
                    arr[i] = (i + 1) & 0xff;
                }
                return arr;
            },
        },
        open() {
            const tab = { opener: windowObj, closed: false, location: '', close() { this.closed = true; } };
            openedTabs.push(tab);
            return tab;
        },
        setTimeout(fn, delay) {
            const id = nextTimerId++;
            timers.set(id, { fn, delay });
            return id;
        },
        clearTimeout(id) {
            clearedTimers.push(id);
            timers.delete(id);
        },
    };

    // Strip static JSON imports and inject real snippet JSON objects.
    const snippetGlobals = {};
    const runnable = mainJsSource.replace(
        /^import\s+(\w+)\s+from\s+'\.\/snippet\/([^']+\.json)';\r?$/gm,
        (_, ident, file) => {
            snippetGlobals[ident] = JSON.parse(fs.readFileSync(path.join(adminSrcDir, 'snippet', file), 'utf8'));
            return '';
        }
    );

    const sandbox = { Shopware, window: windowObj, ...snippetGlobals };
    vm.runInNewContext(runnable, sandbox, { filename: mainJsPath });

    const pageDef = components.get('paymos-connect-page');
    const modDef = modules.get('paymos-connect');
    assert.ok(pageDef, 'paymos-connect-page component registered');
    assert.ok(modDef, 'paymos-connect module registered');

    const enSnippets = modDef.snippets['en-GB'];
    function lookup(tree, dottedKey) {
        return dottedKey.split('.').reduce((acc, part) => (acc && typeof acc === 'object' ? acc[part] : undefined), tree);
    }

    function createInstance() {
        const instance = {
            ...pageDef.data(),
            $t(key, params) {
                // Enforce vue-i18n v10 compatibility: never accept legacy $tc(key, 0, params) 3-arg calls.
                assert.ok(arguments.length <= 2, `$t called with ${arguments.length} arguments for ${key}`);
                assert.notEqual(typeof params, 'number', `$t 2nd arg must not be plural count for ${key}`);
                let template = lookup(enSnippets, key);
                assert.equal(typeof template, 'string', `Missing en-GB snippet key ${key}`);
                if (params && typeof params === 'object') {
                    for (const [k, v] of Object.entries(params)) {
                        template = template.replaceAll(`{${k}}`, String(v));
                    }
                }
                return template;
            },
        };
        for (const [name, fn] of Object.entries(pageDef.methods)) {
            instance[name] = fn.bind(instance);
        }
        if (typeof pageDef.beforeDestroy === 'function') {
            instance.beforeDestroy = pageDef.beforeDestroy.bind(instance);
        }
        if (typeof pageDef.beforeUnmount === 'function') {
            instance.beforeUnmount = pageDef.beforeUnmount.bind(instance);
        }
        return instance;
    }

    return {
        pageDef,
        modDef,
        createInstance,
        requests,
        timers,
        clearedTimers,
        openedTabs,
        windowObj,
    };
}

test('Bug #5: onPaymentKeyChange ignores Vue 3 InputEvent objects and accepts strings', async () => {
    const { pageDef, createInstance, requests } = loadAdminModule({
        postImpl: async () => ({ data: { cash_state: 'created' } }),
        getImpl: async () => ({ data: { operations: [] } }),
    });

    assert.match(pageDef.template, /@update:value="onPaymentKeyChange"/);
    assert.match(pageDef.template, /@input="onPaymentKeyChange"/);
    assert.doesNotMatch(pageDef.template, /refundPaymentKey\s*=\s*\$event/);

    const inst = createInstance();
    const txId = 'a'.repeat(32);
    inst.onPaymentKeyChange(`  ${txId}  `);
    assert.equal(inst.refundPaymentKey, `  ${txId}  `);

    // Vue 3 emits a native DOM InputEvent on @input after @update:value.
    inst.onPaymentKeyChange({ isTrusted: true, type: 'input', target: { value: 'ignored' } });
    assert.equal(inst.refundPaymentKey, `  ${txId}  `, 'InputEvent must not overwrite refundPaymentKey');

    await inst.refund('full');
    assert.equal(requests[0].url, `/_action/paymos/refund/${txId}/full`);
    await inst.refundStatus();
    assert.equal(requests[1].url, `/_action/paymos/refund/${txId}`);
});

test('Bug #6: zero $tc calls remain and $t(key, params) renders connect code and refund errors', async () => {
    assert.doesNotMatch(mainJsSource, /\$tc\s*\(/, 'main.js must not call $tc(...) (broken in vue-i18n v10)');

    const { pageDef, createInstance } = loadAdminModule({
        postImpl: async (url) => {
            if (url === '/_action/paymos/connect/start') {
                return { data: { verification_url: 'https://app.paymos.io/connect', user_code: 'ABCD-9999', interval: 5 } };
            }
            const err = new Error('HTTP 409');
            err.response = { data: { error: 'refund_capture_unverified' } };
            throw err;
        },
        getImpl: async () => {
            const err = new Error('HTTP 409');
            err.response = { data: { error: 'refund_payment_mapping_invalid' } };
            throw err;
        },
    });

    assert.match(pageDef.template, /\$t\('paymos\.connect\.blockedCode',\s*\{\s*code:\s*manualCode\s*\}\)/);

    const inst = createInstance();
    await inst.start();
    assert.equal(inst.message, 'Waiting for approval. Code: ABCD-9999');
    inst.beforeUnmount();

    inst.onPaymentKeyChange('b'.repeat(32));
    await inst.refund('full');
    assert.equal(inst.refundResult, 'Refund request failed: refund_capture_unverified');

    await inst.refundStatus();
    assert.equal(inst.refundResult, 'Refund request failed: refund_payment_mapping_invalid');
});

test('Bug #9: Authorization Bearer and Accept headers are attached to every httpClient call', async () => {
    const env = loadAdminModule({
        token: 'my-secret-admin-jwt',
        postImpl: async (url) => {
            if (url === '/_action/paymos/connect/start') {
                return { data: { verification_url: 'https://app.paymos.io/connect', user_code: 'XYZ', interval: 2 } };
            }
            if (url === '/_action/paymos/connect/poll') {
                return { data: { status: 'connected' } };
            }
            return { data: { cash_state: 'created' } };
        },
        getImpl: async () => ({ data: { operations: [], observations: [], summary: {} } }),
    });

    const inst = env.createInstance();
    inst.onPaymentKeyChange('c'.repeat(32));
    await inst.refund('overpayment');
    await inst.refundStatus();
    await inst.start();
    // Execute the scheduled poll timer as well to verify connect/poll attaches Bearer auth.
    await env.timers.get(inst.pollTimer).fn();
    inst.beforeUnmount();

    assert.equal(env.requests.length, 4);
    for (const req of env.requests) {
        assert.deepEqual(JSON.parse(JSON.stringify(req.config)), {
            headers: {
                Accept: 'application/json',
                Authorization: 'Bearer my-secret-admin-jwt',
            },
        });
    }

    // Empty token omits Authorization while keeping Accept: application/json.
    const noToken = loadAdminModule({ token: '', getImpl: async () => ({ data: {} }) });
    const inst2 = noToken.createInstance();
    inst2.onPaymentKeyChange('d'.repeat(32));
    await inst2.refundStatus();
    assert.deepEqual(JSON.parse(JSON.stringify(noToken.requests[0].config)), {
        headers: { Accept: 'application/json' },
    });
});

test('Bug #19: poll() cleans up timers on beforeDestroy/beforeUnmount, bails when unmounted, and persists slow_down interval', async () => {
    const pollResponses = [
        { status: 'slow_down' },
        { status: 'authorization_pending' },
        { status: 'slow_down' },
        { status: 'connected' },
    ];
    let pollIdx = 0;

    const env = loadAdminModule({
        postImpl: async (url) => {
            if (url === '/_action/paymos/connect/start') {
                return { data: { verification_url: 'https://app.paymos.io/connect', user_code: 'CODE1', interval: 5 } };
            }
            return { data: pollResponses[pollIdx++] };
        },
    });

    const inst = env.createInstance();
    await inst.start();
    assert.equal(env.timers.size, 1);
    const firstId = inst.pollTimer;
    assert.equal(env.timers.get(firstId).delay, 5000);

    // 1st poll -> slow_down => next timer is 10000ms.
    await env.timers.get(firstId).fn();
    assert.equal(env.timers.get(inst.pollTimer).delay, 10000, 'slow_down increases interval by +5000ms');

    // 2nd poll -> authorization_pending => RFC 8628 keeps increased 10000ms interval!
    await env.timers.get(inst.pollTimer).fn();
    assert.equal(env.timers.get(inst.pollTimer).delay, 10000, 'RFC 8628 persists slow_down interval on subsequent polls');

    // 3rd poll -> slow_down again => 15000ms.
    await env.timers.get(inst.pollTimer).fn();
    assert.equal(env.timers.get(inst.pollTimer).delay, 15000, 'Second slow_down increments to 15000ms');

    // Vue 2 beforeDestroy clears active timer and marks unmounted.
    const activeTimerBeforeDestroy = inst.pollTimer;
    inst.beforeDestroy();
    assert.equal(inst.isUnmounted, true);
    assert.equal(inst.pollTimer, null);
    assert.ok(env.clearedTimers.includes(activeTimerBeforeDestroy));

    // Vue 3 beforeUnmount while an in-flight poll is awaiting response bails out cleanly.
    let resolveInFlight;
    const env2 = loadAdminModule({
        postImpl: async (url) => {
            if (url === '/_action/paymos/connect/start') {
                return { data: { verification_url: 'https://app.paymos.io/connect', user_code: 'CODE2', interval: 3 } };
            }
            return new Promise((resolve) => {
                resolveInFlight = () => resolve({ data: { status: 'authorization_pending' } });
            });
        },
    });
    const inst2 = env2.createInstance();
    await inst2.start();
    const timerEntry = env2.timers.get(inst2.pollTimer);
    env2.timers.delete(inst2.pollTimer);
    const inFlightPromise = timerEntry.fn();
    inst2.beforeUnmount();
    assert.equal(inst2.isUnmounted, true);
    resolveInFlight();
    await inFlightPromise;
    assert.equal(env2.timers.size, 0, 'Unmounted component must not schedule a new timer after in-flight poll resolves');
    assert.equal(inst2.pollTimer, null);
});

test('Bug #20: settingsItem and route meta enforce system.system_config privilege', () => {
    const { modDef } = loadAdminModule();
    assert.equal(modDef.settingsItem.privilege, 'system.system_config');
    assert.equal(modDef.routes.index.meta.privilege, 'system.system_config');
    assert.equal(modDef.routes.index.meta.parentPath, 'sw.settings.index');
});
