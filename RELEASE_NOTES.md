# [DigiQuali] [23.9.0] - Document d'un contrôle généré depuis la page de signature

Description : le document d'un contrôle se génère de nouveau depuis la page publique de signature, et les flèches de l'onglet Contrôles d'un objet fonctionnent.

## Améliorations & corrections

### Signature et document du contrôle

* Depuis la page publique de signature, la génération du document d'un contrôle s'arrêtait sur une erreur quand le modèle avait des groupes de questions. Le document se génère maintenant, et un modèle sans question n'écrit plus d'avertissement dans le journal.

### Onglet Contrôles d'un objet

* Dans l'onglet Contrôles d'un ticket, d'un projet ou d'un tiers, les flèches précédent / suivant du bandeau étaient sans effet. Elles mènent de nouveau à l'objet voisin.

### Journal de PHP

* Créer ou modifier une activité ou une évaluation sans élément lié n'écrit plus d'avertissement « json_decode » dans le journal (PHP 8.1 et suivants).

## Testez les nouveautés maintenant

**Allez signer un contrôle depuis sa page publique sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.8.0](https://github.com/Evarisk/digiquali/compare/23.8.0...23.9.0) et 23.9.0

* [#2959] [Classes] fix: json_decode() ne reçoit plus null quand un objet n'a pas d'élément lié [`80e46196`](https://github.com/Evarisk/digiquali/commit/80e46196)
* [#2966] [Contrôle] fix: flèches précédent / suivant de l'onglet Contrôles d'un objet [`c666badd`](https://github.com/Evarisk/digiquali/commit/c666badd)
* [#2964] [CI] add: contrôle du jeton CSRF dans l'intégration continue [`14afdf6a`](https://github.com/Evarisk/digiquali/commit/14afdf6a)
* [#2962] [ControlDocument] fix: test is_array() devenu inutile sur la liste des questions [`9f66103b`](https://github.com/Evarisk/digiquali/commit/9f66103b)
* [#2962] [ControlDocument] fix: charger la classe QuestionGroup dans le modèle ODT du contrôle [`6cdc68e7`](https://github.com/Evarisk/digiquali/commit/6cdc68e7)
