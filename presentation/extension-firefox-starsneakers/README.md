# Extension Firefox — Remplir le formulaire Star Sneakers

L’extension ajoute un menu contextuel pour préremplir le formulaire de création avec les données et les images de démonstration de Malik Diarra, Théo Mbala ou Yanis Traoré.

## Installation locale pour la présentation

1. Dans Firefox, ouvre `about:debugging#/runtime/this-firefox`.
2. Clique sur **Charger un module temporaire…**.
3. Sélectionne le fichier `manifest.json` de ce dossier.
4. Ouvre la page Star Sneakers **Ajouter un joueur et son produit** sur `http://localhost`.
5. Fais un clic droit sur la page, choisis **Star Sneakers — Remplir tout**, puis le joueur.
6. Vérifie le formulaire et les trois images, puis clique toi-même sur **Ajouter la sneaker**.

Le menu contient un choix par joueur. L’extension remplit aussi l’équipe, les champs produit, le stock à 50, le portrait, l’image publicitaire et l’image sneaker. Elle ne soumet jamais le formulaire.

Si le site s’ouvre sur `127.0.0.1` au lieu de `localhost`, l’extension fonctionne aussi. Pour un autre nom d’hôte, ajoute-le aux adresses de `manifest.json` avant de charger l’extension.

Les personnes, sneakers et campagnes de ce lot sont fictives. L’extension n’enregistre rien en base avant le clic manuel sur le bouton d’ajout.
