# Atlas: The World, Through Your Eyes

Atlas is a travel photography website where visitors discover destinations through other travelers' photos and share the stories behind their own trips. Built by Kazi Raiyan Rafi.

**Hosted site:** [atlasframes.online](https://atlasframes.online/)

## Features

- Explore travel photos by destination or category and browse public profiles.
- Register an account to publish and manage your own photo posts.
- Use **Hold to Travel** on the homepage to cycle through landscape photos.

The site uses HTML, CSS, and JavaScript for the interface, PHP for the application, and MySQL or MariaDB for accounts and post records. The application saves uploaded photo files on the server and records their paths in the database. The hosted site uses HTTPS on Namecheap.

## Run locally

1. Use a PHP web server with PDO MySQL and Fileinfo enabled, plus MySQL or MariaDB. If you use XAMPP, put this folder in `htdocs/atlas` and start Apache and MySQL.
2. Create an empty database named `atlas_db`. Select it in phpMyAdmin and import [`database/schema.sql`](database/schema.sql).
3. Copy [`config/database.example.php`](config/database.example.php) to `config/database.php`. Enter the settings for your local database in the copy.
4. Make sure PHP can write to the `uploads` directory. Open `http://localhost/atlas/` if you used the XAMPP location above.
5. Register a local test account and publish at least two landscape photos to try **Hold to Travel**.

`config/database.php` is ignored by Git. Live account data and user uploads are not part of this repository.

## Where to look

| File | Purpose |
|---|---|
| [`index.php`](index.php) | Homepage and selection of landscape photos for Hold to Travel |
| [`assets/js/travel.js`](assets/js/travel.js) | Hold interaction, progress ring, and photo transitions |
| [`explore.php`](explore.php) | Destination search and category filtering |
| [`profile.php`](profile.php) | Public profiles and photo galleries |
| [`create-post.php`](create-post.php) | Photo uploads and post creation |
