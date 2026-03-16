<?php
// this page shows a single asteroid and lets the user dedicate it to someone
// it also handles the form submission to generate a shareable link

define('NASA_API_KEY', 'ygChe9r57jLei3WkwMVshjAu7dWy9G0ReLc8jLUo');
define('NASA_BASE_URL', 'https://api.nasa.gov/neo/rest/v1');

// grab the asteroid id from the url query string
$id = isset($_GET['id']) ? trim($_GET['id']) : '';

if (empty($id)) {
    header('Location: index.php');
    exit;
}

// fetch this specific asteroid by id from the api
$url      = NASA_BASE_URL . '/neo/' . urlencode($id) . '?api_key=' . NASA_API_KEY;
$response = @file_get_contents($url);
$rock     = $response ? json_decode($response, true) : null;

// if we cant find the asteroid redirect home
if (!$rock || isset($rock['code'])) {
    header('Location: index.php?error=notfound');
    exit;
}

// pull out the fields we need for display
$name     = htmlspecialchars($rock['name']);
$hazard   = $rock['is_potentially_hazardous_asteroid'];
$approach = !empty($rock['close_approach_data']) ? $rock['close_approach_data'][0] : null;
$dist_km  = $approach ? number_format((float) $approach['miss_distance']['kilometers']) : 'unknown';
$vel_kmh  = $approach ? number_format((float) $approach['relative_velocity']['kilometers_per_hour']) : 'unknown';
$diam_min = round((float) $rock['estimated_diameter']['meters']['estimated_diameter_min']);
$diam_max = round((float) $rock['estimated_diameter']['meters']['estimated_diameter_max']);

// check if this is a confirmation view after form submit
// we encode the dedication into the url so it is shareable with no database needed
$dedicated_to = isset($_GET['to'])  ? htmlspecialchars(strip_tags($_GET['to']))  : '';
$message      = isset($_GET['msg']) ? htmlspecialchars(strip_tags($_GET['msg'])) : '';
$is_dedicated = !empty($dedicated_to);

// build the shareable link when the form is submitted via post
$share_url = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to_raw  = trim($_POST['to']  ?? '');
    $msg_raw = trim($_POST['msg'] ?? '');

    // basic validation: name is required
    if (!empty($to_raw)) {
        // encode the values into the url so anyone can open the link
        $share_url = 'view.php?id='  . urlencode($id)
                   . '&to='          . urlencode($to_raw)
                   . '&msg='         . urlencode($msg_raw);
    } else {
        $form_error = 'please enter a name to dedicate this asteroid to.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>dedicate <?= $name ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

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

<main class="container dedicate-page">

    <!-- asteroid detail card -->
    <section class="detail-card <?= $hazard ? 'hazardous' : '' ?>">
        <div class="detail-header">
            <h2 class="rock-name large"><?= $name ?></h2>
            <?php if ($hazard): ?>
                <span class="badge hazard-badge">potentially hazardous</span>
            <?php endif; ?>
        </div>
        <ul class="rock-stats large">
            <li><span class="stat-label">miss distance</span><span class="stat-val"><?= $dist_km ?> km</span></li>
            <li><span class="stat-label">velocity</span><span class="stat-val"><?= $vel_kmh ?> km/h</span></li>
            <li><span class="stat-label">diameter est.</span><span class="stat-val"><?= $diam_min ?>-<?= $diam_max ?> m</span></li>
            <li><span class="stat-label">nasa id</span><span class="stat-val"><?= htmlspecialchars($id) ?></span></li>
        </ul>
    </section>

    <?php if (!empty($share_url)): ?>
    <!-- show the generated shareable link after form submit -->
    <section class="share-section">
        <h3 class="share-title">your dedication is ready to share!</h3>
        <div class="share-link-box">
            <input type="text" id="share-input" readonly
                   value="<?= htmlspecialchars('http://' . $_SERVER['HTTP_HOST'] . '/' . $share_url) ?>">
            <button class="copy-btn" onclick="copyLink()">copy link</button>
        </div>
        <a href="<?= htmlspecialchars($share_url) ?>" class="preview-btn">preview dedication</a>
    </section>

    <?php elseif (empty($is_dedicated)): ?>
    <!-- the dedication form -->
    <section class="form-section">
        <h3 class="form-title">dedicate this asteroid</h3>
        <p class="form-subtitle">give this space rock a personal meaning. fill in a name and an optional message to create a shareable link.</p>

        <?php if (!empty($form_error)): ?>
            <p class="form-error"><?= $form_error ?></p>
        <?php endif; ?>

        <form method="post" action="dedicate.php?id=<?= urlencode($id) ?>" class="dedication-form">
            <label for="to">dedicate to</label>
            <input type="text" id="to" name="to" placeholder="e.g. grandma ruth"
                   maxlength="80" required
                   value="<?= htmlspecialchars($_POST['to'] ?? '') ?>">

            <label for="msg">personal message <span class="optional">(optional)</span></label>
            <textarea id="msg" name="msg" placeholder="e.g. you always said i was out of this world..."
                      maxlength="300" rows="4"><?= htmlspecialchars($_POST['msg'] ?? '') ?></textarea>

            <button type="submit" class="submit-btn">generate shareable link &#10140;</button>
        </form>
    </section>
    <?php endif; ?>

</main>

<footer class="site-footer">
    <p>data from <a href="https://api.nasa.gov" target="_blank" rel="noopener">nasa neows api</a></p>
</footer>

<script src="stars.js"></script>
<script>
// copy the share link to the clipboard and update button text briefly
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
