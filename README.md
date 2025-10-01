# TodoList Pro - Application de Gestion de Tâches

## Description

TodoList Pro est une application web moderne et professionnelle de gestion de tâches, spécialement conçue pour les environnements de virtualisation et les tests de connectivité inter-VMs. L'application utilise une architecture robuste basée sur MySQL, PHP et JavaScript avec une interface utilisateur élégante dans une palette de couleurs beige/brown.

## Caractéristiques Principales

### Interface Utilisateur
- Design professionnel avec palette beige/brown cohérente
- Interface responsive adaptée à tous les écrans
- Animations fluides et transitions élégantes
- Navigation intuitive avec sidebar organisée

### Fonctionnalités Avancées
- **Gestion complète des tâches** : Création, modification, suppression
- **Catégorisation** avec couleurs personnalisables
- **Système de priorités** : Basse, Moyenne, Haute
- **Statuts multiples** : En attente, En cours, Terminée
- **Dates d'échéance** avec alertes pour les tâches en retard
- **Filtrage avancé** par statut, priorité et catégorie
- **Statistiques en temps réel** avec tableau de bord

### Architecture Technique
- **Backend PHP** avec API REST complète
- **Base de données MySQL** optimisée avec relations
- **Frontend JavaScript** moderne sans framework lourd
- **Sécurité** : Requêtes préparées, validation des données
- **Performance** : Chargement asynchrone, cache optimisé

## Installation Rapide

### Méthode Automatique (Recommandée)

```bash
# Cloner ou copier les fichiers dans votre serveur Ubuntu
cd /home/ubuntu/todolist-app

# Exécuter le script d'installation
./install.sh
```

Le script d'installation automatique effectue toutes les opérations nécessaires :
- Installation d'Apache, MySQL et PHP
- Configuration de la base de données
- Déploiement de l'application
- Tests de fonctionnement

### Méthode Manuelle

Si vous préférez une installation manuelle, consultez le fichier `GUIDE_INSTALLATION.md` pour les instructions détaillées.

## Utilisation dans l'Environnement de Virtualisation

### Configuration Réseau

L'application est parfaitement adaptée pour tester la connectivité entre vos machines virtuelles :

- **Serveur Ubuntu** : Héberge l'application
- **pfSense** : Gère le routage et DHCP
- **Windows** : Client pour les tests d'accès

### Tests de Connectivité

1. **Depuis Ubuntu** (test local) :
   ```bash
   curl http://localhost/todolist/
   ```

2. **Depuis Windows** (test réseau) :
   Ouvrir un navigateur et aller à `http://[IP_UBUNTU]/todolist/`

3. **Test API** :
   ```bash
   curl http://[IP_UBUNTU]/todolist/api/stats.php
   ```

## Structure du Projet

```
todolist-app/
├── README.md                 # Ce fichier
├── GUIDE_INSTALLATION.md     # Guide d'installation détaillé
├── install.sh               # Script d'installation automatique
├── database.sql             # Script de création de la base de données
├── index.html              # Interface utilisateur principale
├── config/
│   └── database.php        # Configuration MySQL
├── classes/
│   ├── Task.php           # Gestion des tâches
│   └── Category.php       # Gestion des catégories
├── api/
│   ├── tasks.php          # API REST des tâches
│   ├── categories.php     # API REST des catégories
│   └── stats.php          # API des statistiques
└── assets/
    ├── css/
    │   └── style.css      # Styles avec palette beige/brown
    └── js/
        └── app.js         # JavaScript principal
```

## API REST

L'application expose une API REST complète pour toutes les opérations :

### Endpoints Disponibles

| Endpoint | Méthode | Description |
|----------|---------|-------------|
| `/api/tasks.php` | GET | Récupérer les tâches (avec filtres) |
| `/api/tasks.php` | POST | Créer une nouvelle tâche |
| `/api/tasks.php` | PUT | Modifier une tâche existante |
| `/api/tasks.php` | DELETE | Supprimer une tâche |
| `/api/categories.php` | GET | Récupérer les catégories |
| `/api/categories.php` | POST | Créer une catégorie |
| `/api/stats.php` | GET | Obtenir les statistiques |

