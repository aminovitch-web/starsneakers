function defiler(id, direction) {
    const track = document.getElementById(id);

    if (!track || track.clientWidth === 0) {
        return;
    }

    const maxScroll = track.scrollWidth - track.clientWidth;

    if (maxScroll <= 0) {
        return;
    }

    const firstCard = track.querySelector('.carousel-card');
    const trackStyle = window.getComputedStyle(track);
    const gap = Number.parseFloat(trackStyle.columnGap || trackStyle.gap) || 0;
    const distance = firstCard
        ? firstCard.getBoundingClientRect().width + gap
        : track.clientWidth * 0.8;
    const nextPosition = Math.max(
        0,
        Math.min(maxScroll, track.scrollLeft + direction * distance)
    );

    track.scrollTo({
        left: nextPosition,
        behavior: 'smooth'
    });
}
