-- Supprimer la base si elle existe puis la créer
DROP DATABASE IF EXISTS Gestion_des_salles_de_reunions;
CREATE DATABASE Gestion_des_salles_de_reunions;
USE Gestion_des_salles_de_reunions;

-- Afficher la base en cours d'utilisation
SELECT DATABASE();

-- Supprimer les tables si elles existent
DROP TABLE IF EXISTS reunion;
DROP TABLE IF EXISTS utilisateur;
DROP TABLE IF EXISTS salle;

-- Création de la table salle
CREATE TABLE salle (
    idsalle INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    capacite INT NOT NULL,
    photo VARCHAR(255) DEFAULT 'default_room.jpg',
    position VARCHAR(200) NOT NULL
);

-- Création de la table utilisateur
CREATE TABLE utilisateur (
    iduser INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    pwd VARCHAR(255) NOT NULL,
    etat TINYINT(1) DEFAULT 1,  -- 1:activé 0:desactivé
    role ENUM('USER','ADMIN') DEFAULT 'USER'
);

-- Création de la table reunion
CREATE TABLE reunion (
    idreunion INT AUTO_INCREMENT PRIMARY KEY,
    utilisateurId INT NOT NULL,
    salleId INT NOT NULL,
    date DATE NOT NULL,
    heureDebut TIME NOT NULL,  -- Changé de startTime à heureDebut
    heureFin TIME NOT NULL,    -- Changé de endTime à heureFin
    objectif VARCHAR(255) NOT NULL,
    participants TEXT,         -- Changé de Participants à participants et type TEXT
    FOREIGN KEY (utilisateurId) REFERENCES utilisateur(iduser),
    FOREIGN KEY (salleId) REFERENCES salle(idsalle)
);

-- Insertion des données dans salle
INSERT INTO salle(nom, capacite, position, photo) VALUES
    ('S. R de Direction Système',20, 'Pôle LGV','salle2.jpg'),
     ('S.R de Direction Gestion Projet',15, 'Pôle LGV','salle6.jpg'),
    ('S.R de Direction Équipement Ferroviaire', 20, 'Pôle  LGV','salle3.jpg'),
    ('S.R de Direction Technique', 15, 'Pôle LGV','salle4.jpg'),
    ('S.R détablissement de production des trains', 15, 'pôle Fret et Logistique','salle5.jpg'),
    ('S.R de Direction Support', 15, 'Pôle LGV','salle1.jpg');
-- Insertion des données dans utilisateur
INSERT INTO utilisateur(login, email, pwd, etat, role) VALUES
    ('yassine', 'yassine@gmail.com', MD5('123456'), 1, 'ADMIN'),
    ('youssef', 'youssef@gmail.com', MD5('123456'), 1, 'ADMIN'),
    ('ayman', 'ayman@gmail.com', MD5('123456'), 1, 'ADMIN'),
    ('zouhair', 'zouhair@gmail.com', MD5('123456'), 0, 'USER'),
    ('ahmed', 'ahmed@gmail.com', MD5('123456'), 1, 'USER'),
    ('nabil', 'nabil@gmail.com', MD5('123456'), 0, 'USER');

-- Insertion des données dans reunion (corrigé les virgules en trop)
INSERT INTO reunion(utilisateurId, salleId, date, heureDebut, heureFin, objectif, participants) VALUES
(1, 2, '2025-08-14', '10:30', '11:30', ' répartir les tâches d’un projet', 'yassine,youssef,nabil,zouhair,ayman'),
(2, 1, '2025-08-20', '14:00', '15:30', 'Présentation un projet','yassine,youssef,nabil,zouhair'),
(3, 4, '2025-08-25', '16:30', '18:00', ' faire le point sur l’avancement', 'yassine,youssef,ayman,zouhair'),
(4, 3, '2025-08-28', '11:00', '12:30', 'préparer un événement','yassine,ayman,nabil,zouhair');

-- Vérification des données
SELECT * FROM salle;
SELECT * FROM utilisateur;
SELECT * FROM reunion;