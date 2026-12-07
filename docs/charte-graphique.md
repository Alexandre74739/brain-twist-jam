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
- Pas d'ombre portée au repos, ni contour/relief recopié du logo sur les boutons, cartes ou titres. Seule exception : l'ombre douce de survol des cartes cliquables (et celle de la navbar flottante).
- Boutons : texte en Russo One, coins 6 px.
  - Principal : violet, texte papier, `--violet-sombre` au survol.
  - Inscription : rose, texte papier, `--rose-sombre` au survol. Réservé à l'appel à s'inscrire, un seul visible à la fois.
  - Secondaire : papier, contour 2 px encre, texte encre. Au survol, il se remplit en encre et le texte passe en papier.
- Survol des aplats de couleur : les boutons s'assombrissent (`--violet-sombre`, `--rose-sombre`). Les pavés colorés du menu de navigation s'éclaircissent en se mélangeant avec du blanc : bleu Twist et vert +25 %, violet +18 %, rose et encre +15 %. Le texte garde sa couleur.
- Badges de profil : coins 4 px. Dev = vert (texte encre), Design = rose (texte papier, gras ≥ 19 px), Marketing = violet (texte papier).
- Champ de formulaire : fond blanc, contour 2 px encre, bleu Twist au focus.
- Cartes : fond papier ou blanc, contour fin de 1 px en encre à 15 % (`border border-encre/15`), coins 6 px, sans ombre au repos. Le contour 2 px encre est réservé au bouton secondaire et aux champs, jamais aux cartes. Au survol et au focus, une carte cliquable monte légèrement, passe son contour à 40 % et prend une ombre douce (`0 8px 30px -6px` encre à 28 %, la même que la navbar). Une carte blanche peut en plus se teinter de bleu Twist à 10 % (cartes des écoles). Les modales suivent la même règle : pas de contour, le voile suffit à les détacher. Leur pied porte le logo horizontal animé, version fond clair (`<twig:logo:horizontal_anime/>` dans un bloc `logo-fond-clair`).
- Défis : bleu Twist (pastille ou badge bleu Twist, spirale et texte en encre). Remplace le rose indiqué p. 10 de la charte PDF v1.1, qui garde le rose pour l'action principale.
- Russo One (titres, boutons, chiffres) toujours en capitales ; Barlow 400/600 pour le texte, interligne 1,5, 70 caractères max par ligne.
- Contrastes refusés pour du texte : encre sur rose, papier sur vert, papier sur bleu Twist, encre sur violet.
- Animation de la spirale à la révélation d'un défi seulement, et désactivée si `prefers-reduced-motion`.
- Ton : tutoiement, phrases courtes, français (sauf le nom « Brain Twist »).
