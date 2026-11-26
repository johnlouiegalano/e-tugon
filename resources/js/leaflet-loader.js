const LEAFLET_CSS_URL = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
const LEAFLET_JS_URL = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';

export const DAHICAN_CENTER = [6.9214, 126.2540];

let leafletLoadPromise = null;

export function formatOsmUrl(lat, lng, zoom = 17) {
    const latFixed = Number(lat).toFixed(6);
    const lngFixed = Number(lng).toFixed(6);
    return `https://www.openstreetmap.org/?mlat=${latFixed}&mlon=${lngFixed}#map=${zoom}/${latFixed}/${lngFixed}`;
}

export function loadLeaflet() {
    if (typeof window === 'undefined') {
        return Promise.reject(new Error('Browser window unavailable.'));
    }

    if (window.L && typeof window.L.map === 'function') {
        return Promise.resolve(window.L);
    }

    if (navigator.onLine === false) {
        return Promise.reject(new Error('Offline: map tiles unavailable.'));
    }

    if (leafletLoadPromise) {
        return leafletLoadPromise;
    }

    leafletLoadPromise = new Promise((resolve, reject) => {
        if (!document.getElementById('etugon-leaflet-css')) {
            const link = document.createElement('link');
            link.id = 'etugon-leaflet-css';
            link.rel = 'stylesheet';
            link.href = LEAFLET_CSS_URL;
            link.crossOrigin = '';
            document.head.appendChild(link);
        }

        const existingScript = document.getElementById('etugon-leaflet-js');
        if (existingScript && window.L && typeof window.L.map === 'function') {
            resolve(window.L);
            return;
        }

        const timeoutId = window.setTimeout(() => {
            leafletLoadPromise = null;
            reject(new Error('Timed out loading interactive map library.'));
        }, 6500);

        const script = existingScript || document.createElement('script');
        script.id = 'etugon-leaflet-js';
        script.src = LEAFLET_JS_URL;
        script.async = true;
        script.crossOrigin = '';

        script.onload = () => {
            window.clearTimeout(timeoutId);
            if (window.L && typeof window.L.map === 'function') {
                resolve(window.L);
            } else {
                leafletLoadPromise = null;
                reject(new Error('Leaflet loaded without global L instance.'));
            }
        };

        script.onerror = () => {
            window.clearTimeout(timeoutId);
            leafletLoadPromise = null;
            script.remove();
            reject(new Error('Unable to load Leaflet assets.'));
        };

        if (!existingScript) {
            document.head.appendChild(script);
        }
    });

    return leafletLoadPromise;
}

if (typeof window !== 'undefined') {
    window.etugonLeaflet = {
        DAHICAN_CENTER,
        load: loadLeaflet,
        osmUrl: formatOsmUrl,
    };
}
