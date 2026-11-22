-- SurfCrew test queries (MySQL / MariaDB).
-- Run AFTER schema.sql and sample_data.sql. Run the blocks one at a time and
-- take a screenshot of each result for the report. The test rows created in the
-- INSERT section are removed again in the DELETE section, and the UPDATE section
-- restores the spot it changes, so the sample data ends up unchanged.

USE surfcrew;

-- INSERT (tested on users, cleanup_signups, posts, and comments)


-- 1. Add a new test user (table: users)
INSERT INTO users (username, display_name, email, password_hash)
VALUES ('test_surfer', 'Test Surfer', 'test@example.com', 'test-hash');
SELECT user_id, username, display_name, is_verified FROM users WHERE username = 'test_surfer';

-- 2. Sign the test user up for cleanup 1 (table: cleanup_signups)
INSERT INTO cleanup_signups (cleanup_id, user_id)
VALUES (1, (SELECT user_id FROM users WHERE username = 'test_surfer'));
SELECT * FROM cleanup_signups WHERE cleanup_id = 1;

-- 3. Add a test post and a comment on it (tables: posts, comments)
INSERT INTO posts (category_id, author_id, title, body)
VALUES (1, (SELECT user_id FROM users WHERE username = 'test_surfer'), 'Test post', 'This post is only for testing.');
INSERT INTO comments (post_id, author_id, body)
VALUES ((SELECT post_id FROM posts WHERE title = 'Test post'),
        (SELECT user_id FROM users WHERE username = 'test_surfer'),
        'Test comment.');
SELECT post_id, title FROM posts WHERE title = 'Test post';

-- SELECT

-- 4. JOIN: each cleanup with its spot and host (tables: cleanups, spots, users)
SELECT c.cleanup_id, c.title, s.name AS spot, u.display_name AS host, c.event_date
FROM cleanups c
JOIN spots s ON s.spot_id = c.spot_id
JOIN users u ON u.user_id = c.host_id
ORDER BY c.event_date;

-- 5. COUNT: signups per cleanup and spots left (tables: cleanups, cleanup_signups)
SELECT c.title, COUNT(cs.signup_id) AS signed_up, c.max_participants - COUNT(cs.signup_id) AS spots_left
FROM cleanups c
LEFT JOIN cleanup_signups cs ON cs.cleanup_id = c.cleanup_id
GROUP BY c.cleanup_id, c.title, c.max_participants;

-- 6. COUNT: registrations per lesson with spot name (tables: lessons, lesson_registrations, spots)
SELECT l.title, s.name AS spot, COUNT(r.registration_id) AS registered, l.max_participants
FROM lessons l
JOIN spots s ON s.spot_id = l.spot_id
LEFT JOIN lesson_registrations r ON r.lesson_id = l.lesson_id
GROUP BY l.lesson_id, l.title, s.name, l.max_participants;

-- 7. Filter and order: spots matching a search, nearest first (table: spots)
SELECT name, city, distance_miles, wave_height, skill_level
FROM spots
WHERE name LIKE '%Beach%' OR city LIKE '%Beach%'
ORDER BY distance_miles;

-- UPDATE (tested on users and spots; take a screenshot before and after)

-- 8. Verify the test user so they can host (table: users)
SELECT username, is_verified FROM users WHERE username = 'test_surfer';   -- before
UPDATE users SET is_verified = 1 WHERE username = 'test_surfer';
SELECT username, is_verified FROM users WHERE username = 'test_surfer';   -- after

-- 9. New surf conditions for Cowell Beach (table: spots)
SELECT spot_id, name, wave_height, conditions_updated_at FROM spots WHERE spot_id = 1;   -- before
UPDATE spots SET wave_height = '2-3 ft', conditions_updated_at = NOW() WHERE spot_id = 1;
SELECT spot_id, name, wave_height, conditions_updated_at FROM spots WHERE spot_id = 1;   -- after

-- Put the spot back the way the sample data has it
UPDATE spots SET wave_height = '1-2 ft', conditions_updated_at = '2026-11-21 08:00:00' WHERE spot_id = 1;

-- DELETE (tested on posts and users; ON DELETE CASCADE removes child rows)

-- 10. Delete the test post; its comment is removed by ON DELETE CASCADE (tables: posts, comments)
SELECT COUNT(*) AS test_comments_before FROM comments WHERE body = 'Test comment.';   -- 1
DELETE FROM posts WHERE title = 'Test post';
SELECT COUNT(*) AS test_comments_after FROM comments WHERE body = 'Test comment.';    -- 0

-- 11. Delete the test user; the user's cleanup signup is removed by ON DELETE CASCADE (tables: users, cleanup_signups)
SELECT COUNT(*) AS signups_before FROM cleanup_signups WHERE cleanup_id = 1;           -- 3
DELETE FROM users WHERE username = 'test_surfer';
SELECT COUNT(*) AS signups_after FROM cleanup_signups WHERE cleanup_id = 1;            -- 2

-- 12. Final check: sample data is back to its original counts
SELECT (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM posts) AS posts,
       (SELECT COUNT(*) FROM comments) AS comments, (SELECT COUNT(*) FROM cleanup_signups) AS cleanup_signups;
-- expected: 5, 4, 5, 4