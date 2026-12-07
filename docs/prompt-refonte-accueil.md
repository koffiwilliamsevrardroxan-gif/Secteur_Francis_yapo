# Prompt : refonte de la page d'accueil, du site et de l'administration

> À copier en entier dans Claude Code, ouvert dans le dossier `G:\xampp\htdocs\servants2`.
> Avant de lancer le prompt, faites `git pull origin site-php`.

---

Tu travailles sur le site PHP/MySQL de la **Coordination sectorielle des servants de messe, Secteur Père Francis Yapo Yapo d'Adzopé (Diocèse d'Agboville)**. Il tourne sous XAMPP à l'adresse `http://localhost/servants2`. Le dépôt Git est sur la branche `site-php`.

## 0. Avant de coder

1. Charge les skills **frontend-design** et **modern-web-guidance**, puis applique leurs règles tout au long du travail.
2. Lis `README.md`, `app/layout.php`, `app/helpers.php`, `app/suivi.php`, `index.php`, `admin/reglages.php` et `assets/css/style.css` pour comprendre l'existant.
3. Liste le contenu du dossier `images/` à la racine du site. Les noms de fichiers ci-dessous peuvent différer légèrement (majuscules, extension `.jpg`/`.jpeg`/`.png`, espaces). Fais la correspondance au plus proche et **regarde chaque image** avant de l'utiliser.
4. Rédige un court plan de design : palette, typographies, structure de chaque section. Montre-le-moi, puis code.

## 1. Contraintes à ne pas casser

- PHP 8.1, sans framework ni Composer. Garde toutes les fonctions existantes :
  - notes, classements, bulletins ;
  - espace formateur, espace membre, espace suivi et administration ;
  - blocage des cahiers ;
  - impressions et exports Excel.
- Garde la palette bleu ciel premium tirée du logo :
  - bleu nuit `#0B2A4A` ;
  - bleu `#0D6EDB` ;
  - bleu ciel `#3DB2F5` ;
  - orange `#F28C1B` ;
  - or `#E3AE34`.
- Garde aussi les polices actuelles : *Plus Jakarta Sans* et *Cormorant Garamond*.
- Sécurité :
  - jeton CSRF sur chaque formulaire ;
  - `e()` pour tout affichage ;
  - images envoyées via `enregistrer_image()`.
- Toute nouvelle table ou colonne passe par `install/schema.sql` et par `migrer_base()`. Augmente `VERSION_BASE`. La base existante se met alors à jour seule au premier chargement.
- Les photos du dossier `images/` sont les **photos par défaut**. Copie-les, optimisées (1800 px max, JPEG qualité 82), dans `assets/img/accueil/`. Ce dossier est versionné. Ajoute-les ensuite à la base par la migration, pour que l'administrateur puisse les remplacer ou les supprimer. Les photos ajoutées plus tard depuis l'administration vont dans `uploads/`.
- Responsive de 360 px à 1920 px, sans défilement horizontal.
- Le focus clavier doit être visible.
- Les animations sont désactivées si `prefers-reduced-motion: reduce`.
- Images en `loading="lazy"`, sauf la première du bandeau (`fetchpriority="high"`).

## 2. Page d'accueil (`index.php`)

### 2.1 Premier écran : bandeau animé

- **Au premier plan, au centre :** le logo du secteur (`assets/img/logo.jpg`) avec un halo lumineux. En dessous :
  - titre : **Coordination Sectorielle des Servants de Messe** ;
  - sous-titre : **Secteur Père Francis Yapo Yapo d'Adzopé, Diocèse d'Agboville** ;
  - deux boutons : « Découvrir nos paroisses » et « Lire les nouvelles ».
- **En arrière-plan,** les photos défilent **en glissant vers la gauche**, une à une, avec un léger zoom lent. Ordre :
  1. `ST_CHARLE.jpeg` : Paroisse Saint-Charles-Borromée d'Adzopé
  2. `STE_MARIE_PHOTO.jpeg` : Paroisse Sainte-Marie d'Adzopé
  3. `JEAN PAUL.jpeg` : Paroisse Saint-Jean-Paul II d'Adzopé
  4. `st_MARTYRS.jpeg` : Paroisse Saints-Martyrs de l'Ouganda d'Adzopé
- Un voile bleu nuit en dégradé garde le texte lisible. La légende (nom de la paroisse) s'affiche en bas à gauche.
- Commandes en bas à droite :
  - points de navigation avec barre de progression ;
  - bouton pause ;
  - glissement au doigt sur mobile.
- Le défilement s'arrête quand l'onglet est masqué.
- Réutilise le diaporama existant (`[data-diaporama]` dans `assets/js/app.js` et la table `bandeau`), en remplaçant le fondu par un glissement horizontal.
- Une seule chorégraphie d'entrée au chargement : le logo, puis le titre, puis les boutons.

