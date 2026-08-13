-- ============================================================
-- PROJET N°64 : Plateforme de gestion des contrats (Contract Management)
--               avec analyse des risques
-- Master 2 CCA - ESP Dakar - Audit des Systèmes d'Information
-- ============================================================
-- Base de données : gestion_contrats
-- Moteur : MySQL / MariaDB (XAMPP)
-- ============================================================

DROP DATABASE IF EXISTS gestion_contrats;
CREATE DATABASE gestion_contrats CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_contrats;

-- ------------------------------------------------------------
-- TABLE 1 : roles (gestion des 3 profils obligatoires)
-- ------------------------------------------------------------
CREATE TABLE roles (
    id_role INT AUTO_INCREMENT PRIMARY KEY,
    nom_role VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 2 : utilisateurs
-- ------------------------------------------------------------
CREATE TABLE utilisateurs (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,      -- password_hash() PHP
    id_role INT NOT NULL,
    statut ENUM('Actif','Inactif') NOT NULL DEFAULT 'Actif',
    derniere_connexion DATETIME DEFAULT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_util_role FOREIGN KEY (id_role) REFERENCES roles(id_role)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 3 : clients (parties prenantes des contrats)
-- ------------------------------------------------------------
CREATE TABLE clients (
    id_client INT AUTO_INCREMENT PRIMARY KEY,
    nom_client VARCHAR(150) NOT NULL,
    type_client ENUM('Entreprise','Particulier','Administration') NOT NULL DEFAULT 'Entreprise',
    email VARCHAR(150) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    adresse VARCHAR(255) DEFAULT NULL,
    ninea_nif VARCHAR(50) DEFAULT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 4 : types_contrats (référentiel)
-- ------------------------------------------------------------
CREATE TABLE types_contrats (
    id_type INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 5 : contrats (entité centrale)
-- ------------------------------------------------------------
CREATE TABLE contrats (
    id_contrat INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(50) NOT NULL UNIQUE,
    titre VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    id_client INT NOT NULL,
    id_type INT NOT NULL,
    id_responsable INT NOT NULL,               -- utilisateur en charge du contrat
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    montant DECIMAL(15,2) NOT NULL DEFAULT 0,
    devise VARCHAR(10) NOT NULL DEFAULT 'FCFA',
    statut ENUM('Brouillon','Actif','En_attente','Expire','Resilie','Cloture') NOT NULL DEFAULT 'Brouillon',
    niveau_risque_global ENUM('Faible','Moyen','Eleve','Critique') NOT NULL DEFAULT 'Faible',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_contrat_client FOREIGN KEY (id_client) REFERENCES clients(id_client)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_contrat_type FOREIGN KEY (id_type) REFERENCES types_contrats(id_type)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_contrat_resp FOREIGN KEY (id_responsable) REFERENCES utilisateurs(id_utilisateur)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 6 : risques (analyse des risques liée à chaque contrat)
-- ------------------------------------------------------------
CREATE TABLE risques (
    id_risque INT AUTO_INCREMENT PRIMARY KEY,
    id_contrat INT NOT NULL,
    categorie_risque ENUM('Financier','Juridique','Operationnel','Conformite','Reputation','Autre') NOT NULL,
    description TEXT NOT NULL,
    probabilite TINYINT NOT NULL CHECK (probabilite BETWEEN 1 AND 5),
    impact TINYINT NOT NULL CHECK (impact BETWEEN 1 AND 5),
    score_risque TINYINT GENERATED ALWAYS AS (probabilite * impact) STORED,
    mesures_mitigation TEXT DEFAULT NULL,
    id_evaluateur INT NOT NULL,
    date_evaluation DATE NOT NULL,
    CONSTRAINT fk_risque_contrat FOREIGN KEY (id_contrat) REFERENCES contrats(id_contrat)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_risque_eval FOREIGN KEY (id_evaluateur) REFERENCES utilisateurs(id_utilisateur)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 7 : documents_contrats (pièces jointes)
-- ------------------------------------------------------------
CREATE TABLE documents_contrats (
    id_document INT AUTO_INCREMENT PRIMARY KEY,
    id_contrat INT NOT NULL,
    nom_fichier VARCHAR(255) NOT NULL,
    chemin_fichier VARCHAR(255) NOT NULL,
    type_document VARCHAR(50) DEFAULT NULL,
    id_uploader INT NOT NULL,
    date_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_doc_contrat FOREIGN KEY (id_contrat) REFERENCES contrats(id_contrat)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_doc_uploader FOREIGN KEY (id_uploader) REFERENCES utilisateurs(id_utilisateur)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 8 : journal_audit (audit trail horodaté - exigence d'audit SI)
-- ------------------------------------------------------------
CREATE TABLE journal_audit (
    id_audit INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,            -- ex: CONNEXION, CREATION_CONTRAT, MODIFICATION_CONTRAT...
    entite_concernee VARCHAR(50) DEFAULT NULL, -- ex: contrats, utilisateurs...
    id_entite INT DEFAULT NULL,
    details TEXT DEFAULT NULL,
    adresse_ip VARCHAR(45) DEFAULT NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_util FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE 9 : notifications (traçabilité des emails automatiques)
-- ------------------------------------------------------------
CREATE TABLE notifications (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    id_contrat INT DEFAULT NULL,
    type_notification VARCHAR(50) NOT NULL,   -- ex: EXPIRATION_PROCHE, NOUVEAU_CONTRAT
    destinataire VARCHAR(150) NOT NULL,
    sujet VARCHAR(200) NOT NULL,
    statut_envoi ENUM('Envoye','Echec') NOT NULL DEFAULT 'Envoye',
    date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_contrat FOREIGN KEY (id_contrat) REFERENCES contrats(id_contrat)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Index utiles pour la recherche / les filtres / la pagination
CREATE INDEX idx_contrats_statut ON contrats(statut);
CREATE INDEX idx_contrats_risque ON contrats(niveau_risque_global);
CREATE INDEX idx_contrats_datefin ON contrats(date_fin);
CREATE INDEX idx_contrats_titre ON contrats(titre);
CREATE INDEX idx_audit_date ON journal_audit(date_action);

-- ============================================================
-- DONNEES DE DEMONSTRATION
-- ============================================================

-- Rôles (3 profils obligatoires du cahier des charges)
INSERT INTO roles (nom_role, description) VALUES
('Administrateur', 'Acces total : gestion des utilisateurs, contrats, risques, audit'),
('Utilisateur_Avance', 'Gestion des contrats et des risques, pas de gestion des utilisateurs'),
('Utilisateur_Standard', 'Consultation et saisie limitee, pas de suppression');

-- Utilisateurs de test (mot de passe pour TOUS : Password123! )
-- Hash bcrypt genere avec password_hash() cote PHP (compatible password_verify)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, id_role, statut) VALUES
('Diop', 'Cheikh', 'admin@gestioncontrats.sn', '$2b$10$HTE25fB.7NKhx4NxN0sjqeoIIEKxL77pcRxTnPpYmNBOMe8HJ72Ra', 1, 'Actif'),
('Fall', 'Aminata', 'avance@gestioncontrats.sn', '$2b$10$HTE25fB.7NKhx4NxN0sjqeoIIEKxL77pcRxTnPpYmNBOMe8HJ72Ra', 2, 'Actif'),
('Ndiaye', 'Moussa', 'standard@gestioncontrats.sn', '$2b$10$HTE25fB.7NKhx4NxN0sjqeoIIEKxL77pcRxTnPpYmNBOMe8HJ72Ra', 3, 'Actif'),
('Sarr', 'Fatou', 'fatou.sarr@gestioncontrats.sn', '$2b$10$HTE25fB.7NKhx4NxN0sjqeoIIEKxL77pcRxTnPpYmNBOMe8HJ72Ra', 3, 'Actif');

-- Types de contrats
INSERT INTO types_contrats (libelle, description) VALUES
('Prestation de services', 'Contrat de fourniture de services'),
('Fourniture de biens', 'Contrat d''achat / vente de biens'),
('Bail commercial', 'Contrat de location de locaux professionnels'),
('Contrat de travail', 'Contrat liant un employeur et un salarie'),
('Partenariat', 'Accord de collaboration entre deux entites'),
('Consulting / Audit', 'Mission de conseil ou d''audit externe');

-- Clients
INSERT INTO clients (nom_client, type_client, email, telephone, adresse, ninea_nif) VALUES
('SONATEL SA', 'Entreprise', 'contact@sonatel.sn', '338391000', 'Route de Ouakam, Dakar', 'NINEA-001122'),
('Groupe CSE', 'Entreprise', 'contact@cse.sn', '338224455', 'Plateau, Dakar', 'NINEA-002233'),
('ALIMA Senegal', 'Administration', 'info@alima.sn', '338501122', 'Mermoz, Dakar', 'NINEA-003344'),
('DP World Dakar', 'Entreprise', 'contact@dpworld.sn', '338601122', 'Port Autonome de Dakar', 'NINEA-004455'),
('Cabinet IFE Consult', 'Entreprise', 'contact@ifeconsult.sn', '338771122', 'Sacre-Coeur, Dakar', 'NINEA-005566'),
('M. Ibrahima Kane', 'Particulier', 'ibrahima.kane@gmail.com', '775551122', 'Gueule Tapee, Dakar', NULL);

-- Contrats de demonstration
INSERT INTO contrats (reference, titre, description, id_client, id_type, id_responsable, date_debut, date_fin, montant, devise, statut, niveau_risque_global) VALUES
('CTR-2026-001', 'Maintenance infrastructure reseau', 'Contrat annuel de maintenance des equipements reseau', 1, 1, 1, '2026-01-01', '2026-12-31', 45000000, 'FCFA', 'Actif', 'Moyen'),
('CTR-2026-002', 'Fourniture de mobilier de bureau', 'Achat de mobilier pour les nouveaux locaux', 2, 2, 2, '2026-02-15', '2026-05-15', 8500000, 'FCFA', 'Actif', 'Faible'),
('CTR-2026-003', 'Bail des locaux administratifs', 'Location de bureaux pour 3 ans', 3, 3, 1, '2025-09-01', '2028-08-31', 27000000, 'FCFA', 'Actif', 'Faible'),
('CTR-2026-004', 'Mission d''audit externe LBC/FT', 'Audit des mecanismes de conformite AML', 5, 6, 2, '2026-03-01', '2026-08-31', 15000000, 'FCFA', 'En_attente', 'Eleve'),
('CTR-2025-018', 'Contrat de manutention portuaire', 'Prestation logistique et manutention', 4, 1, 1, '2025-01-01', '2025-12-31', 62000000, 'FCFA', 'Expire', 'Critique'),
('CTR-2026-005', 'Partenariat technique', 'Accord de partenariat sur 2 ans', 6, 5, 3, '2026-04-01', '2028-03-31', 5000000, 'FCFA', 'Brouillon', 'Faible');

-- Risques associes aux contrats
INSERT INTO risques (id_contrat, categorie_risque, description, probabilite, impact, mesures_mitigation, id_evaluateur, date_evaluation) VALUES
(1, 'Operationnel', 'Rupture de service en cas de panne majeure non couverte par le SLA', 3, 3, 'Clause de penalite + astreinte 24/7 prevue au contrat', 1, '2026-01-10'),
(1, 'Financier', 'Depassement budgetaire lie aux interventions hors forfait', 2, 3, 'Plafonnement contractuel des heures hors forfait', 2, '2026-01-10'),
(3, 'Juridique', 'Clause de resiliation anticipee imprecise', 2, 2, 'Revision juridique de la clause de resiliation', 1, '2025-09-05'),
(4, 'Conformite', 'Non-respect du delai reglementaire de restitution des conclusions', 3, 5, 'Suivi hebdomadaire du planning de mission par le responsable', 2, '2026-03-02'),
(4, 'Reputation', 'Fuite d''informations sensibles pendant la mission', 2, 5, 'Accord de confidentialite renforce + acces restreint aux donnees', 1, '2026-03-02'),
(5, 'Financier', 'Client en difficulte de tresorerie, risque d''impaye', 4, 5, 'Garantie bancaire exigee + echeancier revise', 1, '2025-01-15'),
(5, 'Operationnel', 'Dependance a un sous-traitant unique pour la manutention', 4, 4, 'Recherche d''un second sous-traitant de secours', 2, '2025-01-15');

-- Journal d'audit (exemples d'actions horodatees)
INSERT INTO journal_audit (id_utilisateur, action, entite_concernee, id_entite, details, adresse_ip) VALUES
(1, 'CONNEXION', 'utilisateurs', 1, 'Connexion reussie', '127.0.0.1'),
(1, 'CREATION_CONTRAT', 'contrats', 1, 'Creation du contrat CTR-2026-001', '127.0.0.1'),
(2, 'CONNEXION', 'utilisateurs', 2, 'Connexion reussie', '127.0.0.1'),
(2, 'CREATION_RISQUE', 'risques', 4, 'Ajout d''un risque de conformite sur CTR-2026-004', '127.0.0.1'),
(1, 'MODIFICATION_CONTRAT', 'contrats', 3, 'Mise a jour du statut du contrat CTR-2026-003', '127.0.0.1');
