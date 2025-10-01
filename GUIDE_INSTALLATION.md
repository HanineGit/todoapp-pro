# Guide d'Installation - TodoList Pro

## Vue d'Ensemble

TodoList Pro est une application web avancée de gestion de tâches développée avec MySQL, PHP et JavaScript. Cette application est spécialement conçue pour fonctionner dans votre environnement de virtualisation avec Ubuntu Server, pfSense et Windows.

## Architecture de l'Application

L'application suit une architecture moderne en trois couches qui garantit une séparation claire des responsabilités et une maintenance facilitée.

### Structure des Fichiers

```
todolist-app/
├── index.html                 # Interface utilisateur principale
├── database.sql              # Script de création de la base de données
├── config/
│   └── database.php          # Configuration de connexion MySQL
├── classes/
│   ├── Task.php             # Classe de gestion des tâches
│   └── Category.php         # Classe de gestion des catégories
├── api/
│   ├── tasks.php            # API REST pour les tâches
│   ├── categories.php       # API REST pour les catégories
│   └── stats.php            # API pour les statistiques
└── assets/
    ├── css/
    │   └── style.css        # Styles CSS avec palette beige/brown
    └── js/
        └── app.js           # JavaScript principal
```

## Prérequis Système

Avant de procéder à l'installation, assurez-vous que votre serveur Ubuntu dispose des composants suivants installés et configurés.

### Serveur Web Apache

Apache doit être installé et fonctionnel sur votre serveur Ubuntu. Si ce n'est pas déjà fait, installez-le avec les commandes suivantes :

```bash
sudo apt update
sudo apt install apache2 -y
sudo systemctl enable apache2
sudo systemctl start apache2
```

### Serveur MySQL

MySQL Server est requis pour la base de données de l'application :

```bash
sudo apt install mysql-server -y
sudo systemctl enable mysql
sudo systemctl start mysql
```

### PHP et Extensions

L'application nécessite PHP avec les extensions MySQL et JSON :

```bash
sudo apt install php libapache2-mod-php php-mysql php-json -y
sudo systemctl restart apache2
```

## Installation de la Base de Données

La première étape consiste à créer la base de données et les tables nécessaires au fonctionnement de l'application.

### Sécurisation de MySQL

Avant de créer la base de données, sécurisez votre installation MySQL :

```bash
sudo mysql_secure_installation
```

Suivez les instructions et définissez un mot de passe root sécurisé.

### Création de la Base de Données

Connectez-vous à MySQL en tant qu'administrateur et exécutez le script de création :

```bash
sudo mysql -u root -p < database.sql
```

Ce script effectue les opérations suivantes :

1. **Création de la base de données** `todolist_db` avec encodage UTF-8
2. **Création des tables** : users, categories, tasks, subtasks, tags, task_tags
3. **Insertion de données de démonstration** pour tester l'application
4. **Création d'un utilisateur dédié** `todolist_user` avec les permissions appropriées

### Vérification de l'Installation

Vérifiez que la base de données a été créée correctement :

```bash
mysql -u todolist_user -p -e "USE todolist_db; SHOW TABLES;"
```

Vous devriez voir la liste des tables créées.

## Déploiement de l'Application

### Copie des Fichiers

Copiez tous les fichiers de l'application dans le répertoire web d'Apache :

```bash
sudo cp -r /chemin/vers/todolist-app /var/www/html/
sudo chown -R www-data:www-data /var/www/html/todolist-app
sudo chmod -R 755 /var/www/html/todolist-app
```

### Configuration des Permissions

Assurez-vous que les permissions sont correctement définies :

```bash
sudo find /var/www/html/todolist-app -type f -exec chmod 644 {} \;
sudo find /var/www/html/todolist-app -type d -exec chmod 755 {} \;
```

### Configuration Apache

Créez un fichier de configuration Apache pour l'application :

```bash
sudo nano /etc/apache2/sites-available/todolist.conf
```

Ajoutez le contenu suivant :

```apache
<VirtualHost *:80>
    ServerName todolist.local
    DocumentRoot /var/www/html/todolist-app
    
    <Directory /var/www/html/todolist-app>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/todolist_error.log
    CustomLog ${APACHE_LOG_DIR}/todolist_access.log combined
</VirtualHost>
```

Activez le site et redémarrez Apache :

```bash
sudo a2ensite todolist.conf
sudo systemctl reload apache2
```

## Configuration Réseau pour Tests Inter-VMs

Pour tester la connectivité entre vos machines virtuelles, l'application doit être accessible depuis les autres VMs de votre réseau.

### Accès depuis Windows

