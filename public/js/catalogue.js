const catalogueButtons = document.querySelectorAll('[data-scroll]');
function updateCatalogueControls() {
    catalogueButtons.forEach(button => {
        const track = document.getElementById(button.dataset.scroll);
        button.disabled = !track || (Number(button.dataset.direction) < 0
            ? track.scrollLeft <= 1
            : track.scrollLeft + track.clientWidth >= track.scrollWidth - 1);
    });
}
catalogueButtons.forEach(button => {
    const track = document.getElementById(button.dataset.scroll);
    track?.addEventListener('scroll', updateCatalogueControls, { passive: true });
    button.addEventListener('click', () => {
        const track = document.getElementById(button.dataset.scroll);
        if (!track) return;
        track.scrollBy({
            left: Number(button.dataset.direction) * track.clientWidth * 0.8,
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
        });
    });
});
window.addEventListener('resize', updateCatalogueControls);
updateCatalogueControls();

if (!('IntersectionObserver' in window)) {
    document.querySelector('.catalogue-players')?.classList.add('is-active');
}
