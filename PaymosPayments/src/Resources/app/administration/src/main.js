import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';
import esES from './snippet/es-ES.json';
import ruRU from './snippet/ru-RU.json';
import trTR from './snippet/tr-TR.json';
import zhCN from './snippet/zh-CN.json';

const { Component, Module } = Shopware;

const snippets = {
    'de-DE': deDE,
    'en-GB': enGB,
    'es-ES': esES,
    'ru-RU': ruRU,
    'tr-TR': trTR,
    'zh-CN': zhCN,
};

Component.register('paymos-connect-page', {
    template: `
        <sw-page class="paymos-connect-page">
            <template #smart-bar-header><h2>Paymos</h2></template>
            <template #content>
                <sw-card-view>
                    <sw-card :title="$t('paymos.connect.cardTitle')">
                        <p>{{ $t('paymos.connect.intro') }}</p>
                        <sw-button variant="primary" :disabled="busy" @click="start">{{ $t('paymos.connect.button') }}</sw-button>
                        <p v-if="message" style="margin-top:12px">{{ message }}</p>
                        <p v-if="manualUrl" style="margin-top:12px;color:#b91c1c">
                            {{ $t('paymos.connect.blocked') }}
                            <a :href="manualUrl" target="_blank" rel="noopener noreferrer">{{ $t('paymos.connect.blockedLink') }}</a>
                            {{ $t('paymos.connect.blockedCode', { code: manualCode }) }}
                        </p>
                    </sw-card>
                    <sw-card :title="$t('paymos.refund.cardTitle')">
                        <sw-text-field :value="refundPaymentKey" :label="$t('paymos.refund.paymentKeyLabel')" @update:value="onPaymentKeyChange" @input="onPaymentKeyChange" />
                        <sw-button :disabled="busy || !refundPaymentKey" @click="refund('full')">{{ $t('paymos.refund.fullButton') }}</sw-button>
                        <sw-button :disabled="busy || !refundPaymentKey" @click="refund('overpayment')">{{ $t('paymos.refund.overpaymentButton') }}</sw-button>
                        <sw-button :disabled="busy || !refundPaymentKey" @click="refundStatus">{{ $t('paymos.refund.statusButton') }}</sw-button>
                        <pre v-if="refundResult">{{ refundResult }}</pre>
                    </sw-card>
                </sw-card-view>
            </template>
        </sw-page>`,
    data() {
        return {
            busy: false,
            message: '',
            manualUrl: '',
            manualCode: '',
            refundPaymentKey: '',
            refundResult: '',
            pollTimer: null,
            pollIntervalMs: 5000,
            isUnmounted: false,
        };
    },
    beforeDestroy() {
        this.cleanupPoll();
    },
    beforeUnmount() {
        this.cleanupPoll();
    },
    methods: {
        onPaymentKeyChange(value) {
            if (typeof value === 'string') {
                this.refundPaymentKey = value;
            }
        },
        authHeaders() {
            const headers = { Accept: 'application/json' };
            const loginService = typeof Shopware.Service === 'function' ? Shopware.Service('loginService') : null;
            const token = loginService && typeof loginService.getToken === 'function' ? loginService.getToken() : '';
            if (token) {
                headers.Authorization = `Bearer ${token}`;
            }
            return headers;
        },
        clearPollTimer() {
            if (this.pollTimer !== null) {
                window.clearTimeout(this.pollTimer);
                this.pollTimer = null;
            }
        },
        cleanupPoll() {
            this.isUnmounted = true;
            this.clearPollTimer();
        },
        async refund(mode) {
            this.busy = true;
            const paymentKey = (typeof this.refundPaymentKey === 'string' ? this.refundPaymentKey : '').trim();
            const key = `paymos:refund:${paymentKey}:${mode}`;
            try {
                let token = window.localStorage.getItem(key);
                if (!token) {
                    const bytes = window.crypto.getRandomValues(new Uint8Array(16));
                    token = Array.from(bytes, (v) => v.toString(16).padStart(2, '0')).join('');
                    window.localStorage.setItem(key, token);
                }
                const result = await this.request(`/_action/paymos/refund/${encodeURIComponent(paymentKey)}/${mode}`, { request_token: token });
                this.refundResult = JSON.stringify(result, null, 2);
                if (['failed', 'cancelled'].includes(result.cash_state)) { window.localStorage.removeItem(key); }
            } catch (error) {
                this.refundResult = this.$t('paymos.refund.requestFailed', { error: error.response?.data?.error || error.message });
            } finally { this.busy = false; }
        },
        async refundStatus() {
            this.busy = true;
            const paymentKey = (typeof this.refundPaymentKey === 'string' ? this.refundPaymentKey : '').trim();
            try {
                const client = Shopware.Application.getContainer('init').httpClient;
                const response = await client.get(
                    `/_action/paymos/refund/${encodeURIComponent(paymentKey)}`,
                    { headers: this.authHeaders() }
                );
                this.refundResult = JSON.stringify(response.data, null, 2);
            } catch (error) {
                this.refundResult = this.$t('paymos.refund.requestFailed', { error: error.response?.data?.error || error.message });
            } finally { this.busy = false; }
        },
        async request(path, body) {
            const client = Shopware.Application.getContainer('init').httpClient;
            const response = await client.post(path, body, { headers: this.authHeaders() });
            return response.data;
        },
        async start() {
            this.clearPollTimer();
            this.busy = true;
            this.manualUrl = '';
            this.message = this.$t('paymos.connect.starting');

            // Opened synchronously: browsers only honour window.open for a few seconds
            // after the click, so opening it once the start request resolves is blocked
            // on slow connections. No feature string — any feature string asks for a
            // popup window, which blockers reject far more often than a plain tab.
            const tab = window.open('', '_blank');
            if (tab) {
                try { tab.opener = null; } catch (error) { /* cross-origin hardening only */ }
            }

            try {
                const result = await this.request('/_action/paymos/connect/start', {
                    paymos_return_url: window.location.href,
                });
                if (this.isUnmounted) {
                    if (tab && !tab.closed) { tab.close(); }
                    return;
                }
                if (tab && !tab.closed) {
                    tab.location = result.verification_url;
                    this.message = this.$t('paymos.connect.waiting', { code: result.user_code });
                } else {
                    // The link and code below are the merchant's only way to finish now.
                    this.message = '';
                    this.manualUrl = result.verification_url;
                    this.manualCode = result.user_code;
                }
                this.pollIntervalMs = Math.max(1, Number(result.interval || 5)) * 1000;
                this.poll(this.pollIntervalMs);
            } catch (error) {
                if (tab && !tab.closed) { tab.close(); }
                if (!this.isUnmounted) {
                    this.message = error.response?.data?.error || error.message;
                    this.busy = false;
                }
            }
        },
        poll(interval) {
            if (this.isUnmounted) {
                return;
            }
            this.clearPollTimer();
            const delayMs = Math.max(1000, Number(interval || this.pollIntervalMs || 5000));
            this.pollIntervalMs = delayMs;
            this.pollTimer = window.setTimeout(async () => {
                this.pollTimer = null;
                if (this.isUnmounted) {
                    return;
                }
                try {
                    const result = await this.request('/_action/paymos/connect/poll');
                    if (this.isUnmounted) {
                        return;
                    }
                    if (result.status === 'connected') {
                        this.message = this.$t('paymos.connect.connected');
                        // Drop the recovery link: leaving it up tells a merchant who
                        // just connected that their browser blocked the approval tab.
                        this.manualUrl = '';
                        this.manualCode = '';
                        this.busy = false;
                        return;
                    }
                    const nextInterval = result.status === 'slow_down'
                        ? this.pollIntervalMs + 5000
                        : this.pollIntervalMs;
                    this.pollIntervalMs = nextInterval;
                    this.poll(nextInterval);
                } catch (error) {
                    if (this.isUnmounted) {
                        return;
                    }
                    this.message = error.response?.data?.error || error.message;
                    this.busy = false;
                }
            }, delayMs);
        }
    }
});

Module.register('paymos-connect', {
    type: 'plugin',
    name: 'Paymos',
    title: 'paymos.module.title',
    description: 'paymos.module.description',
    snippets,
    color: '#5a67d8',
    icon: 'regular-plug',
    routes: {
        index: {
            component: 'paymos-connect-page',
            path: 'index',
            meta: {
                parentPath: 'sw.settings.index',
                privilege: 'system.system_config',
            },
        },
    },
    settingsItem: {
        group: 'plugins',
        to: 'paymos.connect.index',
        icon: 'regular-plug',
        privilege: 'system.system_config',
    },
});
