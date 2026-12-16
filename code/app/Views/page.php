<?php
declare(strict_types=1);
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Collectora</title><link rel="icon" href="favicon.ico"><link rel="stylesheet" href="assets/css/style.css"></head><body><aside><h1>▱ collectora<span>.</span></h1><?php if($me):?><a href="index.php">Übersicht</a><a href="#collections">Sammlungen</a><a href="#new">Neues Objekt</a><a href="#diagnostics">Systemdiagnose</a><form method="post"><?php token();?><button name="action" value="logout">Abmelden</button></form><?php endif;?></aside><main>
<?php if($error):?><p role="alert" class="error"><?=e($error)?></p><?php endif;?>
<?php if(!$installed):?><section><h2>Collectora installieren</h2><p>Trage in der vorbereiteten app/config/setup-key.php einen zufälligen Schlüssel mit 24–128 Zeichen (A–Z, a–z, 0–9, _ oder -) zwischen die einfachen Anführungszeichen ein. Die Datei wird nur als Text gelesen und nach Installation entfernt. Verwende eine separate, leere Datenbank.</p><form method="post"><?php token();field('setup_key','Installationsschlüssel','password');field('host','Datenbankserver');field('port','Port','number','3306');field('database','Datenbankname');field('db_user','Datenbankbenutzer');field('db_password','Datenbankpasswort','password');field('email','Administrator-E-Mail','email');field('admin_password','Administrator-Passwort (mind. 12 Zeichen)','password');?><button>Installieren</button></form></section>

<?php endif;?></main></body></html>
