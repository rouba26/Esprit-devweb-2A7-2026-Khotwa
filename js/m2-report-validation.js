document.addEventListener('DOMContentLoaded', () => {
  for (const form of document.querySelectorAll('form[data-m2-report]')) {
    const fields=['appointment_id','motif','symptomes','diagnostic','traitement','date_consultation'].map(n=>form.elements[n]);
    const date=form.elements.date_consultation, appointment=form.elements.appointment_id;
    const check=field=>{
      const value=field.value.trim();
      let error='';
      if(!value)error='Please fill this in.';
      else if(field.maxLength>0 && Array.from(value).length>field.maxLength)error='The text exceeds the field limit. Shorten it.';
      else if(field===date && (date.value>date.max || date.value<(appointment.selectedOptions[0]?.dataset.start||'')))error='The report date must be between the appointment and now.';
      if(!field.id)field.id='m2-'+field.name;
      let msg=document.getElementById(field.id+'-error');
      if(!msg){msg=document.createElement('small');msg.id=field.id+'-error';msg.className='field-error mn-error';msg.setAttribute('role','alert');field.insertAdjacentElement('afterend',msg);}
      msg.textContent=error;field.setAttribute('aria-invalid',error?'true':'false');
      field.setAttribute('aria-describedby',msg.id);field.classList.toggle('invalid',!!error);
      return !error;
    };
    fields.forEach(field=>{field.addEventListener('blur',()=>check(field));field.addEventListener('input',()=>{if(field.getAttribute('aria-invalid')==='true')check(field);});});
    appointment.addEventListener('change',()=>{check(appointment);if(date.value)check(date);});
    form.addEventListener('submit',event=>{
      const failed=fields.filter(field=>!check(field));
      if(failed.length){event.preventDefault();failed[0].focus();}
    });
  }
});
