<?php
declare(strict_types=1);
$second=isset($_SESSION['challenge']);
$show=$second||$error!==''||isset($_GET['login']);
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Collectora · Deine Sammlung</title>
<link rel="stylesheet" href="assets/css/welcome.css?v=108">
<script defer src="assets/js/welcome.js?v=108"></script>
</head>
<body>
<svg class="symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="stack" viewBox="0 0 24 24"><path d="M2 7 12 2l10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5"/></symbol>
<symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></symbol>
<symbol id="scan" viewBox="0 0 24 24"><path d="M3 8V3h5m8 0h5v5M3 16v5h5m8 0h5v-5M7 8v8m5-8v8m5-8v8"/></symbol>
<symbol id="loan" viewBox="0 0 24 24"><path d="M3 8h17l-5-5m6 13H4l5 5"/></symbol>
<symbol id="heart" viewBox="0 0 24 24"><path d="M12 21 3 12C-2 5 7 0 12 7c5-7 14-2 9 5Z"/></symbol>
</svg>
<header><div class="brand"><svg><use href="#stack"/></svg>collectora<span>.</span></div>
<a class="enter" href="?login" data-login>Anmelden <svg><use href="#arrow"/></svg></a></header>
<main>
<?php if(ct_paused()):?><p role="alert">Collectora wird gewartet. Bitte später wiederkommen. Anmeldung nur für Superadmins.</p><?php endif;?>
<section class="hero">
<div class="copy">
<p class="eyebrow">Dein persönliches Archiv</p>
<h1>Alles, was du<br> <em>sammelst.</em></h1>
<p class="intro">Von der ersten Schallplatte bis zum letzten Band deiner Lieblingsreihe. Behalte im Blick, was du besitzt, wem du es geliehen hast und was dir noch fehlt.</p>
<a class="primary" data-login href="?login">Zur Sammlung <svg><use href="#arrow"/></svg></a>
</div>
<div class="art" role="img" aria-label="Illustration einer Beispielsammlung mit Buch, Film und Schallplatte">
<div class="record"></div>
<div class="cover music"><span>ANALOG</span><i></i><small>STEREO &nbsp; • &nbsp; LP 033</small></div>
<div class="cover book"><small>ELIN SOMMER</small><span>Das grüne<br>Zimmer</span><i></i><small>ROMAN</small></div>
<div class="cover film">
<svg class="scene" viewBox="0 0 300 440" preserveAspectRatio="xMidYMid slice">
<defs>
<linearGradient id="sky" x2="0" y2="1"><stop stop-color="#181642"/><stop offset=".36" stop-color="#8655bf"/><stop offset=".65" stop-color="#ff917d"/><stop offset="1" stop-color="#332454"/></linearGradient>
<linearGradient id="water" x2="0" y2="1"><stop stop-color="#fd96a4"/><stop offset="1" stop-color="#221348"/></linearGradient>
<pattern id="stars" width="93" height="71" patternUnits="userSpaceOnUse"><circle cx="7" cy="23" r=".7" fill="white"/><circle cx="67" cy="58" r="1" fill="#ffdbff"/><circle cx="49" cy="19" r=".4" fill="white"/></pattern>
</defs>
<path fill="url(#sky)" d="M0 0h300v440H0z"/><path fill="url(#stars)" d="M0 0h300v185H0z"/>
<circle cx="149" cy="223" r="73" fill="#ffdbac"/>
<path fill="#ad5787" d="M0 177 64 239 97 202 142 246 204 181 222 201 262 162 300 201V320H0Z"/>
<path fill="#633e84" d="M0 156 53 200 70 197 124 259 157 246 173 258 231 216 242 219 300 173V307H0Z"/>
<path fill="#352454" d="M0 210 66 242 105 273 151 281 196 259 230 251 300 211V309H0Z"/>
<path fill="url(#water)" d="M0 288h300v152H0z"/>
<path fill="#ffd7b1" d="M120 293h60l-32 3zm5 9h43l-21 2zm-15 12h71l-40 2zm21 13h35l-25 3zm-5 17h44l-27 4z"/>
<path fill="#17132f" d="M0 241 55 272 130 298 42 295 107 326 130 386 222 348 165 351 267 308 199 300 248 277 300 254V440H0Z"/>
<path fill="#0c0b21" d="M0 304 104 354 160 374 300 308V440H0Z"/>
</svg><small>EIN FILM VON L. BERG</small><span>ORBIT</span><small>JENSEITS DER STILLE</small></div>
<div class="tag"><svg><use href="#heart"/></svg> Favoriten</div>
</div>
</section>
<section class="features" aria-label="Funktionen">
<?php foreach([['scan','Schnell erfassen','Barcode scannen und passende Metadaten abrufen.'],['stack','Individuell ordnen','Eigene Sammlungstypen, Felder und Cover gestalten.'],['loan','Ausleihen verfolgen','Nachsehen, wer welches Stück ausgeliehen hat.']] as [$icon,$name,$desc]):?>
<article><svg><use href="#<?=e($icon)?>"/></svg><div><h2><?=e($name)?></h2><p><?=e($desc)?></p></div></article>
<?php endforeach;?>
</section>
</main>

<dialog id="access" aria-labelledby="heading" <?=$show?'open':''?>>
<form method="post" action="index.php">
<?php token();?>

<p class="eyebrow">Collectora</p>
<h2 id="heading"><?=$second?'Anmeldung bestätigen':'Anmelden'?></h2>
<?php if($error):?><p role="alert"><?=e($error)?></p><?php endif;?>
<?php if($second):?>
<p>Gib den aktuellen Code aus deiner Authenticator-App oder einen Wiederherstellungscode ein.</p>
<label>Bestätigungscode<input autofocus name="otp" required maxlength="128" autocomplete="one-time-code" spellcheck="false" autocapitalize="off"></label>
<button class="primary" name="action" value="verify">Bestätigen</button>
<?php else:?>
<label>E-Mail<input autofocus type="email" name="email" required autocomplete="username" value="<?=e(p('email'))?>"></label>
<label>Passwort<input type="password" name="password" required autocomplete="current-password"></label>
<button class="primary" name="action" value="login">Anmelden <svg><use href="#arrow"/></svg></button>
<?php endif;?>
<button class="close" type="submit" name="action" value="cancel" formnovalidate aria-label="Schließen">×</button></form></dialog>
</body></html>