#!/bin/bash

# Script d'installation automatique pour TodoList Pro
# Compatible avec Ubuntu Server 22.04 LTS

set -e

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Fonction d'affichage
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Vérification des privilèges root
check_root() {
    if [[ $EUID -eq 0 ]]; then
        print_error "Ce script ne doit pas être exécuté en tant que root"
        print_status "Utilisez: ./install.sh"
        exit 1
    fi
}

# Vérification de la distribution
check_distribution() {
    if [[ ! -f /etc/lsb-release ]]; then
        print_error "Ce script est conçu pour Ubuntu"
        exit 1
    fi
    
    source /etc/lsb-release
    if [[ "$DISTRIB_ID" != "Ubuntu" ]]; then
        print_error "Ce script est conçu pour Ubuntu"
        exit 1
    fi
    
    print_success "Distribution Ubuntu détectée: $DISTRIB_DESCRIPTION"
}

# Mise à jour du système
update_system() {
    print_status "Mise à jour du système..."
    sudo apt update
    sudo apt upgrade -y
    print_success "Système mis à jour"
}

# Installation d'Apache
install_apache() {
    print_status "Installation d'Apache..."
    
    if systemctl is-active --quiet apache2; then
        print_warning "Apache est déjà installé et actif"
    else
        sudo apt install apache2 -y
        sudo systemctl enable apache2
        sudo systemctl start apache2
        print_success "Apache installé et démarré"
    fi
    
    # Vérification du statut
    if systemctl is-active --quiet apache2; then
        print_success "Apache fonctionne correctement"
    else
        print_error "Problème avec Apache"
        exit 1
    fi
}

# Installation de MySQL
install_mysql() {
    print_status "Installation de MySQL..."
    
    if systemctl is-active --quiet mysql; then
        print_warning "MySQL est déjà installé et actif"
    else
        sudo apt install mysql-server -y
        sudo systemctl enable mysql
        sudo systemctl start mysql
        print_success "MySQL installé et démarré"
    fi
    
    # Vérification du statut
    if systemctl is-active --quiet mysql; then
        print_success "MySQL fonctionne correctement"
    else
        print_error "Problème avec MySQL"
        exit 1
    fi
}

# Installation de PHP
install_php() {
    print_status "Installation de PHP et extensions..."
    
    sudo apt install php libapache2-mod-php php-mysql php-json php-curl -y
    sudo systemctl restart apache2
    
    # Vérification de PHP
    php_version=$(php -v | head -n1 | cut -d' ' -f2)
    print_success "PHP $php_version installé"
    
    # Test des extensions
    if php -m | grep -q mysql; then
        print_success "Extension MySQL disponible"
    else
        print_error "Extension MySQL manquante"
        exit 1
    fi
}

# Configuration de la base de données
setup_database() {
    print_status "Configuration de la base de données..."
    
    # Vérifier si la base existe déjà
    if mysql -u root -e "USE todolist_db;" 2>/dev/null; then
        print_warning "La base de données todolist_db existe déjà"
        read -p "Voulez-vous la recréer ? (y/N): " -n 1 -r
        echo
        if [[ $REPLY =~ ^[Yy]$ ]]; then
            mysql -u root -e "DROP DATABASE todolist_db;"
            print_status "Base de données supprimée"
        else
            print_status "Conservation de la base existante"
            return 0
        fi
    fi
    
    # Création de la base de données
    if mysql -u root < database.sql; then
        print_success "Base de données créée avec succès"
    else
        print_error "Erreur lors de la création de la base de données"
        print_status "Tentative avec mot de passe root..."
        read -s -p "Mot de passe root MySQL: " mysql_root_password
        echo
        if mysql -u root -p"$mysql_root_password" < database.sql; then
            print_success "Base de données créée avec succès"
        else
            print_error "Impossible de créer la base de données"
            exit 1
        fi
    fi
    
    # Vérification de la création
    if mysql -u todolist_user -ptodolist_password -e "USE todolist_db; SHOW TABLES;" >/dev/null 2>&1; then
        print_success "Utilisateur et tables créés correctement"
    else
        print_error "Problème avec la création de l'utilisateur ou des tables"
        exit 1
    fi
}

# Déploiement de l'application
deploy_application() {
    print_status "Déploiement de l'application..."
    
    # Création du répertoire de destination
    sudo mkdir -p /var/www/html/todolist
    
    # Copie des fichiers
    sudo cp index.html /var/www/html/todolist/
    sudo cp -r assets /var/www/html/todolist/
    sudo cp -r api /var/www/html/todolist/
    sudo cp -r classes /var/www/html/todolist/
    sudo cp -r config /var/www/html/todolist/
    
    # Configuration des permissions
    sudo chown -R www-data:www-data /var/www/html/todolist
    sudo chmod -R 755 /var/www/html/todolist
    sudo find /var/www/html/todolist -type f -exec chmod 644 {} \;
    
    print_success "Application déployée dans /var/www/html/todolist"
}

# Configuration d'Apache
configure_apache() {
    print_status "Configuration d'Apache..."
    
    # Activation des modules nécessaires
    sudo a2enmod rewrite
    
    # Redémarrage d'Apache
    sudo systemctl restart apache2
    
    print_success "Apache configuré"
}

# Tests de fonctionnement
run_tests() {
    print_status "Exécution des tests..."
    
    # Test de connectivité locale
    if curl -s -o /dev/null -w "%{http_code}" http://localhost/todolist/ | grep -q "200"; then
        print_success "Application accessible localement"
    else
        print_warning "Problème d'accès local à l'application"
    fi
    
    # Test de l'API
    if curl -s http://localhost/todolist/api/stats.php | grep -q "total"; then
        print_success "API fonctionnelle"
    else
        print_warning "Problème avec l'API"
    fi
    
    # Affichage de l'adresse IP
    local_ip=$(hostname -I | awk '{print $1}')
    print_success "Application accessible à l'adresse: http://$local_ip/todolist/"
}

# Affichage des informations finales
show_final_info() {
    echo
    echo "=============================================="
    echo -e "${GREEN}Installation terminée avec succès !${NC}"
    echo "=============================================="
    echo
    echo "Informations de connexion:"
    echo "- URL locale: http://localhost/todolist/"
    echo "- URL réseau: http://$(hostname -I | awk '{print $1}')/todolist/"
    echo
    echo "Base de données:"
    echo "- Nom: todolist_db"
    echo "- Utilisateur: todolist_user"
    echo "- Mot de passe: todolist_password"
    echo
    echo "Fichiers de l'application:"
    echo "- Répertoire: /var/www/html/todolist/"
    echo "- Logs Apache: /var/log/apache2/"
    echo
    echo "Commandes utiles:"
    echo "- Redémarrer Apache: sudo systemctl restart apache2"
    echo "- Redémarrer MySQL: sudo systemctl restart mysql"
    echo "- Voir les logs: sudo tail -f /var/log/apache2/error.log"
    echo
    print_status "Vous pouvez maintenant tester l'application depuis Windows !"
}

# Fonction principale
main() {
    echo "=============================================="
    echo "    Installation de TodoList Pro"
    echo "=============================================="
    echo
    
    check_root
    check_distribution
    
    print_status "Début de l'installation..."
    
    update_system
    install_apache
    install_mysql
    install_php
    setup_database
    deploy_application
    configure_apache
    run_tests
    
    show_final_info
}

# Gestion des erreurs
trap 'print_error "Installation interrompue"; exit 1' ERR

# Exécution du script principal
main "$@"
