# [DigiQuali] [23.8.0] - Valider, réouvrir et verrouiller depuis DoliDroid - Fiche de contrôle sans erreur au journal

Description : les boutons à confirmation des fiches fonctionnent de nouveau dans l'application DoliDroid, et l'ouverture d'une fiche de contrôle n'écrit plus d'erreur dans le journal.

**Cette version demande Saturne 23.16.0 ou supérieur.**

## Améliorations & corrections

### Fiches dans DoliDroid

* **Valider, Réouvrir, OK/KO, Verrouiller et Cloner ouvrent leur confirmation** : dans l'application DoliDroid, ces boutons ne faisaient rien. Ils affichent maintenant la confirmation, comme sur un ordinateur. Cela concerne les fiches des contrôles, des questionnaires, des modèles, des questions et des groupes de questions. Un contrôle validé peut ainsi être réouvert depuis le téléphone pour compléter son plan d'action.

### Contrôles

* **Plus d'erreur au journal à l'ouverture d'une fiche de contrôle** : chaque affichage écrivait « getSummaryOfTimeSpent called on a not loaded task » dans `dolibarr.log`. Le temps passé n'est plus lu que pour une tâche existante.

## Testez les nouveautés maintenant

**Allez tester DigiQuali sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.7.0](https://github.com/Evarisk/digiquali/compare/23.7.0...23.8.0) et 23.8.0

* [#2953] [Control] fix: plus d'erreur « getSummaryOfTimeSpent called on a not loaded task » à l'affichage [`095d87de`](https://github.com/Evarisk/digiquali/commit/095d87de)
* [#2952] [Card] fix: DoliDroid, Valider, Réouvrir, OK/KO, Verrouiller et Cloner ouvrent leur confirmation [`5396590c`](https://github.com/Evarisk/digiquali/commit/5396590c)
