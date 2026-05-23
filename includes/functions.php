<?php
// Fonction pour traiter les demandes d'adhésion
function traiterDemandeAdhesion($demande_id, $decision, $pdo) {
    // Récupérer la demande
    $stmt = $pdo->prepare("SELECT * FROM demandes_adhesion WHERE id = ?");
    $stmt->execute([$demande_id]);
    $demande = $stmt->fetch();
    
    if (!$demande) {
        return ['success' => false, 'message' => 'Demande non trouvée'];
    }
    
    if ($decision === 'accepter') {
        // Ajouter le membre au club
        $stmt = $pdo->prepare("
            INSERT INTO membres_club (user_id, club_id, role_membre, date_adhesion)
            VALUES (?, ?, 'membre', NOW())
        ");
        $stmt->execute([$demande['user_id'], $demande['club_id']]);
        
        // Envoyer un message de notification
        $stmt = $pdo->prepare("
            INSERT INTO messages (expediteur_id, destinataire_id, sujet, message, date_envoi, lu)
            VALUES (?, ?, 'Adhésion acceptée', 'Votre demande d\'adhésion au club a été acceptée.', NOW(), 0)
        ");
        $stmt->execute([$demande['club_id'], $demande['user_id']]);
    }
    
    // Mettre à jour le statut de la demande
    $stmt = $pdo->prepare("UPDATE demandes_adhesion SET statut = ? WHERE id = ?");
    $stmt->execute([$decision === 'accepter' ? 'accepte' : 'refuse', $demande_id]);
    
    return ['success' => true, 'message' => 'Demande traitée avec succès'];
}

// Fonction pour obtenir les détails d'une réservation
function getReservationDetails($reservation_id, $pdo) {
    $stmt = $pdo->prepare("
        SELECT r.*, res.nom as ressource_nom, res.type, res.lieu,
               c.nom as club_nom, u.nom as demandeur_nom, u.prenom as demandeur_prenom
        FROM reservations r
        JOIN ressources res ON r.ressource_id = res.id
        JOIN clubs c ON r.club_id = c.club_id
        JOIN users u ON r.club_id = u.user_id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservation_id]);
    return $stmt->fetch();
}

// Fonction pour obtenir les détails d'un message
function getMessageDetails($message_id, $user_id, $pdo) {
    $stmt = $pdo->prepare("
        SELECT m.*, 
               e.nom as expediteur_nom, e.prenom as expediteur_prenom,
               d.nom as destinataire_nom, d.prenom as destinataire_prenom
        FROM messages m
        JOIN users e ON m.expediteur_id = e.user_id
        JOIN users d ON m.destinataire_id = d.user_id
        WHERE m.id = ? AND (m.expediteur_id = ? OR m.destinataire_id = ?)
    ");
    $stmt->execute([$message_id, $user_id, $user_id]);
    return $stmt->fetch();
}

// Fonction pour générer un rapport de membres
function genererRapportMembres($club_id, $pdo) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_membres,
            SUM(CASE WHEN role_membre = 'vice_president' THEN 1 ELSE 0 END) as vice_presidents,
            SUM(CASE WHEN role_membre = 'secretaire' THEN 1 ELSE 0 END) as secretaires,
            SUM(CASE WHEN role_membre = 'tresorier' THEN 1 ELSE 0 END) as tresoriers,
            SUM(CASE WHEN role_membre = 'responsable_evenement' THEN 1 ELSE 0 END) as responsables_event,
            SUM(CASE WHEN role_membre = 'membre' THEN 1 ELSE 0 END) as membres
        FROM membres_club 
        WHERE club_id = ?
    ");
    $stmt->execute([$club_id]);
    return $stmt->fetch();
}

// Fonction pour vérifier les conflits de réservation
function verifierConflitsReservation($ressource_id, $date, $heure_debut, $heure_fin, $reservation_id = null, $pdo) {
    $sql = "
        SELECT * FROM reservations 
        WHERE ressource_id = ? 
        AND date_reservation = ?
        AND statut IN ('confirme', 'en_attente')
        AND id != ?
        AND (
            (heure_debut <= ? AND heure_fin > ?) OR
            (heure_debut < ? AND heure_fin >= ?) OR
            (heure_debut >= ? AND heure_fin <= ?)
        )
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $ressource_id, $date, $reservation_id,
        $heure_debut, $heure_debut,
        $heure_fin, $heure_fin,
        $heure_debut, $heure_fin
    ]);
    
    return $stmt->fetchAll();
}

// Gestion des actions via AJAX
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'traiter_demande':
            $result = traiterDemandeAdhesion($_GET['demande_id'], $_GET['decision'], $pdo);
            echo json_encode($result);
            break;
            
        case 'get_reservation_details':
            $result = getReservationDetails($_GET['id'], $pdo);
            echo json_encode($result);
            break;
            
        case 'get_message':
            $result = getMessageDetails($_GET['id'], $_SESSION['user_id'], $pdo);
            echo json_encode($result);
            break;
            
        case 'generer_rapport':
            $result = genererRapportMembres($_GET['club_id'], $pdo);
            echo json_encode($result);
            break;
    }
    
    exit();
}
?>