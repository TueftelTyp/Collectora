'use strict';
window.CT_BOOT=JSON.parse(document.getElementById('ct-state').textContent);
(() => {
  // Only deliberately exposed UI operations. Never resolve a name on window.
  const calls = {
    go:p=>go(p), openCollection:id=>openCollection(id), detail:(id,t)=>detail(id,t),
    editItem:id=>editItem(id), editCat:(id,parent)=>editCat(id,parent), lend:id=>lend(id),
    deleteItem:id=>deleteItem(id), returnLoan:id=>returnLoan(id), extend4:id=>extend4(id),
    copy4:id=>copy4(id), compare4:id=>compare4(id), cover4:id=>cover4(id),
    coverDialog87:(scope,id)=>coverDialog87(scope,id), fav4:id=>fav4(id),
    editUser:id=>editUser(id), editRole:id=>editRole(id), ctDeleteAccount:id=>ctDeleteAccount(id),
    ctDeleteRole:id=>ctDeleteRole(id), ctCustomScraper:id=>ctCustomScraper(id),
    ctDeleteScraper:id=>ctDeleteScraper(id), ctPassword:()=>ctPassword(), ctDisableTOTP:()=>ctDisableTOTP(),
    ctEnableTotp:()=>ctEnableTotp(), ctProviderSettings:()=>ctProviderSettings(),
    themes5:()=>themes5(), widgets4:()=>widgets4(), quickScan4:()=>quickScan4(),
    bulk8:()=>bulk8(), openBulk9:()=>openBulk9(), menu9:()=>menu9(),
    builder4:(id,dup)=>builder4(id,dup), exportType88:id=>exportType88(id), deleteType88:id=>deleteType88(id),
    setView:v=>setView(v), setView5:v=>setView5(v), bulkImport9:()=>bulkImport9(),
    exportData:()=>exportData(), exportCSV:()=>exportCSV(), editTemplate:id=>editTemplate(id),
    editScraper:id=>editScraper(id), manageUser:id=>manageUser(id)
  };
  function button(action){
    if(action==="document.body.classList.toggle('menu')")return menu9();
    const prefix="$('modal').close();";
    const close=action.startsWith(prefix);
    const match=/^([A-Za-z][A-Za-z0-9]*)\(([^()]*)\)$/.exec(close?action.slice(prefix.length):action);
    if(!match||!Object.hasOwn(calls,match[1]))return false;
    const args=[];
    if(match[2])for(const arg of match[2].split(',').map(s=>s.trim())){
      if(/^-?\d{1,16}$/.test(arg)&&Number.isSafeInteger(Number(arg)))args.push(Number(arg));
      else if(/^'[A-Za-z0-9_-]{1,60}'$/.test(arg))args.push(arg.slice(1,-1));
      else if(arg==='true'||arg==='false')args.push(arg==='true');
      else return false;
    }
    if(close)$('modal').close();
    calls[match[1]](...args);
    return true;
  }
  function dispatch(type,code,event){
    let match;
    if(type==="click" && code==="document.body.classList.remove('menu')"){ document.body.classList.remove('menu'); return true; }
    if(type==="click" && code==="document.body.classList.toggle('menu')"){ document.body.classList.toggle('menu'); return true; }
    if(type==="input" && code==="globalSearch(this.value)"){ globalSearch(this.value); return true; }
    if(type==="change" && code==="language(this.value)"){ language(this.value); return true; }
    if(type==="click" && code==="toggleTheme()"){ toggleTheme(); return true; }
    if(type==="click" && code==="go('security')"){ go('security'); return true; }
    if(type==="click" && code==="ctFocusSettings()"){ ctFocusSettings(); return true; }
    if(type==="click" && code==="guardPanel()"){ guardPanel(); return true; }
    if(type==="change" && code==="ctImportScraper(this.files[0]);this.value=''"){ ctImportScraper(this.files[0]);this.value=''; return true; }
    if(type==="change" && (match=/^ctBulkResults\[([0-9]{1,16})\]\.selected=this\.checked$/.exec(code))){ ctBulkResults[Number(match[1])].selected=this.checked; return true; }
    if(type==="change" && (match=/^ctBulkResults\[([0-9]{1,16})\]\.item={\.\.\.ctBulkResults\[([0-9]{1,16})\]\.hits\[Number\(this\.value\)\],cat:ctBulkResults\[([0-9]{1,16})\]\.cat};ctBulkResults\[([0-9]{1,16})\]\.choice=Number\(this\.value\)$/.exec(code))){ ctBulkResults[Number(match[1])].item={...ctBulkResults[Number(match[2])].hits[Number(this.value)],cat:ctBulkResults[Number(match[3])].cat};ctBulkResults[Number(match[4])].choice=Number(this.value); return true; }
    if(type==="click" && code==="ctBackup('json')"){ ctBackup('json'); return true; }
    if(type==="click" && code==="ctBackup('zip')"){ ctBackup('zip'); return true; }
    if(type==="change" && code==="ctRestore(this.files[0])"){ ctRestore(this.files[0]); return true; }
    if(type==="click" && code==="ctSystemBackup('json')"){ ctSystemBackup('json'); return true; }
    if(type==="click" && code==="ctSystemBackup('zip')"){ ctSystemBackup('zip'); return true; }
    if(type==="change" && code==="ctSystemInspect(this.files[0])"){ ctSystemInspect(this.files[0]); return true; }
    if(type==="click" && code==="location.reload()"){ location.reload(); return true; }
    if(type==="click" && (match=/^ctTake\(([0-9]{1,16})\)$/.exec(code))){ ctTake(Number(match[1])); return true; }
    if(type==="click" && code==="ctBulkSearch()"){ ctBulkSearch(); return true; }
    if(type==="click" && code==="ctBulkCanceled=true"){ ctBulkCanceled=true; return true; }
    if(type==="change" && code==="ctImportType(this.files[0])"){ ctImportType(this.files[0]); return true; }
    if(type==="click" && code==="ctRun('diagnostics')"){ ctRun('diagnostics'); return true; }
    if(type==="click" && code==="ctRun('integrity')"){ ctRun('integrity'); return true; }
    if(type==="click" && code==="ctRun('maintenance')"){ ctRun('maintenance'); return true; }
    if(type==="click" && code==="ctRun('events')"){ ctRun('events'); return true; }
    if(type==="click" && code==="ctLogout()"){ ctLogout(); return true; }
    if(type==="click" && code==="ctSecurityPolicy()"){ ctSecurityPolicy(); return true; }
    if(type==="click" && code==="$('modal').close()"){ $('modal').close(); return true; }
    if(type==="click" && (match=/^go\('([A-Za-z0-9_-]+)'\)$/.exec(code))){ go(''+match[1]+''); return true; }
    if(type==="change" && code==="setCat(this.value)"){ setCat(this.value); return true; }
    if(type==="change" && (match=/^toggleScraper\(([0-9]{1,16}),this\.checked\)$/.exec(code))){ toggleScraper(Number(match[1]),this.checked); return true; }

    if(type==="click" && code==="S.users[0].totp=true;commit()"){ S.users[0].totp=true;commit(); return true; }
    if(type==="click" && (match=/^switchMode\('([A-Za-z0-9_-]+)'\)$/.exec(code))){ switchMode(''+match[1]+''); return true; }
    if(type==="click" && code==="openScanner()"){ openScanner(); return true; }
    if(type==="click" && code==="lookup()"){ lookup(); return true; }
    if(type==="click" && code==="lookup(true)"){ lookup(true); return true; }
    if(type==="click" && code==="bulkOpen()"){ bulkOpen(); return true; }
    if(type==="click" && code==="bulkRun()"){ bulkRun(); return true; }
    if(type==="click" && (match=/^\$\('modal'\)\.close\(\);editItem\(([0-9]{1,16})\);switchMode\('search'\)$/.exec(code))){ $('modal').close();editItem(Number(match[1]));switchMode('search'); return true; }
    if(type==="click" && code==="closeScanner()"){ closeScanner(); return true; }
    if(type==="error" && code==="this.hidden=true"){ this.hidden=true; return true; }
    if(type==="click" && (match=/^detail\(([0-9]{1,16})\)$/.exec(code))){ detail(Number(match[1])); return true; }
    if(type==="click" && code==="builderFields.push({key:'custom_'+Date.now(),de:'',en:'',type:'text'});drawBuilder4()"){ builderFields.push({key:'custom_'+Date.now(),de:'',en:'',type:'text'});drawBuilder4(); return true; }
    if(type==="input" && (match=/^builderFields\[([0-9]{1,16})\]\.de=this\.value$/.exec(code))){ builderFields[Number(match[1])].de=this.value; return true; }
    if(type==="input" && (match=/^builderFields\[([0-9]{1,16})\]\.en=this\.value$/.exec(code))){ builderFields[Number(match[1])].en=this.value; return true; }
    if(type==="change" && (match=/^builderFields\[([0-9]{1,16})\]\.type=this\.value$/.exec(code))){ builderFields[Number(match[1])].type=this.value; return true; }
    if(type==="change" && (match=/^builderFields\[([0-9]{1,16})\]\.required=this\.checked$/.exec(code))){ builderFields[Number(match[1])].required=this.checked; return true; }
    if(type==="click" && (match=/^moveField4\(([0-9]{1,16}),-1\)$/.exec(code))){ moveField4(Number(match[1]),-1); return true; }
    if(type==="click" && (match=/^moveField4\(([0-9]{1,16}),1\)$/.exec(code))){ moveField4(Number(match[1]),1); return true; }
    if(type==="click" && (match=/^builderFields\.splice\(([0-9]{1,16}),1\);drawBuilder4\(\)$/.exec(code))){ builderFields.splice(Number(match[1]),1);drawBuilder4(); return true; }
    if(type==="click" && code==="testStudio4()"){ testStudio4(); return true; }
    if(type==="click" && (match=/^theme5\('([A-Za-z0-9_-]+)'\)$/.exec(code))){ theme5(''+match[1]+''); return true; }
    if(type==="error" && code==="this.remove()"){ this.remove(); return true; }
    if(type==="change" && code==="setView5(this.value)"){ setView5(this.value); return true; }
    if(type==="click" && code==="S.compact5=!S.compact5;save();render()"){ S.compact5=!S.compact5;save();render(); return true; }
    if(type==="click" && (match=/^openCollection\(([0-9]{1,16})\)$/.exec(code))){ openCollection(Number(match[1])); return true; }
    if(type==="click" && code==="admin7=true;go('users')"){ admin7=true;go('users'); return true; }
    if(type==="click" && code==="admin7=false;go('dashboard')"){ admin7=false;go('dashboard'); return true; }
    if(type==="click" && (match=/^fav4\(([0-9]{1,16})\)$/.exec(code))){ fav4(Number(match[1])); return true; }
    if(type==="click" && code==="nextHero7(-1)"){ nextHero7(-1); return true; }
    if(type==="click" && code==="nextHero7(1)"){ nextHero7(1); return true; }
    if(type==="click" && code==="go('settings')"){ go('settings'); return true; }
    if(type==="error" && code==="this.style.display='none'"){ this.style.display='none'; return true; }
    if(type==="click" && code==="step8(-1)"){ step8(-1); return true; }
    if(type==="click" && code==="step8(1)"){ step8(1); return true; }
    if(type==="click" && (match=/^pickIcon82\('([A-Za-z0-9_-]+)'\)$/.exec(code))){ pickIcon82(''+match[1]+''); return true; }
    if(type==="click" && code==="bulkImport9()"){ bulkImport9(); return true; }
    if(type==="click" && code==="go('collections')"){ go('collections'); return true; }
    if(type==="click" && (match=/^openCollection\(([0-9]{1,16})\)$/.exec(code))){ openCollection(Number(match[1])); return true; }
    if(type==="click" && (match=/^createSubcollection84\(([0-9]{1,16})\)$/.exec(code))){ createSubcollection84(Number(match[1])); return true; }
    if(type==="click" && (match=/^deleteCollection85\(([0-9]{1,16})\)$/.exec(code))){ deleteCollection85(Number(match[1])); return true; }
    if(type==="load" && code==="coverLoaded87(this)"){ coverLoaded87(this); return true; }
    if(type==="error" && code==="coverFailed87(this)"){ coverFailed87(this); return true; }
    if(type==="click" && (match=/^coverDialog87\('item',([0-9]{1,16})\)$/.exec(code))){ coverDialog87('item',Number(match[1])); return true; }
    if(type==="change" && code==="uploadType88(this)"){ uploadType88(this); return true; }
    if(type==="click" && code==="draftType88.image='';$('modalform').elements.image88.value='';previewType88()"){ draftType88.image='';$('modalform').elements.image88.value='';previewType88(); return true; }
    if(type==="click" && code==="addField88()"){ addField88(); return true; }
    if(type==="input" && (match=/^draftType88\.fields\[([0-9]{1,16})\]\.de=this\.value;draftType88\.fields\[([0-9]{1,16})\]\.en=this\.value$/.exec(code))){ draftType88.fields[Number(match[1])].de=this.value;draftType88.fields[Number(match[2])].en=this.value; return true; }
    if(type==="change" && (match=/^draftType88\.fields\[([0-9]{1,16})\]\.type=this\.value;drawFields88\(\)$/.exec(code))){ draftType88.fields[Number(match[1])].type=this.value;drawFields88(); return true; }
    if(type==="input" && (match=/^draftType88\.fields\[([0-9]{1,16})\]\.defaultValue=this\.value$/.exec(code))){ draftType88.fields[Number(match[1])].defaultValue=this.value; return true; }
    if(type==="input" && (match=/^draftType88\.fields\[([0-9]{1,16})\]\.group=this\.value$/.exec(code))){ draftType88.fields[Number(match[1])].group=this.value; return true; }
    if(type==="input" && (match=/^draftType88\.fields\[([0-9]{1,16})\]\.options=this\.value\.split\(\/\\n\/\)\.map\(x=>x\.trim\(\)\)\.filter\(Boolean\)$/.exec(code))){ draftType88.fields[Number(match[1])].options=this.value.split(/\n/).map(x=>x.trim()).filter(Boolean); return true; }
    if(type==="change" && (match=/^draftType88\.fields\[([0-9]{1,16})\]\.required=this\.checked$/.exec(code))){ draftType88.fields[Number(match[1])].required=this.checked; return true; }
    if(type==="click" && (match=/^move88\(([0-9]{1,16}),-1\)$/.exec(code))){ move88(Number(match[1]),-1); return true; }
    if(type==="click" && (match=/^move88\(([0-9]{1,16}),1\)$/.exec(code))){ move88(Number(match[1]),1); return true; }
    if(type==="click" && (match=/^draftType88\.fields\[([0-9]{1,16})\]\.archived=!draftType88\.fields\[([0-9]{1,16})\]\.archived;drawFields88\(\)$/.exec(code))){ draftType88.fields[Number(match[1])].archived=!draftType88.fields[Number(match[2])].archived;drawFields88(); return true; }
    return false;
  }
  function bind(node){
    if(node.hasAttribute('data-ct-css')){
      const css=node.getAttribute('data-ct-css');
      if(/^[a-zA-Z0-9#.,%():;\s_-]+$/.test(css)&&!/(url|image|expression|import)\s*\(/i.test(css)){
        for(const part of css.split(';')){
          const [k,v]=part.trim().split(':');
          if(v&&/^(--(?:tone|c|cat82|cover-ratio87|cover-fit87|depth84)|width|background|border-radius|margin|grid-template-columns)$/.test(k))node.style.setProperty(k,v);
        }
      }
    }
    for(const type of ['click','change','input','load','error']){
      const code=node.getAttribute('data-ct-'+type);
      if(!code||node['on'+type])continue;
      node['on'+type]=function(event){
        if(!dispatch.call(this,type,code,event)&&!(type==='click'&&button(code)!==false)){
          console.error('Unknown Collectora control',type,code);
        }
      };
    }
  }
  const selector='[data-ct-css],[data-ct-click],[data-ct-input],[data-ct-change],[data-ct-error],[data-ct-load]';
  function scan(root){if(root.nodeType!==1)return;if(root.matches(selector))bind(root);root.querySelectorAll(selector).forEach(bind)}
  new MutationObserver(records=>{for(const r of records)for(const e of r.addedNodes)scan(e)}).observe(document.documentElement,{childList:true,subtree:true});
  scan(document.documentElement);
})();