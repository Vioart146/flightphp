document.addEventListener('submit', e => {
 const form=e.target;
 if(form.dataset.confirm && !window.confirm(form.dataset.confirm)){e.preventDefault();return;}
 if(form.method.toLowerCase()==='post'){
 if(form.dataset.sending){e.preventDefault();return;}
 form.dataset.sending='1';
 form.querySelectorAll('button[type="submit"],button:not([type])').forEach(b=>{b.disabled=true;b.textContent='Enregistrement…';});
 }
});
