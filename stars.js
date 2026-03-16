// generates a field of small twinkling stars in the .stars div
// each star gets a random size, position, duration, and delay

(function () {
    const container = document.querySelector('.stars');
    if (!container) return;

    const STAR_COUNT = 120;

    for (let i = 0; i < STAR_COUNT; i++) {
        const star = document.createElement('span');
        star.className = 'star';

        // random size between 1px and 2.5px
        const size = (Math.random() * 1.5 + 1).toFixed(1);
        star.style.width  = size + 'px';
        star.style.height = size + 'px';

        // random position across the viewport
        star.style.left = (Math.random() * 100) + '%';
        star.style.top  = (Math.random() * 100) + '%';

        // random animation duration and start delay for natural staggering
        star.style.setProperty('--dur',   (Math.random() * 4 + 2).toFixed(1) + 's');
        star.style.setProperty('--delay', (Math.random() * 6).toFixed(1) + 's');

        container.appendChild(star);
    }
})();
