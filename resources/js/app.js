import './bootstrap';

import Alpine from 'alpinejs';
import { huhuAuthFlow } from './auth-flow';
import { apexRealtime } from './realtime';

window.Alpine = Alpine;
window.huhuAuthFlow = huhuAuthFlow;
window.apexRealtime = apexRealtime;

Alpine.start();
