# Charte graphique : aide-mémoire pour le site

Résumé des règles de la charte Brain Twist Jam (v1.1, décembre 2026) utiles au code.
La charte complète (PDF) fait foi.

## Fichiers

- `assets/images/logo/` : les 4 versions du logo (`principal`, `horizontal`, `vertical`, `reduit`), chacune en 4 déclinaisons.
- `assets/images/favicon/` : favicon couleur et monochrome encre.
- `assets/styles/charte.css` : variables CSS (couleurs, polices, arrondis).

Les SVG sont fournis tels quels : on ne les modifie pas (couleurs, proportions, inclinaison, police).

## Quel logo sur quel fond

| Fond | Fichier |
|---|---|
| Violet, encre ou rose | `BrainTwist_<version>.svg` |
| Papier ou blanc | `BrainTwist_<version>_fond_clair.svg` |
| Bleu Twist | `BrainTwist_<version>_mono_encre.svg` |
| Photo ou fond foncé hors palette | `BrainTwist_<version>_mono_blanc.svg` |

En-tête du site : `BrainTwist_horizontal_fond_clair.svg`, entre 56 et 72 px de haut.

## Tailles minimales à l'écran

| Version | Largeur min. | En dessous |
|---|---|---|
| Principal | 160 px | réduit |
| Horizontal | 180 px | réduit |
| Vertical | 120 px | réduit |
| Réduit | 48 px | favicon |
| Favicon | 16 px | rien |

Zone de protection : un espace vide égal à la hauteur des capitales de « BRAIN TWIST » autour du logo.

## Règles d'écran

- Thème clair uniquement : fond `--papier`, le violet pour les bandeaux et sections fortes.
- Pas d'ombre portée, ni contour/relief recopié du logo sur les boutons, cartes ou titres.
- Bouton principal : rose, texte papier en Russo One, coins 6 px, passe en encre au survol. Un seul visible à la fois.
- Bouton secondaire : papier, contour 2 px encre, texte encre.
- Badges de profil : coins 4 px. Dev = vert (texte encre), Design = rose (texte papier, gras ≥ 19 px), Marketing = violet (texte papier).
- Champ de formulaire : fond blanc, contour 2 px encre, bleu Twist au focus.
- Russo One (titres, boutons, chiffres) toujours en capitales ; Barlow 400/600 pour le texte, interligne 1,5, 70 caractères max par ligne.
- Contrastes refusés pour du texte : encre sur rose, papier sur vert, papier sur bleu Twist, encre sur violet.
- Animation de la spirale à la révélation d'un défi seulement, et désactivée si `prefers-reduced-motion`.
- Ton : tutoiement, phrases courtes, français (sauf le nom « Brain Twist »).
