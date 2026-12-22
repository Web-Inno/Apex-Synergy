import L from 'leaflet';
import {
    adminApprovalList,
    adminFormatDate,
    adminFormatDateTime,
    adminFormatMoney,
    adminHttp,
    adminLabel,
    adminStatusClass,
} from './admin';

const DEFAULT_MAP_CENTER = [16.805, 96.15];
const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

function extractCollection(payload) {
    const raw = payload?.data;
    if (Array.isArray(raw)) {
        return {
            items: raw,
            meta: {
                current_page: 1,
                last_page: 1,
                total: raw.length,
                from: raw.length ? 1 : 0,
                to: raw.length,
            },
        };
    }
    if (raw && Array.isArray(raw.data)) {
        return {
            items: raw.data,
            meta: {
                current_page: Number(raw.current_page || 1),
                last_page: Number(raw.last_page || 1),
                total: Number(raw.total ?? raw.data.length),
                from: Number(raw.from ?? (raw.data.length ? 1 : 0)),
                to: Number(raw.to ?? raw.data.length),
            },
        };
    }
    return {
        items: [],
        meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
    };
}

function growthStatusClass(value) {
    const normalized = String(value || '').toLowerCase();
    if (['verified', 'approved', 'active', 'paid', 'accepted', 'published', 'completed', 'processed'].includes(normalized)) {
        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }
    if (['pending', 'under_review', 'revision_requested', 'draft', 'scheduled', 'invited', 'paused', 'unpaid', 'partially_paid'].includes(normalized)) {
        return 'bg-amber-50 text-amber-800 border-amber-200';
    }
    if (['rejected', 'cancelled', 'suspended', 'expired', 'failed', 'removed'].includes(normalized)) {
        return 'bg-red-50 text-red-700 border-red-200';
    }
    return adminStatusClass(value);
}

function cleanObject(obj) {
    const out = {};
    Object.entries(obj || {}).forEach(([key, value]) => {
        if (value === undefined || value === null) return;
        if (typeof value === 'string' && value.trim() === '') return;
        out[key] = value;
    });
    return out;
}

async function confirmAction(options) {
    if (window.adminConfirm) {
        return window.adminConfirm(options);
    }
    return window.confirm(options?.message || 'Are you sure you want to continue?');
}

function parseGeoJsonRing(geojson) {
    if (!geojson || typeof geojson !== 'object') return [];
    let coords = null;
    if (geojson.type === 'Polygon' && Array.isArray(geojson.coordinates?.[0])) {
        coords = geojson.coordinates[0];
    } else if (geojson.type === 'Feature' && geojson.geometry?.type === 'Polygon' && Array.isArray(geojson.geometry.coordinates?.[0])) {
        coords = geojson.geometry.coordinates[0];
    }
    if (!Array.isArray(coords)) return [];
    return coords
        .map((pt) => (Array.isArray(pt) && pt.length >= 2 ? [Number(pt[1]), Number(pt[0])] : null))
        .filter((pt) => pt && Number.isFinite(pt[0]) && Number.isFinite(pt[1]));
}

// ============================================================================
// A. ADMIN FINANCE REPORTING & RECONCILIATION
// ============================================================================
export function adminFinancePanel(config = {}) {
    return {
        summaryUrl: config.summaryUrl || '',
        summaryExportUrl: config.summaryExportUrl || '',
        ledgerUrl: config.ledgerUrl || '',
        ledgerExportUrl: config.ledgerExportUrl || '',
        reconciliationUrl: config.reconciliationUrl || '',
        restaurantsUrl: config.restaurantsUrl || '',
        commissionOverrideUrlTemplate: config.commissionOverrideUrlTemplate || '',
        canApproveRestaurants: Boolean(config.canApproveRestaurants),
        autoLoad: Boolean(config.autoLoad),

        section: 'summary', // summary | ledger | reconciliation | commissions
        filters: {
            from: '',
            to: '',
        },
        summary: null,
        trialBalance: null,
        categories: {},
        loadingSummary: false,
        summaryError: '',

        ledgerItems: [],
        ledgerMeta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
        ledgerFilters: {
            category: '',
            transaction_type: '',
            restaurant_profile_id: '',
            rider_id: '',
            from: '',
            to: '',
        },
        expandedTxId: null,
        loadingLedger: false,
        ledgerError: '',

        reconciliation: null,
        loadingReconciliation: false,
        reconciliationError: '',

        restaurants: [],
        restaurantSearch: '',
        loadingRestaurants: false,
        restaurantError: '',
        commissionDrafts: {},
        commissionFeedback: '',
        commissionError: '',
        busyKey: null,
        initialized: false,

        async init() {
            if (this.autoLoad) {
                await this.ensureLoaded();
            }
        },

        async ensureLoaded() {
            if (this.initialized) return;
            this.initialized = true;
            await this.loadSummary();
        },

        async switchSection(nextSection) {
            this.section = nextSection;
            if (nextSection === 'summary' && !this.summary && !this.loadingSummary) {
                await this.loadSummary();
            } else if (nextSection === 'ledger' && this.ledgerItems.length === 0 && !this.loadingLedger) {
                await this.loadLedger(1);
            } else if (nextSection === 'reconciliation' && !this.reconciliation && !this.loadingReconciliation) {
                await this.loadReconciliation();
            } else if (nextSection === 'commissions' && this.restaurants.length === 0 && !this.loadingRestaurants) {
                await this.loadRestaurants();
            }
        },

        async loadSummary() {
            if (!this.summaryUrl) return;
            this.loadingSummary = true;
            this.summaryError = '';
            try {
                const res = await adminHttp.get(this.summaryUrl, {
                    params: cleanObject(this.filters),
                });
                this.summary = res?.data || null;
                this.trialBalance = res?.trial_balance || null;
                if (res?.categories && typeof res.categories === 'object') {
                    this.categories = res.categories;
                }
            } catch (error) {
                this.summaryError = error.message || 'Unable to load platform financial summary.';
            } finally {
                this.loadingSummary = false;
            }
        },

        async loadLedger(page = 1) {
            if (!this.ledgerUrl) return;
            this.loadingLedger = true;
            this.ledgerError = '';
            try {
                const res = await adminHttp.get(this.ledgerUrl, {
                    params: { ...cleanObject(this.ledgerFilters), page },
                });
                const parsed = extractCollection(res);
                this.ledgerItems = parsed.items;
                this.ledgerMeta = parsed.meta;
            } catch (error) {
                this.ledgerError = error.message || 'Unable to load financial ledger.';
                this.ledgerItems = [];
            } finally {
                this.loadingLedger = false;
            }
        },

        resetLedgerFilters() {
            this.ledgerFilters = {
                category: '',
                transaction_type: '',
                restaurant_profile_id: '',
                rider_id: '',
                from: '',
                to: '',
            };
            this.loadLedger(1);
        },

        async openLedgerCategory(categoryKey) {
            this.ledgerFilters.category = categoryKey || '';
            this.ledgerFilters.from = this.filters.from || '';
            this.ledgerFilters.to = this.filters.to || '';
            this.section = 'ledger';
            await this.loadLedger(1);
        },

        buildExportUrl(baseUrl, params = {}) {
            if (!baseUrl) return '#';
            const cleaned = cleanObject(params);
            const qs = new URLSearchParams(cleaned).toString();
            return qs ? `${baseUrl}?${qs}` : baseUrl;
        },

        natureBadgeClass(nature) {
            if (nature === 'revenue') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
            if (nature === 'tax') return 'bg-amber-50 text-amber-800 border-amber-200';
            if (nature === 'contra_revenue') return 'bg-red-50 text-red-700 border-red-200';
            return 'bg-[#FFFDF8] text-[#555555] border-[#DCD6C8]';
        },

        natureLabel(nature) {
            const map = {
                revenue: 'Platform Revenue',
                cashflow: 'Gross Cashflow',
                tax: 'Tax Liability',
                contra_revenue: 'Deduction',
                payout: 'Payout',
            };
            return map[nature] || this.label(nature);
        },

        async loadReconciliation() {
            if (!this.reconciliationUrl) return;
            this.loadingReconciliation = true;
            this.reconciliationError = '';
            try {
                const res = await adminHttp.get(this.reconciliationUrl, {
                    params: cleanObject(this.filters),
                });
                this.reconciliation = res?.data || null;
            } catch (error) {
                this.reconciliationError = error.message || 'Unable to run financial reconciliation.';
            } finally {
                this.loadingReconciliation = false;
            }
        },

        async loadRestaurants() {
            if (!this.restaurantsUrl || !this.canApproveRestaurants) return;
            this.loadingRestaurants = true;
            this.restaurantError = '';
            try {
                const res = await adminHttp.get(this.restaurantsUrl, {
                    params: cleanObject({ q: this.restaurantSearch, per_page: 25 }),
                });
                const list = Array.isArray(res?.data) ? res.data : (res?.data?.data || []);
                this.restaurants = list;
                list.forEach((r) => {
                    this.commissionDrafts[r.id] = r.commission_rate_override ?? '';
                });
            } catch (error) {
                this.restaurantError = error.message || 'Unable to load restaurants for commission override.';
            } finally {
                this.loadingRestaurants = false;
            }
        },

        async saveCommissionOverride(restaurant, clear = false) {
            if (!this.canApproveRestaurants || !restaurant?.id || this.busyKey) return;
            const rawVal = clear ? '' : String(this.commissionDrafts[restaurant.id] ?? '').trim();
            const numericVal = rawVal === '' ? null : Number(rawVal);

            if (numericVal !== null && (!Number.isFinite(numericVal) || numericVal < 0 || numericVal > 100)) {
                this.commissionError = 'Commission override must be between 0 and 100.';
                return;
            }

            const confirmed = await confirmAction({
                title: clear ? 'Clear Commission Override' : 'Update Commission Override',
                message: clear
                    ? `Remove custom commission override for ${restaurant.name} and revert to the standard/plan commission rate?`
                    : `Set custom commission rate override for ${restaurant.name} to ${numericVal}%? This change is recorded in the audit log.`,
                confirmLabel: clear ? 'Clear Override' : 'Save Override',
                danger: clear,
            });
            if (!confirmed) return;

            this.busyKey = `commission-${restaurant.id}`;
            this.commissionFeedback = '';
            this.commissionError = '';
            try {
                const url = this.commissionOverrideUrlTemplate.replace('__ID__', restaurant.id);
                const res = await adminHttp.patch(url, { commission_rate_override: numericVal });
                const updated = res?.data;
                if (updated) {
                    restaurant.commission_rate_override = updated.commission_rate_override;
                    this.commissionDrafts[restaurant.id] = updated.commission_rate_override ?? '';
                }
                this.commissionFeedback = clear
                    ? `Cleared commission override for ${restaurant.name}.`
                    : `Updated commission override for ${restaurant.name} to ${numericVal}%.`;
            } catch (error) {
                this.commissionError = error.message || 'Unable to update commission override.';
            } finally {
                this.busyKey = null;
            }
        },

        formatMoney: adminFormatMoney,
        formatDate: adminFormatDate,
        formatDateTime: adminFormatDateTime,
        statusClass: growthStatusClass,
        label: adminLabel,
    };
}

