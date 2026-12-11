-- Schéma MySQL / MariaDB — Coordination sectorielle des servants de messe
-- Encodage : utf8mb4

CREATE TABLE IF NOT EXISTS reglages (
  cle VARCHAR(64) NOT NULL PRIMARY KEY,
  valeur TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS paroisses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  code CHAR(3) NOT NULL,
  photo VARCHAR(120) NULL,
  aumonier VARCHAR(120) NULL,
  responsable VARCHAR(120) NULL,
  mdp_hash VARCHAR(255) NOT NULL,
  mdp_change_le DATETIME NULL,
  debloque_le DATETIME NULL,
  ordre INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_paroisse_code (code),
  UNIQUE KEY uq_paroisse_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS semestres (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  annee VARCHAR(9) NOT NULL,
  numero TINYINT NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  statut ENUM('a_venir','en_cours','cloture') NOT NULL DEFAULT 'a_venir',
  cloture_le DATETIME NULL,
  UNIQUE KEY uq_semestre (annee, numero)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membres (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  paroisse_id INT UNSIGNED NOT NULL,
  niveau ENUM('N1P','N1A','N2','N3') NOT NULL,
  nom VARCHAR(80) NOT NULL,
  prenoms VARCHAR(120) NOT NULL DEFAULT '',
  identifiant VARCHAR(16) NOT NULL,
  statut ENUM('actif','renvoye','retire','termine') NOT NULL DEFAULT 'actif',
  cree_le DATETIME NOT NULL,
  UNIQUE KEY uq_identifiant (identifiant),
  KEY k_membre_paroisse (paroisse_id, niveau, statut),
  CONSTRAINT fk_membre_paroisse FOREIGN KEY (paroisse_id) REFERENCES paroisses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  membre_id INT UNSIGNED NOT NULL,
  semestre_id INT UNSIGNED NOT NULL,
  type ENUM('I','D') NOT NULL,
  numero TINYINT NOT NULL,
  valeur DECIMAL(4,2) NULL,
  absent TINYINT(1) NOT NULL DEFAULT 0,
  absent_le DATE NULL,
  saisie_le DATETIME NOT NULL,
  UNIQUE KEY uq_note (membre_id, semestre_id, type, numero),
  KEY k_note_semestre (semestre_id),
  CONSTRAINT fk_note_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE,
  CONSTRAINT fk_note_semestre FOREIGN KEY (semestre_id) REFERENCES semestres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS niveaux_etat (
  paroisse_id INT UNSIGNED NOT NULL,
  niveau ENUM('N1P','N1A','N2','N3') NOT NULL,
  semestre_id INT UNSIGNED NOT NULL,
  etat ENUM('saisie','enregistre','valide','envoye') NOT NULL DEFAULT 'saisie',
  maj_le DATETIME NOT NULL,
  PRIMARY KEY (paroisse_id, niveau, semestre_id),
  CONSTRAINT fk_etat_paroisse FOREIGN KEY (paroisse_id) REFERENCES paroisses(id) ON DELETE CASCADE,
  CONSTRAINT fk_etat_semestre FOREIGN KEY (semestre_id) REFERENCES semestres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rattrapages (
  membre_id INT UNSIGNED NOT NULL,
  annee VARCHAR(9) NOT NULL,
  note DECIMAL(4,2) NOT NULL,
  saisie_le DATETIME NOT NULL,
  PRIMARY KEY (membre_id, annee),
  CONSTRAINT fk_rattrapage_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publications (
  semestre_id INT UNSIGNED NOT NULL,
  type ENUM('general','honneur','renvois') NOT NULL,
  publie_le DATETIME NOT NULL,
  PRIMARY KEY (semestre_id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS renvois (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  membre_id INT UNSIGNED NOT NULL,
  motif VARCHAR(80) NOT NULL,
  observation TEXT NULL,
  date_renvoi DATE NOT NULL,
  propose_le DATETIME NOT NULL,
  statut ENUM('propose','valide','refuse') NOT NULL DEFAULT 'propose',
  valide_le DATETIME NULL,
  CONSTRAINT fk_renvoi_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouvelles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  date_evt DATE NOT NULL,
  lieu VARCHAR(200) NULL,
  type ENUM('a_venir','realisee','annonce') NOT NULL DEFAULT 'a_venir',
  description TEXT NULL,
  image VARCHAR(120) NULL,
  statut ENUM('brouillon','en_ligne') NOT NULL DEFAULT 'en_ligne',
  cree_le DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS galerie (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  fichier VARCHAR(120) NOT NULL,
  legende VARCHAR(150) NULL,
  cree_le DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_appareils (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  jeton_hash CHAR(64) NOT NULL,
  nom VARCHAR(150) NOT NULL,
  reconnu_le DATETIME NOT NULL,
  derniere_visite DATETIME NOT NULL,
  UNIQUE KEY uq_jeton (jeton_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS echecs_connexion (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cle VARCHAR(100) NOT NULL,
  quand DATETIME NOT NULL,
  KEY k_echec (cle, quand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  quand DATETIME NOT NULL,
  qui VARCHAR(120) NOT NULL,
  action VARCHAR(80) NOT NULL,
  details TEXT NULL,
  KEY k_journal_quand (quand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Version 2 : comptes rendus d’activité et cahier de suivi ----------

CREATE TABLE IF NOT EXISTS comptes_rendus (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  paroisse_id INT UNSIGNED NOT NULL,
  titre VARCHAR(200) NOT NULL,
  date_activite DATE NOT NULL,
  lieu VARCHAR(200) NULL,
  description TEXT NULL,
  cree_le DATETIME NOT NULL,
  lu_le DATETIME NULL,
  statut ENUM('en_attente','approuve','rejete') NOT NULL DEFAULT 'en_attente',
  commentaire_suivi TEXT NULL,
  decide_le DATETIME NULL,
  publie_le DATETIME NULL,
  KEY k_cr_paroisse (paroisse_id, date_activite),
  CONSTRAINT fk_cr_paroisse FOREIGN KEY (paroisse_id) REFERENCES paroisses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cahiers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  paroisse_id INT UNSIGNED NOT NULL,
  samedi DATE NOT NULL,
  commentaire TEXT NULL,
  cree_le DATETIME NOT NULL,
  lu_le DATETIME NULL,
  statut ENUM('en_attente','approuve','rejete') NOT NULL DEFAULT 'en_attente',
  commentaire_suivi TEXT NULL,
  decide_le DATETIME NULL,
  UNIQUE KEY uq_cahier (paroisse_id, samedi),
  CONSTRAINT fk_cahier_paroisse FOREIGN KEY (paroisse_id) REFERENCES paroisses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photos_envoyees (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type ENUM('cr','cahier') NOT NULL,
  ref_id INT UNSIGNED NOT NULL,
  fichier VARCHAR(120) NOT NULL,
  KEY k_photo_ref (type, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Samedis sans séance (vacances, fêtes…) : paroisse_id = 0 pour tout le secteur
CREATE TABLE IF NOT EXISTS samedis_libres (
  samedi DATE NOT NULL,
  paroisse_id INT UNSIGNED NOT NULL DEFAULT 0,
  motif VARCHAR(150) NULL,
  PRIMARY KEY (samedi, paroisse_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Version 4 : photos du bandeau d’accueil ----------

CREATE TABLE IF NOT EXISTS bandeau (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  fichier VARCHAR(120) NOT NULL,
  legende VARCHAR(150) NULL,
  ordre INT NOT NULL DEFAULT 0,
  cree_le DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Version 5 : photos de toutes les sections de l’accueil ----------
-- section : bandeau, bureau, activites, aubes
-- fichier : « defaut:nom.jpg » (assets/img/accueil, livré avec le site) ou nom d’un fichier de uploads/accueil

CREATE TABLE IF NOT EXISTS accueil_photos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  section VARCHAR(20) NOT NULL,
  fichier VARCHAR(160) NOT NULL,
  legende VARCHAR(200) NULL,
  ordre INT NOT NULL DEFAULT 0,
  mise_en_avant TINYINT(1) NOT NULL DEFAULT 0,
  cree_le DATETIME NOT NULL,
  KEY k_accueil_section (section, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Version 7 : messagerie, diplômes, fin d’année ----------

-- Échanges entre l’espace suivi et chaque paroisse (genre decision : avis sur un envoi)
CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  paroisse_id INT UNSIGNED NOT NULL,
  sens ENUM('vers_paroisse','vers_suivi') NOT NULL,
  genre ENUM('message','decision') NOT NULL DEFAULT 'message',
  auteur VARCHAR(120) NOT NULL,
  sujet VARCHAR(200) NOT NULL,
  corps TEXT NULL,
  lien VARCHAR(200) NULL,
  cree_le DATETIME NOT NULL,
  lu_le DATETIME NULL,
  archive VARCHAR(40) NULL,
  KEY k_message (paroisse_id, sens, lu_le),
  CONSTRAINT fk_message_paroisse FOREIGN KEY (paroisse_id) REFERENCES paroisses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Diplômes créés par l’administrateur (membre_id facultatif)
CREATE TABLE IF NOT EXISTS diplomes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  membre_id INT UNSIGNED NULL,
  nom VARCHAR(80) NOT NULL,
  prenoms VARCHAR(120) NOT NULL DEFAULT '',
  paroisse_id INT UNSIGNED NULL,
  paroisse_nom VARCHAR(150) NOT NULL DEFAULT '',
  motif VARCHAR(255) NOT NULL,
  annee VARCHAR(9) NOT NULL,
  date_diplome DATE NOT NULL,
  cree_le DATETIME NOT NULL,
  KEY k_diplome_membre (membre_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Niveau de chaque membre pendant une année archivée (les membres changent de niveau ensuite)
CREATE TABLE IF NOT EXISTS inscriptions (
  membre_id INT UNSIGNED NOT NULL,
  annee VARCHAR(9) NOT NULL,
  niveau ENUM('N1P','N1A','N2','N3') NOT NULL,
  PRIMARY KEY (membre_id, annee),
  CONSTRAINT fk_inscription_membre FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Résultats figés d’une année archivée (admis, ajournés, lauréats), en JSON
CREATE TABLE IF NOT EXISTS archives_annee (
  annee VARCHAR(9) NOT NULL PRIMARY KEY,
  archive_le DATETIME NOT NULL,
  moyenne_passage DECIMAL(4,2) NOT NULL,
  resultats LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Version 9 : registre des activités réalisées ----------
-- paroisse_id NULL = activité organisée par le secteur

CREATE TABLE IF NOT EXISTS activites (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(200) NOT NULL,
  type VARCHAR(60) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NULL,
  lieu VARCHAR(200) NOT NULL,
  paroisse_id INT UNSIGNED NULL,
  responsable VARCHAR(150) NULL,
  participants INT UNSIGNED NULL,
  public_vise VARCHAR(150) NULL,
  description TEXT NULL,
  bilan TEXT NULL,
  cree_le DATETIME NOT NULL,
  KEY k_activite_date (date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activite_photos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  activite_id INT UNSIGNED NOT NULL,
  fichier VARCHAR(120) NOT NULL,
  KEY k_activite_photo (activite_id),
  CONSTRAINT fk_activite_photo FOREIGN KEY (activite_id) REFERENCES activites(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
