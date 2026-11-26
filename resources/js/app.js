

import Alpine from 'alpinejs';
import { initPhilippineMobileInputs } from './ph-mobile';
import './leaflet-loader';

window.Alpine = Alpine;

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPhilippineMobileInputs);
} else {
    initPhilippineMobileInputs();
}
