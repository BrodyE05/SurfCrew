// Run after the browser has built #map.
document.addEventListener('DOMContentLoaded', function () {
  // Default view, used only when the search returns no mappable spots.
  var map = L.map('map').setView([36.9741, -122.0308], 12);

  // OpenStreetMap tile pictures. The attribution line is required.
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);

  // Same list as the cards, nearest first. An empty search result is [].
  var spots = JSON.parse(document.getElementById('map').dataset.spots);
  var bounds = [];

  spots.forEach(function (spot, i) {
    if (spot.lat === null || spot.lat === undefined || spot.lat === '' ||
        spot.lng === null || spot.lng === undefined || spot.lng === '') {
      return;
    }
    var lat = Number(spot.lat);
    var lng = Number(spot.lng);
    if (Number.isNaN(lat) || Number.isNaN(lng)) {
      return;
    }

    // Pin number matches the card heading: loop index plus 1.
    var marker = L.marker([lat, lng], {
      icon: L.divIcon({
        className: 'spot-marker',
        html: String(i + 1),
        iconSize: [32, 32],
        iconAnchor: [16, 16]
      })
    }).addTo(map);
    marker.spotId = spot.spot_id;

    // Popup text is set with textContent so a spot name cannot inject HTML.
    var popup = document.createElement('div');
    var name = document.createElement('strong');
    name.textContent = spot.name;
    popup.appendChild(name);
    ['city', 'wave_height', 'break_type', 'level'].forEach(function (key) {
      var line = document.createElement('div');
      line.textContent = spot[key];
      popup.appendChild(line);
    });
    marker.bindPopup(popup);
    bounds.push([lat, lng]);
  });

  if (bounds.length > 0) {
    map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
  }
});
