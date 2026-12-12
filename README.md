# Servants de messe — Secteur Père Francis Yapo Yapo d’Adzopé

Site de la **Coordination sectorielle des servants de messe** (diocèse d’Agboville) :
présentation du secteur, nouvelles, gestion des notes des 10 paroisses, classements,
tableau d’honneur, bulletins, diplômes, badges et espace personnel de chaque servant.

Technologie : **PHP 8.1+ et MySQL / MariaDB**, sans framework ni Composer.
Il fonctionne sur un hébergement mutualisé classique (cPanel).

---

## 1. Installation chez l’hébergeur (environ 30 minutes)

### Ce qu’il faut
- Un hébergement avec **PHP 8.1 ou plus** et **MySQL** (Hostinger, LWS, o2switch, hébergeur local…).
- Un nom de domaine, avec le **certificat HTTPS** activé (souvent gratuit : « SSL / Let’s Encrypt » dans cPanel).
- Les extensions PHP `pdo_mysql`, `mbstring`, `fileinfo` (activées par défaut presque partout). L’extension `zip` est conseillée mais pas obligatoire : sans elle, le site lit et crée quand même les fichiers Excel.

### Étapes
1. **Créer la base de données** — cPanel › *Bases de données MySQL* :
   créez une base, un utilisateur avec un mot de passe, et donnez à cet utilisateur **tous les privilèges** sur la base.
   Notez : nom de la base, utilisateur, mot de passe.
2. **Envoyer les fichiers** — téléchargez ce dépôt (bouton *Code › Download ZIP* sur GitHub),
   puis dans cPanel › *Gestionnaire de fichiers* : envoyez le ZIP dans `public_html` et faites *Extraire*.
   Les fichiers `index.php`, `install.php`, les dossiers `app`, `admin`… doivent être **directement** dans `public_html`.
3. **Configurer** — dans le dossier `app`, copiez `config.sample.php` en `config.php`
   et remplissez les 3 lignes MySQL (`db_name`, `db_user`, `db_pass`).
   Si le site est dans un sous-dossier (ex. `monsite.ci/servants`), mettez `'base_path' => '/servants'`.
4. **Installer** — ouvrez `https://votre-site/install.php`, choisissez le **mot de passe administrateur** et validez.
   La page affiche **une seule fois** :
   - votre **lien secret d’administrateur** ;
   - le **mot de passe des formateurs de chaque paroisse** ;
   - le **code de l’espace « Suivi des paroisses »** (modifiable ensuite dans *Administration › Réglages*).
   Recopiez tout, puis **supprimez le fichier `install.php`** du serveur.
5. **Autoriser vos appareils** — ouvrez le lien secret sur votre téléphone puis sur votre ordinateur :
   l’onglet doré **« Administration »** apparaît dans le menu, uniquement sur ces appareils.
6. **Droits d’écriture** — le dossier `uploads` (et ses sous-dossiers) doit être accessible en écriture (permissions 755, parfois 775).

---

## 2. Qui fait quoi

| Rôle | Accès | Actions |
|---|---|---|
| **Visiteur** | Libre | Accueil, Nouvelles, Paroisses, Classement général (3 premiers par niveau + classement des paroisses), Tableau d’honneur |
| **Formateurs d’une paroisse** | Paroisses › leur paroisse › mot de passe commun | Importer la liste (Excel/CSV), ajouter/supprimer des membres, saisir les notes, **Enregistrer → Valider → Envoyer aux membres → Imprimer le classement → Imprimer les bulletins**, proposer un renvoi, **envoyer chaque samedi la photo du cahier de suivi**, **envoyer des comptes rendus d’activité avec photos** |
| **Membre (servant)** | Menu *Membre* › identifiant unique (ex. `CHAKOUJ4827`) | Voir ses notes, sa moyenne, ses rangs ; imprimer son bulletin ; diplôme, badge et tableau d’honneur s’il est lauréat ; attestation en fin de Niveau 3 |
| **Responsable du suivi** | Pied de page › *Espace suivi*, ou `/suivi/connexion.php`, avec son propre code (délégable) | Pour chaque paroisse : activités (comptes rendus) et cahiers du samedi dans des tableaux filtrables par dates, photos en plein écran, **approuver** ou **rejeter avec un commentaire** (envoyé automatiquement à la paroisse) ; samedis sans séance ; profil et code |
| **Administrateur** | Onglet *Administration* (appareils autorisés) + mot de passe | Semestres (dates, clôture), suivi des paroisses, publications, bilan, impressions, exports Excel, nouvelles, page d’accueil, paroisses, signatures, clé secrète |

