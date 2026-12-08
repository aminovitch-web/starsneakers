function defiler(id, direction) {
    const liste = document.getElementById(id);

    if (liste) {
        liste.scrollBy({
            left: direction * liste.clientWidth * 0.8,
            behavior: 'smooth'
        });
    }
}