import './bootstrap';

import Alpine from 'alpinejs';
import { huhuAuthFlow } from './auth-flow';
import { huHuAuth } from './huhu-auth';
import { apexRealtime } from './realtime';
import { huhuRestaurantVouchers } from './restaurant-vouchers';
import {
    createOrderTrackingMapController,
    huhuAdminDeliveryMap,
    huhuMapPicker,
    huhuRiderTracker,
} from './maps';

window.Alpine = Alpine;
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

window.Alpine = Alpine;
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
Alpine.start();
mountGlobalCursorTrail();
