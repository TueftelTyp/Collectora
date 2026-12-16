'use strict';
function guardField(){return '<label class="field">'+tr('Aktuelles Kontopasswort','Current account password')+'<input id="guardPass" type="password" autocomplete="current-password" required></label>'}
function guardBackupFields(){return field(tr('Aktuelles Kontopasswort','Account password'),'password','','password')+field(tr('Separates Backup-Passwort (mindestens 12 Zeichen)','Separate backup password (minimum 12 characters)'),'passphrase','','password')+'<p>'+tr('Sicher verwahren. Bei alten Klartext-Backups schützt es die Sicherheitskopie vor dem Restore.','Store safely. For legacy backups it protects the pre-restore copy.')+'</p>'}
function guardConfirm(fn){reopen(tr('Änderung bestätigen','Confirm change'),guardField(),()=>{try{fn();$('modal').close()}catch(e){ctError(e)}})}
function guardProtected(fn){return function(...args){const previous=$('modalform');fn(...args);const f=$('modalform');if(f&&previous!==f)f.querySelector('button[type=submit]')?.insertAdjacentHTML('beforebegin',guardField())}}
editUser=guardProtected(editUser);editRole=guardProtected(editRole);ctCustomScraper=guardProtected(ctCustomScraper);ctProviderSettings=guardProtected(ctProviderSettings);
const guardDeleteRole=ctDeleteRole,guardDeleteScraper=ctDeleteScraper;
ctDeleteRole=i=>guardConfirm(()=>guardDeleteRole(i));ctDeleteScraper=i=>guardConfirm(()=>guardDeleteScraper(i));
const guardImport=ctImportScraper;ctImportScraper=async file=>{const before=$('modalform');await guardImport(file);if($('modalform')!==before)$('modalform')?.querySelector('button[type=submit]')?.insertAdjacentHTML('beforebegin',guardField())};
function guardPanel(){
 try{
 const data=ctCall('guard'),p=data.policy;
 const date=t=>new Date(Number(t)*1000).toLocaleString(L==='de'?'de-DE':'en-GB');
 const rows=data.sessions.map(x=>[esc(x.name),date(x.started),date(x.seen),x.token===data.current?tr('Diese Sitzung','This session'):'<button type="button" data-revoke="'+esc(x.token)+'">'+tr('Abmelden','Sign out')+'</button>']);
 let body='<h3>'+tr('Aktive Sitzungen','Active sessions')+'</h3>'+table([tr('Konto','Account'),tr('Beginn','Started'),tr('Zuletzt aktiv','Last seen'),''],rows);
 body+='<h3>'+tr('Sicherheitsdiagnose','Security checks')+'</h3>'+data.tips.map(t=>'<p>'+esc(t)+'</p>').join('')+'<p>'+tr('Systembackups werden verschlüsselt. Ältere Klartextkopien separat schützen.','System backups are encrypted. Protect older plaintext copies separately.')+'</p>';
 if(data.admin){
 body+='<h3>'+tr('Anmeldung und Sitzungen','Login and sessions')+'</h3><div class="formgrid">'+[['idle',tr('Inaktivität in Minuten','Idle minutes'),5,240],['absolute',tr('Maximale Dauer in Minuten','Maximum minutes'),15,1440],['attempts',tr('Fehlversuche pro Konto','Failures per account'),3,20],['minutes',tr('Sperre in Minuten','Lock duration in minutes'),1,60]].map(([k,label,min,max])=>'<label class="field">'+label+' ('+min+'–'+max+')<input name="'+k+'" type="number" min="'+min+'" max="'+max+'" required value="'+p[k]+'"></label>').join('')+'</div>'+guardField();
 body+='<h3>'+tr('Sicherheitsprotokoll · letzte 100 Ereignisse','Security log · latest 100 events')+'</h3>'+table([tr('Serverzeit','Server time'),'ID',tr('Aktion','Action')],data.events.map(x=>[esc(x.created_at),esc(x.user_id),esc(x.action)]));
 }
 reopen(tr('Sicherheitsverwaltung','Security management'),body,data.admin?f=>{try{ctCall('guard',{save:true,password:$('guardPass').value,...Object.fromEntries(Object.keys(p).map(k=>[k,Number(f.get(k))]))});$('modal').close();notify(tr('Gespeichert','Saved'))}catch(e){ctError(e)}}:undefined);
 for(const button of $('modalform').querySelectorAll('[data-revoke]'))button.onclick=()=>guardConfirm(()=>ctCall('revoke_session',{token:button.dataset.revoke,password:$('guardPass').value}));
 }catch(e){ctError(e)}
}
const guardRender=renderContent;renderContent=function(){guardRender();if(page==='security'&&!CT_BOOT.mustEnroll)$('content').insertAdjacentHTML('beforeend','<section class="panel session-panel"><button type="button" data-ct-click="guardPanel()">'+tr('Sitzungen und Sicherheitsverwaltung','Sessions and security management')+'</button></section>')};
render();document.getElementById("modal").addEventListener("close",()=>{const dialog=document.getElementById("modal");if(!dialog.open)for(const field of dialog.querySelectorAll("input[type=password]"))field.value=""});