### 2.2 Section « Bureau sectoriel »

- Utilise **toutes les photos du bureau sectoriel** : les fichiers qui commencent par `BS` dans `images/`.
- **Enlève l'année écrite sur les photos.** Regarde chaque image, repère l'année incrustée et recadre-la avec PHP GD pour la faire disparaître, sans couper les visages. Enregistre la copie recadrée et garde l'original intact. Si l'année ne peut pas être enlevée par recadrage sans couper des personnes, dis-le-moi et liste les images concernées.
- Présentation :
  - une grande photo mise en avant ;
  - les autres en **bande qui défile en continu** (marquee : défilement infini, pause au survol et au toucher) ;
  - clic sur une photo : plein écran, avec la visionneuse `.thumb[data-full]` existante.
- Ajoute un court texte d'introduction, modifiable dans l'administration.

### 2.3 Section « Nos activités »

Photos et légendes :

| Fichier | Légende |
|---|---|
| `adora` | *(à rédiger d'après l'image, par ex. « Adoration du Saint-Sacrement »)* |
| `adoration8stch` | *(à rédiger d'après l'image, par ex. « Adoration à la paroisse Saint-Charles-Borromée »)* |
| `cb` | Concours biblique 2026, Moapé |
| `visite_pass` | Journée d'inspection sectorielle |
| `aumônier` | Formation de l'aumônier sectoriel au camp sectoriel, Moapé |
| `bureau_sect_camp` | Bureau sectoriel au camp |
| `Meilleur_serv` | Concours Bon Pasteur 2026, Moapé |
| `match` | *(à rédiger d'après l'image, par ex. « Match de football au camp sectoriel »)* |

Pour les légendes à rédiger, regarde l'image et écris une légende courte et factuelle. Ne décris que ce qu'on voit.

Mise en page :
- une grille éditoriale aux tailles variées, avec une grande photo et plusieurs petites ;
- une apparition douce au défilement, une seule fois ;
- sur mobile, un carrousel horizontal à glisser.

### 2.4 Section « Prises d'aubes »

| Fichier | Légende |
|---|---|
| `st_MARTYRS.jpeg` | Prise d'aubes à la paroisse Saints-Martyrs de l'Ouganda |
| `prise-aube-yakasse` | Prise d'aubes à Yakassé-Attobrou |
| `prise-aube-st-charle` | Prise d'aubes à la paroisse Saint-Charles-Borromée d'Adzopé, 2017 |
| `moape` | Prise d'aubes à Moapé |

Présentation : une bande de photos qui défile lentement (marquee), avec la légende sur chaque photo. Clic sur une photo : plein écran.

### 2.5 Autres blocs de l'accueil

Garde ces blocs en les rendant plus beaux :
- chiffres clés ;
- « Qui sommes-nous ? » ;
- liste des paroisses avec photo ;
- dernières nouvelles.

Ordre conseillé :
1. Bandeau
2. Chiffres clés
3. Qui sommes-nous
4. Bureau sectoriel
5. Nos activités
6. Prises d'aubes
7. Nos paroisses
8. Dernières nouvelles

### 2.6 Règle générale pour les animations

Quand une section contient beaucoup de photos, utilise une bande qui défile en continu plutôt qu'une longue grille. L'animation doit rester fluide (`transform` uniquement) et s'arrêter si l'utilisateur réduit les animations.

### 2.7 Des animations sur TOUTE la page (demande explicite)

Je veux une page vivante, animée du haut jusqu'en bas, pas seulement le bandeau. C'est ma demande explicite : elle passe avant le conseil de « motion sparingly » du skill frontend-design. Les animations doivent rester élégantes, jamais criardes.

À mettre en place sur toute la page d'accueil :

