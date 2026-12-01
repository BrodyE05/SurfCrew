# SurfCrew

SurfCrew is a website for finding surf spots, surf lessons, beach cleanups, and a surf community. Visitors can browse as guests. Logged-in users can register for lessons and cleanups, host events, post in the community, and edit their profile.

**Tech stack:** PHP 8, MySQL/MariaDB (XAMPP), HTML, CSS, vanilla JavaScript, Leaflet 1.9.4 with OpenStreetMap tiles (loaded from a CDN, no API key).

## Pages

| Page | File |
|---|---|
| Home (spot search and map) | `pages/home.php` |
| Beach Cleanups | `pages/cleanups.php` |
| Surf Lessons | `pages/lessons.php` |
| Community | `pages/community.php` |
| My Account | `pages/account.php` |

## Requirements

- XAMPP with MySQL (MariaDB) and PHP 8 or newer
- PHP's `pdo_mysql` extension enabled in `php.ini` (it is on by default in XAMPP)
- A web browser
- An internet connection (the map library and map tiles load from the internet)

## 1. Get the project

```powershell
cd C:\xampp\htdocs
git clone https://github.com/BrodyE05/SurfCrew.git SurfCrew
cd SurfCrew
```

If you already have the folder, run `git pull` instead.

## 2. Start MySQL

Open the XAMPP Control Panel and click **Start** next to **MySQL**. It should turn green. Apache is only needed if you open the site through XAMPP (see step 5, option B).

## 3. Load the database

`schema.sql` creates the `surfcrew` database for you and drops and recreates every table, so you can re-run it any time to start fresh.

1. Go to `http://localhost/phpmyadmin` (this needs Apache running too) and click the **SQL** tab with no database selected. If you prefer not to run Apache, use the command line in the next section.
2. Open `database/schema.sql` in a text editor, copy everything, paste it into the SQL box, and click **Go**.
3. Open `database/sample_data.sql`, copy everything, paste it into the SQL box, and click **Go**.
4. In the left sidebar, open the `surfcrew` database and confirm `users`, `spots`, `lessons`, `cleanups`, and `posts` have rows.

**Command line alternative (PowerShell, from the project folder):**

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "source database/schema.sql"
C:\xampp\mysql\bin\mysql.exe -u root -e "source database/sample_data.sql"
```

**Always run `schema.sql` before `sample_data.sql`.** To reload from scratch, run both again in that order.

### Move the sample events to December 19

The sample events have fixed dates in November and December. After every import of `sample_data.sql`, run this in the phpMyAdmin **SQL** tab (with the `surfcrew` database selected) so every lesson and cleanup is on December 19, 2026, with registration open until December 17:

```sql
UPDATE cleanups SET event_date  = '2026-12-19', registration_deadline = '2026-12-17';
UPDATE lessons  SET lesson_date = '2026-12-19', registration_deadline = '2026-12-17';
```

Start times are unchanged. Any event you create yourself later is also moved if you run this again.

## 4. Add your database settings

The site reads its database settings from `config/config.php`, which is not in Git. Create it from the example:

```powershell
Copy-Item config\config.example.php config\config.php
```

The defaults match a fresh XAMPP install, so you only need to edit the file if you changed the MySQL password:

```php
'host'    => 'localhost',
'dbname'  => 'surfcrew',
'user'    => 'root',
'pass'    => '',
'charset' => 'utf8mb4',
```

To confirm the connection works, open `http://localhost:8000/db-check.php` after step 5. It should print `Database connection OK`. If the page says `config/config.php is missing`, repeat the copy command above.

## 5. Run the site

**Option A (recommended): PHP built-in server.** From the project folder in PowerShell:

```powershell
C:\xampp\php\php.exe -S localhost:8000
```

Leave that window open, then go to:

```
http://localhost:8000/pages/home.php
```

**Option B: through XAMPP Apache.** Start Apache in the XAMPP Control Panel, keep the project in `C:\xampp\htdocs\SurfCrew`, and go to:

```
http://localhost/SurfCrew/pages/home.php
```

## 6. Test accounts

Every sample user has the same password: **`SurfCrew123`**. You can log in with either the username or the email.

| Name | Username | Email | Verified |
|---|---|---|---|
| Sam Rivera | `sam_rivera` | `sam@example.com` | Yes |
| Jordan Lee | `jordan_lee` | `jordan@example.com` | Yes |
| Alex Morgan | `alex_morgan` | `alex@example.com` | Yes |
| Maya Chen | `maya_chen` | `maya@example.com` | No |
| Diego Santos | `diego_santos` | `diego@example.com` | No |

Only verified users can host lessons and cleanups. Log in as Maya or Diego to see the unverified behavior (the Create button is disabled).

## 7. Test checklist

Check each item. Log in as Sam Rivera unless stated.

**As a guest (logged out)**
- Home: search a spot or city and confirm the list and map pins update.
- Home: click a pin and confirm its card highlights; click a card and confirm the map moves to its pin.
- Surf Lessons and Beach Cleanups: browse the listings, change the location filter, and confirm the results change.
- Register buttons show "Log in to Register".
- Community: browse posts and use the sort dropdown (Newest, Oldest, Most comments).

**Logged in**
- Log in and confirm your name is shown.
- Surf Lessons: register for a lesson, then check it appears under **Registered surf lessons** on My Account.
- Beach Cleanups: register for a cleanup, then check it appears under **Upcoming beach cleanups** on My Account.
- My Account: click **Unregister** on a lesson and on a cleanup and confirm each disappears.
- Host a lesson (Surf Lessons, Create). Confirm it appears on the **Hosted** tab and under **Events hosted** on My Account in the "Surf lessons" group.
- Host a cleanup. Confirm it appears under **Events hosted** in the "Beach cleanups" group.
- Community: create a post and add a comment. Confirm both appear on My Account under **Community discussion posts**, and that **View discussion** opens the right post.
- My Account: use **Edit Profile** to change the display name and bio, then confirm the change is saved.
- Log in as Maya Chen and confirm the Create buttons are disabled.
- Log out and confirm the account page is no longer available.

## Troubleshooting

| Problem | Fix |
|---|---|
| `config/config.php is missing` | Run `Copy-Item config\config.example.php config\config.php`. |
| "Access denied" or "Unknown database" | Check `config/config.php`, and make sure MySQL is running and `schema.sql` was imported. |
| "could not find driver" | Enable `extension=pdo_mysql` in `C:\xampp\php\php.ini` and restart the server. |
| Lessons or cleanups missing from lists | The sample dates are in the past. Run the December 19 date SQL above. |
| Map is gray or empty | Check your internet connection. The map library and tiles load from the web. |
| Changes to CSS do not appear | Hard refresh with Ctrl + F5. |
| Port 8000 is already in use | Use another port, for example `php.exe -S localhost:8080`, and change the URL to match. |