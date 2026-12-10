# [DigiQuali] [23.6.0] - Contrôle rapide OK / KO et verdict Apte / Inapte - Sessions de collecte des questionnaires

Description : depuis la page publique de suivi d'un objet, un appui sur OK ou KO crée son contrôle avec le modèle par défaut ; l'application le complète avec photos, message vocal et commentaire, puis le termine par un verdict Apte ou Inapte, signé et verrouillé en une fois. Les questionnaires gagnent les sessions de collecte : un seul lien ou QR code pour tous les répondants, chacun sur son propre questionnaire, avec invitations par e-mail et synthèse imprimable.

**Cette version demande Saturne 23.13.0 ou supérieur.**

**À installer avant Saturne 23.14.0, ou en même temps.** Avec une version plus ancienne de DigiQuali, Saturne 23.14.0 afficherait l'image par défaut dans l'en-tête des onglets Agenda, Documents et Notes d'un contrôle sans photo, alors que sa fiche n'en montre aucune.

## 🎬 La nouveauté en vidéo

<a href="https://youtu.be/2swfeqLQvfI"><img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/video_poster_23.6.0.jpeg" alt="DigiQuali 23.6.0 en vidéo (43 s) : contrôle rapide, verdict Apte / Inapte et sessions de collecte"></a>

*Cliquez sur l'image pour voir la vidéo sur YouTube (43 s).*

## Nouvelles fonctionnalités et innovations

### Contrôle rapide depuis la page publique de suivi

* **Modèle de contrôle par défaut** : chaque objet contrôlé (lot, produit, projet, tiers…) a un champ « Modèle de contrôle par défaut », et la configuration des modèles en propose un par type d'objet (Configuration de DigiQuali > Contrôles > Modèle, section « Modèle de contrôle par défaut des éléments »). Celui de l'objet passe avant celui de son type.
* Seuls les modèles de contrôle verrouillés et liés au type d'objet sont proposés. Un modèle archivé, déverrouillé ou délié depuis est ignoré.
* Sur la page publique de suivi d'un objet qui a un modèle par défaut, un utilisateur connecté qui peut créer des contrôles voit le bloc **« Contrôle rapide »** et ses trois boutons :
  * **double coche** : conforme, les questions OK / KO sont remplies en OK ;
  * **coche seule** : conforme, sans rien pré-remplir ;
  * **croix** : non conforme, les questions OK / KO sont remplies en KO.
* Un appui crée le contrôle avec ce modèle et ce verdict, laisse vides les autres questions, puis ouvre son écran de réponse dans l'application pour le compléter.

<img width="32%" src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/controle-rapide-suivi-public.png" alt="Page publique de suivi d'un lot sur téléphone : lot TPS-2026-001, « Aucun contrôle n'a encore été verrouillé pour cet objet », puis le bloc Contrôle rapide avec le modèle Contrôle équipement de premiers secours et ses trois boutons : double coche verte, coche en contour, croix rouge, et leur aide">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/modele-par-defaut-configuration.png" alt="Configuration de DigiQuali, section Modèle de contrôle par défaut des éléments : un modèle par type d'élément, MO2309-0008 Contrôle équipement de premiers secours pour les lots ; pour les produits, aucun modèle de contrôle verrouillé n'est lié à ce type d'élément">

### Finir un contrôle dans l'application : photos, vocal, commentaire, puis Apte ou Inapte

* Sur l'écran de réponse de l'application, la carte **« Photos, vocal et commentaire »** suit les questions : photos du contrôle (la plus récente devient sa photo s'il n'en a plus), messages vocaux (rangés dans ses documents) et commentaire, enregistré au fil de la saisie. Le tout reste modifiable jusqu'au verrouillage. Ceux d'un contrôle créé par le contrôle rapide s'y retrouvent.
* En fin de contrôle, **« Verdict du contrôle »** : **Apte** ou **Inapte**. Le choix ouvre une confirmation qui rappelle combien de questions ont une réponse, demande votre signature si elle manque encore, puis **« Valider et verrouiller »** : le contrôle est validé, signé et verrouillé en une fois, et apparaît aussitôt sur la page publique de l'objet.
* Si d'autres participants n'ont pas encore signé, le contrôle reste validé avec son verdict, à verrouiller depuis sa fiche après leur signature : la confirmation le dit avant l'envoi.
* Un contrôle créé par le contrôle rapide arrive avec le verdict de son bouton, déjà marqué : vous le confirmez ou le changez à la fin.
* Le verdict demande le droit « Définir le verdict du contrôle » ; sans lui, l'écran garde son bouton « Terminer », comme avant.

