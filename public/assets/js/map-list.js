const map = L.map("map").setView([-2.964756, 115.395508], 9);
L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution:
        '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>',
}).addTo(map);

// cluster group
const clusters = L.markerClusterGroup({
    showCoverageOnHover: false,
    disableClusteringAtZoom: 16,
    maxClusterRadius: 60,
});

const iconCache = new Map();
function makeIcon(url, big = true) {
    const key = `${url || "default"}|${big}`;
    if (iconCache.has(key)) return iconCache.get(key);
    const ic = url
        ? L.icon({
              iconUrl: url,
              iconSize: big ? [42, 42] : [28, 28],
              iconAnchor: [16, 32],
              popupAnchor: [0, -28],
          })
        : L.icon({
              iconUrl:
                  "https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png",
              shadowUrl:
                  "https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png",
              iconSize: [25, 41],
              iconAnchor: [12, 41],
              popupAnchor: [1, -34],
              shadowSize: [41, 41],
          });
    iconCache.set(key, ic);
    return ic;
}

axios.get("/api/v1/spot").then(({ data }) => {
    const items = data?.data || [];
    items.forEach((item) => {
        const lat = parseFloat(item.lat ?? item.latitude);
        const lng = parseFloat(item.lng ?? item.long ?? item.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const catIconUrl =
            item?.category?.icon_url ?? item?.category?.icon ?? null;
        const icon = makeIcon(catIconUrl, true);

        const marker = L.marker([lat, lng], { title: item.name, icon })
            .bindPopup(`
        <div style="min-width:180px">
          <strong>${item.name ?? "Tanpa nama"}</strong><br>
          <small>${item?.category?.name ?? "-"}</small>
        </div>
      `);

        clusters.addLayer(marker);
    });

    map.addLayer(clusters);
    if (clusters.getLayers().length)
        map.fitBounds(clusters.getBounds().pad(0.1));
});