## 3. Règles appliquées automatiquement
- 5 interrogations (coef. 1) et 4 devoirs (coef. 2) au maximum. Moyenne = (Σ interros + 2 × Σ devoirs) ÷ (nb interros + 2 × nb devoirs).
- Un niveau ne peut être **validé** que si **tous les membres ont le même nombre de notes**.
- **Classé** à partir de 2 interrogations et 1 devoir ; **ex æquo** : même rang, ordre alphabétique.
- **ABS** = absent : 2 semaines pour rattraper, sinon la note devient **0** automatiquement.
- Une note est **verrouillée 7 jours** après sa saisie.
- **Semestre** : ouvert automatiquement à sa date de début, **clôturé** à sa date de fin (ou par l’administrateur). Après clôture : plus aucune saisie ; les bulletins deviennent imprimables.
- **Année** = 2 semestres. Moyenne annuelle = (S1 + S2) ÷ 2 ; **11** pour passer ; sinon **rattrapage** (sa note remplace la moyenne). Niveau 3 réussi → **attestation**.
- Le classement d’une paroisse est **privé** (formateurs + espace de chaque membre). L’administrateur publie seul le classement général, le tableau d’honneur et la liste des renvoyés.
- **Cahier de suivi** : chaque samedi de séance, la paroisse envoie la photo du cahier. Un samedi oublié peut être rattrapé jusqu’au samedi suivant ; après, l’espace des notes de la paroisse est **bloqué** (seuls le cahier et les comptes rendus restent accessibles) jusqu’à l’envoi. L’administrateur peut déclarer des samedis sans séance (vacances…).
- **Cahier rejeté** par le responsable du suivi : la paroisse reçoit le commentaire et a 7 jours pour le renvoyer, sinon l’espace des notes est bloqué.
- **Comptes rendus d’activité** : titre, date, lieu, description et photos ; le responsable du suivi les reçoit dans son espace à part (hors administration).
- Les photos de téléphone sont automatiquement réduites (1800 px) pour économiser l’espace de l’hébergement.
- Identifiant d’un membre : code de la paroisse (3 lettres) + 3 lettres du nom + 1 lettre du prénom + 4 chiffres.

## 4. Impression en PDF
Les boutons « Imprimer » ouvrent une page A4 prête à imprimer. Cliquez sur
**« Imprimer / Enregistrer en PDF »** puis choisissez **« Enregistrer au format PDF »** comme imprimante.

## 4 bis. Fin d’année, historique et activités
*Administration › Fin d’année* :
1. Réglez la **moyenne de passage** (11 par défaut).
2. Après la clôture du semestre 2, les formateurs saisissent les **notes de rattrapage**.
3. Consultez et téléchargez :
   - les **admis et ajournés** : en PDF par paroisse ou pour toutes les paroisses, en Excel avec une feuille « Admis », une feuille « Ajournés » et une feuille par paroisse ;
   - le **classement annuel complet** (Excel) ;
   - les **bulletins annuels** ;
   - les **lauréats de l’année**.
4. **« Archiver et passer à l’année suivante »** :
   - fige les résultats ;
   - garde le niveau de chacun pour cette année ;
   - fait monter les admis (le Niveau 3 réussi termine la formation) ;
   - crée l’année suivante.

   Une année archivée ne peut plus être rouverte.

*Administration › Historique des résultats* : les tableaux d’honneur et les classements de chaque semestre, ainsi que les lauréats de chaque année archivée. Tout reste consultable à tout moment.

*Administration › Activités réalisées* : c’est le registre des activités. Pour chacune, on note :
- le nom, le type, la date, le lieu ;
- qui l’organise et le responsable ;
- les participants ;
- une description, un bilan et des photos.

Les comptes rendus des paroisses s’y ajoutent. On peut télécharger le rapport (PDF) et le registre (Excel), par année.

## 4 ter. Avant la mise en ligne (hébergement)
- `app/config.php` : `'debug' => false`, les identifiants MySQL de l’hébergeur, et `base_path` vide si le site est à la racine du domaine.
- Activez **HTTPS** et **supprimez `install.php`** après l’installation.
- Le fichier `.htaccess` protège `app/` et `install/` et bloque PHP dans `uploads/`. L’hébergement doit utiliser Apache, comme cPanel.
- Pour transférer vos données depuis XAMPP :
  1. phpMyAdmin local › *Exporter* ;
  2. phpMyAdmin de l’hébergeur › *Importer* ;
  3. copiez aussi le dossier `uploads`.
- Sauvegardez la base et le dossier `uploads` au moins une fois par semaine.

## Mise à jour d’un site déjà installé
Remplacez les fichiers (sauf `app/config.php` et le dossier `uploads`) : les nouvelles tables sont créées automatiquement à la première visite.

## 5. Sauvegardes
Activez la **sauvegarde automatique** proposée par l’hébergeur (base MySQL + dossier `uploads`).
Le plus simple : **Administration › Sécurité › Sauvegarde › « Télécharger la sauvegarde complète »**.
Vous recevez un `.zip` avec `base.sql` (toute la base, archives des années comprises), le dossier `uploads/`
et un `LISEZ-MOI.txt`. Le tableau de bord rappelle la date de la dernière sauvegarde (orange après 7 jours).
`app/config.php` n’est jamais inclus.

Pour restaurer : phpMyAdmin › votre base › *Importer* › `base.sql`, puis remplacez le dossier `uploads`.
Le site revient à la date de la sauvegarde.

Autre possibilité : cPanel › *phpMyAdmin* › votre base › *Exporter* (base seulement, sans les photos).

## 6. Perte du lien secret
Depuis un appareil encore autorisé : *Administration › Réglages › Créer une nouvelle clé*.
Si plus aucun appareil n’est autorisé : dans phpMyAdmin, videz la table `admin_appareils`, puis
dans `reglages` supprimez la ligne `installe` et relancez `install.php` (les données existantes sont conservées ;
une nouvelle clé et de nouveaux mots de passe de paroisses sont alors générés).
