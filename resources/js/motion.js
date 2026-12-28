import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export function initMonsiMotion() {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) {
        return;
    }

    initHeroTimeline();
    initFocalDashboard();
    initStatCountUp();
    initScrollReveals();
    initProgressBars();
    initCharts();
    initBadgeMicroInteractions();
}

function initHeroTimeline() {
    const hero = document.querySelector('[data-motion="hero"]');
    if (!hero) return;

    const items = hero.querySelectorAll('[data-motion="hero-item"]');
    const focal = hero.querySelector('[data-motion="hero-focal"]');
    const steps = hero.querySelectorAll('[data-motion="hero-step"]');

    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (items.length) {
        tl.from(items, {
            y: 20,
            opacity: 0,
            duration: 0.52,
            stagger: 0.08,
            clearProps: 'transform,opacity',
        });
    }

    if (focal) {
        tl.from(
            focal,
            {
                y: 22,
                scale: 0.98,
                opacity: 0,
                duration: 0.56,
                clearProps: 'transform,opacity',
            },
            items.length ? '-=0.34' : 0,
        );
    }

    if (steps.length) {
        tl.from(
            steps,
            {
                x: 16,
                opacity: 0,
                duration: 0.4,
                stagger: 0.075,
                clearProps: 'transform,opacity',
            },
            '-=0.32',
        );
    }

    if (focal && window.innerWidth >= 1024) {
        gsap.to(focal, {
            y: -14,
            ease: 'none',
            scrollTrigger: {
                trigger: hero,
                start: 'top top',
                end: 'bottom top',
                scrub: 1,
            },
        });
    }
}

function initFocalDashboard() {
    const focals = Array.from(document.querySelectorAll('main .sheet-focal')).filter(
        (el) => !el.closest('[data-motion="hero"]') && !el.closest('dialog'),
    );
    if (!focals.length) return;

    focals.forEach((focal) => {
        const kpis = focal.querySelectorAll('.grid > div, .grid > a');
        const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

        tl.from(focal, {
            y: 12,
            opacity: 0,
            duration: 0.38,
            clearProps: 'transform,opacity',
        });

        if (kpis.length) {
            tl.from(
                kpis,
                {
                    y: 10,
                    opacity: 0,
                    duration: 0.34,
                    stagger: 0.05,
                    clearProps: 'transform,opacity',
                },
                '-=0.22',
            );
        }
    });
}

function initStatCountUp() {
    const nodes = document.querySelectorAll('.sheet-focal .font-mono-data, [data-countup]');
    nodes.forEach((el) => {
        if (el.closest('dialog')) return;
        const raw = el.textContent.trim();
        const match = raw.match(/^(\d{1,4})(%?)$/);
        if (!match) return;

        const target = parseInt(match[1], 10);
        const suffix = match[2] || '';
        if (Number.isNaN(target) || target === 0) return;

        const state = { val: 0 };
        gsap.to(state, {
            val: target,
            duration: Math.min(0.75, 0.35 + target * 0.004),
            ease: 'power2.out',
            onUpdate: () => {
                el.textContent = Math.round(state.val) + suffix;
            },
            onComplete: () => {
                el.textContent = target + suffix;
            },
        });
    });
}

function initScrollReveals() {
    const cards = Array.from(
        document.querySelectorAll('main .sheet, main .sheet-inset'),
    ).filter(
        (el) =>
            !el.closest('dialog') &&
            !el.closest('[data-motion="hero"]') &&
            !el.hasAttribute('data-no-reveal'),
    );

    if (!cards.length) return;

    // Limit simultaneous reveals using ScrollTrigger.batch (1/3 choreography budget)
    ScrollTrigger.batch(cards, {
        start: 'top 92%',
        once: true,
        onEnter: (batch) => {
            gsap.from(batch, {
                y: 16,
                opacity: 0,
                duration: 0.42,
                stagger: { each: 0.055, amount: 0.28 },
                ease: 'power3.out',
                clearProps: 'transform,opacity',
            });
        },
    });
}

function initProgressBars() {
    const bars = Array.from(document.querySelectorAll('[data-motion="bar"]')).filter(
        (el) => !el.closest('dialog'),
    );
    if (!bars.length) return;

    bars.forEach((bar) => {
        gsap.from(bar, {
            scaleX: 0,
            transformOrigin: 'left center',
            duration: 0.65,
            ease: 'power3.out',
            clearProps: 'transform',
            scrollTrigger: {
                trigger: bar,
                start: 'top 95%',
                once: true,
            },
        });
    });
}

function initCharts() {
    const lines = document.querySelectorAll('[data-motion="chart-line"]');
    lines.forEach((polyline) => {
        if (typeof polyline.getTotalLength !== 'function') return;
        const len = polyline.getTotalLength();
        if (!len) return;

        const svg = polyline.closest('svg');
        const area = svg ? svg.querySelector('[data-motion="chart-area"]') : null;
        const dots = svg ? svg.querySelectorAll('[data-motion="chart-dot"]') : [];

        gsap.set(polyline, { strokeDasharray: len, strokeDashoffset: len });

        const tl = gsap.timeline({
            scrollTrigger: {
                trigger: svg || polyline,
                start: 'top 92%',
                once: true,
            },
        });

        tl.to(polyline, {
            strokeDashoffset: 0,
            duration: 0.85,
            ease: 'power2.out',
            clearProps: 'strokeDasharray,strokeDashoffset',
        });

        if (area) {
            tl.from(
                area,
                {
                    opacity: 0,
                    duration: 0.45,
                    ease: 'power2.out',
                    clearProps: 'opacity',
                },
                '-=0.5',
            );
        }

        if (dots.length) {
            tl.from(
                dots,
                {
                    scale: 0,
                    opacity: 0,
                    transformOrigin: 'center center',
                    duration: 0.28,
                    stagger: { each: 0.02, amount: 0.25 },
                    ease: 'back.out(1.7)',
                    clearProps: 'transform,opacity',
                },
                '-=0.35',
            );
        }
    });

    const barCharts = document.querySelectorAll('[data-motion="bar-chart"]');
    barCharts.forEach((chart) => {
        const bars = chart.querySelectorAll('[data-motion="chart-bar"]');
        if (!bars.length) return;

        gsap.from(bars, {
            scaleY: 0,
            transformOrigin: 'bottom center',
            duration: 0.5,
            stagger: { each: 0.03, amount: 0.28 },
            ease: 'power3.out',
            clearProps: 'transform',
            scrollTrigger: {
                trigger: chart,
                start: 'top 92%',
                once: true,
            },
        });
    });
}

function initBadgeMicroInteractions() {
    const badges = document.querySelectorAll('[data-motion="badge-card"]');
    badges.forEach((card) => {
        const icon = card.querySelector('svg');
        if (!icon) return;

        card.addEventListener('mouseenter', () => {
            gsap.to(icon, {
                scale: 1.09,
                rotation: -4,
                duration: 0.22,
                ease: 'back.out(2)',
            });
        });

        card.addEventListener('mouseleave', () => {
            gsap.to(icon, {
                scale: 1,
                rotation: 0,
                duration: 0.24,
                ease: 'power2.out',
            });
        });
    });
}
