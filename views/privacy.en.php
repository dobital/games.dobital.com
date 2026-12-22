<?php use Portal\{Config, Invites, Users}; ?>
<article class="sheet text">
  <h1>Privacy</h1>
  <p>This page applies to games.dobital.com. The controller is Armin Dobratz, Dobital. Address and contact details are in the <a href="<?= e(Config::get('imprint_url')) ?>">legal notice</a>. The German version of this page is the binding one.</p>

  <h2>Playing without an account</h2>
  <p>If you enter a result in the leaderboard, we store the name you entered, points, level and time. Guest entries are deleted after 24 hours. To detect cheating, we keep the course of the game (points reported per level) for at most seven days. The legal basis is our legitimate interest in a fair leaderboard (Art. 6(1)(f) GDPR).</p>
  <p>The games also remember results, language and sound in your browser’s storage. This data is not sent to us.</p>

  <h2>Account</h2>
  <p>For an account we store your player name, email address, password (only as a hash, not readable), the time of registration, confirmation and last login, the language for emails, and your high scores, completed levels and save points. Player name and high scores are public. The legal basis is the user agreement (Art. 6(1)(b) GDPR). If you are under 16, you need your parents’ consent for an account.</p>
  <p>If you don’t confirm your email address within <?= Users::CONFIRM_HOURS ?> hours, we delete the details. You can delete your account yourself at any time. We then remove all associated data immediately. An encrypted checksum of the player name remains for 90 days so that nobody else can take it.</p>

  <h2>Invitations</h2>
  <p>If our admins invite you by email, we store your address, the language of the invitation and any personal note in order to send you the invitation (Art. 6(1)(f) GDPR). If you don’t accept it, we delete these details after <?= Invites::KEEP_DAYS ?> days. If you accept it, we only keep a note that your account goes back to an invitation.</p>

  <h2>Newsletter</h2>
  <p>You only receive the newsletter if you order it and your email address is confirmed (Art. 6(1)(a) GDPR). You can order it from the age of 16. As proof we store the time, the wording of the consent and a checksum of your IP address. You can unsubscribe at any time via the link in every issue or in your account. We don’t track whether you open issues or click links.</p>

  <h2>Cookies</h2>
  <p>We only set technically necessary cookies: <code>sid</code> keeps you logged in, <code>csrf</code> protects forms against misuse, <code>mfa</code> is valid briefly during two-factor login, <code>lang</code> remembers the language you chose. Whether you want the light or dark theme is remembered by your browser without sending it to us. There is no advertising, no analytics and no content from third-party servers.</p>

  <h2>Security and server logs</h2>
  <p>To fend off attacks, we count login attempts for at most 24 hours, recording IP addresses only as a checksum. Our web host logs access to the site (IP address, time, requested address, browser) for secure operation (Art. 6(1)(f) GDPR).</p>

  <h2>Your rights</h2>
  <p>You have the right to access, rectification, erasure, restriction, data portability and objection. You can withdraw consent at any time with effect for the future. You can download and delete your data yourself in your account. You can also lodge a complaint with a data protection supervisory authority.</p>
</article>
