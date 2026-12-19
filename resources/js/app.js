import { initUi } from './modules/ui.js';
import { initLeafletMaps } from './modules/leaflet.js';
import { initTripMap } from './modules/trip-map.js';
import { initPlannerForm } from './modules/planner.js';
import { initTranslate } from './modules/translate.js';
import { initAccountMenu } from './modules/account-menu.js';

const boot = () => {
    initUi();
    initLeafletMaps();
    initTripMap();
    initPlannerForm();
    initTranslate();
    initAccountMenu();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
