(() => {
    const searchInput = document.querySelector('[data-menu-search]');
    const categories = Array.from(document.querySelectorAll('.customer-category'));
    const categoryLinks = Array.from(document.querySelectorAll('.category-navigation .category-chip'));
    const emptyMessage = document.querySelector('[data-menu-search-empty]');

    if (
        !(searchInput instanceof HTMLInputElement)
        || !(emptyMessage instanceof HTMLElement)
        || categories.length === 0
    ) {
        return;
    }

    let selectedCategoryId = null;

    const updateActiveCategory = () => {
        const hashTarget = window.location.hash
            ? document.getElementById(window.location.hash.slice(1))
            : null;
        const targetCategory = hashTarget?.closest('.customer-category');
        const activeLink = categoryLinks.find((link) => link.hash === `#${selectedCategoryId}`)
            || categoryLinks.find((link) => link.hash === window.location.hash)
            || categoryLinks.find((link) => link.hash === `#${targetCategory?.id}`)
            || categoryLinks[0];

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

    const filterMenus = () => {
        const query = searchInput.value.trim().toLowerCase();
        let visibleMenuCount = 0;

        categories.forEach((category) => {
            const categoryName = category.querySelector('h2')?.textContent?.trim().toLowerCase() || '';
            const categoryMatches = query.length > 0 && categoryName.includes(query);
            const menuCards = Array.from(category.querySelectorAll('.customer-menu-card'));
            const isSelectedCategory = selectedCategoryId === null || category.id === selectedCategoryId;
            let hasSearchMatch = query.length === 0 && menuCards.length === 0;

            menuCards.forEach((card) => {
                const menuName = card.querySelector('h3')?.textContent?.trim().toLowerCase() || '';
                const isSearchMatch = query.length === 0 || categoryMatches || menuName.includes(query);

                card.hidden = !isSearchMatch;
                if (isSearchMatch) {
                    hasSearchMatch = true;
                    if (isSelectedCategory) {
                        visibleMenuCount += 1;
                    }
                }
            });

            category.hidden = !hasSearchMatch;
            category.classList.toggle(
                'is-filtered-out',
                selectedCategoryId !== null && !isSelectedCategory && hasSearchMatch
            );
        });

        emptyMessage.hidden = query.length === 0 || visibleMenuCount > 0;
        updateActiveCategory();
    };

    searchInput.addEventListener('input', () => {
        if (searchInput.value.trim().length === 0) {
            selectedCategoryId = null;
        }

        filterMenus();
    });

    categoryLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (searchInput.value.trim().length === 0) {
                return;
            }

            event.preventDefault();
            selectedCategoryId = link.hash.slice(1);
            filterMenus();
        });
    });
})();
