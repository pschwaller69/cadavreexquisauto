# Nouveautés

La version en ligne s'affiche en haut à droite de l'admin et sur https://cadavreexquisauto.schwaller.art/version.php

## 1.7.0 – 04/12/2026
- Admin > Invitations : champ **« Inviter une personne »** (mail, prénom / nom / club facultatifs) pour inviter une seule adresse,
  même hors du cadavre classique ; elle est ajoutée à la liste (origine « Ajout manuel ») et l'invitation passe par la file d'envoi

## 1.6.0 – 04/12/2026
- Absences : un participant passé automatiquement (pas de photo 2 jours après la date limite) est **remis en fin de file d'attente**.
  À la 3e absence de suite (réglage `absences_max`), il sort de la file ; il peut revenir avec « Rejouer » ou en se réinscrivant
- Le compteur repart à zéro dès qu'il dépose une photo, rejoue, se réinscrit, laisse sa place (« pas le temps ») ou est remis en file par l'admin
- Admin > Participants : nombre d'absences de suite sur la fiche ; note du cadavre « remis en file (1/3) » ou « sorti de la file »
- Page de dépôt d'un ancien lien : indique qu'il est de nouveau dans la file d'attente

## 1.5.0 – 03/12/2026
- Admin > **Invitations** : invite les anciens participants du cadavre classique au cadavre automatique.
  Les adresses sont lues directement dans la base du classique (réglage `classique_db`, lecture seule) ou importées en CSV ;
  les personnes qui ont demandé à ne plus être invitées dans le classique sont exclues, celles déjà inscrites à l'automatique aussi
- Nouveau modèle de mail « Invitation des anciens du cadavre classique » qui détaille ce qui change et ce qui ne change pas
  par rapport au classique (inscription séparée, jeu continu, cadavres de 15 photos, résultat dès son dépôt, pas de projection…)
- Le lien de l'invitation ouvre l'inscription pré-remplie (nom, prénom, mail, club) ; lien « ne plus être invité » avec confirmation
- Envoi par la file d'envoi (tâche cron), suivi par personne : pas encore invité / invité le… / inscrit / ne plus inviter

## 1.4.0 – 18/11/2026
- Nouveau code couleur bleu turquoise (site, admin, pages résultat, mails, QR code) et logo recoloré,
  pour ne plus confondre avec le cadavre exquis classique (violet)

## 1.3.1 – 18/11/2026
- Inscription : le club se choisit dans une liste déroulante (clubs du cadavre inter-clubs + clubs déjà saisis,
  « Pas de club », « Autre club… ») au lieu d'un champ à suggestions qui s'affichait mal sur téléphone
- Un club tapé à la main est rattaché au club connu correspondant (« Clavi » → « CLAVI (Villeurbanne) »,
  « Miribel » → « Image Contact (Miribel) ») ; les clubs déjà enregistrés sont corrigés automatiquement

## 1.3.0 – 18/11/2026
- Page d'inscription : encadré « Fais tourner ! » invitant à partager la page à tous les photographes qu'on connaît
  (bouton Partager du téléphone, WhatsApp, Facebook, mail, copier le lien), affiché aussi juste après l'inscription

## 1.2.0 – 18/11/2026
- Page de dépôt : « Pas le temps en ce moment ? » — le participant laisse sa place au suivant et choisit quand être recontacté
  (1, 2, 3, 6 mois ou 1 an) ; à la date prévue, il reçoit un mail avec un lien pour rejouer en un clic (nouveau modèle « Rappel après une pause »)
- Espace personnel : date du rappel prévu et bouton pour l'annuler ; admin Participants : ⏰ date de rappel
- Mail « c'est ton tour » : présente cette option
- La base se met à jour toute seule quand une nouvelle version ajoute une colonne (plus besoin de passer par l'admin)

## 1.1.1 – 18/11/2026
- Suppression de l'option « photos du cadavre classique » comme photos de départ (photos_depart_externes) :
  les départs viennent uniquement des photos ajoutées dans l'admin et des photos des cadavres automatiques

## 1.1.0 – 18/11/2026
- Admin > **QR code** : QR code de la page d'inscription, mode événement plein écran (tablette, vidéoprojecteur),
  affiche A4 à imprimer, téléchargement PNG 2000 px et SVG ; raccourci « QR code (événement) » dans l'appli admin installée

## 1.0.2 – 18/11/2026
- Limites d'envoi réglées dans cPanel (PHP Selector > Options : 32 Mo par photo, 128 Mo par envoi) ; .user.ini et php_value sont ignorés chez o2switch

## 1.0.1 – 18/11/2026
- (essai de limites dans .htaccess, sans effet chez o2switch)

## 1.0.0 – 18/11/2026
Première version du cadavre exquis automatique (construit à partir du cadavre exquis classique v1.13.0).
- Jeu continu, sans édition : inscription à tout moment, cadavres de 15 photos
- Photo de départ tirée au sort parmi les photos des autres cadavres (+ photos ajoutées dans l'admin)
- Nombre de cadavres en cours ajusté automatiquement selon les inscrits en attente
- Lien du cadavre envoyé dès le dépôt, mail à chaque nouvelle photo puis à la fin du cadavre
- Espace personnel : ses cadavres, sa place dans la file, rejouer, couper les mails
- Relance, passage automatique des retardataires, désistement en un clic
- Admin : tableau de bord, cadavres, participants, photos de départ, mails, administrateurs
