document.addEventListener('DOMContentLoaded',()=>{
 const search=document.getElementById('kh-directory-search');
 if(search){const cards=[...document.querySelectorAll('.kh-pro-card')],out=document.getElementById('kh-filter-count');const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();const filter=()=>{let n=0;for(const card of cards){card.hidden=!normalize(card.textContent).includes(normalize(search.value.trim()));if(!card.hidden)n++;}out.textContent=n+' professionnel(s) affiché(s)';};search.addEventListener('input',filter);filter();}
 if('IntersectionObserver' in window&&!matchMedia('(prefers-reduced-motion: reduce)').matches){const observer=new IntersectionObserver(entries=>{for(const entry of entries){if(entry.isIntersecting){entry.target.classList.add('kh-reveal');observer.unobserve(entry.target);}}},{threshold:.12});document.querySelectorAll('.kh-medical .card').forEach(el=>observer.observe(el));}
});
