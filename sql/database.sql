-- Base de données : Gestion des Clubs Parascolaires
CREATE DATABASE IF NOT EXISTS parascolaire_db;
USE parascolaire_db;

-- Table des utilisateurs
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    date_naissance DATE,
    filiere VARCHAR(100),
    niveau VARCHAR(50),
    role ENUM('student', 'president', 'admin') NOT NULL DEFAULT 'student',
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
    avatar VARCHAR(255),
    derniere_connexion DATETIME
);

-- Table des clubs
CREATE TABLE clubs (
    club_id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(200) NOT NULL,
    description TEXT,
    categorie VARCHAR(100),
    president_id INT,
    date_creation DATE NOT NULL,
    statut ENUM('actif', 'inactif', 'en_attente') DEFAULT 'actif',
    logo VARCHAR(255),
    couleur_theme VARCHAR(50),
    reglement TEXT,
    objectifs TEXT,
    FOREIGN KEY (president_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Table des membres des clubs
CREATE TABLE membres_club (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    club_id INT NOT NULL,
    role_membre ENUM('president', 'vice_president', 'secretaire', 'tresorier', 'responsable_evenement', 'membre') DEFAULT 'membre',
    date_adhesion DATE NOT NULL,
    statut ENUM('actif', 'ancien', 'exclu') DEFAULT 'actif',
    UNIQUE KEY unique_membre (user_id, club_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE
);

-- Table des événements
CREATE TABLE evenements (
    evenement_id INT PRIMARY KEY AUTO_INCREMENT,
    club_id INT NOT NULL,
    nom VARCHAR(200) NOT NULL,
    description TEXT,
    type_evenement ENUM('formation', 'conference', 'competition', 'soiree', 'tournoi', 'reunion', 'autre') DEFAULT 'autre',
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NOT NULL,
    lieu VARCHAR(255) NOT NULL,
    capacite_max INT,
    cout_participation DECIMAL(10,2) DEFAULT 0.00,
    deadline_inscription DATETIME,
    image VARCHAR(255),
    statut ENUM('planifie', 'en_cours', 'termine', 'annule') DEFAULT 'planifie',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE
);

-- Table des inscriptions aux événements
CREATE TABLE inscriptions_evenement (
    id INT PRIMARY KEY AUTO_INCREMENT,
    evenement_id INT NOT NULL,
    user_id INT NOT NULL,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('confirme', 'en_attente', 'annule') DEFAULT 'en_attente',
    paiement_statut ENUM('paye', 'impaye', 'partiel') DEFAULT 'impaye',
    montant_paye DECIMAL(10,2) DEFAULT 0.00,
    UNIQUE KEY unique_inscription (evenement_id, user_id),
    FOREIGN KEY (evenement_id) REFERENCES evenements(evenement_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Table des ressources (salles, matériel, etc.)
CREATE TABLE ressources (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(200) NOT NULL,
    type ENUM('salle', 'materiel', 'terrain', 'autre') NOT NULL,
    description TEXT,
    lieu VARCHAR(255),
    capacite INT,
    equipement TEXT,
    heure_ouverture TIME,
    heure_fermeture TIME,
    disponible BOOLEAN DEFAULT TRUE,
    prix_location DECIMAL(10,2) DEFAULT 0.00
);

-- Table des réservations
CREATE TABLE reservations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    club_id INT NOT NULL,
    ressource_id INT NOT NULL,
    date_reservation DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    motif VARCHAR(255) NOT NULL,
    description TEXT,
    statut ENUM('confirme', 'en_attente', 'annule', 'refuse') DEFAULT 'en_attente',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE,
    FOREIGN KEY (ressource_id) REFERENCES ressources(id) ON DELETE CASCADE
);

-- Table des messages
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    expediteur_id INT NOT NULL,
    destinataire_id INT,
    club_id INT, -- Pour les messages de groupe/annonces
    sujet VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    lu BOOLEAN DEFAULT FALSE,
    parent_id INT, -- Pour les réponses
    type ENUM('normal', 'annonce', 'notification') DEFAULT 'normal',
    FOREIGN KEY (expediteur_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (destinataire_id) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES messages(id) ON DELETE SET NULL
);

-- Table des demandes d'adhésion
CREATE TABLE demandes_adhesion (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    club_id INT NOT NULL,
    message TEXT,
    date_demande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('en_attente', 'accepte', 'refuse') DEFAULT 'en_attente',
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE
);

-- Table des finances (pour les trésoriers)
CREATE TABLE finances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    club_id INT NOT NULL,
    type_operation ENUM('depense', 'recette') NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    categorie VARCHAR(100),
    date_operation DATE NOT NULL,
    justificatif VARCHAR(255),
    created_by INT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Table des tâches/activités
CREATE TABLE taches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    club_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    assigne_a INT,
    priorite ENUM('basse', 'moyenne', 'haute', 'urgente') DEFAULT 'moyenne',
    statut ENUM('a_faire', 'en_cours', 'termine', 'annule') DEFAULT 'a_faire',
    date_echeance DATE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE,
    FOREIGN KEY (assigne_a) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Table des documents partagés
CREATE TABLE documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    club_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    fichier VARCHAR(255) NOT NULL,
    type_fichier VARCHAR(100),
    taille INT,
    uploaded_by INT NOT NULL,
    date_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Table des notifications
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    lu BOOLEAN DEFAULT FALSE,
    date_notification TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    lien VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Table des logs d'activité
CREATE TABLE logs_activite (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    date_log TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Table des configurations
CREATE TABLE configurations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cle VARCHAR(100) UNIQUE NOT NULL,
    valeur TEXT,
    type ENUM('string', 'int', 'bool', 'json') DEFAULT 'string',
    description VARCHAR(255)
);

-- Insertion des données de test
INSERT INTO users (nom, prenom, email, password, telephone, filiere, niveau, role) VALUES
-- Administrateur
('Admin', 'System', 'admin@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0612345678', 'Informatique', 'Master', 'admin'),

-- Présidents de clubs
('Alaoui', 'Mohammed', 'm.alaoui@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0623456789', 'Informatique', 'L3', 'president'),
('Benjelloun', 'Fatima', 'f.benjelloun@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0634567890', 'Commerce', 'M2', 'president'),
('Khalil', 'Ahmed', 'a.khalil@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0645678901', 'Ingénierie', 'L2', 'president'),

-- Étudiants
('Zahir', 'Karim', 'k.zahir@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0656789012', 'Informatique', 'L2', 'student'),
('Rachidi', 'Leila', 'l.rachidi@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0667890123', 'Commerce', 'L3', 'student'),
('Bennis', 'Youssef', 'y.bennis@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0678901234', 'Ingénierie', 'M1', 'student'),
('Mansouri', 'Amina', 'a.mansouri@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0689012345', 'Informatique', 'L1', 'student'),
('Touil', 'Hamza', 'h.touil@parascolaire.ma', '$2y$10$YourHashedPasswordHere', '0690123456', 'Commerce', 'L2', 'student');

-- Insertion des clubs
INSERT INTO clubs (nom, description, categorie, president_id, date_creation, statut) VALUES
('Club Informatique', 'Club dédié à l\'informatique, programmation et nouvelles technologies', 'Technologie', 2, '2024-01-15', 'actif'),
('Club de Débat', 'Club pour développer l\'art oratoire et la pensée critique', 'Culture', 3, '2024-02-01', 'actif'),
('Club Sportif', 'Organisation des activités sportives et compétitions', 'Sport', 4, '2024-01-20', 'actif'),
('Club de Théâtre', 'Expression artistique à travers le théâtre', 'Art', 3, '2024-02-10', 'actif'),
('Club Environnement', 'Sensibilisation et actions pour l\'environnement', 'Social', 4, '2024-01-25', 'actif');

-- Insertion des membres dans les clubs
INSERT INTO membres_club (user_id, club_id, role_membre, date_adhesion) VALUES
-- Club Informatique
(2, 1, 'president', '2024-01-15'),
(5, 1, 'vice_president', '2024-01-20'),
(7, 1, 'secretaire', '2024-01-22'),
(8, 1, 'membre', '2024-01-25'),

-- Club de Débat
(3, 2, 'president', '2024-02-01'),
(6, 2, 'vice_president', '2024-02-05'),
(9, 2, 'membre', '2024-02-10'),

-- Club Sportif
(4, 3, 'president', '2024-01-20'),
(5, 3, 'membre', '2024-01-25'),
(7, 3, 'membre', '2024-01-28'),

-- Club de Théâtre
(3, 4, 'president', '2024-02-10'),
(8, 4, 'secretaire', '2024-02-12'),
(9, 4, 'membre', '2024-02-15'),

-- Club Environnement
(4, 5, 'president', '2024-01-25'),
(6, 5, 'tresorier', '2024-01-28'),
(9, 5, 'membre', '2024-02-01');

-- Insertion des événements
INSERT INTO evenements (club_id, nom, description, type_evenement, date_debut, date_fin, lieu, capacite_max, cout_participation, deadline_inscription, statut) VALUES
(1, 'Atelier Développement Web', 'Atelier pratique sur HTML, CSS et JavaScript', 'formation', '2024-03-15 14:00:00', '2024-03-15 17:00:00', 'Salle Informatique A1', 30, 0.00, '2024-03-14 23:59:59', 'planifie'),
(1, 'Hackathon Innovation', 'Compétition de programmation sur 48h', 'competition', '2024-04-10 09:00:00', '2024-04-12 18:00:00', 'Amphithéâtre Principal', 100, 50.00, '2024-04-05 23:59:59', 'planifie'),
(2, 'Débat: IA et Société', 'Débat sur l\'impact de l\'intelligence artificielle', 'conference', '2024-03-20 18:00:00', '2024-03-20 20:00:00', 'Salle de Conférence B2', 80, 0.00, '2024-03-19 23:59:59', 'planifie'),
(3, 'Tournoi de Football', 'Tournoi inter-clubs de football', 'tournoi', '2024-03-25 09:00:00', '2024-03-25 18:00:00', 'Terrain de Sport', 50, 20.00, '2024-03-23 23:59:59', 'planifie'),
(4, 'Pièce de Théâtre: Les Misérables', 'Représentation de la célèbre pièce', 'soiree', '2024-04-05 19:00:00', '2024-04-05 22:00:00', 'Salle Polyvalente', 150, 30.00, '2024-04-03 23:59:59', 'planifie');

-- Insertion des inscriptions aux événements
INSERT INTO inscriptions_evenement (evenement_id, user_id, statut, paiement_statut) VALUES
(1, 2, 'confirme', 'paye'),
(1, 5, 'confirme', 'paye'),
(1, 7, 'en_attente', 'impaye'),
(2, 2, 'confirme', 'partiel'),
(2, 5, 'en_attente', 'impaye'),
(3, 3, 'confirme', 'paye'),
(3, 6, 'confirme', 'paye'),
(4, 4, 'confirme', 'paye'),
(4, 5, 'confirme', 'paye');

-- Insertion des ressources
INSERT INTO ressources (nom, type, description, lieu, capacite, equipement, heure_ouverture, heure_fermeture, disponible, prix_location) VALUES
('Salle Polyvalente A', 'salle', 'Grande salle pour événements', 'Bâtiment Principal', 200, 'Projecteur, Sono, Tables, Chaises', '08:00:00', '22:00:00', TRUE, 500.00),
('Salle de Réunion B1', 'salle', 'Salle de réunion équipée', 'Bâtiment B', 20, 'Table de réunion, Projecteur, Tableau blanc', '08:00:00', '20:00:00', TRUE, 100.00),
('Terrain de Football', 'terrain', 'Terrain de football synthétique', 'Complexe Sportif', 0, 'Buts, Vestiaires', '07:00:00', '21:00:00', TRUE, 300.00),
('Matériel Sonorisation', 'materiel', 'Système de son complet', 'Stock Audiovisuel', 0, 'Enceintes, Micros, Table de mixage, Câbles', '08:00:00', '20:00:00', TRUE, 200.00),
('Salle Informatique A1', 'salle', 'Salle informatique avec 30 PCs', 'Bâtiment Informatique', 30, '30 PCs, Projecteur, Tableau interactif', '08:00:00', '20:00:00', TRUE, 150.00);

-- Insertion des réservations
INSERT INTO reservations (club_id, ressource_id, date_reservation, heure_debut, heure_fin, motif, description, statut) VALUES
(1, 5, '2024-03-15', '14:00:00', '17:00:00', 'Atelier Développement Web', 'Atelier pratique de programmation', 'confirme'),
(2, 2, '2024-03-20', '18:00:00', '20:00:00', 'Débat mensuel', 'Débat sur l\'impact de l\'IA', 'confirme'),
(3, 3, '2024-03-25', '09:00:00', '18:00:00', 'Tournoi de Football', 'Tournoi inter-clubs', 'en_attente'),
(4, 1, '2024-04-05', '19:00:00', '22:00:00', 'Représentation théâtrale', 'Pièce Les Misérables', 'confirme'),
(1, 4, '2024-03-10', '16:00:00', '18:00:00', 'Présentation de projet', 'Présentation des projets fin d\'année', 'annule');

-- Insertion des messages
INSERT INTO messages (expediteur_id, destinataire_id, sujet, message, date_envoi, lu) VALUES
(2, 5, 'Réunion préparation atelier', 'Bonjour, nous avons une réunion demain à 14h pour préparer l\'atelier.', '2024-03-10 10:00:00', FALSE),
(3, 6, 'Ordre du jour débat', 'Voici l\'ordre du jour pour notre prochain débat...', '2024-03-12 11:30:00', TRUE),
(4, 5, 'Inscription tournoi', 'Penses-tu participer au tournoi de football ?', '2024-03-14 15:45:00', FALSE),
(5, 2, 'Question sur l\'atelier', 'Bonjour, j\'ai une question concernant le matériel pour l\'atelier...', '2024-03-11 09:20:00', TRUE);

-- Insertion des demandes d'adhésion
INSERT INTO demandes_adhesion (user_id, club_id, message, statut) VALUES
(9, 1, 'Je souhaite rejoindre le club informatique pour apprendre la programmation.', 'en_attente'),
(8, 2, 'Passionné de débat, je souhaite intégrer votre club.', 'en_attente'),
(7, 5, 'Je veux m\'engager pour l\'environnement.', 'en_attente');

-- Insertion des finances
INSERT INTO finances (club_id, type_operation, montant, description, categorie, date_operation, created_by) VALUES
(1, 'recette', 1500.00, 'Cotisations des membres', 'cotisations', '2024-01-30', 2),
(1, 'depense', 800.00, 'Achat matériel informatique', 'equipement', '2024-02-05', 2),
(2, 'recette', 1200.00, 'Sponsorship entreprise', 'sponsors', '2024-02-10', 3),
(3, 'depense', 500.00, 'Location terrain sportif', 'location', '2024-02-15', 4);

-- Insertion des tâches
INSERT INTO taches (club_id, titre, description, assigne_a, priorite, statut, date_echeance) VALUES
(1, 'Préparer l\'atelier web', 'Préparer le matériel et les supports pour l\'atelier', 5, 'haute', 'en_cours', '2024-03-14'),
(1, 'Contacter les sponsors', 'Contacter les entreprises pour le hackathon', 7, 'moyenne', 'a_faire', '2024-03-20'),
(2, 'Préparer le débat', 'Rechercher des informations sur l\'IA', 6, 'haute', 'en_cours', '2024-03-18'),
(3, 'Organiser le tournoi', 'Coordonner les équipes et l\'arbitrage', 5, 'urgente', 'a_faire', '2024-03-22');

-- Insertion des configurations
INSERT INTO configurations (cle, valeur, type, description) VALUES
('site_name', 'Gestion Parascolaire', 'string', 'Nom du site'),
('maintenance_mode', 'false', 'bool', 'Mode maintenance'),
('max_file_size', '5242880', 'int', 'Taille max des fichiers uploadés (5MB)'),
('reservation_min_hours', '24', 'int', 'Délai minimum pour réservation (heures)'),
('event_registration_deadline', '48', 'int', 'Délai inscription événement (heures)');

-- Création des index pour optimiser les performances
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_clubs_president ON clubs(president_id);
CREATE INDEX idx_membres_user ON membres_club(user_id);
CREATE INDEX idx_membres_club ON membres_club(club_id);
CREATE INDEX idx_evenements_club ON evenements(club_id);
CREATE INDEX idx_evenements_date ON evenements(date_debut);
CREATE INDEX idx_reservations_date ON reservations(date_reservation);
CREATE INDEX idx_reservations_statut ON reservations(statut);
CREATE INDEX idx_messages_expediteur ON messages(expediteur_id);
CREATE INDEX idx_messages_destinataire ON messages(destinataire_id);
CREATE INDEX idx_messages_date ON messages(date_envoi);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_logs_user ON logs_activite(user_id);

-- Création des vues utiles
CREATE VIEW vue_clubs_details AS
SELECT 
    c.*,
    u.nom as president_nom,
    u.prenom as president_prenom,
    u.email as president_email,
    COUNT(DISTINCT mc.user_id) as nombre_membres,
    COUNT(DISTINCT e.evenement_id) as nombre_evenements
FROM clubs c
LEFT JOIN users u ON c.president_id = u.user_id
LEFT JOIN membres_club mc ON c.club_id = mc.club_id
LEFT JOIN evenements e ON c.club_id = e.club_id
GROUP BY c.club_id;

CREATE VIEW vue_evenements_prochains AS
SELECT 
    e.*,
    c.nom as club_nom,
    c.categorie as club_categorie,
    COUNT(DISTINCT ie.user_id) as nombre_inscrits,
    CASE 
        WHEN e.capacite_max > 0 
        THEN CONCAT(ROUND((COUNT(DISTINCT ie.user_id) * 100.0 / e.capacite_max), 1), '%')
        ELSE 'Illimité'
    END as taux_remplissage
FROM evenements e
JOIN clubs c ON e.club_id = c.club_id
LEFT JOIN inscriptions_evenement ie ON e.evenement_id = ie.evenement_id AND ie.statut = 'confirme'
WHERE e.date_debut >= CURDATE()
GROUP BY e.evenement_id;

CREATE VIEW vue_statistiques_clubs AS
SELECT 
    c.club_id,
    c.nom,
    COUNT(DISTINCT mc.user_id) as total_membres,
    COUNT(DISTINCT e.evenement_id) as total_evenements,
    COUNT(DISTINCT r.id) as total_reservations,
    SUM(CASE WHEN f.type_operation = 'recette' THEN f.montant ELSE 0 END) as total_recettes,
    SUM(CASE WHEN f.type_operation = 'depense' THEN f.montant ELSE 0 END) as total_depenses
FROM clubs c
LEFT JOIN membres_club mc ON c.club_id = mc.club_id
LEFT JOIN evenements e ON c.club_id = e.club_id
LEFT JOIN reservations r ON c.club_id = r.club_id
LEFT JOIN finances f ON c.club_id = f.club_id
GROUP BY c.club_id, c.nom;

-- Création des triggers pour logs automatiques
DELIMITER //
CREATE TRIGGER trg_log_creation_user
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT INTO logs_activite (user_id, action, details)
    VALUES (NEW.user_id, 'CREATION_COMPTE', CONCAT('Nouvel utilisateur: ', NEW.email));
END//

CREATE TRIGGER trg_log_connexion_user
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF NEW.derniere_connexion <> OLD.derniere_connexion THEN
        INSERT INTO logs_activite (user_id, action, details)
        VALUES (NEW.user_id, 'CONNEXION', 'Connexion réussie');
    END IF;
END//

CREATE TRIGGER trg_notification_nouveau_message
AFTER INSERT ON messages
FOR EACH ROW
BEGIN
    IF NEW.destinataire_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, titre, message, type, lien)
        VALUES (
            NEW.destinataire_id,
            'Nouveau message',
            CONCAT('Vous avez reçu un nouveau message de ', 
                   (SELECT CONCAT(nom, ' ', prenom) FROM users WHERE user_id = NEW.expediteur_id)),
            'info',
            CONCAT('/FONCTIONS%20PRESIDENT/messages.php#message', NEW.id)
        );
    END IF;
END//

CREATE TRIGGER trg_notification_nouvelle_demande
AFTER INSERT ON demandes_adhesion
FOR EACH ROW
BEGIN
    DECLARE president_id INT;
    
    -- Récupérer l'ID du président du club
    SELECT c.president_id INTO president_id
    FROM clubs c
    WHERE c.club_id = NEW.club_id;
    
    IF president_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, titre, message, type, lien)
        VALUES (
            president_id,
            'Nouvelle demande d\'adhésion',
            CONCAT('Nouvelle demande pour rejoindre votre club'),
            'info',
            CONCAT('/FONCTIONS%20PRESIDENT/gestion_membres.php')
        );
    END IF;
END//
DELIMITER ;

-- Procédures stockées utiles
DELIMITER //
CREATE PROCEDURE sp_get_user_dashboard(IN p_user_id INT)
BEGIN
    -- Récupère les données pour le dashboard d'un utilisateur
    SELECT 
        u.*,
        COUNT(DISTINCT mc.club_id) as nombre_clubs,
        COUNT(DISTINCT ie.evenement_id) as nombre_evenements_inscrits,
        COUNT(DISTINCT m.id) as nombre_messages_non_lus
    FROM users u
    LEFT JOIN membres_club mc ON u.user_id = mc.user_id AND mc.statut = 'actif'
    LEFT JOIN inscriptions_evenement ie ON u.user_id = ie.user_id AND ie.statut = 'confirme'
    LEFT JOIN messages m ON u.user_id = m.destinataire_id AND m.lu = FALSE
    WHERE u.user_id = p_user_id
    GROUP BY u.user_id;
END//

CREATE PROCEDURE sp_get_club_statistics(IN p_club_id INT)
BEGIN
    SELECT 
        c.*,
        COUNT(DISTINCT mc.user_id) as nombre_membres,
        COUNT(DISTINCT e.evenement_id) as nombre_evenements,
        COUNT(DISTINCT e.evenement_id) as evenements_prochains,
        COUNT(DISTINCT r.id) as reservations_actives,
        SUM(CASE WHEN f.type_operation = 'recette' THEN f.montant ELSE 0 END) as recettes_totales,
        SUM(CASE WHEN f.type_operation = 'depense' THEN f.montant ELSE 0 END) as depenses_totales
    FROM clubs c
    LEFT JOIN membres_club mc ON c.club_id = mc.club_id AND mc.statut = 'actif'
    LEFT JOIN evenements e ON c.club_id = e.club_id
    LEFT JOIN reservations r ON c.club_id = r.club_id AND r.statut IN ('confirme', 'en_attente')
    LEFT JOIN finances f ON c.club_id = f.club_id
    WHERE c.club_id = p_club_id
    GROUP BY c.club_id;
END//

CREATE PROCEDURE sp_get_event_participants(IN p_event_id INT)
BEGIN
    SELECT 
        u.user_id,
        u.nom,
        u.prenom,
        u.email,
        u.filiere,
        u.niveau,
        ie.date_inscription,
        ie.statut,
        ie.paiement_statut,
        ie.montant_paye
    FROM inscriptions_evenement ie
    JOIN users u ON ie.user_id = u.user_id
    WHERE ie.evenement_id = p_event_id
    ORDER BY ie.date_inscription DESC;
END//
DELIMITER ;

-- Fonctions utilitaires
DELIMITER //
CREATE FUNCTION fn_check_reservation_conflict(
    p_ressource_id INT,
    p_date DATE,
    p_heure_debut TIME,
    p_heure_fin TIME,
    p_reservation_id INT
) RETURNS BOOLEAN
READS SQL DATA
BEGIN
    DECLARE conflict_count INT;
    
    SELECT COUNT(*) INTO conflict_count
    FROM reservations
    WHERE ressource_id = p_ressource_id
    AND date_reservation = p_date
    AND statut IN ('confirme', 'en_attente')
    AND id != IFNULL(p_reservation_id, 0)
    AND (
        (heure_debut <= p_heure_debut AND heure_fin > p_heure_debut) OR
        (heure_debut < p_heure_fin AND heure_fin >= p_heure_fin) OR
        (heure_debut >= p_heure_debut AND heure_fin <= p_heure_fin)
    );
    
    RETURN conflict_count > 0;
END//

CREATE FUNCTION fn_get_user_role_in_club(
    p_user_id INT,
    p_club_id INT
) RETURNS VARCHAR(50)
READS SQL DATA
BEGIN
    DECLARE user_role VARCHAR(50);
    
    SELECT role_membre INTO user_role
    FROM membres_club
    WHERE user_id = p_user_id AND club_id = p_club_id AND statut = 'actif';
    
    RETURN IFNULL(user_role, 'non_membre');
END//

CREATE FUNCTION fn_get_event_remaining_capacity(
    p_event_id INT
) RETURNS INT
READS SQL DATA
BEGIN
    DECLARE total_capacity INT;
    DECLARE current_participants INT;
    DECLARE remaining INT;
    
    SELECT capacite_max INTO total_capacity
    FROM evenements
    WHERE evenement_id = p_event_id;
    
    IF total_capacity IS NULL THEN
        RETURN NULL; -- Capacité illimitée
    END IF;
    
    SELECT COUNT(*) INTO current_participants
    FROM inscriptions_evenement
    WHERE evenement_id = p_event_id AND statut = 'confirme';
    
    SET remaining = total_capacity - current_participants;
    
    RETURN GREATEST(remaining, 0);
END//
DELIMITER ;

-- Événements planifiés (tâches automatiques)
DELIMITER //
CREATE EVENT IF NOT EXISTS evt_update_event_status
ON SCHEDULE EVERY 1 HOUR
DO
BEGIN
    -- Met à jour le statut des événements en fonction de la date
    UPDATE evenements 
    SET statut = 'en_cours'
    WHERE statut = 'planifie' 
    AND date_debut <= NOW() 
    AND date_fin >= NOW();
    
    UPDATE evenements 
    SET statut = 'termine'
    WHERE statut IN ('planifie', 'en_cours') 
    AND date_fin < NOW();
    
    -- Met à jour les inscriptions expirées
    UPDATE inscriptions_evenement ie
    JOIN evenements e ON ie.evenement_id = e.evenement_id
    SET ie.statut = 'annule'
    WHERE ie.statut = 'en_attente'
    AND e.deadline_inscription < NOW();
END//

CREATE EVENT IF NOT EXISTS evt_clean_old_logs
ON SCHEDULE EVERY 1 DAY
DO
BEGIN
    -- Supprime les logs de plus de 90 jours
    DELETE FROM logs_activite 
    WHERE date_log < DATE_SUB(NOW(), INTERVAL 90 DAY);
    
    -- Supprime les notifications lues de plus de 30 jours
    DELETE FROM notifications 
    WHERE lu = TRUE 
    AND date_notification < DATE_SUB(NOW(), INTERVAL 30 DAY);
END//
DELIMITER ;

-- Grant des permissions (à adapter selon l'environnement)
-- CREATE USER 'parascolaire_user'@'localhost' IDENTIFIED BY 'StrongPassword123!';
-- GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON parascolaire_db.* TO 'parascolaire_user'@'localhost';
-- FLUSH PRIVILEGES;

-- Commentaires pour explication
/*
STRUCTURE DE LA BASE DE DONNÉES :

1. USERS : Tous les utilisateurs du système
2. CLUBS : Informations sur les clubs
3. MEMBRES_CLUB : Relation entre utilisateurs et clubs
4. EVENEMENTS : Événements organisés par les clubs