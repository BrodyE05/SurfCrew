-- SurfCrew sample data (MySQL / MariaDB).
-- Run AFTER schema.sql on a fresh database. schema.sql drops and recreates every
-- table, so run schema.sql first any time you want to reload this file.
-- IDs are written out on purpose so the pages' dropdowns match the database:
--   spot_id 1 = Cowell Beach, 2 = Steamer Lane, 3 = Pleasure Point
-- Every sample user has the password: SurfCrew123
-- (the hash below was made with PHP's password_hash, so password_verify works later).

USE surfcrew;

-- ---------------------------------------------------------------
-- users (is_verified = 1 means the user may host events)
-- ---------------------------------------------------------------
INSERT INTO users (user_id, username, display_name, email, password_hash, bio, is_verified) VALUES
  (1, 'sam_rivera',  'Sam Rivera',  'sam@example.com',   '$2y$10$rKfe17jGz0lnOulsDX9RoeGQLvjd/eJTDgkIj4S716TItBKwd4MKi', 'Weekend surfer and cleanup volunteer.', 1),
  (2, 'jordan_lee',  'Jordan Lee',  'jordan@example.com','$2y$10$rKfe17jGz0lnOulsDX9RoeGQLvjd/eJTDgkIj4S716TItBKwd4MKi', 'Surf instructor focused on first-timers.', 1),
  (3, 'alex_morgan', 'Alex Morgan', 'alex@example.com',  '$2y$10$rKfe17jGz0lnOulsDX9RoeGQLvjd/eJTDgkIj4S716TItBKwd4MKi', 'Intermediate coach who loves point breaks.', 1),
  (4, 'maya_chen',   'Maya Chen',   'maya@example.com',  '$2y$10$rKfe17jGz0lnOulsDX9RoeGQLvjd/eJTDgkIj4S716TItBKwd4MKi', 'New to surfing, learning at Cowell.', 0),
  (5, 'diego_santos','Diego Santos','diego@example.com', '$2y$10$rKfe17jGz0lnOulsDX9RoeGQLvjd/eJTDgkIj4S716TItBKwd4MKi', 'Looking for a surf crew.', 0);

-- ---------------------------------------------------------------
-- spots (same three spots and values as the Home page sample data)
-- ---------------------------------------------------------------
INSERT INTO spots (spot_id, name, city, latitude, longitude, distance_miles, wave_height, break_type, skill_level, conditions_updated_at) VALUES
  (1, 'Cowell Beach',   'Santa Cruz', 36.957500, -122.023800, 0.8, '1-2 ft', 'Gentle waves', 'Beginner',     '2026-11-21 08:00:00'),
  (2, 'Steamer Lane',   'Santa Cruz', 36.951500, -122.026700, 1.4, '4-6 ft', 'Reef break',   'Advanced',     '2026-11-21 08:00:00'),
  (3, 'Pleasure Point', 'Santa Cruz', 36.952200, -121.971800, 4.2, '3-4 ft', 'Point break',  'Intermediate', '2026-11-21 08:00:00');

-- ---------------------------------------------------------------
-- cleanups (hosts are verified users; meeting details go in description)
-- ---------------------------------------------------------------
INSERT INTO cleanups (cleanup_id, host_id, spot_id, title, event_date, start_time, duration_minutes, max_participants, registration_deadline, description) VALUES
  (1, 1, 3, 'Pleasure Point Beach Cleanup',      '2026-12-19', '09:00:00', 120, 30, '2026-12-17', 'Meet at the East Cliff stairs. Bring reusable gloves and water. Supplies are shared after registration.'),
  (2, 2, 1, 'Cowell Beach Sunrise Cleanup',      '2026-12-19', '08:00:00',  90, 25, '2026-12-17', 'Meet near the Cowell Beach lifeguard tower. Bags and grabbers provided.'),
  (3, 3, 2, 'Steamer Lane Cliffside Cleanup',    '2026-12-19', '10:00:00', 120, 20, '2026-12-17', 'Meet at the lighthouse parking area. Wear closed-toe shoes.');

-- ---------------------------------------------------------------
-- cleanup_signups
-- ---------------------------------------------------------------
INSERT INTO cleanup_signups (cleanup_id, user_id) VALUES
  (1, 4),
  (1, 5),
  (2, 4),
  (3, 5);

-- ---------------------------------------------------------------
-- lessons (spots left on the Surf Lessons cards = max_participants minus registrations)
-- ---------------------------------------------------------------
INSERT INTO lessons (lesson_id, host_id, spot_id, title, instructor_name, lesson_date, start_time, duration_minutes, skill_level, max_participants, registration_deadline, description) VALUES
  (1, 2, 1, 'First waves at Cowell',                'Jordan Lee',  '2026-12-19', '08:00:00',  90, 'Beginner',     8, '2026-12-17', 'Beginner lesson. Boards and wetsuits available. Meet at the Cowell Beach lifeguard tower.'),
  (2, 3, 3, 'Build your turns at Pleasure Point',   'Alex Morgan', '2026-12-19', '07:30:00', 120, 'Intermediate', 6, '2026-12-17', 'Work on turns and positioning. Bring your own board. Meet at the Pleasure Point access stairs.');

-- ---------------------------------------------------------------
-- lesson_registrations (lesson 1: 4 registered of 8, lesson 2: 3 registered of 6)
-- ---------------------------------------------------------------
INSERT INTO lesson_registrations (lesson_id, user_id) VALUES
  (1, 1),
  (1, 3),
  (1, 4),
  (1, 5),
  (2, 1),
  (2, 2),
  (2, 4);

-- ---------------------------------------------------------------
-- categories
-- ---------------------------------------------------------------
INSERT INTO categories (category_id, name) VALUES
  (1, 'General Discussion'),
  (2, 'Surf Conditions'),
  (3, 'Local Knowledge'),
  (4, 'Crew Recruitment');

-- ---------------------------------------------------------------
-- posts
-- ---------------------------------------------------------------
INSERT INTO posts (post_id, category_id, author_id, title, body) VALUES
  (1, 1, 1, 'Welcome to SurfCrew',               'Introduce yourself and tell us which spot you surf most.'),
  (2, 2, 3, 'Steamer Lane report this morning',  'Clean 4-6 ft sets with light offshore wind. Crowded by 8 AM.'),
  (3, 3, 2, 'Parking near Cowell Beach',         'Street parking fills up by 9 AM on weekends. Arrive early or use the lot on West Cliff.'),
  (4, 4, 5, 'Looking for a Sunday morning crew', 'Intermediate surfer looking for people to paddle out with on Sundays.');

-- ---------------------------------------------------------------
-- comments
-- ---------------------------------------------------------------
INSERT INTO comments (post_id, author_id, body) VALUES
  (1, 4, 'Hi everyone, I am new and learning at Cowell Beach.'),
  (1, 2, 'Welcome Maya! Come to the next beginner lesson.'),
  (2, 1, 'Thanks for the report, heading out now.'),
  (3, 4, 'Good tip, I will get there early next time.'),
  (4, 3, 'I am usually at Pleasure Point on Sundays. Join us.');