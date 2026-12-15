document.addEventListener('submit', e => {
 const form=e.target;
 if(form.dataset.confirm && !window.confirm(form.dataset.confirm)){e.preventDefault();return;}
 if(form.method.toLowerCase()==='post'){
 if(form.dataset.sending){e.preventDefault();return;}
 form.dataset.sending='1';
 form.querySelectorAll('button[type="submit"],button:not([type])').forEach(b=>{b.disabled=true;b.textContent='Enregistrement…';});
 }
});

document.addEventListener('click', e => {
 const add=e.target.closest('[data-add-line]');
 if(add){
  const fieldset=add.closest('.line-items-field');
  fieldset.querySelector('[data-lines]').append(fieldset.querySelector('template').content.cloneNode(true));
  return;
 }
 const remove=e.target.closest('[data-remove-line]');
 if(remove){
  const rows=remove.closest('[data-lines]');
  if(rows.children.length>1) remove.closest('.line-item').remove();
 }
});
