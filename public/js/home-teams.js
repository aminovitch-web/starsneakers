const playersSection = document.querySelector('.home-players');
if (playersSection && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(([entry]) => {
        playersSection.classList.toggle('is-active', entry.isIntersecting);
    });
    observer.observe(playersSection);
}

const track = document.querySelector('#home-teams');
if (track) {
    const controls = document.querySelector('.home-carousel-controls');
    controls?.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const direction = button.hasAttribute('data-team-prev') ? -1 : 1;
        track.scrollBy({
            left: direction * track.clientWidth,
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
        });
    });
}

for (const form of document.querySelectorAll('.home-favorite')) {
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button');
        const feedback = form.parentElement.querySelector('[role=status]');
        button.disabled = true;
        feedback.textContent = 'Enregistrement…';
        try {
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: {Accept: 'application/json'},
                body: new FormData(form)
            });
            if (response.redirected) {
                location.assign(response.url);
                return;
            }
            const result = await response.json();
            if (!response.ok || result.error) throw new Error(result.error);
            form.elements.namedItem('action').value = result.favorite ? 'remove' : 'add';
            button.setAttribute('aria-pressed', String(result.favorite));
            button.textContent = result.favorite ? '♥' : '♡';
            feedback.textContent = result.favorite ? 'Ajoutée aux favoris.' : 'Retirée des favoris.';
        } catch {
            feedback.textContent = 'Modification impossible. Réessayez.';
        } finally {
            button.disabled = false;
        }
    });
}
