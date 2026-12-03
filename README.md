# Brain Twist Jam

Site de préinscription et de suivi de la **Brain Twist Jam**, une game jam inter-écoles de l'agglomération grenobloise (mars–avril 2027), sur le thème **changements & révélations**.

Ouverte à tous, en solo ou en équipe de 4 maximum. Les jeux sont déposés sur itch.io, l'actualité passe par Discord.

## Fonctionnalités

- Landing page : événement, aides selon le profil (dev, design, marketing), FAQ, calendrier
- Thème et 3 défis révélés automatiquement à leur date
- Inscription solo, en équipe ou en recherche d'équipe, avec code d'invitation
- Espace utilisateur : profil, gestion d'équipe
- Interface admin : inscrits, équipes, exports CSV, paramètres de l'événement

## Stack

- PHP 8.4, Symfony 8.1 (Security, Forms, Mailer)
- Doctrine ORM, PostgreSQL (Neon)
- Twig, Tailwind CSS, Stimulus
- EasyAdmin
- Docker Compose en local

## Installation

```bash
git clone <url-du-repo> brain-twist-jam
cd brain-twist-jam
cp .env .env.local          # renseigner DATABASE_URL et MAILER_DSN
docker compose up -d
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:create-admin   # crée un compte administrateur
symfony serve
```

Le site est ensuite disponible sur http://localhost:8000, l'admin sur `/admin`.

## Équipe

- Alexandre Perez : développement, design
- Sabry Cheribet : co-organisation

Projet soutenu par My Digital School Grenoble.
