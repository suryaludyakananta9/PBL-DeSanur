import './bootstrap';
import { initUi } from './modules/ui.js';
import { initLeafletMaps } from './modules/leaflet.js';
import { initTripMap } from './modules/trip-map.js';
import { initPlannerForm } from './modules/planner.js';

const boot = () => {
    initUi();
    initLeafletMaps();
    initTripMap();
    initPlannerForm();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
