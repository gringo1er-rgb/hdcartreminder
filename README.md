# HDCartReminder — Relance de Paniers Abandonnés

Module PrestaShop (**1.7.x à 9.x.x**, zéro override) par **Hervé D**.

## Présentation

**HDCartReminder** permet de détecter et relancer les paniers abandonnés manuellement ou automatiquement via une tâche CRON sécurisée, avec protection anti-harcèlement et lien de récupération directe du panier :
- Détection intelligente des paniers abandonnés (montant minimum, délai, exclusion des commandes récentes).
- Relance manuelle depuis le tableau de bord Back-Office ou **automatisation CRON optionnelle** (endpoint HTTP sécurisé par jeton + script CLI `cron.php`).
- **Règles anti-harcèlement** : plafond par client, délai minimal entre relances, dédoublonnage et mode simulation (*dry-run*).
- Lien sécurisé de restauration automatique du panier (`recover.php`), e-mails multilingues et journal complet (`manual` / `cron`).

## Installation

Téléchargez l'archive `hdcartreminder-vX.Y.Z.zip` depuis l'onglet **Releases** et importez-la dans **Modules → Gestionnaire de modules → Installer un module**.

## Historique des versions

### v1.3.0
- Ajout de l'automatisation CRON anti-harcèlement (contrôleur front `cron.php` protégé par jeton + script CLI `cron.php`).
- 4e onglet Back-Office d'automatisation avec mode simulation (*dry-run*), suivi de la source (`manual` / `cron`) et script `upgrade-1.3.0.php`.

### v1.2.3
- Consolidation du module générique `hdcartreminder` compatible PrestaShop 1.7 à 9.x (incluant les migrations `1.0.3`, `1.1.0`, `1.2.0`, `1.2.1` : récupération de panier sécurisée, e-mails multilingues et suivi Back-Office).
