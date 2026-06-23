# Rapport Technique PFE - Système de Gestion de Salle de Gym (PHP/MySQL)
## Système de Gestion Automatisée des Adhésions et Paiements

### 1. Aperçu du Projet / Project Overview

**Objectif**: Système web pour gérer une salle de gym - adhésion membres, plans tarifaires, suivi paiements automatisés.

**Problèmes Résolus**:
- Gestion manuelle papier → Digital
- Oubli paiements → Auto-création 'pending' à inscription
- Perte suivi dates → Calcul auto end_date
- Erreurs humaines → Transactions DB

**Fonctionnalités Principales**:
| Feature | Description |
|---------|-------------|
| **Membres** | Ajout, liste, profil, photo upload |
| **Plans** | Monthly/3M/6M/Yearly, prix, durée |
| **Paiements** | Auto-init pending, manuel paid, statut, suppression |
| **Admin** | Login sécurisé, dashboard |

**Français**: Le système automatise la création de dossiers de paiement lors de l'inscription d'un membre.

### 2. Structure de Base de Données / Database Structure

**Schéma** (gym_management.sql):
```
membership_plans: id, plan_name, price, duration (mois), description
members: id, full_name, phone, email, membership_type(FK plan), start_date, end_date, photo
payments: id, member_id(FK), plan_id(FK), amount, payment_date, [payment_status, start_date, end_date]
```

**Relations**:
```
members.membership_type → plans.id (ON DELETE SET NULL)
payments.member_id → members.id (CASCADE delete)
payments.plan_id → plans.id (CASCADE)
```

**Champs Clés**:
- `payment_status`: 'pending'(jaune), 'paid'(vert), 'cancelled'(rouge), 'expired'(gris)
- `start_date/end_date`: Calcul auto (+duration mois)

**Exemple**:
```
INSERT member (Monthly plan) → payment pending, end_date = start + 1 mois
```

### 3. Backend PHP / Backend Architecture

**Flux Données Ajout Membre**:
1. Form POST → `add_member.php`
2. INSERT members
3. `$stmt->insert_id` → new ID
4. Transaction → SELECT plan price/duration
5. INSERT payments ('pending', amount=price, dates)
6. Commit / Rollback error

**Fichiers Clés**:
| Fichier | Rôle |
|---------|------|
| `add_member.php` | Form web ajout membre + payment auto |
| `api/add_member.php` | JSON API + payment auto |
| `payments.php` | Liste, add manuel, delete |
| `config/database.php` | Connexion, migrations |

**Requêtes SQL Exemples**:
```
INSERT members (...) VALUES (?, ?, ?, ?, ?, ?, ?)  // Prepared
SELECT price, duration FROM plans WHERE id = ?     // Plan details
INSERT payments (member_id=?, plan_id=?, amount=?, 'pending', ?, ?) 
JOIN payments p JOIN members m JOIN plans pl  // Liste
```

### 4. Logique Métier / Business Logic

**Statut Paiement**:
- **Pending**: Auto à inscription (jaune)
- **Paid**: Manuel add payment_date (vert)
- **Expired**: End_date passée (logique future)
- **Cancelled**: Admin manual

**Calcul End Date**:
```
$end_date = date('Y-m-d', strtotime("+{$duration} months", strtotime($start_date)));
Monthly (1) → 2024-01-01 +1mois = 2024-02-01
```

**Gestion Abonnements**:
- Plan lié membre
- Payment lié membre/plan
- Update membre dates lors paid

### 5. Sécurité & Best Practices / Security

**Prepared Statements**:
```
$stmt = $conn->prepare("INSERT ... VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $phone, $email);
```
→ Protège SQL Injection (100% sûr).

**Validation**:
- File upload type/size check
- intval() for IDs
- empty() defaults

**Transactions**:
```
$conn->begin_transaction();
try { INSERT member; INSERT payment; $conn->commit(); } 
catch { $conn->rollback(); }
```
→ Atomicité: tout ou rien.

### 6. Frontend

**Forms Bootstrap**:
- HTML5 validation (required)
- Photo upload (JPEG/PNG <2MB)
- Dynamic filename (time_uniqid)

**JavaScript** (payments.php modal):
```
document.getElementById('paymentPlan').addEventListener('change', () => {
  price = dataset.price;
  paymentAmount.value = price;
});
```
Auto-fill amount from plan.

### 7. Scénario Réel / Real Scenario

**Exemple Complet**:
```
1. User "John Doe" s'inscrit Monthly (500DH, 1mois)
2. POST add_member.php → INSERT members id=5
3. Transaction → SELECT plan: price=500, duration=1
4. INSERT payments: member_id=5, plan_id=1, amount=500, status='pending', start=2024-01-01, end=2024-02-01
5. Admin marque paid → UPDATE payment_status='paid', payment_date=today
6. Suppression membre → CASCADE delete payments
```

**Diagramme Flux**:
```
Member Form → INSERT Member → Transaction → Plan Query → INSERT Pending Payment → Redirect
```

### 8. Améliorations / Improvements

**Immédiates**:
- Dashboard stats (pending count, revenue)
- Email notifications (payment due)
- PDF receipts
- Role-based access (trainer/member)

**Avancées**:
- QR Code check-in
- API RESTful (mobile app)
- Laravel migration
- Frontend Vue/React

**PFE Points Forts**:
- Auto-business logic
- Transactions sécurité
- Prepared statements
- Responsive Bootstrap

**Français Résumé**:
Le système automatise 100% création paiement à inscription, utilise transactions ACID, prepared statements sécurité, compatible legacy DB.

**Code Prêt Démo** ✅
