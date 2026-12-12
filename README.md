# Servants de messe — Secteur Père Francis Yapo Yapo d’Adzopé

Plateforme en ligne de la **Coordination sectorielle des servants de messe** du secteur Père Francis Yapo Yapo d’Adzopé (diocèse d’Agboville).

Adresse publique : **https://servants-adzope.kesug.com**

Elle remplace les cahiers et les fichiers dispersés par un seul outil, commun aux 10 paroisses du secteur. On y trouve :

- la présentation du secteur ;
- les nouvelles ;
- les notes de formation, les classements et le tableau d’honneur ;
- les bulletins, diplômes, badges et attestations ;
- le suivi des séances du samedi et des activités ;
- l’espace personnel de chaque servant.

| | |
|---|---|
| Technologie | PHP 8.1+ et MySQL / MariaDB, sans framework ni Composer |
| Hébergement actuel | InfinityFree (offre gratuite), HTTPS automatique |
| Version | indiquée en bas du menu de l’administration (`VERSION_SITE` dans `app/helpers.php`) |

---

## Sommaire

1. [Vue d’ensemble : qui fait quoi](#1-vue-densemble--qui-fait-quoi)
2. [Guide du formateur](#2-guide-du-formateur)
3. [Guide du membre (servant)](#3-guide-du-membre-servant)
4. [Pages publiques](#4-pages-publiques)
5. [Guide du responsable du suivi](#5-guide-du-responsable-du-suivi)
6. [Guide de l’administrateur](#6-guide-de-ladministrateur)
7. [Règles de calcul appliquées automatiquement](#7-règles-de-calcul-appliquées-automatiquement)
8. [Installation](#8-installation)
9. [Mettre le site à jour](#9-mettre-le-site-à-jour)
10. [Sauvegarde et restauration](#10-sauvegarde-et-restauration)
11. [Sécurité](#11-sécurité)
12. [Problèmes fréquents et solutions](#12-problèmes-fréquents-et-solutions)
13. [Référencement Google](#13-référencement-google)
14. [Organisation du code](#14-organisation-du-code)

---

## 1. Vue d’ensemble : qui fait quoi

| Rôle | Comment on entre | Ce qu’on y fait |
|---|---|---|
| **Visiteur** | Libre, sans mot de passe | Accueil, Nouvelles, Paroisses, Classement général, Tableau d’honneur |
| **Formateurs d’une paroisse** | *Paroisses* › leur paroisse › *Espace des formateurs* › mot de passe de la paroisse | Liste des servants, notes, validation, envoi aux membres, impressions, cahier du samedi, comptes rendus, messages, propositions de renvoi |
| **Membre (servant)** | Menu *Membre* › identifiant personnel (ex. `CHAKOUJ4827`) | Ses notes, sa moyenne et ses rangs, son bulletin ; diplôme, badge et attestation s’il y a droit |
| **Responsable du suivi** | Pied de page › *Espace suivi* (`/suivi/connexion.php`), avec son code | Contrôle des cahiers du samedi et des comptes rendus de chaque paroisse, approbation ou rejet commenté, messages aux paroisses |
| **Administrateur** | Lien secret (une fois par appareil), puis onglet doré *Administration* et mot de passe | Semestres, publications, fin d’année, diplômes, bilan, exports, contenu du site, paroisses, sécurité, sauvegarde |

Les 10 paroisses du secteur, avec leur code de 3 lettres (qui commence l’identifiant de leurs membres) :

| Code | Paroisse | Code | Paroisse |
|---|---|---|---|
| CHA | Saint-Charles-Borromée d’Adzopé | PAU | Saint-Paul de Biéby |
| MAI | Sainte-Marie d’Adzopé | JOS | Saint-Joseph Époux d’Assikoi |
| MAR | Saints-Martyrs de l’Ouganda d’Adzopé | THE | Sainte-Thérèse d’Ananguié |
| JEA | Saint-Jean-Paul II d’Adzopé | JAC | Saint-Jacques de Moapé |
| MIC | Saint-Michel-Archange de Yakassé-Attobrou | IMM | Immaculée Conception d’Institut |

Les niveaux de formation sont :

- Niveau 1 Préparatoire (**N1P**) ;
- Niveau 1 Ancienneté (**N1A**) ;
- **Niveau 2** ;
- **Niveau 3**.

Sur téléphone, les barres de menu des espaces formateur, membre et suivi se replient avec le bouton **✕ Masquer** et réapparaissent avec **☰ Afficher**. Le menu de l’administration se ferme avec **Fermer le menu**.

---

## 2. Guide du formateur

### 2.1 Se connecter
1. Ouvrez le site, cliquez sur **Paroisses**, puis sur votre paroisse.
2. Cliquez sur **Espace des formateurs**.
3. Saisissez le mot de passe de la paroisse, puis cliquez sur **Entrer dans l’espace**.

Le mot de passe est remis personnellement par la coordination. Ne le partagez pas en groupe. Après 10 essais faux, l’accès est bloqué 15 minutes.

### 2.2 L’espace de la paroisse

Les onglets en haut donnent accès à chaque rubrique :

| Onglet | Contenu |
|---|---|
| **Les niveaux** | L’avancement de chaque niveau |
| **Messages** | La cloche 🔔 et le chiffre signalent les messages non lus |
| **Cahier de suivi** | La photo du cahier de chaque samedi |
| **Comptes rendus** | Les rapports d’activité avec photos |
| **Importer la liste** | L’inscription des servants à partir d’un fichier Excel |
| **Servants renvoyés** | Les propositions de renvoi |
| **Se déconnecter** | La sortie de l’espace |

Tout en bas de la page d’accueil de l’espace, renseignez une fois le nom de **l’aumônier** et du **responsable de la paroisse**. Ces noms sont imprimés sous les signatures des bulletins.

### 2.3 Inscrire les servants (import Excel)
1. Ouvrez **Importer la liste**, puis cliquez sur **Modèle Excel** (ou **Modèle CSV**).
2. Remplissez une ligne par servant avec trois colonnes obligatoires : **NOM**, **PRÉNOMS**, **NIVEAU**. Pour le niveau, écrivez `N1P`, `N1A`, `N2`, `N3`, ou le nom en toutes lettres.
3. Revenez sur la page, choisissez le fichier, puis cliquez sur **Vérifier le fichier**. Un aperçu indique les nouveaux membres, les niveaux modifiés, les membres déjà inscrits et les erreurs.
4. Choisissez l’option qui convient :
   - **Mettre à jour (conseillé)** : ajoute les nouveaux et corrige les niveaux, sans retirer personne ;
   - **Remplacer toute la liste** : retire de la paroisse ceux qui ne sont pas dans le fichier.
5. Cliquez sur **Mettre à jour la liste**. Chaque nouveau servant reçoit automatiquement son **identifiant personnel**.

Un fichier mal rempli est **refusé en entier**, avec le motif sur chaque ligne. C’est le cas si une colonne manque, si des prénoms sont vides, si un niveau est inconnu ou si un nom figure en double.

La liste des identifiants à remettre aux servants se télécharge (Excel) depuis **Les niveaux** › **Identifiants des membres**.

### 2.4 Saisir les notes

Ouvrez un niveau, par exemple **Niveau 2**. Chaque ligne correspond à un servant.

- **I1 à I5** : interrogations, coefficient 1.
- **D1 à D4** : devoirs, coefficient 2.
- Notez sur 20, de 0 à 20. Les décimales sont acceptées.
- **ABS** = absent. Le servant a 14 jours pour rattraper, sinon la note devient automatiquement 0.
- Le champ **Rechercher** filtre la liste par nom.

Ensuite, suivez les étapes numérotées en bas de la page, dans l’ordre :

| Étape | Bouton | Ce qui se passe |
|---|---|---|
| 1 | **Enregistrer** | Sauvegarde les notes. Moyennes et rangs sont calculés aussitôt. **Une note se verrouille 7 jours après sa saisie.** |
| 2 | **Valider le niveau** | Possible seulement si **tout le monde a le même nombre de notes**. Sinon le site indique ce qui manque. |
| 3 | **Envoyer aux membres** | Les servants voient leurs notes dans leur espace. |
| 4 | **Imprimer le classement** | Fiche A4 du niveau, à afficher ou à archiver. |
| 5 | **Imprimer les bulletins** | Disponible après l’envoi **et** la clôture du semestre par l’administration. Vous pouvez imprimer tous les bulletins du niveau d’un coup (un par page) ou le bulletin d’un seul servant (boutons à son nom). |

En fin d’année, quand les deux semestres sont clôturés, l’accueil de l’espace affiche **Fin de l’année** : bulletins annuels (tous, ou par niveau) et liste des admis et des ajournés. Les **notes de rattrapage** se saisissent alors dans chaque niveau.

### 2.5 Le cahier de suivi du samedi
Après chaque séance du samedi, ouvrez **Cahier de suivi** :

1. Choisissez le samedi.
2. Prenez la page du cahier en photo.
3. Ajoutez un commentaire si besoin.
4. Cliquez sur **Envoyer au responsable du suivi**.

- Un samedi oublié peut être rattrapé **jusqu’au samedi suivant**. Après ce délai, **l’espace des notes est bloqué** jusqu’à l’envoi. Le cahier et les comptes rendus restent accessibles.
- Si le responsable du suivi **rejette** un cahier, son commentaire arrive dans **Messages**. Vous avez alors 7 jours pour le renvoyer.
- Les samedis sans séance (vacances, fêtes) sont déclarés par le suivi : rien n’est exigé ces jours-là.

### 2.6 Les comptes rendus d’activité
Après une activité, ouvrez **Comptes rendus** :

1. Indiquez le titre, la date et le lieu.
2. Décrivez ce qui s’est passé.
3. Ajoutez des photos.
4. Cliquez sur **Envoyer au responsable du suivi**.

Le suivi approuve ou rejette le compte rendu. Une fois approuvé, il peut être publié sur la page d’accueil.

### 2.7 Messages
**Messages** contient deux choses :

- les informations de la coordination ;
- les validations et rejets de vos cahiers et comptes rendus.

Vous pouvez écrire au responsable du suivi à tout moment.

### 2.8 Servants renvoyés
**Servants renvoyés** sert à proposer le renvoi d’un servant :

1. Choisissez le servant.
2. Indiquez le motif, la date et une observation (lue seulement par l’administrateur).
3. Envoyez la proposition.

Le circuit ensuite est le suivant : **le formateur propose, l’administrateur valide dans *Publications*, puis clique sur *Publier***. La liste apparaît alors dans **Nouvelles**. Rien n’est rendu public sans cette validation.

### 2.9 Se déconnecter
Cliquez toujours sur **Se déconnecter** quand vous avez fini, surtout sur un téléphone ou un ordinateur partagé.

---

## 3. Guide du membre (servant)

1. Cliquez sur **Membre** dans le menu.
2. Saisissez votre **identifiant personnel**, remis par votre formateur.
3. Cliquez sur **Entrer dans mon espace**.

Après 15 essais faux, l’accès est bloqué 15 minutes.

Dans son espace, le servant trouve :

- **ses notes en détail**, sa **moyenne**, son **rang** dans la paroisse et dans le secteur, dès que le formateur a cliqué sur « Envoyer aux membres » ;
- des **onglets par semestre** et la **moyenne annuelle** ;
- **Mes documents à imprimer** :
  - le **bulletin**, après la clôture du semestre ;
  - le **diplôme d’honneur** et le **badge de lauréat** (à imprimer et découper), pour les 3 premiers de chaque niveau ;
  - le **bulletin annuel** en fin d’année ;
  - l’**attestation** de fin de formation après un Niveau 3 réussi ;
- **Mes tableaux d’honneur et badges** : toutes ses distinctions.

Pour sortir, il clique sur **Se déconnecter**.

---

## 4. Pages publiques

| Page | Contenu |
|---|---|
| **Accueil** | Présentation du secteur, bandeau, photos, dernières activités approuvées |
| **Nouvelles** | Activités à venir, activités réalisées avec photos, liste des renvoyés quand elle est publiée |
| **Paroisses** | Fiche de chaque paroisse et accès à l’espace des formateurs |
| **Classement général** | Les premiers de chaque niveau et le classement des paroisses, une fois publié |
| **Tableau d’honneur** | Les 3 meilleurs servants de chaque niveau, une fois publié |

Le classement détaillé d’une paroisse n’est **jamais public**. Seuls les formateurs le voient, et chaque membre voit uniquement son propre rang.

---

## 5. Guide du responsable du suivi

Accès : lien **Espace suivi** dans le pied de page, puis le code du suivi. L’administrateur peut changer ce code dans *Réglages*, et le responsable peut le changer dans son *Profil*.

- **Suivi des paroisses** : pour chaque paroisse, les cahiers du samedi et les comptes rendus, dans des tableaux filtrables par dates. Les photos s’ouvrent en plein écran.
- **Approuver**, ou **rejeter avec un commentaire** : le commentaire est envoyé automatiquement à la paroisse.
- **Publication sur le site** : les activités approuvées que vous publiez apparaissent sur l’accueil, dans « Nos dernières activités » (les 4 plus récentes).
- **Samedis sans séance** : aucun cahier n’est exigé ces jours-là, et personne n’est bloqué.
- **Messages** : écrire aux paroisses (une ou toutes) et lire leurs réponses.

---

## 6. Guide de l’administrateur

### Accès
Le lien secret d’administration s’ouvre **une fois sur chaque appareil** à autoriser (téléphone, ordinateur). L’onglet doré **Administration** apparaît alors dans le menu, uniquement sur ces appareils. On entre ensuite avec le mot de passe administrateur. Après 5 essais faux, l’accès est bloqué 15 minutes.

### Menu de l’administration

| Groupe | Page | Rôle |
|---|---|---|
| — | **Tableau de bord** | Vue générale, alertes (dont le rappel de sauvegarde), **fermeture temporaire de l’espace des formateurs** avec un motif (vacances…) |
| Site public | **Page d’accueil** | Textes, bandeau, photos, galerie |
| | **Nouvelles** | Activités à venir ou réalisées, avec images |
| | **Pied de page et contacts** | Coordonnées affichées en bas du site |
| Formation | **Semestres** | Dates de début et de fin, clôture |
| | **Paroisses** | Fiches, photos, mots de passe des formateurs |
| | **Publications** | Publier le classement général, le tableau d’honneur et les renvois proposés par les formateurs |
| | **Fin d’année** | Moyenne de passage (11 par défaut), admis et ajournés, rattrapages, bulletins annuels, lauréats ; **archiver et passer à l’année suivante** |
| | **Diplômes** | Diplômes particuliers (mérite, service…) |
| | **Historique des résultats** | Classements et tableaux d’honneur de chaque semestre, lauréats des années archivées |
| | **Bilan du semestre** | Statistiques et graphiques par paroisse et par niveau |
| | **Impressions et exports** | Documents PDF, bulletins et fiches par paroisse, fichiers Excel, notes d’une évaluation pour le diocèse |
| Suivi | **Suivi des cahiers**, **Activités réalisées**, **Messages aux paroisses**, **Espace suivi** | Contrôle des cahiers, registre des activités (rapport PDF, registre Excel), messagerie |
| Sécurité | **Sécurité et réglages** | Mot de passe, appareils autorisés, nouvelle clé secrète, code du suivi, journal |
| | **Sauvegarde** | Téléchargement de la sauvegarde complète (voir §10) |

### Un semestre type

1. **Semestres** : créez le semestre avec ses dates. Il s’ouvre automatiquement à la date de début.
2. Les formateurs saisissent, valident et envoient les notes.
3. À la date de fin, ou par clôture manuelle, le semestre est **clôturé** : plus de saisie, et les bulletins deviennent imprimables.
4. **Publications** : publiez le classement général et le tableau d’honneur, puis traitez les renvois proposés.
5. **Bilan** et **Impressions et exports** pour les archives et le diocèse.
6. **Sauvegarde** : téléchargez une sauvegarde complète.

### En fin d’année

1. Réglez la moyenne de passage.
2. Faites saisir les rattrapages.
3. Téléchargez admis, ajournés et lauréats.
4. Cliquez sur **Archiver et passer à l’année suivante**. Les résultats sont figés, les admis montent d’un niveau et un Niveau 3 réussi termine la formation. Une année archivée ne peut plus être rouverte.

---

## 7. Règles de calcul appliquées automatiquement

- **Notes** : au plus 5 interrogations (coefficient 1) et 4 devoirs (coefficient 2), notées de 0 à 20.
- **Moyenne** = (somme des interrogations + 2 × somme des devoirs) ÷ (nombre d’interrogations + 2 × nombre de devoirs).
- **Classement** : un servant est **classé** à partir de 2 interrogations et 1 devoir ; sinon il est « NC ». En cas d’**ex æquo**, même rang et ordre alphabétique.
- **Validation** d’un niveau : seulement si tous les membres ont le même nombre de notes.
- **ABS** : 14 jours pour rattraper, sinon 0. Une note est verrouillée 7 jours après sa saisie.
- **Semestre** : ouvert à sa date de début, clôturé à sa date de fin ou par l’administrateur.
- **Année** = 2 semestres. Moyenne annuelle = (S1 + S2) ÷ 2. Il faut 11 (réglable) pour passer ; sinon **rattrapage**, dont la note remplace la moyenne. Un Niveau 3 réussi donne l’**attestation**.
- **Lauréats** : les 3 premiers de chaque niveau du secteur reçoivent diplôme d’honneur et badge.
- **Cahier du samedi** : rattrapable jusqu’au samedi suivant ; sinon blocage de l’espace des notes. Un cahier rejeté doit être renvoyé sous 7 jours.
- **Identifiant d’un membre** = code de la paroisse (3 lettres) + 3 lettres du nom + 1 lettre du prénom + 4 chiffres. Exemple : `CHAACHE0020`.
- **Photos** : les photos de téléphone sont réduites automatiquement (1800 px) pour économiser l’espace.

### Impression en PDF
Chaque bouton « Imprimer » ouvre une page A4. Cliquez sur **Imprimer / Enregistrer en PDF**, puis choisissez **Enregistrer au format PDF** comme imprimante. Sur téléphone, le PDF peut ensuite être partagé par WhatsApp.

---

## 8. Installation

### Ce qu’il faut
- **PHP 8.1 ou plus** et **MySQL / MariaDB**, sur un serveur **Apache** (le fichier `.htaccess` est utilisé).
- Les extensions `pdo_mysql`, `mbstring` et `fileinfo`. L’extension `zip` est conseillée ; sans elle, le site crée et lit quand même les fichiers Excel et les sauvegardes.
- **HTTPS** activé. Sur InfinityFree, il est automatique pour le sous-domaine gratuit.

### Étapes (exemple InfinityFree)
1. **Créer la base** : panneau InfinityFree › *MySQL Databases*. Notez l’hôte (`sqlXXX.infinityfree.com`), le nom de la base, l’utilisateur (`if0_…`) et le mot de passe du compte d’hébergement.
2. **Envoyer les fichiers** : *File Manager* › dossier `htdocs` vide › envoyez le ZIP du site › *Extract*. `index.php`, `install.php` et les dossiers `app`, `admin`… doivent être **directement** dans `htdocs`.
3. **Configurer** : dans `app`, copiez `config.sample.php` en `config.php` et remplissez `db_host`, `db_name`, `db_user` et `db_pass`. Mettez les valeurs **entre apostrophes**. Laissez `base_path` vide si le site est à la racine.
4. **Installer** : ouvrez `https://votre-site/install.php` et choisissez le mot de passe administrateur. La page affiche **une seule fois** :
   - le lien secret d’administration ;
   - le mot de passe de chaque paroisse ;
   - le code du suivi.

   Le bouton de téléchargement en fichier TXT permet de tout garder sur **votre** appareil : rien n’est stocké en clair sur le serveur. Il est aussi possible de fournir à l’installation un fichier TXT d’accès préparé à l’avance. Il est lu sur le moment, puis jamais enregistré.
5. **Supprimez `install.php`** du serveur.
6. **Autorisez vos appareils** : ouvrez le lien secret sur votre téléphone puis sur votre ordinateur.
7. Le dossier `uploads` doit être accessible en écriture (permissions 755, parfois 775).

Sur un hébergement cPanel classique, la démarche est la même. Le dossier s’appelle alors `public_html`, et la base se crée dans *Bases de données MySQL*.

---

## 9. Mettre le site à jour

Les nouvelles tables et colonnes sont créées automatiquement à la première visite. La version affichée en bas du menu de l’administration permet de vérifier que la mise à jour est bien en ligne.

**À garder absolument :**
- `app/config.php` : les accès à la base ;
- le dossier `uploads/` : toutes les photos envoyées.

**Méthode sûre sur InfinityFree** (son gestionnaire de fichiers **n’écrase pas** les fichiers existants lors d’un *Extract*) :

1. Faites d’abord une **sauvegarde** (§10).
2. Dans `htdocs`, supprimez les anciens fichiers et dossiers du site, **sauf** `app/config.php` et `uploads/`. Dans `app`, ne gardez que `config.php`.
3. Envoyez le ZIP de mise à jour et faites *Extract*.
4. Vérifiez la version dans le menu de l’administration.

Avec FileZilla (FTP, hôte `ftpupload.net`, port 21), il suffit d’envoyer les nouveaux fichiers en acceptant le remplacement.

---

## 10. Sauvegarde et restauration

**Administration › Sécurité › Sauvegarde › Télécharger la sauvegarde complète.**

Vous recevez un `.zip` contenant :

- `base.sql` : toute la base, années archivées comprises ;
- `uploads/` : toutes les photos ;
- `LISEZ-MOI.txt`.

`app/config.php` n’est jamais inclus. Le tableau de bord rappelle la date de la dernière sauvegarde et passe à l’orange après 7 jours.

Conseil : une sauvegarde **chaque semaine** et après chaque clôture de semestre. Rangez-la hors du serveur (ordinateur, Google Drive, clé USB).

**Restaurer :**
1. phpMyAdmin › votre base › *Importer* › `base.sql`.
2. Remplacez le dossier `uploads` par celui de la sauvegarde.

Le site revient exactement à la date de la sauvegarde.

---

## 11. Sécurité

- **Mots de passe** : jamais stockés en clair, uniquement sous forme chiffrée (hachage). Le fichier TXT des accès reste sur l’appareil de l’administrateur.
- **Administration** : invisible sans le lien secret. Seuls les appareils autorisés voient l’onglet, et le mot de passe est demandé en plus.
- **Essais limités** à chaque porte d’entrée : administration (5 en 15 minutes), suivi (8), formateurs (10), membres (15). Le lien secret accepte 10 essais par heure.
- **Formulaires protégés** contre les envois frauduleux (jeton CSRF) ; sessions renouvelées à chaque connexion.
- **Changement de mot de passe d’une paroisse** : les formateurs connectés sont déconnectés. L’administrateur peut aussi **fermer temporairement** l’espace des formateurs depuis le tableau de bord, avec un motif.
- **`.htaccess`** :
  - bloque `app/`, `install/`, les fichiers cachés, les `.sql`, `.md` et `.log` ;
  - empêche l’exécution de tout programme dans `uploads/`.
- **Journal** de l’administration : il trace les actions importantes.

**À ne jamais faire :**
- partager en groupe le lien secret, le mot de passe administrateur, le code du suivi ou les mots de passe des paroisses ;
- publier `app/config.php` ou le fichier TXT des accès ;
- laisser `install.php` sur le serveur.

**Lien secret perdu :**
- **Depuis un appareil encore autorisé** : *Réglages › Créer une nouvelle clé*.
- **Si plus aucun appareil n’est autorisé** :
  1. Dans phpMyAdmin, videz la table `admin_appareils`.
  2. Dans la table `reglages`, supprimez la ligne `installe`.
  3. Remettez `install.php` sur le serveur et ouvrez-le.

  Les données sont conservées. Une nouvelle clé et de nouveaux mots de passe de paroisses sont alors générés.

---

## 12. Problèmes fréquents et solutions

| Symptôme | Cause | Solution |
|---|---|---|
| « Le site n’est pas encore configuré » | `app/config.php` absent ou supprimé | Recréez `app/config.php` à partir de `config.sample.php`. **Ne relancez pas l’installation.** |
| Erreur de connexion à la base | Valeurs fausses dans `config.php` | Vérifiez l’hôte (`sqlXXX.infinityfree.com`, pas `localhost`), le nom `if0_…_…`, l’utilisateur et le mot de passe (entre apostrophes). |
| Après une mise à jour, rien ne change | *Extract* n’a pas remplacé les fichiers | Suivez la méthode du §9, puis contrôlez la version dans le menu de l’administration. |
| Une photo ne s’affiche pas (404) | Photo jamais arrivée sur le serveur (envoi interrompu) | Renvoyez la photo. |
| Page d’erreur sur le `.htaccess` | InfinityFree refuse certaines directives dans les sous-dossiers | Ne mettez pas de `.htaccess` dans `uploads/` : la protection est déjà dans le `.htaccess` principal. |
| *File Manager* : « Authentication required… » | Session du gestionnaire de fichiers expirée | Rouvrez le gestionnaire depuis le panneau InfinityFree. |
| « Bloqué : notes incomplètes » | Tout le monde n’a pas le même nombre de notes | Complétez les notes manquantes, ou mettez ABS. |
| Espace des notes bloqué | Cahier du samedi non envoyé ou rejeté | Envoyez ou renvoyez le cahier dans *Cahier de suivi*. |
| Le bouton « Imprimer les bulletins » est grisé | Notes non envoyées ou semestre non clôturé | Envoyez aux membres, puis attendez la clôture du semestre. |
| Un membre ne voit pas ses notes | Le formateur n’a pas cliqué sur « Envoyer aux membres » | Faites l’étape 3 dans le niveau. |
| « Trop de tentatives » | Trop d’essais faux | Attendez 15 minutes (une heure pour le lien secret). |

---

## 13. Référencement Google

Le site est un site neuf sur un sous-domaine gratuit. Google peut mettre plusieurs semaines à le trouver seul. Pour accélérer :

1. Ouvrez **search.google.com/search-console**, cliquez sur **Ajouter une propriété** et choisissez **Préfixe de l’URL**. Ne choisissez pas *Domaine* : il faudrait modifier le DNS de `kesug.com`, qui n’est pas le vôtre.
2. Saisissez `https://servants-adzope.kesug.com`, sans `site:`.
3. Pour la validation, choisissez **Fichier HTML** : téléchargez le fichier `googleXXXX.html` et déposez-le **directement dans `htdocs`**, sous **son nom exact**. Contrôlez que `https://servants-adzope.kesug.com/googleXXXX.html` s’affiche, puis cliquez sur **Valider**.
4. Dans **Inspection de l’URL**, collez l’adresse du site, puis cliquez sur **Demander une indexation**.

Pour vérifier : tapez `site:servants-adzope.kesug.com` dans la recherche Google. Seules les pages publiques peuvent apparaître. Notes, espaces personnels et administration restent protégés.

---

## 14. Organisation du code

```
index.php, nouvelles.php, paroisses.php, paroisse.php,
classement.php, tableau-honneur.php, membre.php     Pages publiques et espace membre
formateur/    Espace des formateurs (niveaux, import, cahier, comptes rendus, messages, renvois)
suivi/        Espace du responsable du suivi
admin/        Administration
imprimer/     Documents A4 : bulletins, diplômes, badges, attestations, classements, rapports
app/          Cœur du site (inaccessible depuis le web)
  bootstrap.php   démarrage, session, mise à niveau automatique de la base
  config.php      accès MySQL (à créer, jamais publié)
  db.php          accès à la base
  auth.php        connexions (formateurs, membres, suivi, administrateur, appareils)
  calc.php        moyennes, rangs, ex æquo, résultats annuels
  helpers.php     constantes (niveaux, coefficients, délais, version), outils communs
  layout.php      en-tête, menus, pied de page, icônes
  xlsx.php        lecture et écriture Excel sans bibliothèque externe
  minizip.php     création de ZIP quand l’extension zip manque
  sauvegarde.php  sauvegarde complète (base + photos)
  suivi.php, activites.php, accueil.php   logique du suivi, des activités et de l’accueil
install/schema.sql   structure de la base
install.php          installation (à supprimer ensuite)
assets/              CSS, JavaScript, images du site
uploads/             photos envoyées (nouvelles, cahiers, comptes rendus, paroisses…)
```

Principales tables :

| Domaine | Tables |
|---|---|
| Formation | `paroisses`, `membres`, `semestres`, `notes`, `rattrapages`, `niveaux_etat`, `inscriptions` |
| Résultats | `publications`, `diplomes`, `renvois`, `archives_annee` |
| Suivi | `cahiers`, `comptes_rendus`, `photos_envoyees`, `samedis_libres`, `messages`, `activites`, `activite_photos` |
| Site | `nouvelles`, `accueil_photos`, `bandeau`, `galerie` |
| Sécurité | `reglages`, `admin_appareils`, `echecs_connexion`, `journal` |

Les réglages modifiables de la formation (niveaux, coefficients, délais) se trouvent en tête de `app/helpers.php`. À chaque nouvelle version, augmentez `VERSION_SITE` pour la voir dans le menu de l’administration.

---

*Coordination sectorielle des servants de messe — Secteur Père Francis Yapo Yapo d’Adzopé, diocèse d’Agboville.*