<img width="32%" src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/application-photos-vocal-commentaire.png" alt="Écran de réponse de l'application sur téléphone : la dernière question, la carte Photos, vocal et commentaire (appareil photo, médiathèque, micro, lecture) avec le commentaire « Trousse complète et rangée… », « Toutes les questions ont une réponse », puis Verdict du contrôle avec les boutons Apte et Inapte"> <img width="32%" src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/application-verdict-signature.png" alt="Confirmation Contrôle apte ? sur téléphone : « Vous avez répondu à 2 question(s) sur 2. Le contrôle sera verrouillé : il apparaîtra sur l'interface publique et ne sera plus modifiable. », la zone Votre signature avec une signature tracée, et les boutons Annuler et Valider et verrouiller">

### Sessions de collecte des questionnaires

* **« Ouvrir une session de collecte »** sur la fiche d'un questionnaire encore sans réponse : un seul lien, et son QR code à projeter ou à télécharger, pour tous les répondants. Chacun reçoit sa propre copie du questionnaire, la reprend s'il revient, et ne voit ni ne modifie jamais les réponses d'un autre.
* Le questionnaire de la session sert de modèle : ses questions s'affichent pour mémoire, on n'y répond pas, et son lien de réponse mène à la page de la session.
* **Réponses anonymes ou nominatives** : en mode nominatif, le répondant donne son nom, et son e-mail s'il le souhaite. Le mode ne change plus dès qu'un répondant a commencé.
* **Clôture planifiée** à une date et une heure, ou à la main par « Clôturer la collecte » (« Rouvrir la collecte » pour reprendre). Une fois la collecte close, le lien n'accepte plus de réponse, même commencée, et la page publique le dit.
* **Invités** (mode nominatif) : ajoutés un par un ou en collant des lignes « Nom ; e-mail » (200 au plus). Chacun reçoit par e-mail un lien personnel qui ouvre le questionnaire à son nom ; le tableau suit la date d'envoi, les relances et la réponse, y compris celle qu'un invité a donnée par le lien commun avec son adresse. « Relancer les non-répondants » écarte ceux déjà relancés depuis moins de 24 h.
* **Suivi** : les réponses de la session sur sa fiche, la **« Synthèse de la session »** imprimable (répondants, réponses commencées, taux de réponse des invités, répartition des choix et moyennes de chaque question, liste des répondants) et **« Exporter les réponses (CSV) »**. Seules les réponses envoyées comptent.
* Chaque questionnaire a désormais un **libellé**, affiché à côté de sa référence.
* La mise à jour ajoute d'elle-même à la base ce que demandent les sessions (libellé, clôture planifiée, mode nominatif, invités).

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/session-collecte-lien-qrcode.png" alt="Fiche du questionnaire Quiz de fin de formation : lien de la session de collecte, son QR code, Télécharger le QR code et Ouvrir la page de la session, modèle et libellé">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/session-collecte-reponses-invites.png" alt="Réponses de la session (6) : collecte ouverte depuis le 09/12/2026, clôture planifiée le 16/12/2026 à 18:00, réponses nominatives, la liste des réponses avec répondant et état, puis Invités (4) avec leur lien, leur relance et leur réponse, et les boutons Envoyer les invitations et Relancer les non-répondants">

<img width="32%" src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/session-collecte-page-publique.png" alt="Page de la session sur téléphone : nom et prénom demandés, e-mail facultatif, l'avis sur la conservation des réponses nominatives et le bouton Répondre au questionnaire">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/session-collecte-synthese.png" alt="Synthèse de la session imprimable : répondants, réponse commencée non envoyée, questionnaires ouverts, invités et taux de réponse, puis la répartition des choix de chaque question avec ses barres">

