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

Seul [Docker](https://docs.docker.com/get-docker/) est nécessaire : PHP, Composer, Symfony et Tailwind tournent dans les conteneurs.

```bash
git clone https://github.com/Alexandre74739/brain-twist-jam.git
cd brain-twist-jam
docker compose up --build --watch
```

Le site est disponible sur http://localhost:8000. Le premier build prend quelques minutes.

Grâce à `--watch`, chaque fichier modifié est copié dans le conteneur et visible au rechargement de la page. Tailwind recompile le CSS automatiquement. Une modification de `composer.lock` ou d'`importmap.php` reconstruit l'image.

## Déploiement

À chaque push sur `main`, GitHub Actions construit l'image de production (`APP_ENV=prod`, CSS minifié, assets compilés) et la publie sur `ghcr.io/alexandre74739/brain-twist-jam`. Sur une pull request, l'image est seulement construite, pour vérifier qu'elle compile.

Sur le serveur :

```bash
docker run -d -p 80:80 -e APP_SECRET=<secret> ghcr.io/alexandre74739/brain-twist-jam:latest
```

## Équipe

- Alexandre Perez : développement, design
- Sabry Cheribet : co-organisation

Projet soutenu par My Digital School Grenoble.
