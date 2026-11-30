const productGrid = document.getElementById("product-grid");
const previousPackageButton = document.getElementById("previous-package");
const nextPackageButton = document.getElementById("next-package");

if (productGrid && previousPackageButton && nextPackageButton) {
    function updatePackageNavigation() {
        const maxScrollLeft = productGrid.scrollWidth - productGrid.clientWidth;
        previousPackageButton.disabled = productGrid.scrollLeft <= 1;
        nextPackageButton.disabled = productGrid.scrollLeft >= maxScrollLeft - 1;
    }

    previousPackageButton.addEventListener("click", () => {
        productGrid.scrollBy({ left: -productGrid.clientWidth, behavior: "smooth" });
    });
    nextPackageButton.addEventListener("click", () => {
        productGrid.scrollBy({ left: productGrid.clientWidth, behavior: "smooth" });
    });
    productGrid.addEventListener("scroll", updatePackageNavigation, { passive: true });
    window.addEventListener("resize", updatePackageNavigation);
    updatePackageNavigation();
}

const mapElement = document.getElementById("location-map");
const mapFallback = document.getElementById("map-fallback");

if (mapElement && mapFallback && window.L) {
    const mapCenter = [
        Number(mapElement.dataset.latitude),
        Number(mapElement.dataset.longitude)
    ];

    if (mapCenter.every(Number.isFinite)) {
        const locationMap = L.map(mapElement).setView(mapCenter, 16);
        const locationTiles = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
        }).addTo(locationMap);
        const locationIcon = L.divIcon({
            className: "map-marker-shell",
            html: '<span class="map-marker" aria-hidden="true"><svg viewBox="0 0 24 30" fill="none"><path d="M12 29S2.5 18.5 2.5 11.5a9.5 9.5 0 1 1 19 0C21.5 18.5 12 29 12 29Z" fill="currentColor" stroke="white" stroke-width="1.5"/><circle cx="12" cy="11.5" r="3" fill="white"/></svg></span>',
            iconSize: [34, 42],
            iconAnchor: [17, 42]
        });

        L.marker(mapCenter, { icon: locationIcon, title: "Gemilang CCTV Magelang" })
            .addTo(locationMap)
            .bindPopup("<strong>Gemilang CCTV Magelang</strong>");
        locationTiles.once("load", () => {
            mapFallback.hidden = true;
        });
    }
}
