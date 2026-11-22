<?php
$pageTitle   = 'SurfCrew - Surf Lessons';
$currentPage = 'lessons.php';
$pageCss     = 'lessons.css';

// Spots for the "Surf spot" dropdowns. These spot_id values match sample_data.sql.
// Replace this array with the query SELECT spot_id, name FROM spots ORDER BY name
// once this page is connected to the database.
$spots = [
    ['spot_id' => 1, 'name' => 'Cowell Beach'],
    ['spot_id' => 2, 'name' => 'Steamer Lane'],
    ['spot_id' => 3, 'name' => 'Pleasure Point'],
];



$lessons = [
    ['title' => 'First waves at Cowell',             'instructor' => 'Jordan Lee',  
    'location' => 'Cowell Beach, Santa Cruz',       'date' => 'Nov 15, 2026', 'time' => '8:00 AM', 'duration' => '90 minutes', 'level' => 'Beginner',
    'spots_left' => 4, 'capacity' => 8, 'deadline' => 'Nov 13, 2026', 'registered' => true],
    ['title' => 'Build your turns at Pleasure Point', 'instructor' => 'Alex Morgan', 'location' => 'Pleasure Point, Santa Cruz', 
    'date' => 'Nov 22, 2026', 'time' => '7:30 AM', 'duration' => '2 hours',    'level' => 'Intermediate', 'spots_left' => 4, 'capacity' => 6,
    'deadline' => 'Nov 20, 2026', 'registered' => false],
];


$count = count($lessons);
$countLabel = $count . ($count === 1 ? ' lesson' : ' lessons');


function e($text){
    return htmlspecialchars((string)$text);

}

require __DIR__ . '/../includes/header.php'; 
?>

<section class ="lesson-page" aria-labelledby="lesson-title">
    <div class="lesson-intro">
        <div>
            <h1 id="lesson-title">Surf Lessons</h1>
            <p>Learn with local instructors. Find a lesson that suits your experience and schedule.</p>
        </div>
        <a class="btn btn-primary host-top-button" href="#host-lesson">Host a Surf Lesson</a>
    </div>

    <form class="lesson-filters" aria-label="Find surf lessons" onsubmit="return false;">
        <div class="field">
            <label for="filter-location">Location</label>
            <select id="filter-location" name="location">
                <option value="" selected>All spots</option>
                <?php foreach ($spots as $spot): ?>
                    <option value="<?= htmlspecialchars((string) $spot['spot_id']) ?>"><?= htmlspecialchars((string) $spot['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="field">
            <label for="filter-date">Date</label>
            <input id="filter-date" name="date" type="date">
        </div>

        <div class="field">
            <label for="filter-skill">Skill level</label>
            <select id="filter-skill" name="skill">
                <option value="">All levels</option>
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
            </select>
        </div>

        <div class="filter-actions">
            <button class="btn btn-secondary" type="button">Apply filters</button>
            <button class="btn btn-secondary" type="reset">Reset</button>
        </div>
    </form>

    <p class="payment-note card">Any lesson payments are arranged directly between the instructor and participants. Payments are not processed through this site.</p>

    <div class="lessons-columns">
        <section class="lessons-column" aria-labelledby="lessons-title">
            <div class="lessons-toolbar">
                <div class="lessons-heading">
                    <h2 id="lessons-title">Available Lessons</h2>
                    <div class="lessons-tab" aria-label="Lesson categories">
                        <button type="button" class="lesson-tab active" aria-pressed="true">Available</button>
                        <button type="button" class="lesson-tab" aria-pressed="false">Hosted</button>
                    </div>
                </div>
                <p class="lesson-sort"><?= e($countLabel) ?> . Soonest first</p>
            </div>

            <div class="lesson-info card">
                <h3>Before you register</h3>
                <p>Choose your skill level and contact the instructor about equipment, meeting details, and any payment arrangements.</p>
            </div>

            <?php foreach ($lessons as $lesson): ?>
                <article class="lesson-item card">
                    <h3><?= e($lesson['title']) ?></h3>
                    <p>Instructor: <?= e($lesson['instructor']) ?> . <?= e($lesson['location']) ?></p>
                    <p><?= e($lesson['date']) ?> . <?= e($lesson['time']) ?> . <?= e($lesson['duration']) ?></p>
                    <p>Skill level: <?= e($lesson['level']) ?> . <?= e($lesson['spots_left']) ?> of <?= e($lesson['capacity']) ?> Spots available</p>

                    <div class="lesson-bottom">
                        <p>Registration deadline: <?= e($lesson['deadline']) ?></p>
                        <?php if ($lesson['registered']): ?>
                         <button type="button" class="btn btn-primary registered button" disabled>Registered</button>
                        <?php else: ?>
                          <button type="button" class="btn btn-primary">Register</button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="host-panel card" id="host-lesson" aria-labelledby="host-title">
            <h2 id="host-title">Host a Surf Lesson</h2>
            <p class="verification-note">Hosting requires a verified account.</p>

            <form class="host-form" onsubmit="return false;">
                <div class="field full-width">
                    <label for="lesson-title-input">Lesson Title</label>
                    <input type="text" id="lesson-title-input" name="title" placeholder="e.g. First waves at Cowell" required>
                </div>
                <div class="field">
                    <label for="instructor-name">Instructor name</label>
                    <input type="text" id="instructor-name" name="instructor" placeholder="Your full name" required>
                </div>
                <div class="field">
                    <label for="spot_id">Surf spot</label>
                    <select id="spot_id" name="spot_id" required>
                        <option value="" disabled selected>Choose a spot</option>
                        <?php foreach ($spots as $spot): ?>
                            <option value="<?= htmlspecialchars((string) $spot['spot_id']) ?>"><?= htmlspecialchars((string) $spot['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="lesson-date">Date</label>
                    <input type="date" id="lesson-date" name="lesson-date" required>
                </div>
                <div class="field">
                    <label for="lesson-time">Start time</label>
                    <input type="time" id="lesson-time" name="start-time" required>
                </div>
                <div class="field">
                    <label for="lesson-duration">Duration</label>
                    <select id="lesson-duration" name="duration" required>
                        <option value="">Select duration</option>
                        <option value="30">30 minutes</option>
                        <option value="60">1 hour</option>
                        <option value="90">1.5 hours</option>
                        <option value="120">2 hours</option>
                    </select>
                </div>
                <div class="field">
                    <label for="lesson-skill">Skill level</label>
                    <select id="lesson-skill" name="skill" required>
                        <option value="">Select skill level</option>
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>
                <div class="field">
                    <label for="lesson-capacity">Maximum number of participants</label>
                    <input type="number" id="lesson-capacity" name="capacity" min="1" max="8" required>
                </div>
                <div class="field">
                    <label for="lesson-deadline">Registration deadline</label>
                    <input type="date" id="lesson-deadline" name="deadline" required>
                </div>
                <div class="field full-width">
                    <label for="lesson-description">Description</label>
                    <textarea id="lesson-description" name="description" rows="3" placeholder="Lesson plan, equipment needed, and meeting instructions" required></textarea>
                </div>
                <div class="full-width">
                    <button type="button" class="btn btn-primary">Create Lesson</button>
                </div>
            </form>
        </section>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
