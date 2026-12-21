import './bootstrap';

import Alpine from 'alpinejs';
import { huhuAuthFlow } from './auth-flow';
import { huHuAuth } from './huhu-auth';
import { apexRealtime } from './realtime';

window.Alpine = Alpine;
window.huhuAuthFlow = huhuAuthFlow;
window.HuHuAuth = huHuAuth;
window.apexRealtime = apexRealtime;
import {
    huhuFeaturedRestaurants,
    huhuPublicStats,
    huhuRestaurantDetail,
    huhuRestaurantDirectory,
} from './public-restaurants';

window.Alpine = Alpine;
window.huhuAuthFlow = huhuAuthFlow;
window.huhuFeaturedRestaurants = huhuFeaturedRestaurants;
window.huhuRestaurantDirectory = huhuRestaurantDirectory;
window.huhuRestaurantDetail = huhuRestaurantDetail;
window.huhuPublicStats = huhuPublicStats;

Alpine.start();
