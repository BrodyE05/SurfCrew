// Run after the browser has built #map.
document.addEventListener('DOMContentLoaded', function () {
  // Empty map centered on Santa Cruz. No spot markers in this step.
  var map = L.map('map').setView([36.9741, -122.0308], 12);

  // OpenStreetMap tile pictures. The attribution line is required.
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);
});
