'use strict';
document.addEventListener('DOMContentLoaded',()=>{
  document.querySelector('[data-print-report]')?.addEventListener('click',()=>window.print());
  document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!window.confirm(form.dataset.confirm||'Confirmer cette action ?'))event.preventDefault();}));
  document.querySelectorAll('[data-validate-goal]').forEach(form=>form.addEventListener('submit',event=>{
    const type=form.querySelector('[name="type"]')?.value;
    const start=Number(form.querySelector('[name="valeur_depart"]')?.value);
    const target=Number(form.querySelector('[name="valeur_cible"]')?.value);
    if(type==='reduire'&&target>=start){event.preventDefault();alert('Pour réduire, la valeur cible doit être inférieure à la valeur de départ.');}
    if(type==='arreter'&&target!==0){event.preventDefault();alert('Pour arrêter, la valeur cible doit être zéro.');}
  }));
});
