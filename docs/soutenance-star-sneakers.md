# Soutenance du projet Star Sneakers

> Document de préparation à la soutenance. Les noms du client, du prestataire et des membres de l’équipe sont à compléter selon le cadre réel du projet.

## Sommaire

1. Contexte
2. Problématique
3. État des lieux
4. Solutions
5. Méthodologie
6. Analyse fonctionnelle
7. Analyse conceptuelle
8. Architecture
9. Outils et technologies
10. Démonstration
11. Problèmes rencontrés
12. Conclusion

## 1. Contexte

### Le client

Star Sneakers est le commanditaire et le nom de la boutique étudiée. Le projet porte sur la vente et la mise en valeur de sneakers liées à la culture du basket et de la NBA. Le site doit permettre de découvrir un catalogue, de gérer un compte et de suivre des demandes d’expertise. Le nom de l’organisation cliente et son contexte commercial précis ne sont pas renseignés dans le dépôt : ils sont à préciser à l’oral.

### Le prestataire

Le prestataire est l’équipe projet qui a conçu et développé l’application dans le cadre de la formation. Les noms, rôles et contributions individuelles sont à compléter par les membres de l’équipe.

## 2. Problématique

Comment proposer une boutique en ligne spécialisée qui rassemble la découverte de sneakers de basket, la gestion d’un parcours client et un service de vérification d’authenticité, tout en conservant une navigation claire et une identité visuelle cohérente ?

Le site doit notamment répondre à trois besoins : présenter les produits et leur univers, sécuriser les interactions avec les comptes clients, et permettre à un expert de traiter une demande puis de fournir un certificat lorsque la paire est reconnue authentique.

## 3. État des lieux

Avant la solution, la découverte d’une collection spécialisée et le suivi d’une demande d’authentification peuvent être dispersés entre plusieurs supports. Le projet regroupe ces parcours dans une application web : accueil éditorial, catalogue, pages d’équipes et de joueurs, espace de compte, panier et suivi des expertises.

Le dépôt contient les vues PHP, les contrôleurs, les modèles d’accès aux données, les feuilles de style, les ressources visuelles, ainsi que des documents de conception. Les visuels du catalogue sont décrits dans [la documentation des ressources visuelles](star-sneakers-ressources-visuelles.md). Le dépôt comprend également un diagramme de cas d’utilisation et des fichiers de conception du MCD.

## 4. Solutions

La solution réalisée est une application web dynamique en PHP connectée à une base de données MySQL. Elle propose une vitrine et un catalogue orientés basket, ainsi qu’un espace de gestion pour les comptes, les commandes et les expertises.

### Solution retenue

- Présenter les sneakers par collection, équipe, joueur et fiche produit.
- Fournir les fonctions de compte, de connexion, de favoris, de panier et de commande.
- Permettre au client de demander et suivre une expertise.
- Donner à l’expert un parcours de traitement et de décision.
- Générer un certificat PDF paysage à partir des informations de la paire lorsque le résultat est authentique.
- Distinguer les rôles et contrôler l’accès aux actions sensibles côté serveur.

## 5. Méthodologie

Le travail s’organise autour des étapes suivantes :

1. Recenser les besoins et les profils d’utilisateurs.
2. Décrire les parcours avec les cas d’utilisation.
3. Concevoir les écrans, l’identité visuelle et le modèle de données.
4. Développer les fonctionnalités en séparant vues, contrôleurs et modèles.
5. Intégrer le catalogue, les ressources visuelles et le parcours d’expertise.
6. Vérifier les parcours principaux et corriger les problèmes relevés.

Pour la présentation orale, l’équipe peut préciser son organisation réelle : outils de suivi, répartition des tâches, fréquence des points et méthode de validation.

## 6. Analyse fonctionnelle

### Acteurs et cas d’utilisation

Les acteurs principaux sont le visiteur, le client, l’expert et l’administrateur ou gestionnaire de contenu. Selon les droits accordés, un utilisateur peut consulter le catalogue, créer un compte, gérer son panier et ses favoris, passer une commande, puis déposer et suivre une demande d’expertise. L’expert consulte les demandes qui lui sont accessibles, renseigne son analyse et clôture le traitement. L’application conserve le résultat et donne accès au certificat associé lorsqu’il existe.

Le diagramme disponible dans le dépôt est [star-sneakers-diagramme-de-cas-d-utilisation.png](star-sneakers-diagramme-de-cas-d-utilisation.png). Il peut servir de support pour commenter les interactions pendant la soutenance.

### Charte graphique

L’identité visuelle associe un univers sombre à des accents dorés, avec des touches violettes sur certains éléments liés au basket. Le logo Star Sneakers, les visuels de sneakers et les références aux terrains et aux équipes construisent l’univers de marque. Les contrastes sont utilisés pour hiérarchiser les titres, les actions principales et les informations secondaires.

### Wireframes

Les wireframes servent à valider la structure et les zones fonctionnelles avant la mise en forme finale : navigation, contenu principal, filtres, fiches, formulaires et actions. Les fichiers sources et ressources de conception se trouvent dans le dossier `database/` et dans les documents de conception du dépôt. À l’oral, présenter les écrans choisis et expliquer comment ils ont évolué vers les pages développées.

### Maquettes

Les maquettes précisent l’apparence des pages : couleurs, typographies, composants, images, alignements et états interactifs. Les pages développées reprennent cette direction graphique tout en s’adaptant aux contenus dynamiques de la base. Pour la démonstration, privilégier l’accueil, une page de catalogue, une fiche de sneaker, le compte client et le parcours d’expertise.

## 7. Analyse conceptuelle

### MCD

