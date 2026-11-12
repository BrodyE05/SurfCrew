# SurfCrew

SurfCrew is a web development class project for surf spots, beach cleanups, surf lessons, community discussions, and user accounts.

The stack is PHP and MySQL, HTML and CSS, and a little JavaScript. Each project mate builds different pages from the same repository and runs the site locally on Windows with XAMPP.

[Click-through flow demo](https://www.figma.com/make/4Gqn0vYkTQ4XLJjB7TRUJA/Build-SurfCrew-Flow-Demo)

## Folder structure

```
SurfCrew/
  pages/
  css/
  js/
  images/
  includes/
  config/
  database/
  .gitignore
  README.md
```

## Team rules

1. Only edit your own page's `.php` and `.css` files. Pages are in `pages/` and the matching CSS is in `css/`.
2. `css/base.css`, `includes/header.php`, and `includes/footer.php` are shared. Tell the team before changing them, and run `git pull` first.
3. Run `git pull` before you start working and before you push.
4. Work on your own branch (for example `home-page`) and merge through a pull request.
5. Never commit `config/config.php`.
6. All database access uses PDO prepared statements, and any user data shown on a page goes through `htmlspecialchars()`.

## Local setup (Windows)

1. Create a database named `surfcrew`.
2. Import `database/schema.sql`, then import `database/sample_data.sql`.
3. Copy `config\config.example.php` to `config\config.php` and fill in your credentials:

```powershell
Copy-Item config\config.example.php config\config.php
```

4. From the project root, run this in PowerShell:

```powershell
php -S localhost:8000
```

5. Open http://localhost:8000/pages/home.php

Note: PHP's `pdo_mysql` extension must be enabled in `php.ini`.

## PowerShell commands

Clone:

```powershell
cd C:\xampp\htdocs
git clone REPOSITORY_URL SurfCrew
cd SurfCrew
```

Pull:

```powershell
git pull
```

Add:

```powershell
git add .
```

Commit:

```powershell
git commit -m "Describe your change"
```

Push:

```powershell
git push
```
