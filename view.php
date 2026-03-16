<?php
// this is the shareable dedication page
// all data lives in the url so no database is needed
// anyone with the link can see the dedication

define('NASA_API_KEY', 'ygChe9r57jLei3WkwMVshjAu7dWy9G0ReLc8jLUo');
define('NASA_BASE_URL', 'https://api.nasa.gov/neo/rest/v1');

$id           = isset($_GET['id'])  ? trim($_GET['id'])  : '';
$dedicated_to = isset($_GET['to'])  ? htmlspecialchars(strip_tags($_GET['to']))  : '';
$message      = isset($_GET['msg']) ? htmlspecialchars(strip_tags($_GET['msg'])) : '';

// redirect home if the url is missing required info
if (empty($id) || empty($dedicated_to)) {
    header('Location: index.php');
    exit;
}

// fetch asteroid data from nasa
$url      = NASA_BASE_URL . '/neo/' . urlencode($id) . '?api_key=' . NASA_API_KEY;
$response = @file_get_contents($url);
$rock     = $response ? json_decode($response, true) : null;

if (!$rock || isset($rock['code'])) {
    header('Location: index.php?error=notfound');
    exit;
}

// pull out display fields
$name     = htmlspecialchars($rock['name']);
$hazard   = $rock['is_potentially_hazardous_asteroid'];
$approach = !empty($rock['close_approach_data']) ? $rock['close_approach_data'][0] : null;
$dist_km  = $approach ? number_format((float) $approach['miss_distance']['kilometers']) : 'unknown';
$vel_kmh  = $approach ? number_format((float) $approach['relative_velocity']['kilometers_per_hour']) : 'unknown';
$diam_min = round((float) $rock['estimated_diameter']['meters']['estimated_diameter_min']);
$diam_max = round((float) $rock['estimated_diameter']['meters']['estimated_diameter_max']);

// build the page title for the meta tag and heading
$page_title = $name . ' is dedicated to ' . $dedicated_to;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>

    <!-- open graph tags so the link previews nicely when shared on social media -->
    <meta property="og:title"       content="<?= $page_title ?>">
    <meta property="og:description" content="<?= !empty($message) ? $message : 'a space rock dedicated with love.' ?>">
    <meta property="og:type"        content="website">

    <link rel="stylesheet" href="style.css">
</head>
<body class="dedication-view">

<div class="stars" aria-hidden="true"></div>

<header class="site-header">
    <div class="header-inner">
        <a href="index.php" class="back-link">&#8592; back to all rocks</a>
        <div class="logo">
            <span class="logo-icon">&#9737;</span>
            <h1>space rock naming</h1>
        </div>
    </div>
</header>

<main class="container view-page">

    <!-- the dedication banner, the main focus of this page -->
    <section class="dedication-banner">
        <p class="dedication-intro">this asteroid has been dedicated to</p>
        <h2 class="dedication-name"><?= $dedicated_to ?></h2>
        <?php if (!empty($message)): ?>
            <blockquote class="dedication-message">"<?= $message ?>"</blockquote>
        <?php endif; ?>
    </section>

    <!-- asteroid stats below the dedication message -->
    <section class="detail-card <?= $hazard ? 'hazardous' : '' ?>">
        <div class="detail-header">
            <h3 class="rock-name large"><?= $name ?></h3>
            <?php if ($hazard): ?>
                <span class="badge hazard-badge">potentially hazardous</span>
            <?php endif; ?>
        </div>
        <ul class="rock-stats large">
            <li><span class="stat-label">miss distance</span><span class="stat-val"><?= $dist_km ?> km</span></li>
            <li><span class="stat-label">velocity</span><span class="stat-val"><?= $vel_kmh ?> km/h</span></li>
            <li><span class="stat-label">diameter est.</span><span class="stat-val"><?= $diam_min ?>-<?= $diam_max ?> m</span></li>
        </ul>
    </section>

    <!-- prompt visitors to dedicate their own rock -->
    <div class="cta-section">
        <a href="index.php" class="cta-btn">dedicate your own asteroid &#9737;</a>
    </div>

    <!-- easy copy button for sharing the link -->
    <div class="share-section compact">
        <span class="share-label">share this dedication</span>
        <input type="text" id="share-input" readonly value="<?= htmlspecialchars('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>">
        <button class="copy-btn" onclick="copyLink()">copy link</button>
    </div>

</main>

<footer class="site-footer">
    <p>data from <a href="https://api.nasa.gov" target="_blank" rel="noopener">nasa neows api</a></p>
</footer>

<script src="stars.js"></script>
<script>
function copyLink() {
    const input = document.getElementById('share-input');
    input.select();
    navigator.clipboard.writeText(input.value).then(() => {
        const btn = document.querySelector('.copy-btn');
        btn.textContent = 'copied!';
        setTimeout(() => btn.textContent = 'copy link', 2000);
    });
}
</script>
</body>
</html>
