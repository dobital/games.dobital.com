<?php use Portal\{Config, Invites, Users}; ?>
<article class="sheet text">
  <h1>Confidentialité</h1>
  <p>Cette page s’applique à games.dobital.com. Le responsable du traitement est Armin Dobratz, Dobital. L’adresse et les coordonnées figurent dans les <a href="<?= e(Config::get('imprint_url')) ?>">mentions légales</a>. Seule la version allemande de cette page fait foi.</p>

  <h2>Jouer sans compte</h2>
  <p>Si tu inscris un résultat au classement, nous enregistrons le nom saisi, les points, le niveau et l’heure. Les entrées des invités sont supprimées au bout de 24 heures. Pour détecter la triche, nous conservons le déroulement de la partie (points déclarés par niveau) pendant sept jours au maximum. La base légale est notre intérêt légitime à un classement équitable (art. 6, par. 1, point f du RGPD).</p>
  <p>Les jeux mémorisent aussi les résultats, la langue et le son dans le stockage de ton navigateur. Ces données ne nous sont pas transmises.</p>

  <h2>Compte</h2>
  <p>Pour un compte, nous enregistrons ton nom de joueur, ton adresse e-mail, ton mot de passe (uniquement sous forme de hachage, illisible), la date de l’inscription, de la confirmation et de la dernière connexion, la langue des e-mails ainsi que tes meilleurs scores, niveaux réussis et points de sauvegarde. Le nom de joueur et les meilleurs scores sont publics. La base légale est le contrat d’utilisation (art. 6, par. 1, point b du RGPD). Si tu as moins de 16 ans, il te faut l’accord de tes parents pour créer un compte.</p>
  <p>Si tu ne confirmes pas ton adresse e-mail dans les <?= Users::CONFIRM_HOURS ?> heures, nous supprimons les données. Tu peux supprimer ton compte toi-même à tout moment. Nous effaçons alors immédiatement toutes les données associées. Une empreinte chiffrée du nom de joueur reste 90 jours pour que personne ne puisse le reprendre.</p>

  <h2>Invitations</h2>
  <p>Si l’administration t’invite par e-mail, nous enregistrons ton adresse, la langue de l’invitation et un éventuel mot personnel afin de t’envoyer l’invitation (art. 6, par. 1, point f du RGPD). Si tu ne l’acceptes pas, nous supprimons ces données au bout de <?= Invites::KEEP_DAYS ?> jours. Si tu l’acceptes, nous conservons seulement la mention que ton compte provient d’une invitation.</p>

  <h2>Newsletter</h2>
  <p>Tu ne reçois la newsletter que si tu la demandes et que ton adresse e-mail est confirmée (art. 6, par. 1, point a du RGPD). Tu peux t’y abonner à partir de 16 ans. Comme preuve, nous enregistrons la date, le texte du consentement et une empreinte de ton adresse IP. Tu peux te désabonner à tout moment avec le lien présent dans chaque numéro ou dans ton compte. Nous ne mesurons pas si tu ouvres les numéros ou cliques sur les liens.</p>

  <h2>Cookies</h2>
  <p>Nous n’utilisons que des cookies techniquement nécessaires : <code>sid</code> te garde connecté, <code>csrf</code> protège les formulaires contre les abus, <code>mfa</code> est valable brièvement pendant la connexion à deux facteurs, <code>lang</code> retient la langue choisie. Ton choix entre thème clair et sombre est retenu par ton navigateur, sans nous être transmis. Il n’y a ni publicité, ni outils d’analyse, ni contenus provenant de serveurs tiers.</p>

  <h2>Sécurité et journaux du serveur</h2>
  <p>Pour repousser les attaques, nous comptons les tentatives de connexion pendant 24 heures au maximum, les adresses IP n’étant enregistrées que sous forme d’empreinte. Notre hébergeur consigne les accès au site (adresse IP, heure, adresse demandée, navigateur) pour assurer un fonctionnement sûr (art. 6, par. 1, point f du RGPD).</p>

  <h2>Tes droits</h2>
  <p>Tu as un droit d’accès, de rectification, d’effacement, de limitation, de portabilité et d’opposition. Tu peux retirer un consentement à tout moment pour l’avenir. Tu peux télécharger et supprimer tes données toi-même dans ton compte. Tu peux aussi introduire une réclamation auprès d’une autorité de contrôle de la protection des données.</p>
</article>
