# EduNotes — Application web de gestion des notes et absences

**Stack :** PHP 8+, MySQL, PDO, HTML5, CSS3, Bootstrap 5, JavaScript. Application PHP monolithique organisée en fichiers et modules, suivant les principes MVC décrits dans la documentation.

## Fonctionnalités
- Connexion sécurisée, session et séparation des rôles Admin / Enseignant / Étudiant.
- Admin : comptes, modules, affectation enseignants, inscriptions étudiants, validation administrative des notes.
- Enseignant : saisie et mise à jour notes pour ses modules et étudiants inscrits, enregistrement absences non futures.
- Étudiant : consultation de ses résultats et compte d'absences.
- Calcul : moyenne = examen × 60 % + CC × 40 %.
- Notes entre 0 et 20, PDO prepared statements, mots de passe hashés, CSRF token sur formulaires POST.

## Installation XAMPP
1. Installer XAMPP avec PHP 8 et MySQL/MariaDB.
2. Démarrer Apache et MySQL.
3. Copier ce dossier `EduNotes_Full` dans `C:\xampp\htdocs\EduNotes`.
4. Ouvrir phpMyAdmin (`http://localhost/phpmyadmin`) et importer `database/edunotes.sql`.
5. Vérifier `config/database.php` : hôte localhost, base edunotes, utilisateur root, mot de passe vide par défaut XAMPP.
6. Créer un compte admin (étape ci-dessous), puis ouvrir `http://localhost/EduNotes/`.

## Créer le compte admin initial
Dans un fichier PHP temporaire ou via PHP CLI, exécuter :
```php
<?php echo password_hash('VotreMotDePasseFort', PASSWORD_DEFAULT); ?>
```
Copier le hash obtenu, puis exécuter dans phpMyAdmin (remplacer le hash) :
```sql
INSERT INTO users(nom,prenom,email,mot_de_passe,role)
VALUES('Admin','Initial','admin@edunotes.local','COLLER_HASH_ICI','admin');
```
Se connecter avec l'adresse et le mot de passe choisis. L'admin crée ensuite les comptes enseignant/étudiant depuis l'interface.

## Scénario de test conseillé
1. Admin : créer enseignant et étudiant, créer module, inscrire étudiant au module.
2. Enseignant : se connecter, saisir examen/CC, vérifier moyenne; enregistrer absence.
3. Admin : valider note.
4. Étudiant : consulter résultats et nombre d'absences; vérifier qu'il ne voit que ses propres données.
5. Vérifier accès interdit en tentant d'ouvrir une page d'un autre rôle.

## Avant remise
Tester sur l'environnement de TP, capturer les écrans, et ajouter séparément preuves GitHub, Drive et cloud. Le code a été généré à partir des documents du projet et doit être testé localement avant toute affirmation de fonctionnement validé. Ne mettre aucun mot de passe réel dans le ZIP.

## Auteurs
- BOUKBIR Haytham
- BOURAGBA Mehdi

## Installation
1. Copier le projet dans le dossier htdocs de XAMPP.
2. Démarrer Apache et MySQL.
3. Importer le fichier SQL du dossier database avec phpMyAdmin.
4. Vérifier les paramètres de connexion dans le dossier config.
5. Ouvrir le projet dans le navigateur via localhost.