- **En-tête :** il devient plus compact et légèrement translucide (flou d'arrière-plan) quand on fait défiler la page. Le lien du menu actif a un soulignement animé.
- **Bandeau :**
  - les photos glissent vers la gauche avec un zoom lent ;
  - le logo arrive en douceur avec un halo qui « respire » ;
  - le titre apparaît mot par mot ;
  - un léger effet de profondeur (parallaxe) quand on fait défiler la page ;
  - une petite flèche animée invite à descendre.
- **Apparition des sections :** chaque titre, texte, carte et photo apparaît au moment où il entre à l'écran. Utilise un fondu avec un léger glissement ou un zoom. Les éléments d'une même grille apparaissent l'un après l'autre (effet cascade).
  - Utilise les **animations liées au défilement CSS** (`animation-timeline: view()`) quand le navigateur les gère.
  - Sinon, prends `IntersectionObserver` comme solution de repli.
- **Chiffres clés :** les nombres comptent de 0 jusqu'à leur valeur quand ils apparaissent.
- **Titres de section :** un trait or ou orange se dessine sous le titre à son apparition.
- **Photos :**
  - zoom doux et voile qui se lève au survol, avec la légende qui monte ;
  - les bandes qui défilent (Bureau sectoriel, Prises d'aubes) tournent en continu, dans des sens opposés.
- **Cartes (paroisses, nouvelles) :** elles se soulèvent au survol avec une ombre plus marquée, et la photo zoome légèrement.
- **Boutons :** un reflet lumineux passe sur le bouton principal au survol, et une petite animation se joue au clic.
- **Séparateurs entre sections :** des vagues ou courbes aux couleurs du logo, avec un mouvement lent.
- **Visionneuse plein écran :** ouverture et fermeture avec un zoom fluide, et glissement entre les photos.
- **Changement de page :** une transition douce entre les pages du site, avec les View Transitions entre documents (`@view-transition { navigation: auto; }`).
- **Bouton « Revenir en haut » :** il apparaît après un certain défilement, avec un anneau de progression de lecture.

Sur les autres pages publiques (Nouvelles, Paroisses, Classement, Tableau d'honneur, Membre), applique le même langage d'animation, en plus discret :
- apparition des contenus au défilement ;
- cartes au survol ;
- podium du classement qui monte ;
- médailles qui brillent sur le tableau d'honneur.

Dans les espaces formateur, suivi et administration, garde des animations très légères (survols, ouverture des panneaux, messages de confirmation) pour ne pas gêner le travail.

Règles techniques pour toutes les animations :
- n'anime que `transform` et `opacity`, pour qu'elles restent fluides même sur un téléphone d'entrée de gamme ;
- regroupe tout dans `assets/css/style.css` et `assets/js/app.js`, sans bibliothèque externe ;
- si l'utilisateur a choisi `prefers-reduced-motion: reduce`, tout s'affiche directement, sans mouvement, et les bandes ne défilent plus ;
- aucun contenu ne doit rester invisible si le JavaScript ne se charge pas ;
- les animations ne doivent pas provoquer de décalage de mise en page (CLS).

## 3. Photos des paroisses

**Paroisses qui ont une photo dans `images/`.** Choisis pour chacune la plus belle photo, d'après son nom, et mets-la comme photo de la paroisse :

| Paroisse | Code | Photo |
|---|---|---|
| Saint-Charles-Borromée d'Adzopé | CHA | `ST_CHARLE.jpeg` |
| Sainte-Marie d'Adzopé | MAI | `STE_MARIE_PHOTO.jpeg` |
| Saint-Jean-Paul II d'Adzopé | JEA | `JEAN PAUL.jpeg` |
| Saints-Martyrs de l'Ouganda d'Adzopé | MAR | `st_MARTYRS.jpeg` |

- Ne remplace pas une photo déjà ajoutée par l'administrateur.
- Ne prends **aucune autre image** du dossier `images/` pour les autres paroisses.

**Les 6 autres paroisses** (MIC, PAU, JOS, THE, JAC, IMM) n'ont pas de photo pour l'instant. Garde le visuel par défaut actuel, mais rends-le élégant : dégradé bleu aux couleurs du logo avec le code de la paroisse. Je les ajouterai moi-même plus tard depuis l'administration.

**Où la photo de la paroisse apparaît :**
- sur `paroisses.php`, la carte de chaque paroisse montre sa photo. En cliquant, on ouvre la fiche de la paroisse :
  - grande photo ;
  - nom ;
  - code ;
  - aumônier ;
  - nombre de servants ;
- dans l'**espace formateur** de la paroisse (`formateur/index.php`), un bandeau en haut affiche la photo, le nom de la paroisse et l'aumônier ;
- dans l'**espace suivi**, sur la carte et la page de chaque paroisse.

**Dans l'administration** (*Administration › Paroisses*), chaque paroisse doit montrer clairement :
- sa photo actuelle en aperçu ;
- un bouton « Changer la photo », avec l'aperçu de la nouvelle image avant l'enregistrement ;
- un bouton « Retirer la photo », qui remet le visuel par défaut.

## 4. Pied de page

- **Supprime** les liens d'espace personnel : « Espace membre », « Espace suivi (accès par code) », et tout lien « espace visiteur » ou « espace personnel ».
- L'espace suivi reste accessible par son adresse directe, `/suivi/`.
- Mets seulement l'essentiel :
  - logo et nom complet du secteur, avec le diocèse ;
  - adresse, téléphone, e-mail ;
  - jours et heures de formation ;
  - liens : Accueil, Nouvelles, Paroisses, Classement général, Tableau d'honneur ;
  - réseaux sociaux s'ils sont renseignés ;
  - mention de copyright.
- Toutes ces informations sont modifiables dans l'administration.

## 5. Restructurer et embellir toutes les pages

Avec les skills **frontend-design** et **modern-web-guidance**, améliore tout le front-end du site. Je veux un rendu beau, éclatant, moderne et premium, avec des animations (voir 2.7), et chaque page bien structurée et bien présentée.

Passe en revue **chaque page** et donne-lui la même qualité premium, sans changer son fonctionnement :
- pages publiques : `nouvelles.php`, `paroisses.php`, `classement.php`, `tableau-honneur.php`, `membre.php` ;
- dossiers `formateur/`, `suivi/` et `admin/`.

Pour chaque page :
- un en-tête de page cohérent : titre plus courte phrase d'explication ;
- des espacements réguliers ;
- des tableaux lisibles sur mobile (défilement horizontal propre ou cartes) ;
- des boutons au texte clair, qui dit exactement ce qui va se passer ;
- des messages vides utiles, par exemple « Aucune nouvelle pour l'instant ».

Ne touche pas aux documents imprimables (`imprimer/`), sauf pour corriger un défaut visible.

## 6. Administration : tout contrôler, de façon bien rangée

**Principe :** tout ce qui s'affiche sur le site public doit pouvoir être changé depuis l'administration, sans toucher au code. Cela vaut pour les textes, les photos, les sections, les contacts et le pied de page. Les règles de blocage des cahiers aussi doivent se régler depuis l'administration. Si tu trouves un élément du site qui n'est pas encore modifiable, ajoute-le.

Réorganise l'administration avec un **menu latéral clair** (un menu déroulant sur mobile), en groupes :

1. **Tableau de bord** : vue d'ensemble, alertes (cahiers en retard, paroisses bloquées, semestre en cours).
2. **Site public**
   - **Page d'accueil**, avec un onglet par section :
     - **Bandeau** : photos, légendes, ordre, titre et sous-titre, texte des boutons, vitesse du défilement.
     - **Bureau sectoriel** : texte d'introduction ; photos (ajouter, légende, ordre, supprimer, mettre en avant).
     - **Nos activités** : photos, légendes, ordre.
     - **Prises d'aubes** : photos, légendes, ordre.
     - **Qui sommes-nous** : texte.
     - Pour chaque section, un interrupteur **afficher ou masquer** et la possibilité de changer son titre.

     Pour stocker ces photos, crée une table générique, par ex. `accueil_photos(section, fichier, legende, ordre, mise_en_avant)`. Fusionne-y la table `bandeau`, ou garde-la, selon ce qui est le plus simple et le plus propre.
   - **Nouvelles** : l'existant.
   - **Pied de page et contacts** : adresse, téléphone, e-mail, horaires, réseaux sociaux.
3. **Formation** : semestres, paroisses (photo avec aperçu, code, aumônier, mot de passe), publications, bilan, impressions et exports.
4. **Suivi des cahiers** (nouveau), pour régler le blocage :
   - activer ou désactiver le blocage automatique ;
   - date de début du suivi (réglage `cahier_debut`, déjà existant) ;
   - délai pour envoyer un cahier manqué avant blocage (aujourd'hui 7 jours, constante `DELAI_CAHIER_JOURS` dans `app/suivi.php`) ;
   - délai pour renvoyer un cahier rejeté (aujourd'hui 7 jours) ;
   - samedis sans séance ;
   - **débloquer une paroisse manuellement**, avec un motif enregistré au journal ;
   - texte du message affiché aux paroisses bloquées.

   Remplace les constantes par des réglages `reglage()` avec les valeurs actuelles par défaut. Les règles restent identiques tant que l'administrateur ne les change pas.
5. **Sécurité et réglages** : mot de passe administrateur, clé secrète et appareils, code de l'espace suivi, noms des signataires, journal.

Chaque écran de l'administration commence par une phrase qui explique à quoi il sert. Chaque enregistrement affiche un message de confirmation qui reprend le nom de l'action, par exemple « Photo ajoutée », « Réglages enregistrés ».

## 7. Vérifications avant de terminer

1. Ouvre chaque page modifiée sur `http://localhost/servants2`, en largeur ordinateur et en largeur téléphone. Vérifie qu'il n'y a ni erreur PHP ni erreur dans la console.
2. Teste dans l'administration :
   - ajouter, renommer, déplacer et supprimer une photo dans chaque section de l'accueil ;
   - masquer une section ;
   - changer le délai de blocage ;
   - débloquer une paroisse.
3. Vérifie qu'un formateur, un membre et l'espace suivi fonctionnent toujours.
4. Fais un résumé de ce qui a changé et de ce qui reste à faire. Liste les légendes que tu as rédigées toi-même, pour que je les valide.
5. Fais un commit clair, puis `git push origin site-php`.
