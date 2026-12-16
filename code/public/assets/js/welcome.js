'use strict';
const access=document.getElementById('access');
const form=access.querySelector('form');
const verify=!!form.elements.otp;
function openLogin(){
  if(access.open)access.close();
  access.showModal();
  form.querySelector('input:not([type=hidden])').focus();
}
if(access.open)openLogin();
for(const link of document.querySelectorAll('[data-login]')){
  link.addEventListener('click',event=>{event.preventDefault();openLogin()});
}
function cancel(event){
  if(verify){
    if(event.type==='cancel'){
      event.preventDefault();
      form.requestSubmit(form.querySelector('.close'));
    }
    return;
  }
  event.preventDefault();
  form.elements.password.value='';
  access.close();
}
access.addEventListener('cancel',cancel);
form.addEventListener('submit',event=>{
  if(event.submitter?.value==='cancel')return cancel(event);
  if(form.getAttribute('aria-busy')==='true'){event.preventDefault();return}
  form.setAttribute('aria-busy','true');
  form.querySelector('.primary').textContent='Wird geprüft …';
});
window.addEventListener('pageshow',event=>{if(event.persisted)location.replace('index.php')});