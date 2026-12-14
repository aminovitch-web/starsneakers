<label for="catalog-category-filter">Filtrer par catégorie</label>
<select id="catalog-category-filter" name="category">
    <option value="all" <?= $selectedCategory === 'all' ? 'selected' : '' ?>>Toutes les catégories</option>
    <option value="teams" <?= $selectedCategory === 'teams' ? 'selected' : '' ?>>Équipes</option>
    <option value="players" <?= $selectedCategory === 'players' ? 'selected' : '' ?>>Joueurs</option>
    <option value="sneakers" <?= $selectedCategory === 'sneakers' ? 'selected' : '' ?>>Sneakers</option>
</select>
