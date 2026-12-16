'use strict';
function ctCameraProblem(e){
  const denied=e.name==='NotAllowedError'||e.name==='SecurityError';
  const text=denied?tr('Kamera blockiert. In den Website-Einstellungen des Browsers Kamera erlauben, danach erneut starten.','Camera blocked. Allow camera access in site settings, then retry.'):
    e.name==='NotFoundError'?tr('Keine Kamera gefunden.','No camera found.'):
    tr('Kamera nicht verfügbar. Andere Kamera-Apps schließen und erneut versuchen.','Camera unavailable. Close other camera apps and retry.');
  scanStatus(text,text);
  notify(text,'warning');
}
(()=>{
  const dialog=$('modal'), content=$('content');
  function button(label,fn,cls=''){
    const b=document.createElement('button');
    b.type='button'; b.className=cls;b.textContent=label;b.onclick=fn;
    return b;
  }
  const severities={info:['Information','Information'],success:['Erfolg','Success'],warning:['Warnung','Warning'],error:['Fehler','Error']};
  let timer;
  function show(message,level){
    clearTimeout(timer);
    document.querySelector('.ct-notice')?.remove();
    const box=document.createElement('div'), settings=CT_BOOT.presentation.notices;
    const bg=settings[level];
    box.className='ct-notice';box.id=level==='error'?'ctError':'ctNotice';
    box.setAttribute('role',level==='error'?'alert':'status');
    box.setAttribute('popover','manual');
    box.style.backgroundColor=bg;
    const rgb=bg.slice(1).match(/../g).map(v=>parseInt(v,16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
    box.style.color=.2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2]>.179?'#000':'#fff';
    const body=document.createElement('div'), title=document.createElement('strong');
    title.textContent=tr(...severities[level]);body.append(title,document.createTextNode(String(message)));
    if(level==='error'&&ctUnsaved)body.append(button(tr('Ungespeicherte Daten sichern','Download unsaved changes'),()=>ctDownload(JSON.stringify(ctUnsaved,null,2),'collectora-unsaved.json','application/json')));
    const close=button('×',()=>box.remove());close.setAttribute('aria-label',tr('Schließen','Close'));
    box.append(body,close);
    (dialog.open?dialog:document.body).append(box);
    box.showPopover?.();
    timer=setTimeout(()=>box.remove(),settings.seconds*1000);
  }
  notify=(message,level)=>show(message,level||(/gespeichert|aktualisiert|saved|erkannt|importiert|success|imported/i.test(message)?'success':/fehlt|zuerst|bitte|please|missing|keine treffer|no matches/i.test(message)?'warning':'info'));
  ctError=e=>show(e?.message||String(e),'error');
  function configure(){
    try{
      const current=ctCall('presentation').notices;
      const fields=Object.entries(severities).map(([k,l])=>'<label class="setting">'+tr(...l)+'<input type="color" name="'+k+'" value="'+current[k]+'"></label>').join('');
      reopen(tr('Meldungen','Notifications'),'<label class="field">'+tr('Einblenddauer in Sekunden (1–60)','Display time in seconds (1–60)')+'<input type="number" name="seconds" required min="1" max="60" value="'+current.seconds+'"></label>'+fields,f=>{
        try{
          const notices={seconds:Number(f.get('seconds'))};
          for(const k of Object.keys(severities))notices[k]=f.get(k);
          CT_BOOT.presentation=ctCall('presentation',{save:true,notices});
          dialog.close();notify(tr('Meldungen gespeichert','Notifications saved'),'success');
        }catch(e){ctError(e)}
      });
    }catch(e){ctError(e)}
  }
  function systemStatus(panel){
    const status=ctCall('app_version');
    const card=document.createElement('section');
    card.className='ct-system-status';
    const line=document.createElement('h3');
    line.className='ct-release';
    line.textContent='Collectora '+status.release;
    card.append(line);
    const list=document.createElement('div');
    list.className='ct-health';
    function entry(label,value,ok=true){
      const el=document.createElement('div'),heading=document.createElement('strong');
      heading.textContent=label;
      el.append(heading,document.createTextNode((ok?'':'⚠ ')+value));
      list.append(el);
    }
    entry('PHP',status.php,status.supported);
    entry(tr('Datenbank','Database'),status.db,status.connected);
    entry(tr('Speicherlimit','Memory limit'),status.memory);
    entry('Upload / POST',status.upload+' / '+status.post);
    entry(tr('Speicherordner','Storage'),status.storage?tr('Beschreibbar','Writable'):tr('Schreibschutz','Read only'),status.storage);
    const missing=Object.keys(status.extensions).filter(k=>!status.extensions[k]);
    entry(tr('PHP-Erweiterungen','PHP extensions'),missing.length?tr('Fehlt: ','Missing: ')+missing.join(', '):Object.keys(status.extensions).join(', '),!missing.length);
    card.append(list);
    const state=document.createElement('p');
    state.textContent=status.paused?tr('Wartungsmodus aktiv · nur Superadmins haben Zugriff','Maintenance active · superadmins only'):tr('Wartungsmodus aus','Maintenance off');
    card.append(state);
    const row=document.createElement('div');row.className='row';
    row.append(button(tr('Erneut prüfen','Check again'),()=>{try{systemStatus(panel)}catch(e){ctError(e)}}));
    if(CT_BOOT.me.role==='Superadmin'){
      const label=status.paused?tr('Wartung beenden','End maintenance'):tr('Wartung starten','Start maintenance');
      row.append(button(label,()=>reopen(label,'<p>'+tr('Während der Wartung können nur Superadmins arbeiten. Bitte vor dem Start alle Änderungen speichern.','Only superadmins can work during maintenance. Save changes first.')+'</p>'+field(tr('Aktuelles Passwort','Current password'),'password','','password'),f=>{
        try{
          ctCall('maintenance_mode',{enabled:!status.paused,password:f.get('password')});
          dialog.close();systemStatus(panel);notify(tr('Wartungsmodus aktualisiert','Maintenance updated'),'success');
        }catch(e){ctError(e)}
      }),'ct-maintenance'));
    }
    card.append(row);
    panel.querySelector('.ct-system-status')?.remove();
    panel.prepend(card);
  }
  const active={};
  function tabs(groups){
    const key=page,nav=document.createElement('nav');
    nav.className='ct-tabs';nav.setAttribute('aria-label',tr('Bereiche','Sections'));
    content.firstElementChild.after(nav);
    const list=groups.filter(g=>g[2].length);
    const menu=document.createElement('select');
    menu.setAttribute('aria-label',tr('Bereich auswählen','Choose section'));
    menu.onchange=()=>select(menu.selectedIndex);
    function select(i){
      menu.selectedIndex=i;
      if(key==='settings' && list[i][0]==='System' && ['Superadmin','Administrator'].includes(CT_BOOT.me.role)){
        const panel=list[i][2][0];
        if(!panel.querySelector('.ct-release')){
          try{
            systemStatus(panel);
          }catch(e){ctError(e)}
        }
      }
      active[key]=i;
      list.forEach((g,j)=>{
        nav.children[j].setAttribute('aria-pressed',String(i===j));
        for(const el of g[2])el.classList.toggle('ct-tab-off',j!==i);
      });
    }
    list.forEach(([de,en],i)=>{
      const label=tr(de,en);
      nav.append(button(label,()=>select(i)));
      menu.add(new Option(label,String(i)));
    });
    nav.append(menu);
    select(list[active[key]]?active[key]:0);
  }
  const previous=renderContent;
  renderContent=function(){
    previous();
    if(CT_BOOT.mustEnroll)return;
    const [, ...parts]=content.children;
    if(page==='dashboard'){
      const activity=content.querySelector('.right8 .panel8');
      if(activity&&!S.widgets.includes('loans'))activity.remove();
    }
    if(page==='security'){
      const section=document.createElement('section');
      section.className='panel ct-personal';
      const h=document.createElement('h3');h.textContent=tr('Persönliche Einstellungen','Personal settings');
      const row=document.createElement('div');row.className='row';
      row.append(button(tr('Themes','Themes'),themes5),button(tr('Dashboard anpassen','Customize dashboard'),widgets4));
      section.append(h,row);content.append(section);
    }
    if(page==='settings'&&content.querySelector('[data-ct-click="ctFocusSettings()"]')){
      const panel=document.createElement('section');panel.className='panel ct-personal';
      panel.append(button(tr('Meldungen anpassen','Customize notifications'),configure,'ct-configure'));content.append(panel);
      const general=parts.filter(el=>el.querySelector('[data-ct-click="ctFocusSettings()"]')||el===parts[0]);
      const system=parts.filter(el=>el.querySelector('[data-ct-click^="ctRun"],[data-ct-click="ctSecurityPolicy()"]'));
      tabs([['Allgemein','General',general],['Meldungen','Notifications',[panel]],['System','System',system],['Sicherungen','Backups',parts.filter(el=>!general.includes(el)&&!system.includes(el))]]);
    }
    if(page==='templates'&&content.querySelector('.cover-admin87')){
      const types=[],covers=[],upload=[];
      for(const el of parts)(el.matches('.cover-admin87')?covers:el.querySelector('input[type=file]')?upload:types).push(el);
      tabs([['Sammlungstypen','Collection types',types],['Coverdarstellung','Cover display',covers],['Import','Import',upload]]);
    }
  };
  function selection(container,selector,isResult){
    const inputs=container.querySelectorAll(selector);
    if(!inputs.length||container.querySelector('.ct-select-all'))return;
    const row=document.createElement('div');row.className='row ct-select-all';
    const all=checked=>{
      for(const field of container.querySelectorAll(selector)){
        if(field.disabled)continue;
        field.checked=checked;
        if(isResult)ctBulkResults[Number(field.dataset.bulkResult)].selected=checked;
      }
    };
    row.append(button(tr('Alle auswählen','Select all'),()=>all(true)),button(tr('Alle abwählen','Deselect all'),()=>all(false)));
    if(isResult)container.prepend(row);else container.querySelector('.ct-batch-fields').before(row);
  }
  function enhance(){
    if(!dialog.open)return;
    const form=$('modalform');
    if(!form)return;
    if(!form.querySelector('.ct-close-bottom'))form.append(button(tr('Schließen','Close'),()=>dialog.close(),'ct-close-bottom'));
    const fields=$('ctCollectionFields'),results=$('ctBulkResults');
    if(fields&&!fields.hidden)selection(fields,'[name=ctBatchField]',false);
    if(results)selection(results,'[data-bulk-result]',true);
    const camera=$('scannerMount');
    if(camera&&$('scanVideo')&&!camera.querySelector('.ct-retry')){
      camera.append(button(tr('Kamera erneut starten','Restart camera'),startScanner,'ct-retry'),button(tr('Schließen','Close'),closeScanner));
    }
  }
  new MutationObserver(enhance).observe(dialog,{childList:true,subtree:true,attributes:true,attributeFilter:['open']});
  render();
})();

(()=>{
 const small=matchMedia('(max-width:850px)');
 function help(p){
  const d=document.createElement('dialog'),title=document.createElement('h2'),text=document.createElement('p'),close=document.createElement('button');
  d.className='ct-help';title.textContent=tr('Hinweis','Help');text.textContent=p.textContent;
  close.type='button';close.textContent=tr('Schließen','Close');close.onclick=()=>d.close();
  d.onclose=()=>d.remove();d.append(title,text,close);document.body.append(d);d.showModal();
 }
 function adapt(){
  for(const root of [$('content'),$('modalform')]){
   if(!root)continue;
   const close=root.querySelector(':scope > .ct-close-bottom');
   const save=root.querySelector(':scope > button[type=submit]');
   if(close&&save){
    const row=document.createElement('div');row.className='ct-end';
    root.append(row);row.append(close,save);
   }
   for(const table of root.querySelectorAll('table:not(.ct-cards)')){
    if(!table.tHead)continue;
    const cols=[...table.tHead.rows[0].cells].map(c=>c.textContent.trim());
    table.classList.add('ct-cards');
    for(const body of table.tBodies)for(const row of body.rows)for(const cell of row.cells)cell.dataset.caption=cols[cell.cellIndex]||'';
   }
   for(const p of root.querySelectorAll(':scope > .cover-admin87 > p, :scope > .panel > p, :scope > .row.between > div > p, :scope > p, #ctCollectionFields > p, .ct-provider-hint')){
    if(p.children.length||p.id||p.hasAttribute('role')||p.closest('.detailhero')||p.textContent.length<35||p.matches('.error,.banner,.ct-activity'))continue;
    if(!/^(Superadmin |Eigene Sammlungen|Private collections|Vorrang|Priority|Precedence|Leere Passwortfelder|Empty password fields|Verwalte |Manage |Live-|Registrierung|Registration|Eigene Typen|Custom types|Beschreibung auf|Shorten |Enthält|Contains|Zeichen|Characters|Persönliche Angaben|Personal details|Sechs |Six |TMDb-|Importvorschau|Preview in|Hier |Wähle |Choose )/.test(p.textContent.trim()))continue;
    const heading=p.parentElement.querySelector('h1,h2,h3')||root.querySelector('h1,h2,h3');
    if(!heading)continue;
    if(!p.infoControl){
      const b=document.createElement('button');b.type='button';b.className='ct-info';b.textContent='i';b.setAttribute('aria-label',tr('Hinweis anzeigen','Show help'));b.onclick=()=>help(p);heading.append(b);p.infoControl=b;
    }
    p.hidden=small.matches;p.infoControl.hidden=!small.matches;
   }
  }
 }
 const observer=new MutationObserver(adapt);
 for(const x of [$('content'),$('modal')])observer.observe(x,{childList:true,subtree:true});
 small.onchange=adapt;adapt();
})();