### Exemples d'Utilisation

```bash
# Récupérer toutes les tâches
curl http://localhost/todolist/api/tasks.php

# Récupérer les tâches en cours
curl "http://localhost/todolist/api/tasks.php?status=in_progress"

# Créer une nouvelle tâche
curl -X POST http://localhost/todolist/api/tasks.php \
  -H "Content-Type: application/json" \
  -d '{"title":"Nouvelle tâche","priority":"high"}'
```

## Base de Données

### Schéma de la Base de Données

La base de données utilise un schéma optimisé avec les tables suivantes :

- **users** : Gestion des utilisateurs
- **categories** : Catégories de tâches avec couleurs
- **tasks** : Tâches principales avec métadonnées
- **subtasks** : Sous-tâches pour décomposer les tâches complexes
- **tags** : Système d'étiquetage flexible
- **task_tags** : Liaison many-to-many entre tâches et étiquettes

### Données de Démonstration

L'installation inclut des données de démonstration :
- Utilisateur de test : `demo` / `password`
- Catégories prédéfinies : Travail, Personnel, Urgent
- Tâches d'exemple avec différents statuts et priorités

## Personnalisation

### Palette de Couleurs

L'application utilise une palette beige/brown professionnelle définie dans les variables CSS :

```css
:root {
    --primary-color: #8B4513;      /* Brun principal */
    --secondary-color: #CD853F;     /* Brun secondaire */
    --accent-color: #DEB887;        /* Beige accent */
    --background-color: #FAF7F2;    /* Fond crème */
    /* ... autres couleurs */
}
```

### Modification des Couleurs

Pour personnaliser les couleurs, modifiez les variables dans `assets/css/style.css`.

## Dépannage

### Problèmes Courants

1. **Application inaccessible** :
   - Vérifiez qu'Apache fonctionne : `sudo systemctl status apache2`
   - Vérifiez les permissions : `ls -la /var/www/html/todolist/`

2. **Erreurs de base de données** :
   - Vérifiez MySQL : `sudo systemctl status mysql`
   - Testez la connexion : `mysql -u todolist_user -p`

3. **API non fonctionnelle** :
   - Vérifiez les logs : `sudo tail -f /var/log/apache2/error.log`
   - Testez PHP : `php -v`

### Logs et Monitoring

```bash
# Logs Apache
sudo tail -f /var/log/apache2/error.log
sudo tail -f /var/log/apache2/access.log

# Statut des services
sudo systemctl status apache2
sudo systemctl status mysql

# Test de connectivité
curl -I http://localhost/todolist/
```

## Sécurité

### Recommandations de Production

- Changez les mots de passe par défaut
- Configurez HTTPS avec certificat SSL
- Activez le firewall Ubuntu
- Mettez à jour régulièrement le système
- Surveillez les logs d'accès

### Configuration Firewall

```bash
sudo ufw allow 22    # SSH
sudo ufw allow 80    # HTTP
sudo ufw allow 443   # HTTPS
sudo ufw enable
```

## Support et Maintenance

### Sauvegarde

```bash
# Sauvegarde de la base de données
mysqldump -u todolist_user -p todolist_db > backup_$(date +%Y%m%d).sql

# Sauvegarde des fichiers
tar -czf todolist_backup_$(date +%Y%m%d).tar.gz /var/www/html/todolist/
```

### Mise à Jour

Pour mettre à jour l'application :
1. Sauvegardez les données existantes
2. Remplacez les fichiers de l'application
3. Redémarrez Apache : `sudo systemctl restart apache2`

## Licence

Cette application est développée pour des fins éducatives et de test dans le cadre de cours de virtualisation et cloud computing.

## Contribution

Pour signaler des problèmes ou proposer des améliorations, documentez les issues rencontrées avec :
- Version d'Ubuntu utilisée
- Messages d'erreur complets
- Étapes pour reproduire le problème

---

**TodoList Pro** - Une solution complète pour la gestion de tâches et les tests de connectivité inter-VMs.
