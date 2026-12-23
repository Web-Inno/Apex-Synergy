import './bootstrap';

import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import { huhuAuthFlow } from './auth-flow';
import { huHuAuth } from './huhu-auth';
import { apexRealtime } from './realtime';
import { huhuRestaurantVouchers } from './restaurant-vouchers';
import { registerOrderAlertsStore } from './sound-alerts';
import { registerCookieConsentStore } from './cookie-consent.js';
import {
    createOrderTrackingMapController,
    huhuAdminDeliveryMap,
    huhuMapPicker,
    huhuRiderTracker,
} from './maps';

window.Alpine = Alpine;
window.huhuRenderQr = async (text) => QRCode.toDataURL(String(text || ''), {
    width: 256,
    margin: 2,
    color: { dark: '#171717', light: '#FFFFFF' },
});

document.addEventListener('alpine:init', () => {
    Alpine.store('mmpayCollection', {
        openModal: false,
        loading: false,
        verifying: false,
        error: '',
        title: 'Pay with MMQR',
        subtitle: '',
        amountMmk: 0,
        orderId: '',
        vendorQrRefId: '',
        status: '',
        reconciliationNote: '',
        qrDataUrl: '',
        poller: null,
        onPaid: null,

        async open({ title, subtitle, initiateUrl, payload = {}, onPaid = null }) {
            this.stopPolling();
            this.openModal = true;
            this.loading = true;
            this.verifying = false;
            this.error = '';
            this.title = title || 'Pay with MMQR';
            this.subtitle = subtitle || '';
            this.amountMmk = 0;
            this.orderId = '';
            this.vendorQrRefId = '';
            this.status = 'pending';
            this.reconciliationNote = '';
            this.qrDataUrl = '';
            this.onPaid = typeof onPaid === 'function' ? onPaid : null;

            try {
                const res = await window.axios.post(initiateUrl, payload, {
                    headers: { Accept: 'application/json' },
                });
                const data = res.data?.data || {};
                this.amountMmk = Number(data.amount_mmk || 0);
                this.orderId = data.order_id || '';
                this.vendorQrRefId = data.vendor_qr_ref_id || '';
                this.status = data.status || 'pending';
                this.reconciliationNote = data.reconciliation_note || '';

                if (data.status === 'paid') {
                    this.loading = false;
                    if (this.onPaid) this.onPaid(data);
                    return;
                }

                if (data.qr && typeof window.huhuRenderQr === 'function') {
                    this.qrDataUrl = await window.huhuRenderQr(data.qr);
                } else {
                    this.error = 'MMQR QR code could not be generated. Please try again.';
                }

                this.loading = false;
                if (this.orderId && this.status === 'pending') {
                    this.startPolling();
                }
            } catch (err) {
                this.loading = false;
                this.error = err?.response?.data?.message || err?.message || 'MMQR payment service is temporarily unavailable.';
            }
        },

        startPolling() {
            this.stopPolling();
            this.verifying = true;
            let attempts = 0;
            const url = `/mmpay/collections/${encodeURIComponent(this.orderId)}/status?sync=1`;

            const poll = async () => {
                attempts += 1;
                try {
                    const res = await window.axios.get(url, { headers: { Accept: 'application/json' } });
                    const data = res.data?.data || {};
                    this.status = data.status || this.status;
                    this.vendorQrRefId = data.vendor_qr_ref_id || this.vendorQrRefId;
                    this.reconciliationNote = data.reconciliation_note || '';

                    if (['paid', 'failed', 'cancelled', 'expired', 'reconciliation_required'].includes(this.status)) {
                        this.stopPolling();
                        if (this.status === 'paid' && this.onPaid) {
                            this.onPaid(data);
                        }
                        return;
                    }
                } catch (e) {}

                if (attempts >= 60) {
                    this.stopPolling();
                }
            };

            this.poller = window.setInterval(poll, 3000);
        },

        stopPolling() {
            if (this.poller) {
                window.clearInterval(this.poller);
                this.poller = null;
            }
            this.verifying = false;
        },

        close() {
            this.stopPolling();
            this.openModal = false;
        },
    });
});
window.huhuAuthFlow = huhuAuthFlow;
window.HuHuAuth = huHuAuth;
window.apexRealtime = apexRealtime;
window.huhuRestaurantVouchers = huhuRestaurantVouchers;
window.huhuMapPicker = huhuMapPicker;
window.createOrderTrackingMapController = createOrderTrackingMapController;
window.huhuRiderTracker = huhuRiderTracker;
window.huhuAdminDeliveryMap = huhuAdminDeliveryMap;
import {
    huhuFeaturedRestaurants,
    huhuPublicStats,
    huhuRestaurantDetail,
    huhuRestaurantDirectory,
} from './public-restaurants';
import { huhuCursorTrail, mountGlobalCursorTrail } from './landing-cursor-trail';
import { huhuAiAssistant } from './ai-assistant';
import {
    adminApprovalList,
    adminAuditLogs,
    adminBoundarySummary,
    adminCollection,
    adminDashboard,
    adminFormatDate,
    adminFormatDateTime,
    adminFormatMoney,
    adminHttp,
    adminLabel,
    adminMenuModeration,
    adminOrders,
    adminPublicPageEdit,
    adminPublicPages,
    adminRecordReview,
    adminRefunds,
    adminRestaurantShow,
    adminRestaurants,
    adminRoles,
    adminStaff,
    adminServiceZones,
    adminSettlementShow,
    adminSettlements,
    adminSettings,
    adminStatusClass,
    adminSubscriptionShow,
    adminSubscriptions,
    adminVouchers,
    registerAdminUi,
} from './admin';

