import './bootstrap';
import './password-toggle';
import './image-cropper';
import './address-chooser';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Mapa (Leaflet + OpenStreetMap): carregado só nas telas que abrem um mapa
window.loadMap = async () => {
    const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
    return L;
};

Alpine.start();
