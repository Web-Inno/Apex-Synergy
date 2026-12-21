import './bootstrap';

import Alpine from 'alpinejs';
import { huhuAuthFlow } from './auth-flow';

window.Alpine = Alpine;
window.huhuAuthFlow = huhuAuthFlow;

Alpine.start();
