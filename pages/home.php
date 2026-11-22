<?php
$pageTitle   = 'SurfCrew - Home';
$currentPage = 'home.php';
$pageCss     = 'home.css';
// ---------- 2. Connect to the database ----------
// includes/db.php reads config/config.php, opens one PDO connection, and
// gives us the variable $pdo. Every page reuses this one file.
require __DIR__ . '/../includes/db.php';   // gives us $pdo


// ---------- 3. Read the search ----------
// The search form (further down) uses method="get", so whatever the user
// typed arrives in $_GET['q']. `?? ''` means "use an empty string if
// nothing was sent", and trim() removes spaces from both ends.
$rawQ  = $_GET['q'] ?? '';
$query = is_string($rawQ) ? trim($rawQ) : '';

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
// MySQL now does the filtering and the sorting for us:
//   - WHERE ... LIKE ?  keeps only spots whose "name city" contains the search text.
//     The ? is a placeholder. The real value is sent separately in execute(),
//     which keeps typed text from being treated as SQL (prevents SQL injection).
//     '%' wildcards mean "anything before and after"; an empty search becomes
//     '%%', which matches every spot.
//   - ORDER BY distance_miles  sorts nearest first.
//   - "AS distance", "AS level", etc. rename columns so the cards below can
//     keep using the same names.
$sql = "SELECT spot_id, name, city,
               distance_miles AS distance, wave_height, break_type,
               skill_level AS level, latitude AS lat, longitude AS lng,
               conditions_updated_at
        FROM spots
        WHERE CONCAT(name, ' ', city) LIKE ?
        ORDER BY distance_miles";
$stmt = $pdo->prepare($sql);
$stmt->execute(['%' . $needle . '%']);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
// Small note under the list. Shows the newest "conditions updated" time among
// the spots on screen, for example "Nov 21, 2026, 8:00 AM". Dates from MySQL
// look like "2026-11-21 08:00:00", so max() picks the latest one, and
// strtotime() + date() turn it into a friendly format.
$noteText = 'Example conditions';
if ($count > 0) {
    $newest   = max(array_column($results, 'conditions_updated_at'));
    $noteText .= ' · Updated ' . date('M j, Y, g:i A', strtotime($newest));
}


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

            <p class="note"><?= htmlspecialchars($noteText) ?></p>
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
