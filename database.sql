-- ================================================================
--  EduManager v2 – Schéma complet de la base de données
--  Nouvelles tables : users, logs, absences + améliorations
-- ================================================================

CREATE DATABASE IF NOT EXISTS edumanager
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE edumanager;

-- ---------------------------------------------------------------
-- Table : utilisateurs (authentification + rôles)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','enseignant','etudiant') DEFAULT 'enseignant',
    nom           VARCHAR(80),
    prenom        VARCHAR(80),
    email         VARCHAR(120),
    actif         TINYINT(1) DEFAULT 1,
    derniere_connexion DATETIME,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table : filieres
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS filieres (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(10)  NOT NULL UNIQUE,
    libelle     VARCHAR(100) NOT NULL,
    description TEXT,
    responsable VARCHAR(100),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table : classes
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS classes (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    filiere_id     INT NOT NULL,
    niveau         VARCHAR(10)  NOT NULL,
    libelle        VARCHAR(100) NOT NULL,
    annee_scolaire VARCHAR(9)   NOT NULL DEFAULT '2024-2025',
    capacite       INT DEFAULT 40,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table : etudiants
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS etudiants (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    matricule     VARCHAR(20)  NOT NULL UNIQUE,
    nom           VARCHAR(80)  NOT NULL,
    prenom        VARCHAR(80)  NOT NULL,
    date_naissance DATE,
    lieu_naissance VARCHAR(100),
    sexe          ENUM('M','F') DEFAULT 'M',
    nationalite   VARCHAR(60) DEFAULT 'Sénégalaise',
    email         VARCHAR(120),
    telephone     VARCHAR(20),
    adresse       TEXT,
    classe_id     INT NOT NULL,
    statut        ENUM('Actif','Suspendu','Diplômé','Abandonné') DEFAULT 'Actif',
    photo         VARCHAR(255) DEFAULT NULL,
    user_id       INT DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (classe_id)  REFERENCES classes(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id)    REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table : matieres
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS matieres (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(15)  NOT NULL UNIQUE,
    libelle     VARCHAR(120) NOT NULL,
    credits     TINYINT DEFAULT 3,
    coefficient DECIMAL(3,1) DEFAULT 1.0,
    filiere_id  INT NOT NULL,
    niveau      VARCHAR(10)  NOT NULL,
    semestre    TINYINT DEFAULT 1,
    enseignant  VARCHAR(100),
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table : notes
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notes (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id    INT NOT NULL,
    matiere_id     INT NOT NULL,
    session        ENUM('Normale','Rattrapage') DEFAULT 'Normale',
    semestre       TINYINT NOT NULL DEFAULT 1,
    note           DECIMAL(5,2) NOT NULL CHECK (note >= 0 AND note <= 20),
    annee_scolaire VARCHAR(9) DEFAULT '2024-2025',
    saisie_par     INT DEFAULT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id)  REFERENCES matieres(id)  ON DELETE CASCADE,
    FOREIGN KEY (saisie_par)  REFERENCES utilisateurs(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_note (etudiant_id, matiere_id, session, semestre, annee_scolaire)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table : absences
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS absences (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id  INT NOT NULL,
    matiere_id   INT NOT NULL,
    date_absence DATE NOT NULL,
    nb_heures    DECIMAL(3,1) DEFAULT 1.0,
    justifiee    TINYINT(1) DEFAULT 0,
    motif        VARCHAR(255),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id)  REFERENCES matieres(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table : logs (journal d'activité)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT DEFAULT NULL,
    username   VARCHAR(50),
    action     VARCHAR(50) NOT NULL,
    module     VARCHAR(50),
    details    TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ================================================================
--  Données de démonstration
-- ================================================================

-- Utilisateurs (mot de passe : "admin123" pour admin, "prof123" pour enseignants)
INSERT INTO utilisateurs (username, password_hash, role, nom, prenom, email) VALUES
('admin',    '$2y$12$8nOt2BJTM1kBc2BHI.EP0ugB5I5uRp9iW0HxzR1b.haTq1KMjZUte', 'admin',      'Admin',    'Système',  'admin@edu.sn'),
('prof_dia', '$2y$12$qNkAuZQwdBNX0m0lMitWoug3gm.vOx1J.24UF16xkJd2KkXm3FIuC',  'enseignant', 'Diagne',   'Moussa',   'moussa.diagne@edu.sn'),
('prof_fal', '$2y$12$qNkAuZQwdBNX0m0lMitWoug3gm.vOx1J.24UF16xkJd2KkXm3FIuC',  'enseignant', 'Fall',     'Ndèye',    'ndeye.fall@edu.sn');

-- Filières
INSERT INTO filieres (code, libelle, description, responsable) VALUES
('INFO',  'Informatique',       'Licence & Master en Informatique', 'Dr. Samba Diallo'),
('MATH',  'Mathématiques',      'Licence en Mathématiques Appliquées', 'Dr. Aminata Sow'),
('ECON',  'Économie',           'Licence en Sciences Économiques', 'Prof. Ibou Ndiaye'),
('GEO',   'Géographie',         'Licence en Géographie et Aménagement', 'Dr. Fatou Ba');

-- Classes
INSERT INTO classes (filiere_id, niveau, libelle, annee_scolaire, capacite) VALUES
(1, 'L1', 'L1 Informatique 2024-2025',    '2024-2025', 45),
(1, 'L2', 'L2 Informatique – IAGE',        '2024-2025', 40),
(1, 'L3', 'L3 Informatique',               '2024-2025', 35),
(2, 'L1', 'L1 Mathématiques',              '2024-2025', 40),
(3, 'L1', 'L1 Économie',                   '2024-2025', 50),
(4, 'L1', 'L1 Géographie',                 '2024-2025', 38);

-- Matières
INSERT INTO matieres (code, libelle, credits, coefficient, filiere_id, niveau, semestre, enseignant) VALUES
('INFO-L2-ALGO',  'Algorithmique Avancée',          4, 2.0, 1, 'L2', 1, 'Dr. Samba Diallo'),
('INFO-L2-PROBA', 'Probabilités & Statistiques',    3, 1.5, 1, 'L2', 1, 'Dr. Aminata Sow'),
('INFO-L2-RES',   'Réseaux Informatiques',           3, 1.5, 1, 'L2', 1, 'Ing. Cheikh Fall'),
('INFO-L2-BD',    'Bases de Données Relationnelles', 4, 2.0, 1, 'L2', 2, 'Dr. Samba Diallo'),
('INFO-L2-SYS',   'Systèmes d\'Exploitation',        3, 1.5, 1, 'L2', 2, 'Ing. Oumar Sarr'),
('INFO-L2-WEB',   'Développement Web Back-end',      3, 1.5, 1, 'L2', 2, 'M. Birane Dev'),
('INFO-L1-ALGO',  'Algorithmique de Base',            4, 2.0, 1, 'L1', 1, 'Dr. Samba Diallo'),
('INFO-L1-C',     'Programmation en C',               3, 1.5, 1, 'L1', 1, 'M. Ibou Kane');

-- Étudiants
INSERT INTO etudiants (matricule, nom, prenom, date_naissance, lieu_naissance, sexe, email, telephone, classe_id, statut) VALUES
('2024-INFO-001', 'Diallo',   'Mamadou',    '2003-05-14', 'Dakar',       'M', 'mamadou.diallo@edu.sn',   '77 123 45 67', 2, 'Actif'),
('2024-INFO-002', 'Sow',      'Fatou',      '2003-11-22', 'Ziguinchor',  'F', 'fatou.sow@edu.sn',         '78 234 56 78', 2, 'Actif'),
('2024-INFO-003', 'Ndiaye',   'Ibrahima',   '2002-08-30', 'Saint-Louis', 'M', 'ibrahima.ndiaye@edu.sn',   '70 345 67 89', 2, 'Actif'),
('2024-INFO-004', 'Ba',       'Aissatou',   '2003-02-17', 'Thiès',       'F', 'aissatou.ba@edu.sn',        '76 456 78 90', 2, 'Actif'),
('2024-INFO-005', 'Kane',     'Moussa',     '2004-07-09', 'Kaolack',     'M', 'moussa.kane@edu.sn',        '77 567 89 01', 1, 'Actif'),
('2024-INFO-006', 'Sarr',     'Aminata',    '2003-12-03', 'Ziguinchor',  'F', 'aminata.sarr@edu.sn',       '78 678 90 12', 1, 'Actif'),
('2024-INFO-007', 'Faye',     'Oumar',      '2003-09-15', 'Diourbel',    'M', 'oumar.faye@edu.sn',         '77 789 01 23', 2, 'Actif'),
('2024-INFO-008', 'Gueye',    'Rokhaya',    '2004-01-28', 'Dakar',       'F', 'rokhaya.gueye@edu.sn',      '76 890 12 34', 2, 'Actif'),
('2024-MATH-001', 'Faye',     'Cheikh',     '2003-04-25', 'Mbour',       'M', 'cheikh.faye@edu.sn',        '70 901 23 45', 4, 'Actif'),
('2024-ECON-001', 'Camara',   'Marième',    '2003-09-11', 'Kolda',       'F', 'marieme.camara@edu.sn',     '77 012 34 56', 5, 'Actif'),
('2023-INFO-010', 'Badji',    'Lamine',     '2002-06-20', 'Ziguinchor',  'M', 'lamine.badji@edu.sn',       '78 123 45 67', 3, 'Actif'),
('2024-INFO-009', 'Mendy',    'Cécile',     '2004-03-08', 'Ziguinchor',  'F', 'cecile.mendy@edu.sn',       '70 234 56 78', 2, 'Suspendu');

-- Notes
INSERT INTO notes (etudiant_id, matiere_id, session, semestre, note, annee_scolaire, saisie_par) VALUES
(1, 1, 'Normale', 1, 14.50, '2024-2025', 2),
(1, 2, 'Normale', 1, 12.00, '2024-2025', 3),
(1, 3, 'Normale', 1, 16.75, '2024-2025', 2),
(1, 4, 'Normale', 2, 13.25, '2024-2025', 2),
(1, 5, 'Normale', 2, 15.00, '2024-2025', 2),
(2, 1, 'Normale', 1, 17.00, '2024-2025', 2),
(2, 2, 'Normale', 1, 15.50, '2024-2025', 3),
(2, 3, 'Normale', 1, 14.00, '2024-2025', 2),
(2, 4, 'Normale', 2, 18.00, '2024-2025', 2),
(3, 1, 'Normale', 1,  9.50, '2024-2025', 2),
(3, 2, 'Rattrapage', 1, 11.00, '2024-2025', 3),
(3, 3, 'Normale', 1, 13.00, '2024-2025', 2),
(4, 1, 'Normale', 1, 18.00, '2024-2025', 2),
(4, 2, 'Normale', 1, 16.00, '2024-2025', 3),
(4, 3, 'Normale', 1, 19.00, '2024-2025', 2),
(4, 4, 'Normale', 2, 17.50, '2024-2025', 2),
(7, 1, 'Normale', 1, 11.00, '2024-2025', 2),
(7, 2, 'Normale', 1, 10.50, '2024-2025', 3),
(8, 1, 'Normale', 1, 13.50, '2024-2025', 2),
(8, 2, 'Normale', 1, 14.00, '2024-2025', 3);

-- Absences
INSERT INTO absences (etudiant_id, matiere_id, date_absence, nb_heures, justifiee, motif) VALUES
(1, 1, '2024-10-15', 2.0, 0, NULL),
(1, 2, '2024-11-05', 1.5, 1, 'Maladie (certificat médical)'),
(3, 1, '2024-10-22', 2.0, 0, NULL),
(3, 3, '2024-11-12', 1.5, 0, NULL),
(7, 2, '2024-10-30', 1.5, 1, 'Raison familiale'),
(12, 1,'2024-10-18', 2.0, 0, NULL),
(12, 3,'2024-11-08', 1.5, 0, NULL);

-- Logs initiaux
INSERT INTO logs (user_id, username, action, module, details, ip_address) VALUES
(1, 'admin', 'CREATE', 'etudiants', 'Création initiale des données de démonstration', '127.0.0.1'),
(1, 'admin', 'IMPORT', 'system',    'Importation de la base de données v2', '127.0.0.1');
