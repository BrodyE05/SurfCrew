<?php
$pageTitle   = 'SurfCrew - Home';
$currentPage = 'home.php';
$pageCss     = 'home.css';
// ---------- 2. Where the spots come from ----------
// DATABASE PLAN:
//
//   Step 1. Connect once, near the top of the page. The connection code
//           lives in ONE shared file (a db helper that reads your config
//           file) so every page reuses it:
//               require __DIR__ . '/../includes/db.php';   // gives us $pdo
//
//   Step 2. Replace the hard-coded array below with a query.
//
//   Step 3. Delete the foreach/stripos filter and the usort in section 4,
//           because MySQL does the filtering and sorting for us.
// UNTIL THEN: a plain PHP array of arrays. Each inner array is ONE surf spot.
// lat / lng are approximate coordinates for the future map markers.
$spots = [
    ['name' => 'Cowell Beach',   'city' => 'Santa Cruz', 'distance' => 0.8, 'wave_height' => '1–2 ft', 'break_type' => 'Gentle waves', 'level' => 'Beginner friendly', 'lat' => 36.9575, 'lng' => -122.0238],
    ['name' => 'Steamer Lane',   'city' => 'Santa Cruz', 'distance' => 1.4, 'wave_height' => '4–6 ft', 'break_type' => 'Reef break',   'level' => 'Advanced',          'lat' => 36.9515, 'lng' => -122.0267],
    ['name' => 'Pleasure Point', 'city' => 'Santa Cruz', 'distance' => 4.2, 'wave_height' => '3–4 ft', 'break_type' => 'Point break',  'level' => 'Intermediate',      'lat' => 36.9522, 'lng' => -121.9718],
];


// ---------- 3. Read the search ----------
// The search form (further down) uses method="get", so whatever the user
// typed arrives in $_GET['q']. `?? ''` means "use an empty string if
// nothing was sent", and trim() removes spaces from both ends.
$query = trim($_GET['q'] ?? '');

// "Use my location" is faked for this demo: it simply searches Santa Cruz,
// but leaves the box empty so the grey placeholder still shows.
// isset() is true when the "use_location" button was the one that was clicked.
$searchText = $query;
if (isset($_GET['use_location'])) {
    $searchText = 'Santa Cruz, CA';
}

// Remove a trailing ", CA" so "Santa Cruz, CA" still matches the city "Santa Cruz".
// (preg_replace is a find-and-replace using a pattern.)
$needle = trim(preg_replace('/,\s*[A-Za-z]{2}$/', '', $searchText));


// ---------- 4. Filter and sort ----------
// (Temporary: this whole section goes away once the SQL query above is used.)
$results = [];
foreach ($spots as $spot) {
    // stripos() is a case-insensitive "contains". It returns false when
    // the text is NOT found, which is why we compare with !== false.
    $haystack = $spot['name'] . ' ' . $spot['city'];
    if ($needle === '' || stripos($haystack, $needle) !== false) {
        $results[] = $spot;   // keep this spot
    }
}

// Sort nearest first. The <=> operator compares two numbers for usort().
usort($results, fn($a, $b) => $a['distance'] <=> $b['distance']);

$count = count($results);


// ---------- 5. Text labels that depend on the results ----------
// Title above the map, for example "Santa Cruz coast".
$mapTitle = $count > 0 ? $results[0]['city'] . ' coast' : 'Surf spots';

// Small key text above the map, for example "1–3 = nearby spots".
if ($count > 1) {
    $mapKey = "1–{$count} = nearby spots";
} elseif ($count === 1) {
    $mapKey = '1 = nearby spot';
} else {
    $mapKey = 'No spots to show';
}

// "3 results" or "1 result".
$countLabel = $count . ($count === 1 ? ' result' : ' results');


// ---------- 6. Start the page ----------
// header.php prints <head>, the nav bar, and opens <main>.
require __DIR__ . '/../includes/header.php';
?>

<!-- Everything on the page sits inside .home so the whole page can share
     one vertical spacing rule (see home.css). -->
