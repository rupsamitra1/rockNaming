<?php
// fetch asteroids close to earth from the nasa neows api
// replace with your actual api key from api.nasa.gov

define('NASA_API_KEY', 'ygChe9r57jLei3WkwMVshjAu7dWy9G0ReLc8jLUo');
define('NASA_BASE_URL', 'https://api.nasa.gov/neo/rest/v1');

// get today and tomorrow as the date range for close approaches
$start_date = date('Y-m-d');
$end_date   = date('Y-m-d', strtotime('+7 days'));

// build the api url with query params
$url = NASA_BASE_URL . '/feed?start_date=' . $start_date
     . '&end_date=' . $end_date
     . '&api_key=' . NASA_API_KEY;

// make the http request and decode the json response
$response = file_get_contents($url);
$data     = json_decode($response, true);

// flatten the nested date arrays into one list of asteroids
$asteroids = [];
if (isset($data['near_earth_objects'])) {
    foreach ($data['near_earth_objects'] as $date => $rocks) {
        foreach ($rocks as $rock) {
            $asteroids[] = $rock;
        }
    }
}

// sort by closest approach distance (ascending)
usort($asteroids, function($a, $b) {
    $dist_a = (float) $a['close_approach_data'][0]['miss_distance']['kilometers'];
    $dist_b = (float) $b['close_approach_data'][0]['miss_distance']['kilometers'];
    return $dist_a <=> $dist_b;
});

// get the sort param from the url, default to distance
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'distance';

// re-sort based on user choice
if ($sort === 'name') {
    usort($asteroids, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
} elseif ($sort === 'size') {
    usort($asteroids, function($a, $b) {
        $size_a = (float) $a['estimated_diameter']['kilometers']['estimated_diameter_max'];
        $size_b = (float) $b['estimated_diameter']['kilometers']['estimated_diameter_max'];
        return $size_b <=> $size_a; // largest first
    });
} elseif ($sort === 'hazardous') {
    usort($asteroids, function($a, $b) {
        return $b['is_potentially_hazardous_asteroid'] <=> $a['is_potentially_hazardous_asteroid'];
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>space rock naming</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="stars" aria-hidden="true"></div>

<header class="site-header">
    <div class="header-inner">
        <div class="logo">
            <span class="logo-icon">&#9737;</span>
            <h1>space rock naming</h1>
        </div>
        <p class="tagline">dedicate an asteroid to someone special</p>
    </div>
</header>

<main class="container">

    <!-- sort controls -->
    <nav class="sort-bar" aria-label="sort options">
        <span class="sort-label">sort by</span>
        <a href="?sort=distance"  class="sort-btn <?= $sort === 'distance'  ? 'active' : '' ?>">distance</a>
        <a href="?sort=size"      class="sort-btn <?= $sort === 'size'      ? 'active' : '' ?>">size</a>
        <a href="?sort=name"      class="sort-btn <?= $sort === 'name'      ? 'active' : '' ?>">name</a>
        <a href="?sort=hazardous" class="sort-btn <?= $sort === 'hazardous' ? 'active' : '' ?>">hazardous</a>
    </nav>

    <?php if (empty($asteroids)): ?>
        <p class="error-msg">could not load asteroid data. check your api key or try again later.</p>
    <?php else: ?>

    <!-- asteroid grid -->
    <div class="asteroid-grid">
        <?php foreach ($asteroids as $rock):
            $id       = $rock['id'];
            $name     = htmlspecialchars($rock['name']);
            $hazard   = $rock['is_potentially_hazardous_asteroid'];
            $approach = $rock['close_approach_data'][0];
            $dist_km  = number_format((float) $approach['miss_distance']['kilometers']);
            $vel_kmh  = number_format((float) $approach['relative_velocity']['kilometers_per_hour']);
            $diam_min = round((float) $rock['estimated_diameter']['meters']['estimated_diameter_min']);
            $diam_max = round((float) $rock['estimated_diameter']['meters']['estimated_diameter_max']);
            $date_str = $approach['close_approach_date'];
        ?>
        <article class="asteroid-card <?= $hazard ? 'hazardous' : '' ?>">
            <div class="card-top">
                <h2 class="rock-name"><?= $name ?></h2>
                <?php if ($hazard): ?>
                    <span class="badge hazard-badge">potentially hazardous</span>
                <?php endif; ?>
            </div>
            <ul class="rock-stats">
                <li><span class="stat-label">closest approach</span><span class="stat-val"><?= $date_str ?></span></li>
                <li><span class="stat-label">miss distance</span><span class="stat-val"><?= $dist_km ?> km</span></li>
                <li><span class="stat-label">velocity</span><span class="stat-val"><?= $vel_kmh ?> km/h</span></li>
                <li><span class="stat-label">diameter est.</span><span class="stat-val"><?= $diam_min ?>-<?= $diam_max ?> m</span></li>
            </ul>
            <a href="dedicate.php?id=<?= urlencode($id) ?>" class="dedicate-btn">
                dedicate this rock &#10140;
            </a>
        </article>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</main>

<footer class="site-footer">
    <p>data from <a href="https://api.nasa.gov" target="_blank" rel="noopener">nasa neows api</a></p>
</footer>

<script src="stars.js"></script>
</body>
</html>
