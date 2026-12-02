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
  var markersById = {};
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
    markersById[String(spot.spot_id)] = marker;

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

  // Highlight one card and clear the others.
  function activateCard(spotId, scroll) {
    document.querySelectorAll('.spot-card.is-active').forEach(function (card) {
      card.classList.remove('is-active');
    });
    var card = document.querySelector('.spot-card[data-spot-id="' + spotId + '"]');
    if (!card) {
      return;
    }
    card.classList.add('is-active');
    if (scroll) {
      card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }

  // Card click and keyboard share this. A spot with no pin is ignored.
  function openSpot(spotId) {
    var marker = markersById[String(spotId)];
    if (!marker) {
      return;
    }
    map.flyTo(marker.getLatLng(), 15);
    marker.openPopup();
    activateCard(spotId, false);
  }

  document.querySelectorAll('.spot-card').forEach(function (card) {
    card.setAttribute('tabindex', '0');
    card.addEventListener('click', function (event) {
      if (event.target.closest('a, button')) {
        return;
      }
      openSpot(card.dataset.spotId);
    });
    card.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' && event.key !== ' ') {
        return;
      }
      event.preventDefault();
      openSpot(card.dataset.spotId);
    });
  });

  // A pin click highlights its card and brings that card into view.
  Object.keys(markersById).forEach(function (spotId) {
    markersById[spotId].on('click', function () {
      activateCard(spotId, true);
    });
  });

  // Closing the popup clears the highlight.
  map.on('popupclose', function () {
    document.querySelectorAll('.spot-card.is-active').forEach(function (card) {
      card.classList.remove('is-active');
    });
  });

  if (bounds.length > 0) {
    map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
  }
});