### Fiches regroupées en onglets

* **Fiche d'un contrôle** : ses onglets se regroupent en **Fiche** (contrôle, moyens de contrôle, participants, médias), **Plan d'action**, **Documents** (documents et notes), **Événements** et **Diffusion**.
* **Configuration de DigiQuali** : trois groupes, **Questions**, **Contrôles** et **Paramètres**, chacun avec ses sous-onglets.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/fiche-controle-onglets.png" alt="Fiche du contrôle FC2612-0107 : onglets Fiche, Plan d'action, Documents, Événements/Agenda et Diffusion, sous-onglets Contrôle, Moyens de contrôle, Participants et Médias, puis la fiche avec la nature du contrôle Obligatoire, sans crayon">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/administration-onglets.png" alt="Configuration de DigiQuali : groupes d'onglets Questions, Contrôles et Paramètres, et sous-onglets Modèle, Contrôle, Questionnaire et Cartographie du groupe Contrôles">

### Modèles et questions

* **Seuils de réponse correcte** sous le type des questions Pourcentage et Valeur numérique de la fiche d'un modèle : « Réponse correcte de 80 % à 100 % », « à partir de 90 % » ou « jusqu'à 25,5 », selon les bornes posées, avec le séparateur décimal de votre langue. Plus besoin d'ouvrir chaque question.
* **Photos OK / KO d'une question** par le bloc média de Saturne, à la création comme à la modification : appareil photo, fichiers, médiathèque et éditeur photo, qui choisit la photo affichée. La photo affichée supprimée est remplacée par la plus récente. Elles se modifient tant que la question n'est pas verrouillée.
* **Créer une nouvelle question depuis la fiche d'un groupe de questions**. Dans l'arbre d'un modèle, le « + » d'un groupe crée la question dans ce groupe et ouvre la question créée.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/modele-seuils-reponse.png" alt="Liste des questions liées d'un modèle : Taux de remplissage de la trousse, Pourcentage, réponse correcte de 80 % à 100 % ; Part des produits dans leur date de validité, réponse correcte à partir de 90 % ; Température du local de rangement, Valeur numérique, réponse correcte jusqu'à 25,5">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/question-photos-ok-ko.png" alt="Modification d'une question, Afficher les photos coché : Exemple de photo correcte et Exemple de photo incorrecte, chacun avec ses boutons appareil photo, médiathèque et fichiers">

### Fiches produit et lot

* Bouton **« Interface publique »**, avec le logo DigiQuali, sous la référence des fiches lot et produit : il ouvre la page publique de suivi.
* Le champ « Interface publique contrôle » s'étend aux produits, sur leur fiche et dans leur liste.
* Fiche produit : ligne **« Nouveau contrôle »** (modèles verrouillés liés aux produits, et « + ») qui crée le contrôle du produit, comme sur la fiche véhicule de DoliCar.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/lot-interface-publique.png" alt="Fiche du lot TPS-2026-001 : sous la référence, le bouton Interface publique avec le logo DigiQuali">

### Page publique de suivi

* Nouveau réglage (Configuration de DigiQuali > Contrôles > Contrôle) : **« Afficher les contrôles en attente sur l'interface publique »**, désactivé par défaut. Activé, la liste des contrôles montre aussi en tête les contrôles validés pas encore verrouillés, avec le badge « En attente de verrouillage ». Ils n'ont pas de verdict : ils ne changent ni l'état de l'objet ni la date du prochain contrôle.
* Un objet qui a des contrôles en cours mais aucun verrouillé n'affiche plus « Aucun contrôle n'a encore été réalisé », mais « Aucun contrôle n'a encore été verrouillé pour cet objet », sur l'onglet État comme sur la liste.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/reglage-controles-en-attente.png" alt="Réglage Afficher les contrôles en attente sur l'interface publique, désactivé, avec son explication">

