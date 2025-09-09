// public/assets/js/geocoder.js
// Peta Leaflet utk halaman Spot (create & edit). Stabil + icon kategori + auto deskripsi.

const DEFAULT_CENTER = [-2.91824, 115.400696]; // Kalsel
const ALWAYS_OVERWRITE_DESC = false; // true = selalu timpa textarea Deskripsi

// ——— helper icon (cache) ———
const DEFAULT_MARKER_ICON =
    "https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png";
const DEFAULT_SHADOW =
    "https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png";

const __iconCache = new Map();
function makeIcon(url) {
    const key = url && String(url).trim() ? url : "default";
    if (__iconCache.has(key)) return __iconCache.get(key);

    const ic =
        key !== "default"
            ? L.icon({
                  iconUrl: url,
                  iconSize: [42, 42],
                  iconAnchor: [16, 42],
                  popupAnchor: [0, -36],
              })
            : L.icon({
                  iconUrl: DEFAULT_MARKER_ICON,
                  shadowUrl: DEFAULT_SHADOW,
                  iconSize: [25, 41],
                  iconAnchor: [12, 41],
                  popupAnchor: [1, -34],
                  shadowSize: [41, 41],
              });

    __iconCache.set(key, ic);
    return ic;
}

// Ambil URL icon kategori terpilih:
// 1) dari window.CATEGORY_ICON_MAP (disuntik dari Blade)
// 2) fallback ke data-icon pada <option> (jika ada)
function selectedCategoryIconUrl() {
    const sel = document.querySelector('[name="category_id"]');
    if (!sel) return null;

    // 1) Map global
    const iconMap = window.CATEGORY_ICON_MAP || null;
    if (iconMap) {
        const id = sel.value ? String(sel.value) : null;
        const url = id ? iconMap[id] : null;
        if (url && String(url).trim()) return url;
    }
    // 2) Fallback dari data-icon
    const opt = sel.selectedOptions && sel.selectedOptions[0];
    const url2 = opt && opt.dataset ? opt.dataset.icon : null;
    return url2 && String(url2).trim() ? url2 : null;
}

async function reverseGeocode(lat, lng) {
    try {
        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`;
        const res = await fetch(url, { headers: { "Accept-Language": "id" } });
        if (!res.ok) return null;
        const data = await res.json();
        return data.display_name || null;
    } catch {
        return null;
    }
}

function createSpot() {
    const mapEl = document.getElementById("map");
    if (!mapEl || typeof L === "undefined") return; // Leaflet JS belum dimuat

    // 1) Inisialisasi peta
    const map = L.map(mapEl).setView(DEFAULT_CENTER, 8);
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution:
            '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    // 2) Ambil elemen form
    const latInput =
        document.getElementById("lat") ||
        document.querySelector('[name="lat"],[name="latitude"]');
    const lngInput =
        document.getElementById("lng") ||
        document.querySelector('[name="lng"],[name="long"],[name="longitude"]');
    const descInput =
        document.getElementById("description") ||
        document.querySelector('[name="description"],[name="deskripsi"]');
    const categorySelect = document.querySelector('[name="category_id"]');

    // flag autofill agar klik berikutnya boleh menimpa hasil auto
    if (descInput) {
        descInput.dataset.autofilled = "";
        descInput.addEventListener("input", () => {
            descInput.dataset.autofilled = "";
        });
    }

    let currentMarker = null;

    function setInputs(lat, lng) {
        if (latInput) latInput.value = Number(lat).toFixed(6);
        if (lngInput) lngInput.value = Number(lng).toFixed(6);
    }

    async function maybeFillDesc(lat, lng) {
        if (!descInput) return;
        const allowOverwrite =
            ALWAYS_OVERWRITE_DESC ||
            !descInput.value?.trim() ||
            descInput.dataset.autofilled === "1";
        if (!allowOverwrite) return;

        const addr = await reverseGeocode(lat, lng);
        if (addr) {
            descInput.value = addr;
            descInput.dataset.autofilled = "1";
        }
    }

    function placeOrMove(lat, lng) {
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const icon = makeIcon(selectedCategoryIconUrl());

        if (!currentMarker) {
            currentMarker = L.marker([lat, lng], {
                draggable: true,
                icon,
            }).addTo(map);
            currentMarker.on("dragend", (e) => {
                const { lat, lng } = e.target.getLatLng();
                setInputs(lat, lng);
                maybeFillDesc(lat, lng);
            });
        } else {
            currentMarker.setLatLng([lat, lng]).setIcon(icon);
        }

        setInputs(lat, lng);
        if ((map.getZoom() || 0) < 12) map.setView([lat, lng], 12);
        maybeFillDesc(lat, lng);
    }

    // 3) Marker awal jika ada koordinat preset (halaman edit share fungsi ini juga)
    const initLat = parseFloat(latInput?.value);
    const initLng = parseFloat(lngInput?.value);
    const hasInit =
        Number.isFinite(initLat) &&
        Number.isFinite(initLng) &&
        initLat >= -90 &&
        initLat <= 90 &&
        initLng >= -180 &&
        initLng <= 180;

    if (hasInit) {
        placeOrMove(initLat, initLng);
    }

    // 4) Klik peta
    map.on("click", (e) => {
        const { lat, lng } = e.latlng;
        placeOrMove(lat, lng);
    });

    // 5) Ubah manual input lat/lng
    function syncFromInputs() {
        const la = parseFloat(latInput?.value);
        const lo = parseFloat(lngInput?.value);
        if (
            Number.isFinite(la) &&
            Number.isFinite(lo) &&
            la >= -90 &&
            la <= 90 &&
            lo >= -180 &&
            lo <= 180
        ) {
            placeOrMove(la, lo);
        }
    }
    ["input", "change"].forEach((ev) => {
        latInput?.addEventListener(ev, syncFromInputs);
        lngInput?.addEventListener(ev, syncFromInputs);
    });

    // 6) Saat kategori berubah, ganti icon marker
    categorySelect?.addEventListener("change", () => {
        if (!currentMarker) return;
        currentMarker.setIcon(makeIcon(selectedCategoryIconUrl()));
    });
}

// Untuk kompatibilitas edit, panggil fungsi yang sama
function updateSpot() {
    createSpot();
}

// Ekspor ke global
window.createSpot = createSpot;
window.updateSpot = updateSpot;