// Standalone commission override widget for pages/admin/restaurants/show.blade.php
export function adminRestaurantCommissionOverride(config = {}) {
    return {
        url: config.url || '',
        restaurantName: config.restaurantName || 'this restaurant',
        value: config.initialOverride ?? '',
        currentOverride: config.initialOverride ?? null,
        busy: false,
        feedback: '',
        error: '',

        async submit(clear = false) {
            if (!this.url || this.busy) return;
            const raw = clear ? '' : String(this.value ?? '').trim();
            const parsed = raw === '' ? null : Number(raw);
            if (parsed !== null && (!Number.isFinite(parsed) || parsed < 0 || parsed > 100)) {
                this.error = 'Commission override must be between 0 and 100.';
                return;
            }

            const confirmed = await confirmAction({
                title: clear ? 'Clear Commission Override' : 'Update Commission Override',
                message: clear
                    ? `Remove commission override for ${this.restaurantName}?`
                    : `Set commission override for ${this.restaurantName} to ${parsed}%?`,
                confirmLabel: clear ? 'Clear Override' : 'Save Override',
                danger: clear,
            });
            if (!confirmed) return;

            this.busy = true;
            this.feedback = '';
            this.error = '';
            try {
                const res = await adminHttp.patch(this.url, { commission_rate_override: parsed });
                this.currentOverride = res?.data?.commission_rate_override ?? parsed;
                this.value = this.currentOverride ?? '';
                this.feedback = clear
                    ? 'Commission override cleared.'
                    : `Commission override updated to ${this.currentOverride}%.`;
                this.$dispatch('commission-override-updated', { override: this.currentOverride });
            } catch (error) {
                this.error = error.message || 'Unable to update commission override.';
            } finally {
                this.busy = false;
            }
        },
    };
}

