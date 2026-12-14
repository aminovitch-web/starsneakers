function defiler(id, direction) {
    const track = document.getElementById(id);

    if (!track || track.clientWidth === 0) {
        return;
    }

    const maxScroll = track.scrollWidth - track.clientWidth;

    if (maxScroll <= 0) {
        return;
    }

    const distance = track.clientWidth * 0.8;
    const nextPosition = Math.max(
        0,
        Math.min(maxScroll, track.scrollLeft + direction * distance)
    );

    track.scrollTo({
        left: nextPosition,
        behavior: 'smooth'
    });
}
