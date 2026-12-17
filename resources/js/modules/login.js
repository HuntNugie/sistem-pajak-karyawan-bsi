import { initializeClock } from './clock.js';

function initializeClouds(page, reducedMotion) {
    const sky = page.querySelector('[data-login-sky]');
    const toggle = page.querySelector('[data-login-cloud-toggle]');
    if (!sky || !toggle || typeof sky.animate !== 'function') return;

    const clouds = [...sky.querySelectorAll('[data-login-cloud]')];
    let animations = [];
    let paused = false;
    let resizeFrame;

    function positionClouds() {
        const positions = animations.map((animation) => animation.effect.getComputedTiming().progress);
        for (const animation of animations) animation.cancel();
        animations = [];

        toggle.hidden = reducedMotion.matches;
        if (reducedMotion.matches) return;

        const skyBounds = sky.getBoundingClientRect();
        animations = clouds.map((cloud, index) => {
            const cloudBounds = cloud.getBoundingClientRect();
            const left = cloudBounds.left - skyBounds.left;
            const start = -left - cloudBounds.width - 4;
            const end = skyBounds.width - left + 4;
            const initialPosition = positions[index] ?? -start / (end - start);
            const duration = 95000 + index * 22000;

            const animation = cloud.animate(
                [{ transform: `translateX(${start}px)` }, { transform: `translateX(${end}px)` }],
                { duration, delay: -initialPosition * duration, iterations: Infinity, easing: 'linear' },
            );
            if (paused) animation.pause();

            return animation;
        });
    }

    toggle.addEventListener('click', () => {
        paused = !paused;
        for (const animation of animations) {
            if (paused) animation.pause();
            else animation.play();
        }
        const label = paused ? 'Lanjutkan animasi awan' : 'Jeda animasi awan';
        toggle.dataset.paused = String(paused);
        toggle.title = label;
        toggle.setAttribute('aria-label', label);
    });

    reducedMotion.addEventListener('change', positionClouds);
    window.addEventListener('resize', () => {
        window.cancelAnimationFrame(resizeFrame);
        resizeFrame = window.requestAnimationFrame(positionClouds);
    });
    positionClouds();
}

const page = document.querySelector('[data-login-page]');
if (page) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    initializeClock(page.querySelector('[data-login-clock]'));
    initializeClouds(page, reducedMotion);

    if (!reducedMotion.matches) {
        page.querySelector('[data-login-card]')?.animate?.(
            [{ transform: 'translateY(6px)' }, { transform: 'translateY(0)' }],
            { duration: 450, easing: 'cubic-bezier(.22, 1, .36, 1)' },
        );
    }
}