// ============================================================================
// B. ADMIN TAX SETUP & REMITTANCE
// ============================================================================
export function adminTaxPanel(config = {}) {
    const emptyRuleForm = () => ({
        name: '',
        code: '',
        tax_type: 'commercial_tax',
        rate_percent: '5',
        jurisdiction: 'MM',
        is_inclusive: false,
        collection_responsibility: 'platform',
        registration_number: '',
        starts_at: '',
        ends_at: '',
        is_active: true,
        priority: 100,
        scopes: [
            { transaction_type: 'food_sales', is_taxable: true, taxable_base_mode: 'after_discount' },
        ],
    });

    return {
        rulesUrl: config.rulesUrl || '',
        storeRuleUrl: config.storeRuleUrl || '',
        updateRuleUrlTemplate: config.updateRuleUrlTemplate || '',
        summaryUrl: config.summaryUrl || '',
        remittanceUrl: config.remittanceUrl || '',
        canManageRules: Boolean(config.canManageRules),
        canViewReports: Boolean(config.canViewReports),
        canManageRemittances: Boolean(config.canManageRemittances),
        autoLoad: Boolean(config.autoLoad),

        transactionTypes: [
            { value: 'food_sales', label: 'Food Sales' },
            { value: 'delivery_fees', label: 'Delivery Fees' },
            { value: 'service_fees', label: 'Service Fees' },
            { value: 'restaurant_commissions', label: 'Restaurant Commissions' },
            { value: 'subscription_fees', label: 'Subscription Fees' },
            { value: 'advertisement_fees', label: 'Advertisement Fees' },
            { value: 'sponsorship_fees', label: 'Sponsorship Fees' },
        ],

        rules: [],
        loadingRules: false,
        rulesError: '',

        summary: null,
        loadingSummary: false,
        summaryError: '',

        showCreateModal: false,
        createForm: emptyRuleForm(),
        showEditModal: false,
        editingRuleId: null,
        editForm: {
            name: '',
            rate_percent: '',
            is_inclusive: false,
            is_active: true,
            starts_at: '',
            ends_at: '',
            priority: 100,
        },

        remitForm: {
            liability_ids_text: '',
            jurisdiction: 'MM',
            payment_method: 'bank_transfer',
            payment_reference: '',
            notes: '',
        },
        lastRemittance: null,

        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        initialized: false,

        async init() {
            if (this.autoLoad) {
                await this.ensureLoaded();
            }
        },

        async ensureLoaded() {
            if (this.initialized) return;
            this.initialized = true;
            await Promise.all([
                this.canViewReports ? this.loadSummary() : Promise.resolve(),
                this.canManageRules ? this.loadRules() : Promise.resolve(),
            ]);
        },

        async loadRules() {
            if (!this.rulesUrl || !this.canManageRules) return;
            this.loadingRules = true;
            this.rulesError = '';
            try {
                const res = await adminHttp.get(this.rulesUrl);
                this.rules = Array.isArray(res?.data) ? res.data : [];
            } catch (error) {
                this.rulesError = error.message || 'Unable to load tax rules.';
            } finally {
                this.loadingRules = false;
            }
        },

        async loadSummary() {
            if (!this.summaryUrl || !this.canViewReports) return;
            this.loadingSummary = true;
            this.summaryError = '';
            try {
                const res = await adminHttp.get(this.summaryUrl);
                this.summary = res?.data || null;
            } catch (error) {
                this.summaryError = error.message || 'Unable to load tax summary.';
            } finally {
                this.loadingSummary = false;
            }
        },

        openCreateRule() {
            this.createForm = emptyRuleForm();
            this.actionError = '';
            this.actionErrors = {};
            this.showCreateModal = true;
        },

        addScopeRow() {
            this.createForm.scopes.push({
                transaction_type: 'delivery_fees',
                is_taxable: true,
                taxable_base_mode: 'after_discount',
            });
        },

        removeScopeRow(index) {
            if (this.createForm.scopes.length <= 1) return;
            this.createForm.scopes.splice(index, 1);
        },

        async submitCreateRule() {
            if (!this.canManageRules || this.busyKey) return;
            this.busyKey = 'create-tax-rule';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            const payload = {
                ...cleanObject({
                    name: this.createForm.name,
                    code: this.createForm.code,
                    tax_type: this.createForm.tax_type,
                    rate_percent: Number(this.createForm.rate_percent),
                    jurisdiction: this.createForm.jurisdiction,
                    collection_responsibility: this.createForm.collection_responsibility,
                    registration_number: this.createForm.registration_number,
                    starts_at: this.createForm.starts_at,
                    ends_at: this.createForm.ends_at,
                    priority: Number(this.createForm.priority || 100),
                }),
                is_inclusive: Boolean(this.createForm.is_inclusive),
                is_active: Boolean(this.createForm.is_active),
                scopes: this.createForm.scopes.map((s) => ({
                    transaction_type: s.transaction_type,
                    is_taxable: Boolean(s.is_taxable),
                    taxable_base_mode: s.taxable_base_mode || 'after_discount',
                })),
            };

            try {
                await adminHttp.post(this.storeRuleUrl, payload);
                this.showCreateModal = false;
                this.feedback = 'Tax rule created successfully.';
                await this.loadRules();
            } catch (error) {
                this.actionError = error.message || 'Unable to create tax rule.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openEditRule(rule) {
            this.editingRuleId = rule.id;
            this.editForm = {
                name: rule.name || '',
                rate_percent: rule.rate_percent ?? '',
                is_inclusive: Boolean(rule.is_inclusive),
                is_active: Boolean(rule.is_active),
                starts_at: rule.starts_at ? String(rule.starts_at).slice(0, 10) : '',
                ends_at: rule.ends_at ? String(rule.ends_at).slice(0, 10) : '',
                priority: rule.priority ?? 100,
            };
            this.actionError = '';
            this.actionErrors = {};
            this.showEditModal = true;
        },

        async submitEditRule() {
            if (!this.canManageRules || !this.editingRuleId || this.busyKey) return;
            this.busyKey = `edit-tax-rule-${this.editingRuleId}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            const payload = {
                name: this.editForm.name,
                rate_percent: Number(this.editForm.rate_percent),
                is_inclusive: Boolean(this.editForm.is_inclusive),
                is_active: Boolean(this.editForm.is_active),
                starts_at: this.editForm.starts_at || null,
                ends_at: this.editForm.ends_at || null,
                priority: Number(this.editForm.priority || 100),
            };

            try {
                const url = this.updateRuleUrlTemplate.replace('__ID__', this.editingRuleId);
                await adminHttp.patch(url, payload);
                this.showEditModal = false;
                this.feedback = 'Tax rule updated successfully.';
                await this.loadRules();
            } catch (error) {
                this.actionError = error.message || 'Unable to update tax rule.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async toggleRuleActive(rule) {
            if (!this.canManageRules || !rule?.id || this.busyKey) return;
            const nextState = !rule.is_active;
            const confirmed = await confirmAction({
                title: nextState ? 'Activate Tax Rule' : 'Deactivate Tax Rule',
                message: `${nextState ? 'Enable' : 'Disable'} tax rule "${rule.name}" (${rule.rate_percent}%)?`,
                confirmLabel: nextState ? 'Activate' : 'Deactivate',
                danger: !nextState,
            });
            if (!confirmed) return;

            this.busyKey = `toggle-rule-${rule.id}`;
            this.feedback = '';
            this.actionError = '';
            try {
                const url = this.updateRuleUrlTemplate.replace('__ID__', rule.id);
                await adminHttp.patch(url, { is_active: nextState });
                this.feedback = `Tax rule "${rule.name}" ${nextState ? 'activated' : 'deactivated'}.`;
                await this.loadRules();
            } catch (error) {
                this.actionError = error.message || 'Unable to update tax rule status.';
            } finally {
                this.busyKey = null;
            }
        },

        async submitRemittance() {
            if (!this.canManageRemittances || this.busyKey) return;
            const ids = String(this.remitForm.liability_ids_text || '')
                .split(/[\s,]+/)
                .map((v) => Number(v.trim()))
                .filter((v) => Number.isInteger(v) && v > 0);

            if (ids.length === 0) {
                this.actionError = 'Enter one or more valid numeric tax liability IDs (comma-separated).';
                return;
            }

            const confirmed = await confirmAction({
                title: 'Record Tax Remittance',
                message: `Remit ${ids.length} tax liability record(s) (IDs: ${ids.join(', ')})? This creates an irreversible accounting remittance entry.`,
                confirmLabel: 'Confirm Remittance',
                danger: false,
            });
            if (!confirmed) return;

            this.busyKey = 'submit-remittance';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                const payload = {
                    tax_liability_ids: ids,
                    ...cleanObject({
                        jurisdiction: this.remitForm.jurisdiction,
                        payment_method: this.remitForm.payment_method,
                        payment_reference: this.remitForm.payment_reference,
                        notes: this.remitForm.notes,
                    }),
                };
                const res = await adminHttp.post(this.remittanceUrl, payload);
                this.lastRemittance = res?.data || null;
                this.remitForm.liability_ids_text = '';
                this.remitForm.payment_reference = '';
                this.remitForm.notes = '';
                this.feedback = `Tax remittance recorded (${this.lastRemittance?.reference || 'success'}).`;
                if (this.canViewReports) {
                    await this.loadSummary();
                }
            } catch (error) {
                this.actionError = error.message || 'Unable to record tax remittance.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        formatMoney: adminFormatMoney,
        formatDate: adminFormatDate,
        label: adminLabel,
    };
}

// ============================================================================
// C. ADMIN BRANCH LOCATION & COVERAGE OPERATIONS
// ============================================================================
export function adminBranchesPage(config = {}) {
    const base = adminApprovalList(config);
    let coverageMap = null;
    let pinMarker = null;
    let radiusCircle = null;
    let polygonLayer = null;

    return {
        ...base,
        verifyLocationUrlTemplate: config.verifyLocationUrlTemplate || '',
        serviceAreaUrlTemplate: config.serviceAreaUrlTemplate || '',
        deliveryZonesUrlTemplate: config.deliveryZonesUrlTemplate || '',
        serviceZonesUrl: config.serviceZonesUrl || '',
        locationAnalyticsUrl: config.locationAnalyticsUrl || '',
        canViewZones: Boolean(config.canViewZones),
        canViewReports: Boolean(config.canViewReports),

        activeTab: 'branches', // branches | analytics
        analytics: null,
        loadingAnalytics: false,
        analyticsError: '',

        // Location & Coverage Modal State
        coverageModalOpen: false,
        selectedBranch: null,
        modalTab: 'verify', // verify | service_area | zones
        modalFeedback: '',
        modalError: '',
        modalErrors: {},
        modalBusy: null,

        verifyForm: {
            location_verification_status: 'verified',
            latitude: '',
            longitude: '',
            coverage_suspended: false,
        },

        serviceAreaForm: {
            coverage_type: 'radius',
            requested_radius_km: 5,
            approved_radius_km: '',
            admin_max_radius_km: '',
            status: 'approved',
            boundary_geojson_text: '',
        },
        polygonDrawMode: false,
        polygonVertices: [],

        serviceZones: [],
        loadingZones: false,
        selectedZoneIds: [],
        manualZoneIdsText: '',
        zonesLoaded: false,

        // Per-branch cached metadata updated after PATCH/PUT mutations in session
        branchCoverageMeta: {},

        async switchTab(tab) {
            this.activeTab = tab;
            if (tab === 'analytics' && !this.analytics && !this.loadingAnalytics) {
                await this.loadAnalytics();
            }
        },

        async loadAnalytics() {
            if (!this.locationAnalyticsUrl || !this.canViewReports) return;
            this.loadingAnalytics = true;
            this.analyticsError = '';
            try {
                const res = await adminHttp.get(this.locationAnalyticsUrl);
                this.analytics = res?.data || null;
            } catch (error) {
                this.analyticsError = error.message || 'Unable to load coverage analytics.';
            } finally {
                this.loadingAnalytics = false;
            }
        },

        async loadServiceZones() {
            if (!this.serviceZonesUrl || !this.canViewZones || this.zonesLoaded) return;
            this.loadingZones = true;
            try {
                const res = await adminHttp.get(this.serviceZonesUrl, { params: { per_page: 100 } });
                this.serviceZones = Array.isArray(res?.data) ? res.data : (res?.data?.data || []);
                this.zonesLoaded = true;
            } catch {
                this.serviceZones = [];
            } finally {
                this.loadingZones = false;
            }
        },

        async openCoverageModal(branch, initialTab = 'verify') {
            this.selectedBranch = branch;
            this.modalTab = initialTab;
            this.modalFeedback = '';
            this.modalError = '';
            this.modalErrors = {};
            this.polygonDrawMode = false;

            const cached = this.branchCoverageMeta[branch.id] || {};
            this.verifyForm = {
                location_verification_status: cached.location_verification_status || branch.location_verification_status || 'verified',
                latitude: branch.latitude ?? '',
                longitude: branch.longitude ?? '',
                coverage_suspended: Boolean(cached.coverage_suspended ?? branch.coverage_suspended ?? false),
            };

            const existingArea = cached.serviceArea || branch.service_area || null;
            this.serviceAreaForm = {
                coverage_type: existingArea?.coverage_type || 'radius',
                requested_radius_km: existingArea?.requested_radius_km ?? branch.delivery_radius_km ?? 5,
                approved_radius_km: existingArea?.approved_radius_km ?? branch.delivery_radius_km ?? '',
                admin_max_radius_km: existingArea?.admin_max_radius_km ?? '',
                status: existingArea?.status || 'approved',
                boundary_geojson_text: existingArea?.boundary_geojson ? JSON.stringify(existingArea.boundary_geojson, null, 2) : '',
            };
            this.polygonVertices = existingArea?.boundary_geojson ? parseGeoJsonRing(existingArea.boundary_geojson) : [];

            this.selectedZoneIds = Array.isArray(cached.zoneIds) ? [...cached.zoneIds] : [];
            this.manualZoneIdsText = this.selectedZoneIds.join(', ');
            this.coverageModalOpen = true;

            if (this.canViewZones) {
                this.loadServiceZones();
            }

            this.$nextTick(() => {
                this.initCoverageMap();
            });
        },

        closeCoverageModal() {
            this.coverageModalOpen = false;
            this.polygonDrawMode = false;
            if (coverageMap) {
                coverageMap.remove();
                coverageMap = null;
                pinMarker = null;
                radiusCircle = null;
                polygonLayer = null;
            }
        },

        initCoverageMap() {
            const el = this.$refs.branchCoverageMap;
            if (!el) return;
            if (coverageMap) {
                coverageMap.remove();
                coverageMap = null;
            }

            const lat = Number(this.verifyForm.latitude);
            const lng = Number(this.verifyForm.longitude);
            const hasCoords = Number.isFinite(lat) && Number.isFinite(lng) && this.verifyForm.latitude !== '' && this.verifyForm.longitude !== '';
            const center = hasCoords ? [lat, lng] : DEFAULT_MAP_CENTER;

            coverageMap = L.map(el, { center, zoom: hasCoords ? 14 : 12 });
            L.tileLayer(TILE_URL, { maxZoom: 19, attribution: TILE_ATTRIBUTION }).addTo(coverageMap);

            coverageMap.on('click', (e) => {
                if (this.polygonDrawMode) {
                    this.polygonVertices.push([Number(e.latlng.lat.toFixed(6)), Number(e.latlng.lng.toFixed(6))]);
                    this.syncPolygonGeoJsonFromVertices();
                    this.renderCoverageOverlays();
                } else {
                    this.verifyForm.latitude = Number(e.latlng.lat.toFixed(6));
                    this.verifyForm.longitude = Number(e.latlng.lng.toFixed(6));
                    this.renderCoverageOverlays();
                }
            });

            this.renderCoverageOverlays();
            window.setTimeout(() => coverageMap?.invalidateSize(), 180);
        },

        syncPolygonGeoJsonFromVertices() {
            if (this.polygonVertices.length < 3) {
                this.serviceAreaForm.boundary_geojson_text = '';
                return;
            }
            const ring = this.polygonVertices.map(([lat, lng]) => [lng, lat]);
            const first = ring[0];
            const last = ring[ring.length - 1];
            if (first[0] !== last[0] || first[1] !== last[1]) {
                ring.push([first[0], first[1]]);
            }
            const geojson = {
                type: 'Polygon',
                coordinates: [ring],
            };
            this.serviceAreaForm.boundary_geojson_text = JSON.stringify(geojson, null, 2);
        },

        clearPolygonVertices() {
            this.polygonVertices = [];
            this.serviceAreaForm.boundary_geojson_text = '';
            this.renderCoverageOverlays();
        },

        renderCoverageOverlays() {
            if (!coverageMap) return;
            const lat = Number(this.verifyForm.latitude);
            const lng = Number(this.verifyForm.longitude);
            const hasCoords = Number.isFinite(lat) && Number.isFinite(lng) && this.verifyForm.latitude !== '' && this.verifyForm.longitude !== '';

            if (hasCoords) {
                if (!pinMarker) {
                    pinMarker = L.marker([lat, lng], { draggable: true }).addTo(coverageMap);
                    pinMarker.on('dragend', () => {
                        const pos = pinMarker.getLatLng();
                        this.verifyForm.latitude = Number(pos.lat.toFixed(6));
                        this.verifyForm.longitude = Number(pos.lng.toFixed(6));
                        this.renderCoverageOverlays();
                    });
                } else {
                    pinMarker.setLatLng([lat, lng]);
                }

                const radiusKm = Number(this.serviceAreaForm.approved_radius_km || this.serviceAreaForm.requested_radius_km || 0);
                if (Number.isFinite(radiusKm) && radiusKm > 0 && ['radius', 'hybrid'].includes(this.serviceAreaForm.coverage_type)) {
                    if (!radiusCircle) {
                        radiusCircle = L.circle([lat, lng], {
                            radius: radiusKm * 1000,
                            color: '#171717',
                            fillColor: '#FFD900',
                            fillOpacity: 0.18,
                            weight: 2,
                        }).addTo(coverageMap);
                    } else {
                        radiusCircle.setLatLng([lat, lng]);
                        radiusCircle.setRadius(radiusKm * 1000);
                    }
                } else if (radiusCircle) {
                    coverageMap.removeLayer(radiusCircle);
                    radiusCircle = null;
                }
            }

            if (polygonLayer) {
                coverageMap.removeLayer(polygonLayer);
                polygonLayer = null;
            }
            let ringLatLngs = this.polygonVertices;
            if (ringLatLngs.length < 3 && this.serviceAreaForm.boundary_geojson_text.trim()) {
                try {
                    ringLatLngs = parseGeoJsonRing(JSON.parse(this.serviceAreaForm.boundary_geojson_text));
                } catch {
                    ringLatLngs = [];
                }
            }
            if (ringLatLngs.length >= 3) {
                polygonLayer = L.polygon(ringLatLngs, {
                    color: '#2563EB',
                    fillColor: '#3B82F6',
                    fillOpacity: 0.16,
                    weight: 2,
                }).addTo(coverageMap);
            }
        },

        async submitVerifyLocation() {
            if (!this.canApprove || !this.selectedBranch?.id || this.modalBusy) return;
            const confirmed = await confirmAction({
                title: `Verify Location: ${this.selectedBranch.name}`,
                message: `Set location verification to "${adminLabel(this.verifyForm.location_verification_status)}"${this.verifyForm.coverage_suspended ? ' and suspend coverage' : ''}?`,
                confirmLabel: 'Save Verification',
                danger: this.verifyForm.location_verification_status === 'rejected' || this.verifyForm.coverage_suspended,
            });
            if (!confirmed) return;

            this.modalBusy = 'verify';
            this.modalFeedback = '';
            this.modalError = '';
            this.modalErrors = {};

            const payload = {
                location_verification_status: this.verifyForm.location_verification_status,
                coverage_suspended: Boolean(this.verifyForm.coverage_suspended),
            };
            if (this.verifyForm.latitude !== '' && this.verifyForm.latitude !== null) {
                payload.latitude = Number(this.verifyForm.latitude);
            }
            if (this.verifyForm.longitude !== '' && this.verifyForm.longitude !== null) {
                payload.longitude = Number(this.verifyForm.longitude);
            }

            try {
                const url = this.verifyLocationUrlTemplate.replace('__ID__', this.selectedBranch.id);
                const res = await adminHttp.patch(url, payload);
                const updated = res?.data;
                if (updated) {
                    this.selectedBranch.latitude = updated.latitude;
                    this.selectedBranch.longitude = updated.longitude;
                    this.branchCoverageMeta[this.selectedBranch.id] = {
                        ...(this.branchCoverageMeta[this.selectedBranch.id] || {}),
                        location_verification_status: updated.location_verification_status,
                        coverage_suspended: Boolean(updated.coverage_suspended),
                    };
                }
                this.modalFeedback = 'Branch location verification updated.';
                await this.fetchPage(this.page);
            } catch (error) {
                this.modalError = error.message || 'Unable to verify branch location.';
                this.modalErrors = error.errors || {};
            } finally {
                this.modalBusy = null;
            }
        },

        async submitServiceArea() {
            if (!this.canApprove || !this.selectedBranch?.id || this.modalBusy) return;

            let parsedBoundary = null;
            const rawJson = String(this.serviceAreaForm.boundary_geojson_text || '').trim();
            if (rawJson !== '') {
                try {
                    parsedBoundary = JSON.parse(rawJson);
                } catch {
                    this.modalError = 'Boundary GeoJSON must be valid JSON (e.g. {"type":"Polygon","coordinates":[...]}).';
                    return;
                }
            }

            const confirmed = await confirmAction({
                title: `Update Service Area: ${this.selectedBranch.name}`,
                message: `Save ${adminLabel(this.serviceAreaForm.coverage_type)} coverage (${this.serviceAreaForm.requested_radius_km} km requested) with status "${adminLabel(this.serviceAreaForm.status)}"?`,
                confirmLabel: 'Save Service Area',
                danger: ['rejected', 'suspended'].includes(this.serviceAreaForm.status),
            });
            if (!confirmed) return;

            this.modalBusy = 'service_area';
            this.modalFeedback = '';
            this.modalError = '';
            this.modalErrors = {};

            const payload = {
                coverage_type: this.serviceAreaForm.coverage_type,
                requested_radius_km: Number(this.serviceAreaForm.requested_radius_km),
                status: this.serviceAreaForm.status,
            };
            if (this.serviceAreaForm.approved_radius_km !== '' && this.serviceAreaForm.approved_radius_km !== null) {
                payload.approved_radius_km = Number(this.serviceAreaForm.approved_radius_km);
            }
            if (this.serviceAreaForm.admin_max_radius_km !== '' && this.serviceAreaForm.admin_max_radius_km !== null) {
                payload.admin_max_radius_km = Number(this.serviceAreaForm.admin_max_radius_km);
            }
            if (parsedBoundary !== null) {
                payload.boundary_geojson = parsedBoundary;
            }

            try {
                const url = this.serviceAreaUrlTemplate.replace('__ID__', this.selectedBranch.id);
                const res = await adminHttp.put(url, payload);
                if (res?.data) {
                    this.branchCoverageMeta[this.selectedBranch.id] = {
                        ...(this.branchCoverageMeta[this.selectedBranch.id] || {}),
                        serviceArea: res.data,
                    };
                }
                this.modalFeedback = 'Branch service area saved.';
                await this.fetchPage(this.page);
            } catch (error) {
                this.modalError = error.message || 'Unable to save branch service area.';
                this.modalErrors = error.errors || {};
            } finally {
                this.modalBusy = null;
            }
        },

        toggleZoneId(id) {
            const num = Number(id);
            if (this.selectedZoneIds.includes(num)) {
                this.selectedZoneIds = this.selectedZoneIds.filter((z) => z !== num);
            } else {
                this.selectedZoneIds = [...this.selectedZoneIds, num];
            }
            this.manualZoneIdsText = this.selectedZoneIds.join(', ');
        },

        async submitDeliveryZones() {
            if (!this.canApprove || !this.selectedBranch?.id || this.modalBusy) return;
            let zoneIds = [...this.selectedZoneIds];
            if (!this.canViewZones || this.serviceZones.length === 0) {
                zoneIds = String(this.manualZoneIdsText || '')
                    .split(/[\s,]+/)
                    .map((v) => Number(v.trim()))
                    .filter((v) => Number.isInteger(v) && v > 0);
            }

            const confirmed = await confirmAction({
                title: `Sync Delivery Zones: ${this.selectedBranch.name}`,
                message: `Assign ${zoneIds.length} service zone(s) to ${this.selectedBranch.name}? This replaces the branch's current zone links.`,
                confirmLabel: 'Sync Zones',
            });
            if (!confirmed) return;

            this.modalBusy = 'zones';
            this.modalFeedback = '';
            this.modalError = '';
            this.modalErrors = {};

            try {
                const url = this.deliveryZonesUrlTemplate.replace('__ID__', this.selectedBranch.id);
                const res = await adminHttp.put(url, { service_zone_ids: zoneIds });
                const syncedZones = res?.data?.delivery_zones || [];
                this.branchCoverageMeta[this.selectedBranch.id] = {
                    ...(this.branchCoverageMeta[this.selectedBranch.id] || {}),
                    zoneIds: syncedZones.map((z) => Number(z.id)),
                    zoneNames: syncedZones.map((z) => z.name),
                };
                this.selectedZoneIds = syncedZones.map((z) => Number(z.id));
                this.modalFeedback = `Assigned ${syncedZones.length} delivery zone(s) to ${this.selectedBranch.name}.`;
            } catch (error) {
                this.modalError = error.message || 'Unable to sync delivery zones.';
                this.modalErrors = error.errors || {};
            } finally {
                this.modalBusy = null;
            }
        },

        formatMoney: adminFormatMoney,
        statusClass: growthStatusClass,
        label: adminLabel,
    };
}

