<script>
    const searchForm = document.getElementById('catalog-search-form');
    const searchInput = document.getElementById('catalog-search-input');
    const searchStatus = document.getElementById('catalog-search-status');
    const catalogCards = document.querySelectorAll('.catalog-section .carousel-card');

    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const searchText = searchInput.value.trim().toLocaleLowerCase('fr');
        let visibleCount = 0;

        catalogCards.forEach(function (card) {
            const cardText = card.textContent.toLocaleLowerCase('fr');
            const matches = cardText.includes(searchText);

            card.hidden = !matches;

            if (matches) {
                visibleCount++;
            }
        });

        if (searchText === '') {
            searchStatus.textContent = '';
        } else if (visibleCount === 0) {
            searchStatus.textContent = 'Aucun résultat trouvé.';
        } else {
            searchStatus.textContent = visibleCount + ' résultat(s) trouvé(s).';
        }
    });
</script>
