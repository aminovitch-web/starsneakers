document.querySelectorAll('.catalog-search-form').forEach(function (form) {
    const searchInput = form.querySelector('input[type="search"]');
    const searchStatus = form.querySelector('.catalog-search-status');
    const cards = document.querySelectorAll(form.dataset.searchTarget);

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        const searchText = searchInput.value.trim().toLocaleLowerCase('fr');
        let visibleCount = 0;

        cards.forEach(function (card) {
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
});