// ============================================================================
// D1. ADMIN BUSINESS GROWTH HUB
// ============================================================================
export function adminGrowthHub(config = {}) {
    return {
        urls: config.urls || {},
        can: config.can || {},
        activeTab: 'overview', // overview | advertisements | partners | collaborations | sponsorships | campaigns
        adSubTab: 'ads', // ads | invoices | packages | placements
        adsViewMode: (() => {
            try {
                return window.localStorage?.getItem('huhu_admin_growth_ads_view') === 'grid' ? 'grid' : 'table';
            } catch {
                return 'table';
            }
        })(),
        sponsorSubTab: 'sponsorships', // sponsorships | invoices | packages
        sponsorshipsViewMode: (() => {
            try {
                return window.localStorage?.getItem('huhu_admin_growth_sponsors_view') === 'grid' ? 'grid' : 'table';
            } catch {
                return 'table';
            }
        })(),

        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,

        // Overview Analytics
        summary: null,
        loadingOverview: true,
        overviewError: '',

        // Advertisements
        ads: [],
        adsMeta: { current_page: 1, last_page: 1, total: 0 },
        adsFilters: { approval_status: '', publication_status: '' },
        loadingAds: false,
        adInvoices: [],
        adInvoicesMeta: { current_page: 1, last_page: 1, total: 0 },
        adPackages: [],
        adPlacements: [],
        showAdModal: false,
        adForm: {
            name: '', advertiser_type: 'platform', restaurant_profile_id: '', business_partner_id: '',
            promotional_campaign_id: '', advertising_package_id: '', advertising_placement_id: '',
            ad_type: 'banner', is_house_ad: false, title: '', description: '',
            desktop_image: '', mobile_image: '', destination_url: '', starts_at: '', ends_at: '', price_snapshot: '',
        },
        showAdPackageModal: false,
        editingAdPackageId: null,
        adPackageForm: { name: '', slug: '', description: '', price: '', currency: 'MMK', duration_days: 7, max_creatives: 3, is_active: true },
        showAdPlacementModal: false,
        editingAdPlacementId: null,
        adPlacementForm: { name: '', code: '', description: '', max_concurrent_ads: 5, display_order: 1, is_active: true },

        // Business Partners
        partners: [],
        partnersMeta: { current_page: 1, last_page: 1, total: 0 },
        loadingPartners: false,
        showPartnerModal: false,
        editingPartnerId: null,
        partnerForm: {
            name: '', partner_type: 'corporate', contact_person: '', email: '', phone: '',
            website_url: '', address: '', verification_status: 'pending', is_active: true,
        },

        // Collaborations
        collaborations: [],
        collaborationsMeta: { current_page: 1, last_page: 1, total: 0 },
        loadingCollaborations: false,
        showCollabModal: false,
        collabForm: {
            title: '', collaboration_type: 'co_marketing', description: '', promotional_campaign_id: '',
            starts_at: '', ends_at: '', commission_rate_override: '', fixed_fee: '', revenue_share_pct: '', shared_budget: '',
            restaurant_profile_id: '', business_partner_id: '',
        },
        showAgreementModal: false,
        agreementCollab: null,
        agreementForm: { terms_text: '', commission_rate_override: '', effective_from: '', effective_to: '' },
        proposalReviewForm: { proposal_id: '', status: 'approved', review_notes: '' },

        // Sponsorships
        sponsorships: [],
        sponsorshipsMeta: { current_page: 1, last_page: 1, total: 0 },
        loadingSponsorships: false,
        sponsorshipInvoices: [],
        sponsorshipInvoicesMeta: { current_page: 1, last_page: 1, total: 0 },
        sponsorshipPackages: [],
        showSponsorModal: false,
        sponsorForm: {
            sponsor_type: 'business_partner', restaurant_profile_id: '', business_partner_id: '',
            promotional_campaign_id: '', sponsorship_package_id: '', title: '', sponsorship_type: 'campaign_sponsor',
            agreed_contribution: '', service_fee_amount: '', restricted_funding_amount: '',
            funding_purpose: 'customer_discounts', starts_at: '', ends_at: '', agreement_reference: '',
        },
        showSponsorPackageModal: false,
        editingSponsorPackageId: null,
        sponsorPackageForm: { name: '', slug: '', description: '', default_contribution: '', currency: 'MMK', is_active: true },

        // Campaigns
        campaigns: [],
        campaignsMeta: { current_page: 1, last_page: 1, total: 0 },
        campaignStatusFilter: '',
        loadingCampaigns: false,
        showCampaignModal: false,
        campaignForm: {
            name: '', code: '', description: '', campaign_type: 'seasonal', banner_image: '',
            starts_at: '', ends_at: '', budget: '', funding_source: 'platform',
        },
        campaignDetail: null,
        showCampaignDetailModal: false,
        loadingCampaignDetail: false,
        campaignParticipantForm: { restaurant_profile_id: '', business_partner_id: '', participant_role: 'merchant', status: 'accepted' },
        campaignVoucherForm: { voucher_id: '', funding_mode: 'platform', restaurant_share_pct: '', platform_share_pct: '', sponsor_share_pct: '', allocated_budget: '' },

        // Payment reference modal for Ad / Sponsorship invoices
        showPayInvoiceModal: false,
        payInvoiceContext: null, // { type: 'ad'|'sponsorship', invoice }
        payInvoiceForm: { payment_method: 'bank_transfer', payment_reference: '' },

        // Review reason modal (for reject/revision/pause/cancel/suspend)
        showReviewModal: false,
        reviewContext: null, // { entity: 'ad'|'sponsorship'|'campaign', record, action }
        reviewReason: '',

        setAdsViewMode(mode) {
            this.adsViewMode = mode === 'grid' ? 'grid' : 'table';
            try {
                window.localStorage?.setItem('huhu_admin_growth_ads_view', this.adsViewMode);
            } catch {
                // Ignore storage errors.
            }
        },

        setSponsorshipsViewMode(mode) {
            this.sponsorshipsViewMode = mode === 'grid' ? 'grid' : 'table';
            try {
                window.localStorage?.setItem('huhu_admin_growth_sponsors_view', this.sponsorshipsViewMode);
            } catch {
                // Ignore storage errors.
            }
        },

        async init() {
            const url = new URL(window.location.href);
            const tab = url.searchParams.get('tab');
            if (['overview', 'advertisements', 'partners', 'collaborations', 'sponsorships', 'campaigns'].includes(tab)) {
                this.activeTab = tab;
            }
            await this.loadOverview();
            if (this.activeTab !== 'overview') {
                await this.loadTab(this.activeTab);
            }
        },

        clearMessages() {
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
        },

        async switchTab(tab) {
            this.activeTab = tab;
            this.clearMessages();
            const url = new URL(window.location.href);
            if (tab === 'overview') url.searchParams.delete('tab');
            else url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
            await this.loadTab(tab);
        },

        async loadTab(tab) {
            if (tab === 'overview') return this.loadOverview();
            if (tab === 'advertisements') return this.loadAdvertisementsBundle();
            if (tab === 'partners') return this.loadPartners(1);
            if (tab === 'collaborations') return this.loadCollaborations(1);
            if (tab === 'sponsorships') return this.loadSponsorshipsBundle();
            if (tab === 'campaigns') return this.loadCampaigns(1);
        },

        async loadOverview() {
            this.loadingOverview = true;
            this.overviewError = '';
            try {
                const res = await adminHttp.get(this.urls.analytics);
                this.summary = res?.data || null;
            } catch (error) {
                this.overviewError = error.message || 'Failed to load Business Growth analytics.';
            } finally {
                this.loadingOverview = false;
            }
        },

        // --- Advertisements ---
        async loadAdvertisementsBundle() {
            const tasks = [];
            if (this.can.manageAds) {
                tasks.push(this.loadAds(1));
                tasks.push(this.loadAdInvoices(1));
            }
            if (this.can.manageAdPackages) {
                tasks.push(this.loadAdPackages());
                tasks.push(this.loadAdPlacements());
            }
            await Promise.all(tasks);
        },

        async loadAds(page = 1) {
            if (!this.can.manageAds) return;
            this.loadingAds = true;
            try {
                const res = await adminHttp.get(this.urls.adsIndex, { params: { ...cleanObject(this.adsFilters), page } });
                const parsed = extractCollection(res);
                this.ads = parsed.items;
                this.adsMeta = parsed.meta;
            } catch (error) {
                this.actionError = error.message || 'Unable to load advertisements.';
            } finally {
                this.loadingAds = false;
            }
        },

        async loadAdInvoices(page = 1) {
            if (!this.can.manageAds) return;
            try {
                const res = await adminHttp.get(this.urls.adInvoicesIndex, { params: { page } });
                const parsed = extractCollection(res);
                this.adInvoices = parsed.items;
                this.adInvoicesMeta = parsed.meta;
            } catch { /* surfaced via actionError on interaction */ }
        },

        async loadAdPackages() {
            if (!this.can.manageAdPackages) return;
            try {
                const res = await adminHttp.get(this.urls.adPackagesIndex);
                this.adPackages = extractCollection(res).items;
            } catch { /* ignore */ }
        },

        async loadAdPlacements() {
            if (!this.can.manageAdPackages) return;
            try {
                const res = await adminHttp.get(this.urls.adPlacementsIndex);
                this.adPlacements = extractCollection(res).items;
            } catch { /* ignore */ }
        },

        openCreateAdModal() {
            this.clearMessages();
            this.adForm = {
                name: '', advertiser_type: 'platform', restaurant_profile_id: '', business_partner_id: '',
                promotional_campaign_id: '', advertising_package_id: this.adPackages[0]?.id || '',
                advertising_placement_id: this.adPlacements[0]?.id || '',
                ad_type: 'banner', is_house_ad: false, title: '', description: '',
                desktop_image: '', mobile_image: '', destination_url: '', starts_at: '', ends_at: '', price_snapshot: '',
            };
            this.showAdModal = true;
        },

        async submitCreateAd() {
            if (!this.can.manageAds || this.busyKey) return;
            this.busyKey = 'create-ad';
            this.clearMessages();
            try {
                const payload = {
                    ...cleanObject(this.adForm),
                    is_house_ad: Boolean(this.adForm.is_house_ad),
                };
                await adminHttp.post(this.urls.adsStore, payload);
                this.showAdModal = false;
                this.feedback = 'Advertisement created.';
                await Promise.all([this.loadAds(1), this.loadAdInvoices(1), this.loadOverview()]);
            } catch (error) {
                this.actionError = error.message || 'Unable to create advertisement.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openAdPackageModal(pkg = null) {
            this.clearMessages();
            this.editingAdPackageId = pkg?.id || null;
            this.adPackageForm = pkg
                ? {
                    name: pkg.name || '', slug: pkg.slug || '', description: pkg.description || '',
                    price: pkg.price ?? '', currency: pkg.currency || 'MMK',
                    duration_days: pkg.duration_days ?? 7, max_creatives: pkg.max_creatives ?? 3,
                    is_active: Boolean(pkg.is_active),
                }
                : { name: '', slug: '', description: '', price: '', currency: 'MMK', duration_days: 7, max_creatives: 3, is_active: true };
            this.showAdPackageModal = true;
        },

        async submitAdPackage() {
            if (!this.can.manageAdPackages || this.busyKey) return;
            this.busyKey = 'save-ad-package';
            this.clearMessages();
            try {
                const payload = { ...cleanObject(this.adPackageForm), is_active: Boolean(this.adPackageForm.is_active) };
                if (this.editingAdPackageId) {
                    const url = this.urls.adPackagesUpdate.replace('__ID__', this.editingAdPackageId);
                    await adminHttp.patch(url, payload);
                    this.feedback = 'Advertising package updated.';
                } else {
                    await adminHttp.post(this.urls.adPackagesStore, payload);
                    this.feedback = 'Advertising package created.';
                }
                this.showAdPackageModal = false;
                await this.loadAdPackages();
            } catch (error) {
                this.actionError = error.message || 'Unable to save advertising package.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openAdPlacementModal(placement = null) {
            this.clearMessages();
            this.editingAdPlacementId = placement?.id || null;
            this.adPlacementForm = placement
                ? {
                    name: placement.name || '', code: placement.code || '', description: placement.description || '',
                    max_concurrent_ads: placement.max_concurrent_ads ?? 5, display_order: placement.display_order ?? 1,
                    is_active: Boolean(placement.is_active),
                }
                : { name: '', code: '', description: '', max_concurrent_ads: 5, display_order: 1, is_active: true };
            this.showAdPlacementModal = true;
        },

        async submitAdPlacement() {
            if (!this.can.manageAdPackages || this.busyKey) return;
            this.busyKey = 'save-ad-placement';
            this.clearMessages();
            try {
                const payload = { ...cleanObject(this.adPlacementForm), is_active: Boolean(this.adPlacementForm.is_active) };
                if (this.editingAdPlacementId) {
                    const url = this.urls.adPlacementsUpdate.replace('__ID__', this.editingAdPlacementId);
                    await adminHttp.patch(url, payload);
                    this.feedback = 'Advertising placement updated.';
                } else {
                    await adminHttp.post(this.urls.adPlacementsStore, payload);
                    this.feedback = 'Advertising placement created.';
                }
                this.showAdPlacementModal = false;
                await this.loadAdPlacements();
            } catch (error) {
                this.actionError = error.message || 'Unable to save advertising placement.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        // --- Business Partners ---
        async loadPartners(page = 1) {
            if (!this.can.managePartners) return;
            this.loadingPartners = true;
            try {
                const res = await adminHttp.get(this.urls.partnersIndex, { params: { page } });
                const parsed = extractCollection(res);
                this.partners = parsed.items;
                this.partnersMeta = parsed.meta;
            } catch (error) {
                this.actionError = error.message || 'Unable to load business partners.';
            } finally {
                this.loadingPartners = false;
            }
        },

        openPartnerModal(partner = null) {
            this.clearMessages();
            this.editingPartnerId = partner?.id || null;
            this.partnerForm = partner
                ? {
                    name: partner.name || '', partner_type: partner.partner_type || 'corporate',
                    contact_person: partner.contact_person || '', email: partner.email || '',
                    phone: partner.phone || '', website_url: partner.website_url || '',
                    address: partner.address || '', verification_status: partner.verification_status || 'pending',
                    is_active: Boolean(partner.is_active),
                }
                : {
                    name: '', partner_type: 'corporate', contact_person: '', email: '', phone: '',
                    website_url: '', address: '', verification_status: 'pending', is_active: true,
                };
            this.showPartnerModal = true;
        },

        async submitPartner() {
            if (!this.can.managePartners || this.busyKey) return;
            this.busyKey = 'save-partner';
            this.clearMessages();
            try {
                const payload = { ...cleanObject(this.partnerForm), is_active: Boolean(this.partnerForm.is_active) };
                if (this.editingPartnerId) {
                    const url = this.urls.partnersUpdate.replace('__ID__', this.editingPartnerId);
                    await adminHttp.patch(url, payload);
                    this.feedback = 'Business partner updated.';
                } else {
                    await adminHttp.post(this.urls.partnersStore, payload);
                    this.feedback = 'Business partner created.';
                }
                this.showPartnerModal = false;
                await this.loadPartners(this.partnersMeta.current_page || 1);
            } catch (error) {
                this.actionError = error.message || 'Unable to save business partner.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        // --- Collaborations ---
        async loadCollaborations(page = 1) {
            if (!this.can.manageCollaborations) return;
            this.loadingCollaborations = true;
            try {
                const res = await adminHttp.get(this.urls.collaborationsIndex, { params: { page } });
                const parsed = extractCollection(res);
                this.collaborations = parsed.items;
                this.collaborationsMeta = parsed.meta;
            } catch (error) {
                this.actionError = error.message || 'Unable to load collaborations.';
            } finally {
                this.loadingCollaborations = false;
            }
        },

        openCollabModal() {
            this.clearMessages();
            this.collabForm = {
                title: '', collaboration_type: 'co_marketing', description: '', promotional_campaign_id: '',
                starts_at: '', ends_at: '', commission_rate_override: '', fixed_fee: '', revenue_share_pct: '', shared_budget: '',
                restaurant_profile_id: '', business_partner_id: '',
            };
            this.showCollabModal = true;
        },

        async submitCreateCollab() {
            if (!this.can.manageCollaborations || this.busyKey) return;
            this.busyKey = 'create-collab';
            this.clearMessages();
            try {
                const participants = [];
                if (this.collabForm.restaurant_profile_id) {
                    participants.push({
                        participant_type: 'restaurant',
                        restaurant_profile_id: Number(this.collabForm.restaurant_profile_id),
                        role: 'merchant',
                    });
                }
                if (this.collabForm.business_partner_id) {
                    participants.push({
                        participant_type: 'business_partner',
                        business_partner_id: Number(this.collabForm.business_partner_id),
                        role: 'partner',
                    });
                }
                const payload = cleanObject({
                    title: this.collabForm.title,
                    collaboration_type: this.collabForm.collaboration_type,
                    description: this.collabForm.description,
                    promotional_campaign_id: this.collabForm.promotional_campaign_id,
                    starts_at: this.collabForm.starts_at,
                    ends_at: this.collabForm.ends_at,
                    commission_rate_override: this.collabForm.commission_rate_override,
                    fixed_fee: this.collabForm.fixed_fee,
                    revenue_share_pct: this.collabForm.revenue_share_pct,
                    shared_budget: this.collabForm.shared_budget,
                });
                if (participants.length > 0) {
                    payload.participants = participants;
                }
                await adminHttp.post(this.urls.collaborationsStore, payload);
                this.showCollabModal = false;
                this.feedback = 'Collaboration created.';
                await Promise.all([this.loadCollaborations(1), this.loadOverview()]);
            } catch (error) {
                this.actionError = error.message || 'Unable to create collaboration.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openAgreementModal(collab) {
            this.clearMessages();
            this.agreementCollab = collab;
            this.agreementForm = {
                terms_text: collab.agreement?.current_version?.terms_text || '',
                commission_rate_override: collab.commission_rate_override ?? '',
                effective_from: '',
                effective_to: '',
            };
            this.showAgreementModal = true;
        },

        async submitPublishAgreement() {
            if (!this.can.manageCollaborations || !this.agreementCollab?.id || this.busyKey) return;
            this.busyKey = `agreement-${this.agreementCollab.id}`;
            this.clearMessages();
            try {
                const url = this.urls.collaborationsPublishAgreement.replace('__ID__', this.agreementCollab.id);
                await adminHttp.post(url, cleanObject(this.agreementForm));
                this.showAgreementModal = false;
                this.feedback = `Published agreement version for "${this.agreementCollab.title}".`;
                await this.loadCollaborations(this.collaborationsMeta.current_page || 1);
            } catch (error) {
                this.actionError = error.message || 'Unable to publish agreement version.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async activateCollaboration(collab) {
            if (!this.can.manageCollaborations || !collab?.id || this.busyKey) return;
            const confirmed = await confirmAction({
                title: `Activate Collaboration`,
                message: `Activate "${collab.title}"? All required participants must have accepted the current agreement version.`,
                confirmLabel: 'Activate Collaboration',
            });
            if (!confirmed) return;

            this.busyKey = `activate-collab-${collab.id}`;
            this.clearMessages();
            try {
                const url = this.urls.collaborationsActivate.replace('__ID__', collab.id);
                await adminHttp.patch(url, {});
                this.feedback = `Collaboration "${collab.title}" activated.`;
                await Promise.all([this.loadCollaborations(this.collaborationsMeta.current_page || 1), this.loadOverview()]);
            } catch (error) {
                this.actionError = error.message || 'Unable to activate collaboration.';
            } finally {
                this.busyKey = null;
            }
        },

        async submitProposalReview() {
            if (!this.can.manageCollaborations || this.busyKey) return;
            const id = Number(this.proposalReviewForm.proposal_id);
            if (!Number.isInteger(id) || id <= 0) {
                this.actionError = 'Enter a valid numeric Collaboration Proposal ID.';
                return;
            }
            const confirmed = await confirmAction({
                title: `Review Proposal #${id}`,
                message: `Set collaboration proposal #${id} status to "${adminLabel(this.proposalReviewForm.status)}"?`,
                confirmLabel: 'Submit Review',
                danger: this.proposalReviewForm.status === 'rejected',
            });
            if (!confirmed) return;

            this.busyKey = `review-proposal-${id}`;
            this.clearMessages();
            try {
                const url = this.urls.proposalsReview.replace('__ID__', id);
                await adminHttp.patch(url, cleanObject({
                    status: this.proposalReviewForm.status,
                    review_notes: this.proposalReviewForm.review_notes,
                }));
                this.feedback = `Proposal #${id} updated to ${adminLabel(this.proposalReviewForm.status)}.`;
                this.proposalReviewForm.proposal_id = '';
                this.proposalReviewForm.review_notes = '';
                await this.loadCollaborations(1);
            } catch (error) {
                this.actionError = error.message || 'Unable to review collaboration proposal.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        // --- Sponsorships ---
        async loadSponsorshipsBundle() {
            const tasks = [];
            if (this.can.manageSponsorships) {
                tasks.push(this.loadSponsorships(1));
                tasks.push(this.loadSponsorshipInvoices(1));
                tasks.push(this.loadSponsorshipPackages());
            }
            await Promise.all(tasks);
        },

        async loadSponsorships(page = 1) {
            if (!this.can.manageSponsorships) return;
            this.loadingSponsorships = true;
            try {
                const res = await adminHttp.get(this.urls.sponsorshipsIndex, { params: { page } });
                const parsed = extractCollection(res);
                this.sponsorships = parsed.items;
                this.sponsorshipsMeta = parsed.meta;
            } catch (error) {
                this.actionError = error.message || 'Unable to load sponsorships.';
            } finally {
                this.loadingSponsorships = false;
            }
        },

        async loadSponsorshipInvoices(page = 1) {
            if (!this.can.manageSponsorships) return;
            try {
                const res = await adminHttp.get(this.urls.sponsorshipInvoicesIndex, { params: { page } });
                const parsed = extractCollection(res);
                this.sponsorshipInvoices = parsed.items;
                this.sponsorshipInvoicesMeta = parsed.meta;
            } catch { /* ignore */ }
        },

        async loadSponsorshipPackages() {
            if (!this.can.manageSponsorships) return;
            try {
                const res = await adminHttp.get(this.urls.sponsorshipPackagesIndex);
                this.sponsorshipPackages = extractCollection(res).items;
            } catch { /* ignore */ }
        },

        openCreateSponsorModal() {
            this.clearMessages();
            this.sponsorForm = {
                sponsor_type: 'business_partner', restaurant_profile_id: '', business_partner_id: '',
                promotional_campaign_id: '', sponsorship_package_id: this.sponsorshipPackages[0]?.id || '',
                title: '', sponsorship_type: 'campaign_sponsor', agreed_contribution: '',
                service_fee_amount: '', restricted_funding_amount: '',
                funding_purpose: 'customer_discounts', starts_at: '', ends_at: '', agreement_reference: '',
            };
            this.showSponsorModal = true;
        },

        async submitCreateSponsor() {
            if (!this.can.manageSponsorships || this.busyKey) return;
            this.busyKey = 'create-sponsor';
            this.clearMessages();
            try {
                await adminHttp.post(this.urls.sponsorshipsStore, cleanObject(this.sponsorForm));
                this.showSponsorModal = false;
                this.feedback = 'Sponsorship created.';
                await Promise.all([this.loadSponsorships(1), this.loadSponsorshipInvoices(1), this.loadOverview()]);
            } catch (error) {
                this.actionError = error.message || 'Unable to create sponsorship.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openSponsorPackageModal(pkg = null) {
            this.clearMessages();
            this.editingSponsorPackageId = pkg?.id || null;
            this.sponsorPackageForm = pkg
                ? {
                    name: pkg.name || '', slug: pkg.slug || '', description: pkg.description || '',
                    default_contribution: pkg.default_contribution ?? '', currency: pkg.currency || 'MMK',
                    is_active: Boolean(pkg.is_active),
                }
                : { name: '', slug: '', description: '', default_contribution: '', currency: 'MMK', is_active: true };
            this.showSponsorPackageModal = true;
        },

        async submitSponsorPackage() {
            if (!this.can.manageSponsorships || this.busyKey) return;
            this.busyKey = 'save-sponsor-package';
            this.clearMessages();
            try {
                const payload = { ...cleanObject(this.sponsorPackageForm), is_active: Boolean(this.sponsorPackageForm.is_active) };
                if (this.editingSponsorPackageId) {
                    const url = this.urls.sponsorshipPackagesUpdate.replace('__ID__', this.editingSponsorPackageId);
                    await adminHttp.patch(url, payload);
                    this.feedback = 'Sponsorship package updated.';
                } else {
                    await adminHttp.post(this.urls.sponsorshipPackagesStore, payload);
                    this.feedback = 'Sponsorship package created.';
                }
                this.showSponsorPackageModal = false;
                await this.loadSponsorshipPackages();
            } catch (error) {
                this.actionError = error.message || 'Unable to save sponsorship package.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        // --- Campaigns ---
        async loadCampaigns(page = 1) {
            if (!this.can.manageCampaigns) return;
            this.loadingCampaigns = true;
            try {
                const res = await adminHttp.get(this.urls.campaignsIndex, {
                    params: cleanObject({ status: this.campaignStatusFilter, page }),
                });
                const parsed = extractCollection(res);
                this.campaigns = parsed.items;
                this.campaignsMeta = parsed.meta;
            } catch (error) {
                this.actionError = error.message || 'Unable to load promotional campaigns.';
            } finally {
                this.loadingCampaigns = false;
            }
        },

        openCreateCampaignModal() {
            this.clearMessages();
            this.campaignForm = {
                name: '', code: '', description: '', campaign_type: 'seasonal', banner_image: '',
                starts_at: '', ends_at: '', budget: '', funding_source: 'platform',
            };
            this.showCampaignModal = true;
        },

        async submitCreateCampaign() {
            if (!this.can.manageCampaigns || this.busyKey) return;
            this.busyKey = 'create-campaign';
            this.clearMessages();
            try {
                await adminHttp.post(this.urls.campaignsStore, cleanObject(this.campaignForm));
                this.showCampaignModal = false;
                this.feedback = 'Promotional campaign created.';
                await Promise.all([this.loadCampaigns(1), this.loadOverview()]);
            } catch (error) {
                this.actionError = error.message || 'Unable to create campaign.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async openCampaignDetail(campaign) {
            if (!this.can.manageCampaigns || !campaign?.id) return;
            this.clearMessages();
            this.showCampaignDetailModal = true;
            this.loadingCampaignDetail = true;
            this.campaignDetail = campaign;
            this.campaignParticipantForm = { restaurant_profile_id: '', business_partner_id: '', participant_role: 'merchant', status: 'accepted' };
            this.campaignVoucherForm = { voucher_id: '', funding_mode: 'platform', restaurant_share_pct: '', platform_share_pct: '', sponsor_share_pct: '', allocated_budget: '' };
            try {
                const url = this.urls.campaignsShow.replace('__ID__', campaign.id);
                const res = await adminHttp.get(url);
                this.campaignDetail = res?.data || campaign;
            } catch (error) {
                this.actionError = error.message || 'Unable to load campaign details.';
            } finally {
                this.loadingCampaignDetail = false;
            }
        },

        async submitAddCampaignParticipant() {
            if (!this.can.manageCampaigns || !this.campaignDetail?.id || this.busyKey) return;
            this.busyKey = 'campaign-participant';
            this.clearMessages();
            try {
                const url = this.urls.campaignsAddParticipant.replace('__ID__', this.campaignDetail.id);
                await adminHttp.post(url, cleanObject(this.campaignParticipantForm));
                this.feedback = 'Participant added to campaign.';
                await this.openCampaignDetail(this.campaignDetail);
                await this.loadCampaigns(this.campaignsMeta.current_page || 1);
            } catch (error) {
                this.actionError = error.message || 'Unable to add participant.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async submitAttachCampaignVoucher() {
            if (!this.can.manageCampaigns || !this.campaignDetail?.id || this.busyKey) return;
            this.busyKey = 'campaign-voucher';
            this.clearMessages();
            try {
                const url = this.urls.campaignsAttachVoucher.replace('__ID__', this.campaignDetail.id);
                await adminHttp.post(url, cleanObject(this.campaignVoucherForm));
                this.feedback = 'Voucher attached to campaign.';
                await this.openCampaignDetail(this.campaignDetail);
                await this.loadCampaigns(this.campaignsMeta.current_page || 1);
            } catch (error) {
                this.actionError = error.message || 'Unable to attach voucher.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        // --- Shared Review & Invoice Payment Handlers ---
        async triggerReview(entity, record, action) {
            if (this.busyKey) return;
            if (['reject', 'revision', 'pause', 'cancel', 'suspend'].includes(action)) {
                this.reviewContext = { entity, record, action };
                this.reviewReason = '';
                this.showReviewModal = true;
                return;
            }
            const label = record.title || record.name || `#${record.id}`;
            const confirmed = await confirmAction({
                title: `${adminLabel(action)} ${adminLabel(entity)}`,
                message: `Confirm "${adminLabel(action)}" on ${label}?`,
                confirmLabel: adminLabel(action),
            });
            if (!confirmed) return;
            await this.executeReview(entity, record, action, '');
        },

        async confirmReviewModal() {
            if (!this.reviewContext) return;
            const { entity, record, action } = this.reviewContext;
            this.showReviewModal = false;
            await this.executeReview(entity, record, action, this.reviewReason);
        },

        async executeReview(entity, record, action, reason) {
            this.busyKey = `review-${entity}-${record.id}`;
            this.clearMessages();
            try {
                const template = entity === 'ad'
                    ? this.urls.adsReview
                    : (entity === 'sponsorship' ? this.urls.sponsorshipsReview : this.urls.campaignsReview);
                const url = template.replace('__ID__', record.id);
                await adminHttp.patch(url, cleanObject({ action, reason }));
                this.feedback = `${adminLabel(entity)} ${adminLabel(action).toLowerCase()} completed.`;
                if (entity === 'ad') await Promise.all([this.loadAds(this.adsMeta.current_page || 1), this.loadAdInvoices(1), this.loadOverview()]);
                else if (entity === 'sponsorship') await Promise.all([this.loadSponsorships(this.sponsorshipsMeta.current_page || 1), this.loadSponsorshipInvoices(1), this.loadOverview()]);
                else await Promise.all([this.loadCampaigns(this.campaignsMeta.current_page || 1), this.loadOverview()]);
            } catch (error) {
                this.actionError = error.message || `Unable to ${action} ${entity}.`;
            } finally {
                this.busyKey = null;
            }
        },

        openPayInvoiceModal(type, invoice) {
            this.clearMessages();
            this.payInvoiceContext = { type, invoice };
            this.payInvoiceForm = { payment_method: 'bank_transfer', payment_reference: '' };
            this.showPayInvoiceModal = true;
        },

        async submitPayInvoice() {
            if (!this.payInvoiceContext || this.busyKey) return;
            const { type, invoice } = this.payInvoiceContext;
            const confirmed = await confirmAction({
                title: 'Confirm Invoice Payment',
                message: `Mark invoice ${invoice.invoice_number || '#' + invoice.id} (${adminFormatMoney(invoice.amount)}) as paid? This posts accounting entries.`,
                confirmLabel: 'Mark as Paid',
            });
            if (!confirmed) return;

            this.busyKey = `pay-${type}-${invoice.id}`;
            this.clearMessages();
            try {
                const template = type === 'ad' ? this.urls.adInvoicesPay : this.urls.sponsorshipInvoicesPay;
                const url = template.replace('__ID__', invoice.id);
                await adminHttp.patch(url, cleanObject(this.payInvoiceForm));
                this.showPayInvoiceModal = false;
                this.feedback = `Invoice ${invoice.invoice_number || '#' + invoice.id} marked as paid.`;
                if (type === 'ad') await Promise.all([this.loadAdInvoices(this.adInvoicesMeta.current_page || 1), this.loadAds(1), this.loadOverview()]);
                else await Promise.all([this.loadSponsorshipInvoices(this.sponsorshipInvoicesMeta.current_page || 1), this.loadSponsorships(1), this.loadOverview()]);
            } catch (error) {
                this.actionError = error.message || 'Unable to mark invoice as paid.';
            } finally {
                this.busyKey = null;
            }
        },

        formatMoney: adminFormatMoney,
        formatDate: adminFormatDate,
        formatDateTime: adminFormatDateTime,
        statusClass: growthStatusClass,
        label: adminLabel,
    };
}

// ============================================================================
// D2. RESTAURANT BUSINESS GROWTH HUB
// ============================================================================
export function huhuRestaurantGrowth(config = {}) {
    return {
        urls: config.urls || {},
        activeTab: 'overview', // overview | advertisements | collaborations | sponsorships | campaigns
        loading: true,
        error: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        data: null,

        showAdModal: false,
        adForm: {
            name: '', advertising_package_id: '', advertising_placement_id: '', ad_type: 'banner',
            title: '', description: '', desktop_image: '', mobile_image: '', destination_url: '',
            starts_at: '', ends_at: '',
        },

        showProposalModal: false,
        proposalForm: {
            title: '', collaboration_type: 'co_marketing', description: '', business_objective: '',
            expected_benefits: '', proposed_starts_at: '', proposed_ends_at: '',
            proposed_budget: '', proposed_discount_pct: '', proposed_contribution: '',
        },

        showSponsorshipModal: false,
        sponsorshipForm: {
            sponsorship_package_id: '', title: '', sponsorship_type: 'campaign_sponsor',
            agreed_contribution: '', funding_purpose: 'customer_discounts', starts_at: '', ends_at: '',
        },

        showRespondCollabModal: false,
        respondParticipant: null,
        respondCollabForm: { invitation_status: 'accepted', feedback: '' },

        showAgreementModal: false,
        agreementVersionTarget: null,
        agreementNotes: '',

        async init() {
            const url = new URL(window.location.href);
            const tab = url.searchParams.get('tab');
            if (['overview', 'advertisements', 'collaborations', 'sponsorships', 'campaigns'].includes(tab)) {
                this.activeTab = tab;
            }
            await this.load();
        },

        switchTab(tab) {
            this.activeTab = tab;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            const url = new URL(window.location.href);
            if (tab === 'overview') url.searchParams.delete('tab');
            else url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        },

        async load() {
            this.loading = true;
            this.error = '';
            try {
                const res = await adminHttp.get(this.urls.overview);
                this.data = res?.data || {
                    advertising_packages: [],
                    advertising_placements: [],
                    advertisements: [],
                    ad_invoices: [],
                    collaboration_proposals: [],
                    collaboration_invitations: [],
                    sponsorship_packages: [],
                    sponsorships: [],
                    campaign_invitations: [],
                };
            } catch (error) {
                this.error = error.message || 'Unable to load Business Growth data.';
            } finally {
                this.loading = false;
            }
        },

        openAdModal(pkgId = null) {
            this.actionError = '';
            this.actionErrors = {};
            this.adForm = {
                name: '',
                advertising_package_id: pkgId || this.data?.advertising_packages?.[0]?.id || '',
                advertising_placement_id: this.data?.advertising_placements?.[0]?.id || '',
                ad_type: 'banner',
                title: '', description: '', desktop_image: '', mobile_image: '',
                destination_url: '', starts_at: '', ends_at: '',
            };
            this.showAdModal = true;
        },

        async submitAdvertisement() {
            if (this.busyKey) return;
            this.busyKey = 'create-ad';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            try {
                await adminHttp.post(this.urls.storeAd, cleanObject(this.adForm));
                this.showAdModal = false;
                this.feedback = 'Advertisement request submitted for admin review.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to submit advertisement.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openProposalModal() {
            this.actionError = '';
            this.actionErrors = {};
            this.proposalForm = {
                title: '', collaboration_type: 'co_marketing', description: '', business_objective: '',
                expected_benefits: '', proposed_starts_at: '', proposed_ends_at: '',
                proposed_budget: '', proposed_discount_pct: '', proposed_contribution: '',
            };
            this.showProposalModal = true;
        },

        async submitProposal() {
            if (this.busyKey) return;
            this.busyKey = 'create-proposal';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            try {
                await adminHttp.post(this.urls.storeProposal, cleanObject(this.proposalForm));
                this.showProposalModal = false;
                this.feedback = 'Collaboration proposal submitted.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to submit collaboration proposal.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openRespondCollabModal(participant, status) {
            this.actionError = '';
            this.actionErrors = {};
            this.respondParticipant = participant;
            this.respondCollabForm = { invitation_status: status, feedback: '' };
            this.showRespondCollabModal = true;
        },

        async submitRespondCollab() {
            if (!this.respondParticipant?.id || this.busyKey) return;
            this.busyKey = `respond-collab-${this.respondParticipant.id}`;
            this.feedback = '';
            this.actionError = '';
            try {
                const url = this.urls.respondInvitation.replace('__ID__', this.respondParticipant.id);
                await adminHttp.patch(url, cleanObject(this.respondCollabForm));
                this.showRespondCollabModal = false;
                this.feedback = `Collaboration invitation marked as ${adminLabel(this.respondCollabForm.invitation_status).toLowerCase()}.`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to respond to collaboration invitation.';
            } finally {
                this.busyKey = null;
            }
        },

        openAcceptAgreementModal(participant) {
            const version = participant?.collaboration?.agreement?.current_version;
            if (!version?.id) return;
            this.actionError = '';
            this.agreementVersionTarget = { participant, version };
            this.agreementNotes = '';
            this.showAgreementModal = true;
        },

        async submitAcceptAgreement() {
            const agreementId = this.agreementVersionTarget?.participant?.collaboration?.agreement?.id;
            if (!agreementId || this.busyKey) return;
            this.busyKey = `accept-agreement-${agreementId}`;
            this.feedback = '';
            this.actionError = '';
            try {
                const url = this.urls.acceptAgreement.replace('__ID__', agreementId);
                await adminHttp.post(url, cleanObject({ notes: this.agreementNotes }));
                this.showAgreementModal = false;
                this.feedback = 'Collaboration agreement accepted.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to accept collaboration agreement.';
            } finally {
                this.busyKey = null;
            }
        },

        openSponsorshipModal(pkg = null) {
            this.actionError = '';
            this.actionErrors = {};
            this.sponsorshipForm = {
                sponsorship_package_id: pkg?.id || this.data?.sponsorship_packages?.[0]?.id || '',
                title: pkg ? `${pkg.name} Sponsorship` : '',
                sponsorship_type: 'campaign_sponsor',
                agreed_contribution: pkg?.default_contribution ?? '',
                funding_purpose: 'customer_discounts',
                starts_at: '',
                ends_at: '',
            };
            this.showSponsorshipModal = true;
        },

        async submitSponsorship() {
            if (this.busyKey) return;
            this.busyKey = 'create-sponsorship';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            try {
                await adminHttp.post(this.urls.storeSponsorship, cleanObject(this.sponsorshipForm));
                this.showSponsorshipModal = false;
                this.feedback = 'Sponsorship request submitted for review.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to submit sponsorship request.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async respondCampaign(invitation, status) {
            const campaignId = invitation?.promotional_campaign_id || invitation?.campaign?.id;
            if (!campaignId || this.busyKey) return;
            const title = invitation.campaign?.name || `Campaign #${campaignId}`;
            if (!window.confirm(`${status === 'accepted' ? 'Accept' : 'Reject'} invitation for "${title}"?`)) {
                return;
            }
            this.busyKey = `campaign-${invitation.id}`;
            this.feedback = '';
            this.actionError = '';
            try {
                const url = this.urls.respondCampaign.replace('__ID__', campaignId);
                await adminHttp.patch(url, { status });
                this.feedback = `Campaign invitation ${status}.`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to respond to campaign invitation.';
            } finally {
                this.busyKey = null;
            }
        },

        formatMoney: adminFormatMoney,
        formatDate: adminFormatDate,
        formatDateTime: adminFormatDateTime,
        statusClass: growthStatusClass,
        label: adminLabel,
    };
}

// ============================================================================
// E. RESTAURANT EARNINGS & SETTLEMENT HISTORY
// ============================================================================
export function huhuRestaurantEarningsHub(config = {}) {
    return {
        earningsUrl: config.earningsUrl || '',
        settlementsUrl: config.settlementsUrl || '',

        summary: {},
        loadingSummary: true,
        summaryError: '',

        settlements: [],
        settlementsMeta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
        statusFilter: '',
        loadingSettlements: true,
        settlementsError: '',

        async init() {
            await Promise.all([
                this.loadSummary(),
                this.loadSettlements(1),
            ]);
        },

        async loadSummary() {
            this.loadingSummary = true;
            this.summaryError = '';
            try {
                const res = await adminHttp.get(this.earningsUrl);
                this.summary = res?.data || {};
            } catch (error) {
                this.summaryError = error.message || 'Unable to load earnings summary.';
            } finally {
                this.loadingSummary = false;
            }
        },

        async loadSettlements(page = 1) {
            this.loadingSettlements = true;
            this.settlementsError = '';
            try {
                const res = await adminHttp.get(this.settlementsUrl, { params: { page } });
                const parsed = extractCollection(res);
                this.settlements = parsed.items;
                this.settlementsMeta = parsed.meta;
            } catch (error) {
                this.settlementsError = error.message || 'Unable to load settlement history.';
                this.settlements = [];
            } finally {
                this.loadingSettlements = false;
            }
        },

        get filteredSettlements() {
            if (!this.statusFilter) return this.settlements;
            return this.settlements.filter((s) => String(s.status || '').toLowerCase() === this.statusFilter);
        },

        formatMoney: adminFormatMoney,
        formatDate: adminFormatDate,
        formatDateTime: adminFormatDateTime,
        statusClass: growthStatusClass,
        label: adminLabel,
    };
}
