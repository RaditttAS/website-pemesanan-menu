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

    const confirmationMain = document.querySelector('.customer-confirmation-page .customer-main');
    const confirmationActions = document.querySelector('.customer-confirmation-actions');

    if (confirmationMain instanceof HTMLElement && confirmationActions instanceof HTMLElement) {
        const updateConfirmationActionPosition = () => {
            confirmationMain.classList.remove('customer-confirmation-has-sticky-actions');
            confirmationActions.classList.remove('customer-sticky-actions');
            confirmationMain.style.removeProperty('--customer-confirmation-sticky-actions-height');

            if (confirmationMain.scrollHeight > window.innerHeight + 1) {
                confirmationMain.classList.add('customer-confirmation-has-sticky-actions');
                confirmationActions.classList.add('customer-sticky-actions');
                confirmationMain.style.setProperty(
                    '--customer-confirmation-sticky-actions-height',
                    `${confirmationActions.getBoundingClientRect().height}px`
                );
            }
        };

        updateConfirmationActionPosition();
        window.addEventListener('resize', updateConfirmationActionPosition, { passive: true });
        window.addEventListener('load', updateConfirmationActionPosition, { once: true });

        if (document.fonts) {
            document.fonts.ready.then(updateConfirmationActionPosition);
        }
    }

    const revealTargets = document.querySelectorAll(
        '.customer-menu-card, .customer-cart-card, .customer-cart-category-panel'
    );
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const orderMenuContent = document.querySelector('[data-order-menu-content]');
    const orderMenuDialog = orderMenuContent?.closest('dialog');

    if (
        !prefersReducedMotion
        && 'IntersectionObserver' in window
        && orderMenuContent instanceof HTMLElement
        && orderMenuDialog instanceof HTMLDialogElement
    ) {
        const observedOrderMenuTargets = new Set();
        const orderMenuObserver = new IntersectionObserver((entries) => {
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
            root: orderMenuContent,
            threshold: 0,
        });
        const observeOrderMenuTargets = () => {
            observedOrderMenuTargets.forEach((target) => {
                if (!orderMenuContent.contains(target)) {
                    orderMenuObserver.unobserve(target);
                    observedOrderMenuTargets.delete(target);
                }
            });

            orderMenuContent.querySelectorAll('.customer-cart-list').forEach((list) => {
                list.classList.add('has-scroll-reveal');
            });

            orderMenuContent.querySelectorAll(
                '.customer-cart-category-panel, .customer-cart-list .customer-cart-card'
            ).forEach((target) => {
                if (observedOrderMenuTargets.has(target)) {
                    return;
                }

                if (target.matches('.customer-cart-category-panel')) {
                    target.classList.add('has-scroll-reveal');
                }

                observedOrderMenuTargets.add(target);
                orderMenuObserver.observe(target);
            });
        };
        const orderMenuMutationObserver = new MutationObserver(observeOrderMenuTargets);

        orderMenuMutationObserver.observe(orderMenuContent, { childList: true });
        orderMenuDialog.addEventListener('close', () => {
            orderMenuObserver.disconnect();
            observedOrderMenuTargets.clear();
        });
    }

    if (prefersReducedMotion || !('IntersectionObserver' in window) || revealTargets.length === 0) {
        return;
    }

    const getViewportBottom = () => {
        const stickyActions = document.querySelector('.customer-sticky-actions');

        return stickyActions instanceof HTMLElement
            ? Math.max(0, stickyActions.getBoundingClientRect().top)
            : window.innerHeight;
    };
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
            threshold: 0,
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
