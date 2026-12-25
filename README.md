# Borrow My Charger

A web app where electric car owners can find and borrow private charge points, and share their own. I built it as a university project in 2023 with PHP, JavaScript and SQL, without a framework.

**Live demo:** <https://borrowmycharger.vercel.app>

> **This is a demo version.** The code in this repository has been altered for demonstration purposes only. The original 2023 project ran on a hosted **MySQL** database. This version uses a small built-in SQLite database with made-up sample data, so it can run on Vercel without a separate database server.

## Features

- Register, log in and log out, with a captcha check
- Browse charge points on an interactive map or in a list that loads more as you scroll
- Search by street, city or postcode, and filter by price and distance
- Sort the list by price or distance from your location
- View and edit your profile, and add your own charge point
- Layouts for desktop and mobile

The booking form shows how contacting an owner would look. It doesn't send anything.

## What was changed for the demo

| | Original project | This demo |
|---|---|---|
| **Database** | Hosted MySQL database | SQLite, built automatically from `database/demo.sql` |
| **Data** | The project's own database | 300 made-up charge points and owners |
| **Sessions** | Stored on the server | Stored in an encrypted cookie |
| **Profile photos** | Users could upload their own | Uploads don't work, and new accounts get an automatic avatar |
| **Hosting** | PHP web server | Vercel, using the [vercel-php](https://github.com/vercel-community/php) community runtime |

A demo notice, a ready-made demo account and some bug fixes were also added.

**Changes are temporary.** New accounts and edits can be reset at any time, so please don't enter real personal details.

## Try it

Use the demo account, or click **Use demo account** on the login page:

- **Email:** `demo@example.com`
- **Password:** `DemoCharger1`

The Borrow page asks for your location. If you don't share it, it shows charge points around Manchester. All the sample charge points are in the UK, so if you're somewhere else, drag **Range** fully left to "All".

## Run it locally

You need PHP 8 with the `pdo_sqlite` and `gd` extensions. The demo was tested with PHP 8.4.

```bash
git clone https://github.com/asif-cs/borrowMyCharger.git
cd borrowMyCharger
MAPTILER_KEY=your_key php -S localhost:8000
```

Then open <http://localhost:8000>. The database is created on the first visit. The map background needs a free [MapTiler](https://www.maptiler.com/) key. Everything else works without one.

## Deploy to Vercel

1. Import the repository into Vercel and keep the default build settings.
2. Add two environment variables:
   - `SESSION_SECRET`: a long random value. It encrypts the session cookie.
   - `MAPTILER_KEY`: your own MapTiler key. Browsers can see it, so limit it to your site's address in your MapTiler account.
3. Deploy.

## Project structure

| Path | Purpose |
|---|---|
| `index.php` | Routes each request to the right page |
| `home.php`, `profile.php`, `chargePoints.php` | Logic for each page |
| `search.php` | JSON endpoint used by the map and list |
| `model/` | Database access and data classes |
| `view/` | Page templates |
| `javaScript/`, `css/` | Front-end code and styles |
| `database/demo.sql` | Demo tables and sample data |
| `api/index.php`, `vercel.json` | Vercel setup |

## Built with

PHP, JavaScript, SQL, HTML, CSS, [Leaflet](https://leafletjs.com/) and [MapTiler](https://www.maptiler.com/). Default avatars come from [RoboHash](https://robohash.org/).
