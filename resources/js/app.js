

import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import { initPhilippineMobileInputs } from './ph-mobile';
import './leaflet-loader';

window.renderEtugonQr = async (canvasEl, text, options = {}) => {
    if (!canvasEl || typeof text !== 'string' || text.trim() === '') {
        return;
    }

    await QRCode.toCanvas(canvasEl, text.trim(), {
        width: 240,
        margin: 2,
        errorCorrectionLevel: 'H',
        color: {
            dark: '#1A2F65',
            light: '#FFFFFF',
        },
        ...options,
    });
};

window.Alpine = Alpine;

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPhilippineMobileInputs);
} else {
    initPhilippineMobileInputs();
}
