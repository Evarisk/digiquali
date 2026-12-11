# [DigiQuali] [23.7.0] - Retrouver un contrôle par son objet ou par la plaque du véhicule

Description : la recherche de la liste des contrôles porte désormais aussi sur l'objet contrôlé et sur la carte grise du véhicule.

**Cette version demande Saturne 23.15.0 ou supérieur.**

## Nouvelles fonctionnalités et innovations

### Recherche dans la liste des contrôles

* **Par l'objet contrôlé** : le champ de recherche, à côté du titre de la liste, retrouve un contrôle par son équipement, son lot ou tout autre objet contrôlé, et plus seulement par sa référence ou son libellé.
* **Par la plaque du véhicule** : avec DoliCar, tapez une immatriculation, avec ou sans tirets, entière ou en partie, pour afficher les contrôles du véhicule.
* La recherche fonctionne même si la colonne « Objet contrôlé » ou « Carte grise » n'est pas affichée.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.7.0/recherche-plaque.png" alt="Liste des contrôles après la recherche de la plaque MN321PQ, tapée sans tirets : le rappel « Rechercher le critère MN321PQ dans les champs Réf., Objet contrôlé, Carte grise, Libellé » et un seul contrôle affiché, FC2502-0026">

## Testez les nouveautés maintenant

**Allez tester la recherche des contrôles sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.6.0](https://github.com/Evarisk/digiquali/compare/23.6.0...23.7.0) et 23.7.0

* [#2947] [Control] feat: objet contrôlé et carte grise dans la recherche de la liste des contrôles [`defc6efb`](https://github.com/Evarisk/digiquali/commit/defc6efb)