Le modèle conceptuel représente les objets métier et leurs relations avant leur traduction en tables. Les principaux domaines fonctionnels du projet sont les comptes et leurs rôles, les sneakers et leur classement, les commandes et leurs lignes, ainsi que les demandes d’expertise et les certificats. Le schéma exact et les cardinalités doivent être commentés à partir du MCD fourni, sans déduire une cardinalité qui n’y figure pas.

Le dossier contient notamment [MCD_starsneakers.loo](../database/MCD_starsneakers.loo) et [star-sneakers-modele-conceptuel-de-donnees.loo](star-sneakers-modele-conceptuel-de-donnees.loo). Les fichiers `.loo` sont des documents de travail de conception ; ouvrir celui retenu avec l’outil qui l’a créé pour afficher le diagramme.

### MLD

Le modèle logique de données traduit les entités du MCD en tables relationnelles, avec des identifiants, des clés étrangères et des contraintes. Il sert de référence pour la structure MySQL et les requêtes des modèles PHP. Le script de schéma à vérifier et présenter est [database/schema.sql](../database/schema.sql). Avant la soutenance, confirmer que ce script correspond bien à la base installée dans l’environnement de démonstration.

## 8. Architecture

L’application suit une organisation de type MVC :

- **Point d’entrée et routage** : `public/index.php` sélectionne le parcours en fonction du paramètre de page et appelle le contrôleur correspondant.
- **Contrôleurs** : `controllers/` traitent les requêtes, vérifient les données et orchestrent les actions.
- **Modèles** : `models/` portent les accès à la base de données, notamment pour le catalogue, les comptes et les expertises.
- **Vues** : `views/` construisent les pages HTML à partir des données préparées par les contrôleurs.
- **Services** : `services/` regroupent des fonctions partagées, comme la génération du certificat PDF et l’envoi de courriels.
- **Ressources publiques** : `public/style/`, `public/js/` et `public/images/` contiennent les styles, scripts et images servis au navigateur.
- **Stockage** : `storage/` contient des fichiers générés ou privés, tels que les certificats PDF, qui sont délivrés par un contrôleur après vérification des droits.

La connexion à MySQL est centralisée dans `config/database.php` et configurée à partir de variables d’environnement. Les identifiants ne doivent pas être intégrés au dépôt ni présentés pendant la démonstration.

## 9. Outils et technologies

- **PHP** pour le traitement serveur, le routage et la génération du PDF.
- **MySQL** pour stocker les données métier.
- **HTML** pour structurer les pages.
- **CSS** pour l’identité visuelle, les mises en page et l’adaptation aux écrans.
- **JavaScript** pour certaines interactions côté navigateur.
- **XAMPP / Apache** pour l’environnement local de développement, si c’est bien l’environnement utilisé par l’équipe.
- **Git** pour le versionnement du code, si le dépôt a été utilisé collectivement.
- **Outil de modélisation associé aux fichiers `.loo`** pour les diagrammes conceptuels ; préciser son nom exact à l’oral.

Les versions utilisées sont à relever dans l’environnement réel avant la soutenance.

## 10. Démonstration

Proposition de parcours de démonstration :

1. Présenter l’accueil et la navigation vers les collections.
2. Parcourir les sneakers par équipe ou par joueur.
3. Ouvrir une fiche produit et montrer les actions disponibles.
4. Se connecter avec un compte de démonstration et illustrer les fonctions client disponibles.
5. Ouvrir le suivi d’une expertise et présenter les états d’une demande.
6. Avec un compte expert de démonstration, traiter une demande de test et montrer le certificat généré ainsi que son téléchargement.

Préparer des comptes et des données de démonstration dédiés. Ne pas exposer de mots de passe réels, de données personnelles ou de clés de configuration.

## 11. Problèmes rencontrés

Les points à documenter pendant la soutenance doivent refléter les difficultés effectivement rencontrées par l’équipe. Les thèmes possibles, à confirmer, sont :

- la cohérence entre les vues, les contrôleurs et les données de la base ;
- la gestion des droits entre client, expert et administrateur ;
- la validation des formulaires et le traitement des erreurs ;
- l’affichage responsive des catalogues et des fiches ;
- la génération d’un PDF lisible avec des informations variables ;
- la disponibilité, le format et la cohérence des visuels ;
- la configuration locale de la base et des variables d’environnement.

Pour chaque problème réellement rencontré, expliquer le symptôme, sa cause, la solution retenue et ce qui pourrait être amélioré.

## 12. Conclusion

### Bilan du projet

Star Sneakers réunit une expérience de découverte de sneakers et un parcours d’expertise dans une même application. Le projet mobilise des compétences de conception fonctionnelle, de modélisation de données, de développement PHP/MySQL, d’intégration front-end et de gestion des accès. Les pistes d’évolution peuvent inclure l’amélioration de l’administration du catalogue, l’enrichissement des filtres, le suivi plus détaillé des commandes et l’optimisation de l’accessibilité et des performances.

### Bilan personnel

Chaque membre complète cette partie avec son expérience : tâches réalisées, compétences développées, difficulté la plus formatrice, contribution à l’équipe et axe de progression. Éviter un bilan générique : l’illustrer par un exemple concret issu du projet.

## Références du dépôt

- [Diagramme de cas d’utilisation](star-sneakers-diagramme-de-cas-d-utilisation.png)
- [Modèle conceptuel de données](star-sneakers-modele-conceptuel-de-donnees.loo)
- [Script de schéma SQL](../database/schema.sql)
- [Ressources visuelles du catalogue](star-sneakers-ressources-visuelles.md)
- [Génération du certificat PDF](../services/certificatePdf.php)