### Processus : score moyen des activités

* La fiche d'un processus affiche le **score moyen des activités** : la moyenne de leurs scores actuels et celle de leurs scores cibles. Une activité sans score n'est pas comptée et ne tire pas la moyenne vers 0 %.
* Le score actuel moyen est vert quand il atteint la cible moyenne (ou sans cible), rouge sinon. Il suit sans recharger la page quand un score est modifié.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/processus-score-moyen.png" alt="Fiche du processus Achats et approvisionnement : Score moyen des activités, score actuel 81 % en vert et score cible 78.33 %">

### Liste des contrôles et création d'un contrôle

* Colonne **« Carte grise »** dans la liste des contrôles (avec DoliCar) : la carte grise rattachée au contrôle, ou celle du lot / numéro de série (VIN) qu'il contrôle. Recherche par immatriculation, avec ou sans tirets, et tri. Masquée par défaut : à cocher dans le choix des colonnes.
* Création d'un contrôle : les deux champs « Projet » se distinguent, **« Projet (plan d'action du contrôle) »** et **« Projet (objet contrôlé) »** ; chaque objet contrôlé porte la même mention.

### Application mobile

* Bouton **« Installer l'application »** en tête de l'accueil de l'application : DigiQuali s'ouvre ensuite depuis l'écran d'accueil du téléphone.

<img width="32%" src="https://raw.githubusercontent.com/nicolas-eoxia/DoliSMQ/refs/heads/assets/release-23.6.0/application-installer.png" alt="Accueil de l'application sur téléphone : bandeau Installer l'application, Ouvrez DigiQuali directement depuis votre écran d'accueil, bouton Installer, puis les compteurs Modèles, Contrôles DigiQuali et Questionnaires, et le dernier contrôle FC2612-0107">

## Améliorations & corrections

### Contrôles

* La **nature d'un contrôle** (obligatoire ou informative) vient désormais toujours de son modèle, quelle que soit la façon de le créer (formulaire, application, carnet de bord, clone) : le formulaire de création l'affiche, la fiche la montre sans crayon, et seul le modèle la change.
* Un contrôle dont le modèle est archivé ne se clone plus : le bouton Cloner est grisé et son infobulle dit quoi faire (désarchiver le modèle, ou créer le contrôle depuis un modèle en service).
* Fiches contrôle et questionnaire : le bouton Cloner est grisé, avec l'infobulle habituelle, pour un utilisateur qui ne peut pas créer, comme sur les fiches question et modèle.
* Le bloc Photo de la fiche contrôle range ses photos avec la photo du contrôle : une photo ajoutée depuis la fiche apparaît désormais aussi dans son document, sur la page publique de suivi et dans l'application.
* En répondant vite aux questions, un seul message « Sauvegarde réussie » s'affiche à la fois au lieu de s'empiler.

### Modèles, questions et groupes

* Chaque modification des questions d'un modèle ou d'un groupe laisse un événement dans son agenda : question ou groupe ajouté (nommé), groupe créé dans un groupe parent, ordre changé par glisser-déposer.
* Action de masse « Ajouter au modèle » de la liste des questions : les questions arrivent à la suite du modèle, comme depuis sa fiche, et un modèle verrouillé ou archivé est refusé avec le message habituel. À l'import, chaque sous-groupe se range à la suite dans son groupe.
* Un groupe ou une question créé depuis un groupe arrive en bas de ce groupe, et non plus en haut.
* Le glisser-déposer remet les réponses d'une question dans le bon ordre, sans avertissement.
* Le glisser-déposer des questions et des groupes de la fiche d'un modèle ne change que leur ordre, y compris à la racine du modèle et pour une question utilisée dans d'autres modèles ; dans un groupe, plus d'avertissement ni d'erreur.
* Une question ou un groupe rangé aussi dans un groupe d'un autre modèle reste à sa place, visible, sur la fiche du modèle.
* Arbre des questions et des groupes aligné comme l'arbre des groupements et unités de travail de Digirisk : les questions d'un groupe sont décalées d'un cran.
* Fiche d'un groupe de questions : les poignées de glisser-déposer, les liens de retrait et le formulaire d'ajout de questions ne s'affichent plus pour un utilisateur en lecture seule, comme pour un groupe verrouillé.
* Plus d'erreur fatale sur la fiche d'un modèle qui a des tags par défaut pour ses contrôles.
* Le contrat n'est plus proposé deux fois parmi les objets d'un modèle ; à la mise à jour, les modèles liés sous l'ancien nom du contrat le sont sous le nouveau.
* Export d'un modèle : plus d'avertissements à chaque export, et l'export global télécharge bien l'archive qu'il vient d'écrire.

