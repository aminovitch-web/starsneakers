<script>
    const searchForm = document.getElementById('catalog-search-form');
    const searchInput = document.getElementById('catalog-search-input');
    const categoryFilter = document.getElementById('catalog-category-filter');
    const searchStatus = document.getElementById('catalog-search-status');
    const catalogSections = document.querySelectorAll('[data-catalog-category]');

    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const searchText = searchInput.value.trim().toLocaleLowerCase('fr');
        const selectedCategory = categoryFilter.value;
        let visibleCount = 0;

        catalogSections.forEach(function (section) {
            const categoryMatches = selectedCategory === 'all'
                || section.dataset.catalogCategory === selectedCategory;
            let visibleInSection = 0;

            section.querySelectorAll('.carousel-card').forEach(function (card) {
                const cardText = card.textContent.toLocaleLowerCase('fr');
                const textMatches = cardText.includes(searchText);
                const matches = categoryMatches && textMatches;

                card.hidden = !matches;

                if (matches) {
                    visibleCount++;
                    visibleInSection++;
                }
            });

            section.querySelectorAll('.carousel-track').forEach(function (track) {
                track.scrollLeft = 0;
            });

            section.hidden = !categoryMatches
                || (searchText !== '' && visibleInSection === 0);
        });

        if (searchText === '' && selectedCategory === 'all') {
            searchStatus.textContent = '';
        } else if (visibleCount === 0) {
            searchStatus.textContent = 'Aucun résultat trouvé.';
        } else {
            searchStatus.textContent = visibleCount + ' résultat(s) trouvé(s).';
        }
    });
</script>
