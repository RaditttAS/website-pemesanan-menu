(() => {
    const categoryNavigation = document.querySelector('.category-navigation');
    const categoryLinks = Array.from(
        document.querySelectorAll('.category-navigation .category-chip')
    );
    const setActiveCategory = (activeLink) => {
        categoryLinks.forEach((link) => {
            const isActive = link === activeLink;
            link.classList.toggle('is-active', isActive);

            if (isActive) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };
    const hashTarget = window.location.hash
        ? document.getElementById(window.location.hash.slice(1))
        : null;
    const targetCategoryId = hashTarget?.closest('.customer-category')?.id;
    const currentCategory = categoryLinks.find((link) => link.hash === window.location.hash)
        || categoryLinks.find((link) => link.hash === `#${targetCategoryId}`)
        || null;

    if (currentCategory) {
        setActiveCategory(currentCategory);
    }

    categoryNavigation?.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const categoryLink = event.target.closest('.category-chip');

        if (categoryLink instanceof HTMLAnchorElement) {
            setActiveCategory(categoryLink);
        }
    });

    const revealTargets = document.querySelectorAll(
        '.customer-menu-card, .customer-cart-card, .customer-cart-category-panel'
    );
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReducedMotion || !('IntersectionObserver' in window) || revealTargets.length === 0) {
        return;
    }

    const stickyActions = document.querySelector('.customer-sticky-actions');
    const getViewportBottom = () => stickyActions instanceof HTMLElement
        ? Math.max(0, stickyActions.getBoundingClientRect().top)
        : window.innerHeight;
    const createObserver = () => {
        const bottomInset = Math.max(0, window.innerHeight - getViewportBottom());

        return new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                entry.target.classList.toggle('is-visible', entry.isIntersecting);
                entry.target.classList.toggle(
                    'is-exiting-up',
                    !entry.isIntersecting
                        && entry.rootBounds !== null
                        && entry.boundingClientRect.top < entry.rootBounds.top
                );
            });
        }, {
            rootMargin: `0px 0px -${bottomInset}px 0px`,
            threshold: 0.12,
        });
    };
    let observer = createObserver();

    revealTargets.forEach((target) => {
        const bounds = target.getBoundingClientRect();

        if (bounds.top < getViewportBottom() && bounds.bottom > 0) {
            target.classList.add('is-visible');
        }

        if (target.matches('.customer-cart-category-panel')) {
            target.classList.add('has-scroll-reveal');
        } else {
            target.closest('.customer-menu-list, .customer-cart-list').classList.add('has-scroll-reveal');
        }

        observer.observe(target);
    });

    window.addEventListener('resize', () => {
        observer.disconnect();
        observer = createObserver();
        revealTargets.forEach((target) => observer.observe(target));
    }, { passive: true });
})();