Depuis votre VM Windows, ouvrez un navigateur et accédez à l'application via l'adresse IP de votre serveur Ubuntu :

```
http://192.168.1.150/todolist-app/
```

Remplacez `192.168.1.150` par l'adresse IP réelle de votre serveur Ubuntu.

### Test de Connectivité

Pour vérifier que l'application fonctionne correctement, effectuez les tests suivants :

1. **Test local** (depuis Ubuntu) :
   ```bash
   curl -I http://localhost/todolist-app/
   ```

2. **Test réseau** (depuis Windows) :
   Ouvrez un navigateur et naviguez vers `http://[IP_UBUNTU]/todolist-app/`

3. **Test API** (depuis Ubuntu) :
   ```bash
   curl http://localhost/todolist-app/api/tasks.php
   ```

## Fonctionnalités de l'Application

### Interface Utilisateur

L'application propose une interface moderne et intuitive avec les caractéristiques suivantes :

- **Design professionnel** avec palette de couleurs beige/brown cohérente
- **Interface responsive** qui s'adapte aux différentes tailles d'écran
- **Navigation intuitive** avec sidebar pour les filtres et statistiques
- **Animations fluides** pour une expérience utilisateur agréable

### Gestion des Tâches

L'application offre des fonctionnalités complètes de gestion des tâches :

- **Création et modification** de tâches avec titre, description, priorité et échéance
- **Catégorisation** des tâches avec couleurs personnalisables
- **Statuts multiples** : En attente, En cours, Terminée
- **Priorités** : Basse, Moyenne, Haute
- **Filtrage avancé** par statut, priorité et catégorie

### Statistiques et Suivi

Un tableau de bord complet permet de suivre l'avancement :

- **Nombre total** de tâches
- **Tâches terminées** et taux de completion
- **Tâches en attente** et en cours
- **Tâches en retard** avec alertes visuelles

## Dépannage

### Problèmes de Connexion à la Base de Données

Si l'application ne peut pas se connecter à MySQL, vérifiez :

1. **Service MySQL actif** :
   ```bash
   sudo systemctl status mysql
   ```

2. **Permissions utilisateur** :
   ```bash
   mysql -u root -p -e "SHOW GRANTS FOR 'todolist_user'@'localhost';"
   ```

3. **Configuration PHP** :
   ```bash
   php -m | grep mysql
   ```

### Problèmes d'Accès Web

Si l'application n'est pas accessible :

1. **Service Apache actif** :
   ```bash
   sudo systemctl status apache2
   ```

2. **Permissions des fichiers** :
   ```bash
   ls -la /var/www/html/todolist-app/
   ```

3. **Logs Apache** :
   ```bash
   sudo tail -f /var/log/apache2/error.log
   ```

### Problèmes de Connectivité Inter-VMs

Si l'application n'est pas accessible depuis Windows :

1. **Test de connectivité réseau** :
   ```bash
   ping [IP_UBUNTU]
   ```

2. **Vérification du firewall Ubuntu** :
   ```bash
   sudo ufw status
   ```

3. **Test du port 80** :
   ```bash
   telnet [IP_UBUNTU] 80
   ```

## Maintenance et Sauvegarde

### Sauvegarde de la Base de Données

Créez régulièrement des sauvegardes de votre base de données :

```bash
mysqldump -u todolist_user -p todolist_db > backup_todolist_$(date +%Y%m%d).sql
```

### Mise à Jour de l'Application

Pour mettre à jour l'application, remplacez les fichiers et redémarrez Apache :

```bash
sudo systemctl restart apache2
```

### Monitoring des Performances

Surveillez les performances avec les commandes suivantes :

```bash
# Utilisation disque
df -h

# Processus Apache
ps aux | grep apache2

# Connexions MySQL
mysql -u root -p -e "SHOW PROCESSLIST;"
```

## Sécurité

### Recommandations de Sécurité

Pour sécuriser votre installation en production :

1. **Changez les mots de passe par défaut** dans la base de données
2. **Configurez HTTPS** avec un certificat SSL
3. **Limitez les permissions** des fichiers et répertoires
4. **Activez le firewall** et ne laissez ouverts que les ports nécessaires
5. **Mettez à jour régulièrement** le système et les composants

### Configuration du Firewall

```bash
sudo ufw allow 22    # SSH
sudo ufw allow 80    # HTTP
sudo ufw allow 443   # HTTPS (si configuré)
sudo ufw enable
```

Cette installation vous permettra de tester efficacement la connectivité entre vos machines virtuelles tout en disposant d'une application web fonctionnelle et professionnelle.
