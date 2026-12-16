(() => {
    const toggle = document.getElementById('toggle');
    const nav = document.getElementById('navlinks');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        nav.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                nav.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    const slider = document.getElementById('heroSlider');
    if (slider) {
        const slides = [...slider.querySelectorAll('.hero-slide')];
        const dots = [...slider.querySelectorAll('.slider-dots button')];
        if (slides.length > 1) {
            let index = Math.max(0, slides.findIndex((slide) => slide.classList.contains('active')));
            let timer;
            const show = (next) => {
                index = (next + slides.length) % slides.length;
                slides.forEach((slide, n) => slide.classList.toggle('active', n === index));
                dots.forEach((dot, n) => dot.classList.toggle('active', n === index));
            };
            const restart = () => {
                window.clearInterval(timer);
                timer = window.setInterval(() => show(index + 1), 6000);
            };
            document.getElementById('slidePrev')?.addEventListener('click', () => {
                show(index - 1);
                restart();
            });
            document.getElementById('slideNext')?.addEventListener('click', () => {
                show(index + 1);
                restart();
            });
            dots.forEach((dot, n) => {
                dot.addEventListener('click', () => {
                    show(n);
                    restart();
                });
            });
            restart();
        }
    }

    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });
})();