window.huhuAuthFlow = huhuAuthFlow;
window.huhuFeaturedRestaurants = huhuFeaturedRestaurants;
window.huhuRestaurantDirectory = huhuRestaurantDirectory;
window.huhuRestaurantDetail = huhuRestaurantDetail;
window.huhuPublicStats = huhuPublicStats;
window.huhuCursorTrail = huhuCursorTrail;
window.huhuAiAssistant = huhuAiAssistant;

window.adminHttp = adminHttp;
window.adminCollection = adminCollection;
window.adminApprovalList = adminApprovalList;
window.adminAuditLogs = adminAuditLogs;
window.adminBoundarySummary = adminBoundarySummary;
window.adminDashboard = adminDashboard;
window.adminFormatDate = adminFormatDate;
window.adminFormatDateTime = adminFormatDateTime;
window.adminFormatMoney = adminFormatMoney;
window.adminLabel = adminLabel;
window.adminMenuModeration = adminMenuModeration;
window.adminOrders = adminOrders;
window.adminPublicPageEdit = adminPublicPageEdit;
window.adminPublicPages = adminPublicPages;
window.adminRecordReview = adminRecordReview;
window.adminRefunds = adminRefunds;
window.adminRestaurants = adminRestaurants;
window.adminRestaurantShow = adminRestaurantShow;
window.adminRoles = adminRoles;
window.adminStaff = adminStaff;
window.adminServiceZones = adminServiceZones;
window.adminSettlementShow = adminSettlementShow;
window.adminSettlements = adminSettlements;
window.adminSettings = adminSettings;
window.adminStatusClass = adminStatusClass;
window.adminSubscriptionShow = adminSubscriptionShow;
window.adminSubscriptions = adminSubscriptions;
window.adminVouchers = adminVouchers;

import {
    adminBranchesPage,
    adminFinancePanel,
    adminGrowthHub,
    adminRestaurantCommissionOverride,
    adminTaxPanel,
    huhuRestaurantEarningsHub,
    huhuRestaurantGrowth,
} from './admin-gap-modules';

window.adminFinancePanel = adminFinancePanel;
window.adminRestaurantCommissionOverride = adminRestaurantCommissionOverride;
window.adminTaxPanel = adminTaxPanel;
window.adminBranchesPage = adminBranchesPage;
window.adminGrowthHub = adminGrowthHub;
window.huhuRestaurantGrowth = huhuRestaurantGrowth;
window.huhuRestaurantEarningsHub = huhuRestaurantEarningsHub;

registerAdminUi(Alpine);
registerOrderAlertsStore(Alpine);
registerCookieConsentStore(Alpine);
Alpine.start();
mountGlobalCursorTrail();