### Documents

* Le document d'un questionnaire se génère à tous les statuts, brouillon compris, comme celui d'un contrôle.
* Fiches de contrôle ODT : plus de « {project_label} » écrit en toutes lettres dans la cellule Projet.
* Fiches de contrôle ODT avec photos : plus d'avertissement à la première génération après l'ajout de photos, ni d'arrêt de la génération sur une photo sans réponse (elle affiche « NA »).
* PDF d'un contrôle : une photo disparue ou illisible ne laisse plus de case grise vide ni de rangée de photos vide.

### Questionnaires

* Liste des questionnaires : un questionnaire que personne n'a encore rempli affiche le verdict gris N/A, et non plus KO.
* Page publique de réponse rechargée ou rouverte : les réponses aux questions à choix déjà enregistrées ne sont plus effacées quand on termine le questionnaire.

### Processus

* Les pages d'un processus ou d'un sous-processus sont nommées par leur type (« Modifier le processus »…) et la fiche affiche le type d'élément.
* La création, la modification et la suppression d'un processus ou d'un sous-processus laissent un événement dans son agenda.

### Affichage

* Fiche contrôle et fiche questionnaire lisibles sur un téléphone dont le navigateur se présente comme un ordinateur (Edge en affichage « ordinateur ») : boutons d'action réduits à leur icône, rangée Photo à sa hauteur.
* Fiche d'un modèle : le menu de gauche réduit ne disparaît plus un instant au chargement, la page ne se décale plus (avec Saturne 23.14.0).
* Création d'un contrôle ou d'un questionnaire : le « + » du modèle reste à droite de sa liste sur un petit écran.
* Pages publiques : le survol des gros boutons (« Nouveau contrôle », « Créer », « Commencer ») colore toute leur hauteur.
* Onglets Agenda, Documents et Notes d'un contrôle : la photo de l'en-tête suit la règle de sa fiche (voir l'avertissement en tête de ces notes).

### Avertissements et compatibilité

* Plus d'avertissements PHP quand un utilisateur sans aucun droit DigiQuali ouvre une page du module : l'accès reste refusé, sans bruit dans le journal.
* Registre des accidents de Digirisk : plus d'avertissement « Undefined array key » à la génération de son document.

## Testez les nouveautés maintenant

**Allez tester le contrôle rapide et le verdict Apte / Inapte de l'application sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.5.0](https://github.com/Evarisk/digiquali/compare/23.5.0...23.6.0) et 23.6.0

* [#2941] [PublicAnswer] fix: le champ caché d'une question à choix porte la réponse enregistrée, plus 0 [`5de63c25`](https://github.com/Evarisk/digiquali/commit/5de63c25)
* [#2939] [Control] feat: registration certificate column in the control list, searchable and sortable by plate [`9403aab1`](https://github.com/Evarisk/digiquali/commit/9403aab1)
* [#2937] [Sheet] fix: the export download script is printed after the page header; the global export links the zip it wrote [`fae82d17`](https://github.com/Evarisk/digiquali/commit/fae82d17)
* [#2931] [Control] fix: the nature of a control comes from its sheet and can no longer be changed on the control [`7bae4021`](https://github.com/Evarisk/digiquali/commit/7bae4021)
* [#2933] [Sheet] fix: mass add keeps the order of the sheet and its read-only status; imported sub-groups get a position [`45d5a49b`](https://github.com/Evarisk/digiquali/commit/45d5a49b)
* [#2932] [Sheet] fix: every change to the questions of a sheet or group leaves an agenda event [`4aefd7a0`](https://github.com/Evarisk/digiquali/commit/4aefd7a0)
* [#2929] [Clone] fix: cloning a control, survey, question or sheet needs the write right [`00f13861`](https://github.com/Evarisk/digiquali/commit/00f13861)
* [#2927] [Control] fix: no clone of a control whose sheet is archived, the button says why [`e6c63c51`](https://github.com/Evarisk/digiquali/commit/e6c63c51)
* [#2925] [Document] fix: generate the survey document at every status [`26bac4ff`](https://github.com/Evarisk/digiquali/commit/26bac4ff)
* [#2922] [Menu] fix: reduced left menu no longer flickers while a sheet card loads [`31c09bf6`](https://github.com/Evarisk/digiquali/commit/31c09bf6)
* [#2921] [Control] rework: contrôle rapide sans photo, vocal ni commentaire ; sur l'écran de réponse, ce bloc passe après les questions [`41b19082`](https://github.com/Evarisk/digiquali/commit/41b19082)
* [#2919] [Control] fix: Saturne tabs ask for the banner photo only when the control has one [`36729bea`](https://github.com/Evarisk/digiquali/commit/36729bea)
* [#2917] [Control] fix: le bloc Photo de la fiche contrôle range les photos sous control/<ref>, le dossier de la photo du contrôle [`ed28a462`](https://github.com/Evarisk/digiquali/commit/ed28a462)
* [#2912] [Control] feat: contrôle rapide à boutons-icônes avec un conforme sans pré-remplissage ; photos, vocal et commentaire sur l'écran de réponse [`643951ee`](https://github.com/Evarisk/digiquali/commit/643951ee)
* [#2913] [IHM] feat: onglets de la fiche contrôle regroupés (Fiche, Plan d'action, Documents, Événements, Diffusion) [`6176ee80`](https://github.com/Evarisk/digiquali/commit/6176ee80)
* [#2911] [IHM] feat: onglets de l'administration regroupés (Questions, Contrôles, Paramètres) [`df3bc260`](https://github.com/Evarisk/digiquali/commit/df3bc260)
* [#2909] [Control] style: contrôle rapide du suivi public au design de la page [`c8d631bc`](https://github.com/Evarisk/digiquali/commit/c8d631bc)
* [#2905] [Control] feat: contrôle rapide du suivi public avec le bloc média de Saturne (photo, vocal) et un commentaire [`43d3d77f`](https://github.com/Evarisk/digiquali/commit/43d3d77f)
* [#2906] [CSS] chore: digiquali.min.css et digiquali.min.js régénérés [`cefe6c3d`](https://github.com/Evarisk/digiquali/commit/cefe6c3d)
* [#2906] [PWA] feat: verdict Apte / Inapte, signature et verrouillage à la fin d'un contrôle [`6f74106e`](https://github.com/Evarisk/digiquali/commit/6f74106e)
* [#2898] [Control] feat: modèle par défaut par élément et gros bouton OK / KO (photo, vocal) sur le suivi public [`854c2168`](https://github.com/Evarisk/digiquali/commit/854c2168)
* [#2899] [Sheet] fix: arbre des questions et groupes aligné comme l'arbre GP/UT de Digirisk [`d5747f63`](https://github.com/Evarisk/digiquali/commit/d5747f63)
* [#2900] [Control] fix: le « + » du modèle reste à droite de sa liste sur un petit écran [`24286ed3`](https://github.com/Evarisk/digiquali/commit/24286ed3)
* [#2129] [JS] chore: digiquali.min.js régénéré [`c41a1767`](https://github.com/Evarisk/digiquali/commit/c41a1767)
* [#2129] [Sheet] fix: le « + » d'un groupe dans l'arbre crée la question dans ce groupe, ouvert sur la question créée [`4fd90ca2`](https://github.com/Evarisk/digiquali/commit/4fd90ca2)
* [#2129] [QuestionGroup] feat: créer une nouvelle question depuis la fiche d'un groupe de questions [`9eb8d68d`](https://github.com/Evarisk/digiquali/commit/9eb8d68d)
* [#2895] [CSS] chore: digiquali.min.css et digiquali.min.js régénérés [`a5c167ad`](https://github.com/Evarisk/digiquali/commit/a5c167ad)
* [#2894] [Sheet] fix: plus d'erreur fatale sur la fiche d'un modèle avec des tags par défaut du contrôle [`5b9cca54`](https://github.com/Evarisk/digiquali/commit/5b9cca54)
* [#2895] [Question] feat: photos OK / KO par le bloc média de Saturne [`41efa11d`](https://github.com/Evarisk/digiquali/commit/41efa11d)
* [#2892] [CSS] chore: digiquali.min.css régénéré [`5e8a299f`](https://github.com/Evarisk/digiquali/commit/5e8a299f)
* [#2892] [PublicControl] fix: survol des gros boutons de l'interface publique sur toute leur hauteur [`c25ab949`](https://github.com/Evarisk/digiquali/commit/c25ab949)
* [#2892] [Product] feat: création rapide de contrôle et interface publique sur la fiche produit [`2586b80d`](https://github.com/Evarisk/digiquali/commit/2586b80d)
* [#2885] [Control] fix: plus de « Undefined array key » dans Control::fetchAllWithLeftJoin() avec un filtre customsql ou t.xxx [`4faf0261`](https://github.com/Evarisk/digiquali/commit/4faf0261)
* [#2889] [QuestionGroup] fix: poignées, retrait et formulaire d'ajout de questions masqués sans droit d'écriture [`9c142513`](https://github.com/Evarisk/digiquali/commit/9c142513)
* [#2889] [QuestionGroup] fix: l'ajout de questions depuis la fiche d'un groupe exige le droit d'écriture et s'arrête après sa redirection [`4544ea6b`](https://github.com/Evarisk/digiquali/commit/4544ea6b)
* [#2882] [Sheet] fix: une question ou un groupe aussi rangé dans un groupe d'un autre modèle reste à sa place sur la fiche du modèle [`2a40a0fe`](https://github.com/Evarisk/digiquali/commit/2a40a0fe)
* [#2886] [PWA] add: bouton « Installer l'application » sur l'accueil de la PWA [`ddb975cd`](https://github.com/Evarisk/digiquali/commit/ddb975cd)
* [#2258] [Control] feat: création d'un contrôle, projet du plan d'action et objet contrôlé distingués [`8344b80b`](https://github.com/Evarisk/digiquali/commit/8344b80b)
* [#2255] [Sheet] fix: libellé du type et des seuils rendu par Question::getTypeLabelWithBounds() (baseline PHPStan du gabarit) [`98b8beff`](https://github.com/Evarisk/digiquali/commit/98b8beff)
* [#2255] [Sheet] feat: seuils de réponse correcte sous le type des questions de la fiche modèle [`f04f7576`](https://github.com/Evarisk/digiquali/commit/f04f7576)
* [#2880] [Question] fix: réordonnancement des réponses limité à Question::updateAnswersPosition(), positions et ids lus en entiers [`4a1cca3c`](https://github.com/Evarisk/digiquali/commit/4a1cca3c)
* [#2880] [Question] fix: plus de warning « Undefined variable $error » au réordonnancement des réponses et des questions d'un groupe [`a83385f6`](https://github.com/Evarisk/digiquali/commit/a83385f6)
* [#2341] [Control] fix: fiche contrôle lisible sur un téléphone qui se présente comme un ordinateur (Edge) [`74eb61dd`](https://github.com/Evarisk/digiquali/commit/74eb61dd)
* [#2877] [Process] fix: pages des processus nommées par leur type, type d'élément affiché [`b27bf729`](https://github.com/Evarisk/digiquali/commit/b27bf729)
* [#2298] [Question] fix: les réponses d'une question se réordonnent de nouveau par glisser-déposer [`d3f1083b`](https://github.com/Evarisk/digiquali/commit/d3f1083b)
* [#2276] [PublicControl] feat: contrôles en attente sur l'historique public, et « aucun contrôle verrouillé » quand des contrôles sont en cours [`52f525e1`](https://github.com/Evarisk/digiquali/commit/52f525e1)
* [#2286] [Process] fix: événements d'agenda à la création, modification et suppression d'un processus ou sous-processus [`da574862`](https://github.com/Evarisk/digiquali/commit/da574862)
* [#2283] [Activity] fix: getAverageScores() type ses activités comme fetchAll() les rend (PHPStan) [`30d7f4c7`](https://github.com/Evarisk/digiquali/commit/30d7f4c7)
* [#2283] [Activity] feat: score moyen des activités sur la fiche du processus [`6b197425`](https://github.com/Evarisk/digiquali/commit/6b197425)
* [Sheet] fix: positions des lignes d'un modèle et d'un groupe lues en entiers, sans warning [`4e83bccf`](https://github.com/Evarisk/digiquali/commit/4e83bccf)
* [#2870] [Sheet] fix: déplacer une ligne d'un modèle ne met plus à jour ses liens [`797a49a4`](https://github.com/Evarisk/digiquali/commit/797a49a4)
* [#2868] [Rights] fix: droits lus avec hasRight(), sans warning pour un utilisateur sans droit DigiQuali [`5e4898d2`](https://github.com/Evarisk/digiquali/commit/5e4898d2)
* [#2484] [Control] fix: un seul message « Sauvegarde réussie » à la fois quand on répond à la suite [`4742c418`](https://github.com/Evarisk/digiquali/commit/4742c418)
* [#2253] [QuestionGroup] fix: un groupe ou une question créé depuis un groupe arrive en bas de ce groupe [`2d5ef4f2`](https://github.com/Evarisk/digiquali/commit/2d5ef4f2)
* [#2047] [ControlDocument] fix: segment photos des fiches ODT sans warning ni erreur fatale [`87cff358`](https://github.com/Evarisk/digiquali/commit/87cff358)
* [#2336] [ControlDocument] fix: PDF sans photo illisible ni rangée de photos vide quand une photo a disparu [`6d835ab9`](https://github.com/Evarisk/digiquali/commit/6d835ab9)
* [#2849] [Document] fix: plus de « {project_label} » en toutes lettres dans la cellule Projet des fiches de contrôle ODT [`83aa300f`](https://github.com/Evarisk/digiquali/commit/83aa300f)
* [#2861] [Survey] fix: verdict N/A au lieu de KO pour un questionnaire sans aucune réponse [`7c37c067`](https://github.com/Evarisk/digiquali/commit/7c37c067)
* [#2128] [Sheet] fix: contract offered once, legacy 'contrat' links moved to 'contract' [`06ee7d56`](https://github.com/Evarisk/digiquali/commit/06ee7d56)
* [#2749] [Survey] fix: PHPStan, json_encode de Dolibarr et refus de l'application [`72e028e2`](https://github.com/Evarisk/digiquali/commit/72e028e2)
* [#2749] [Survey] fix: constats de la revue des sessions de collecte [`9947d85e`](https://github.com/Evarisk/digiquali/commit/9947d85e)
* [#2749] [Survey] fix: mise en page des formulaires de la session (options, invités) [`3158b8d2`](https://github.com/Evarisk/digiquali/commit/3158b8d2)
* [#2749] [Survey] fix: le questionnaire modèle d'une session n'est plus répondable [`043e7f7e`](https://github.com/Evarisk/digiquali/commit/043e7f7e)
* [#2749] [SCSS] feat: styles des sessions de collecte [`b3560b8d`](https://github.com/Evarisk/digiquali/commit/b3560b8d)
* [#2749] [Survey] feat: sessions de collecte, un lien commun et un questionnaire par répondant [`6d9a503c`](https://github.com/Evarisk/digiquali/commit/6d9a503c)
* [#2749] [DB] feat: colonnes des sessions de collecte [`bd306ae9`](https://github.com/Evarisk/digiquali/commit/bd306ae9)
