# Nouveaux joueurs fictifs — Star Sneakers

Ce lot comprend trois joueurs masculins entièrement fictifs, conçus comme données de démonstration. Les visuels sont générés et chaque joueur est associé à une équipe déjà disponible dans le formulaire.

## Contenu

- `portraits/` : images à sélectionner dans le champ **Image du joueur**.
- `pubimages/` : images à sélectionner dans le champ **Image publicitaire du joueur (image_pub)**.
- `sneakers/` : images à sélectionner dans le champ **Image du produit**.
- `nouveaux-joueurs.csv` : valeurs pour renseigner les champs du formulaire **Ajouter un joueur et son produit**.

Le CSV utilise le séparateur point-virgule. Les prix, tailles et stocks sont des valeurs d’exemple : adaptez-les à votre démonstration. Pour chaque ligne, choisissez **Créer un nouveau joueur**, saisissez le prénom et le nom, sélectionnez l’équipe indiquée, puis joignez les trois images dont les chemins sont donnés dans le CSV.

Les joueurs, modèles de sneakers, campagnes et éventuelles dédicaces sont fictifs. Ils ne représentent aucun partenariat réel.

## Remplir le formulaire depuis Firefox

L’extension de clic droit se trouve dans [`../extension-firefox-starsneakers`](../extension-firefox-starsneakers/README.md). Charge son `manifest.json` dans Firefox, ouvre le formulaire d’ajout, puis fais un clic droit et choisis le joueur. Elle remplit les champs et joint les trois images, sans envoyer le formulaire.