<div class="home">

    <!-- A. PAGE HEADING  -->
    <div class="page-heading">
        <h1>Homepage / Surf Spot Discovery</h1>
        <p class="subtitle">Welcome to SurfCrew. Find a local break, meet other surfers, and care for our coast.</p>
    </div>


    <!--  B. SEARCH  -->
    <!-- method="get" puts the search text in the URL (?q=cowell), which PHP reads
         as $_GET['q']. action="home.php" sends the form back to this same page.
         The <label for="q"> is tied to the input with id="q", so clicking the
         label focuses the box (it also helps screen readers).
         value="..." puts the typed text back in the box after searching.
         htmlspecialchars() makes sure odd characters can't break the page. -->
    <form class="spot-search" method="get" action="home.php">
        <div class="field">
            <label for="q">Search surf spots by name or location</label>
            <input type="text" id="q" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Santa Cruz, CA">
        </div>
        <!-- Two submit buttons. The second has a name, so PHP can tell which was clicked. -->
        <button type="submit" class="btn btn-primary">Search spots</button>
        <button type="submit" name="use_location" value="1" class="btn btn-secondary">Use my location</button>
    </form>


    <!-- C. MAP + NEARBY SPOTS (two columns)  -->
    <!-- A <div> (not <section>) because this block has no single heading of its
         own; the W3C validator warns when a <section> has no heading. -->
    <div class="map-and-spots">

        <!-- C1. Map card (left column) -->
        <div class="map-card">
            <div class="map-heading">
                <h2><?= htmlspecialchars($mapTitle) ?></h2>
                <span class="map-key"><?= htmlspecialchars($mapKey) ?></span>
            </div>
            <!-- MAP SPACE: JavaScript will draw the Leaflet map inside this box
                 later. Keep id="map" exactly, because the script will look for it.
                 It needs a fixed height in home.css or the map will be invisible.
                 The text inside is only a placeholder; Leaflet replaces it. -->
            <div id="map">
                <p class="map-placeholder">Map coming soon</p>
            </div>
        </div>

        <!-- C2. Nearby spots list (right column) -->
        <div class="spot-list">
            <div class="list-heading">
                <h2>Nearby surf spots</h2>
                <span class="result-count"><?= $countLabel ?></span>
            </div>

            <?php if ($count === 0): ?>
                <!-- Shown only when the search matched nothing. -->
                <p class="empty">No surf spots found. Try "Santa Cruz".</p>
            <?php endif; ?>

            <?php foreach ($results as $i => $spot): ?>
                <!-- Everything between foreach and endforeach repeats once per spot.
                     $i starts at 0, so $i + 1 gives the card numbers 1, 2, 3, which
                     match the numbers on the map markers. number_format(x, 1) shows
                     one decimal place (0.8). -->
                <article class="card spot-card">
                    <h3><?= $i + 1 ?>. <?= htmlspecialchars($spot['name']) ?></h3>
                    <p><?= htmlspecialchars($spot['city']) ?> · <?= number_format($spot['distance'], 1) ?> miles away</p>
                    <p><?= htmlspecialchars($spot['wave_height']) ?> · <?= htmlspecialchars($spot['break_type']) ?> · <?= htmlspecialchars($spot['level']) ?></p>
                </article>
            <?php endforeach; ?>

            <p class="note">Example conditions · Updated Nov 5, 2026, 7:00 AM</p>
        </div>
    </div><!-- end .map-and-spots -->


    <!-- D. MORE WAYS TO GET INVOLVED  -->
    <!-- Three cards in a row. Each link goes to a page in this same folder. -->
    <section class="get-involved">
        <h2>More ways to get involved</h2>
        <div class="involved-grid">

            <div class="card involved-card">
                <h3>Beach cleanups</h3>
                <p>Join a local cleanup and help keep our beaches healthy.</p>
                <a class="btn btn-secondary" href="cleanups.php">Explore cleanups</a>
            </div>

            <div class="card involved-card">
                <h3>Surf lessons</h3>
                <p>Find a local instructor and build your skills in the water.</p>
                <a class="btn btn-secondary" href="lessons.php">Explore lessons</a>
            </div>

            <div class="card involved-card">
                <h3>Community discussions</h3>
                <p>Share surf conditions, ask questions, and plan a meetup.</p>
                <a class="btn btn-secondary" href="community.php">Explore discussions</a>
            </div>

        </div>
    </section>

</div><!-- end .home -->


<!-- JAVASCRIPT GOES HERE (LATER) -->
<!-- PLAN FOR THE MAP (NOT IMPLEMENTED YET - these are notes):
       1. Add Leaflet's stylesheet. Its <link> belongs in <head>, so the clean
          way is to add an optional $extraHead (or $pageJs) variable to
          includes/header.php and set it at the top of this file.
       2. Put the code in a file such as js/home.js and load it with
          <script src="../js/home.js"></script> right here, before the footer.
          Leaflet's script (from unpkg) must load BEFORE your file.
       3. Hand the spots to JavaScript from PHP with
          json_encode($results, JSON_HEX_TAG | JSON_HEX_AMP), for example in
          a data attribute on #map, so the map and the cards always match.
       4. Then: L.map('map'), a tile layer, one numbered marker per spot, and
          clicking a marker or a card adds the "is-active" class to its card.
       A <script> tag is not needed in this file until you do these steps. -->

<?php
// ---------- 7. End the page ----------
// footer.php closes </main>, </body>, </html>.
require __DIR__ . '/../includes/footer.php';
