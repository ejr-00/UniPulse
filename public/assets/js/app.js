document.addEventListener('DOMContentLoaded',()=>{
 // UniPulse theme preference: dark is the default; light is an optional saved preference.
 const themeButton=document.getElementById('themeToggle');
 const applyTheme=(theme)=>{
  const light=theme==='light';
  document.documentElement.toggleAttribute('data-theme',light);
  if(light) document.documentElement.setAttribute('data-theme','light');
  else document.documentElement.removeAttribute('data-theme');
  if(themeButton){
   themeButton.innerHTML='<i data-lucide="'+(light?'moon':'sun')+'"></i>';
   themeButton.setAttribute('aria-label',light?'Switch to dark mode':'Switch to light mode');
   themeButton.title=light?'Switch to dark mode':'Switch to light mode';
   if(window.lucide) window.lucide.createIcons();
  }
 };
 let savedTheme='dark';
 try{savedTheme=localStorage.getItem('unipulse-theme')==='light'?'light':'dark';}catch(e){}
 applyTheme(savedTheme);
 if(themeButton) themeButton.addEventListener('click',()=>{
  const next=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light';
  applyTheme(next);
  try{localStorage.setItem('unipulse-theme',next);}catch(e){}
 });
 const menu=document.getElementById('menuToggle');const sidebar=document.getElementById('sidebar');if(menu&&sidebar)menu.addEventListener('click',()=>sidebar.classList.toggle('open'));
 document.querySelectorAll('[data-modal-open]').forEach(btn=>btn.addEventListener('click',()=>{const modal=document.getElementById(btn.dataset.modalOpen);if(modal)modal.classList.add('open')}));
 document.querySelectorAll('[data-modal-close]').forEach(btn=>btn.addEventListener('click',()=>btn.closest('.modal-backdrop')?.classList.remove('open')));
 document.querySelectorAll('.modal-backdrop').forEach(backdrop=>backdrop.addEventListener('click',e=>{if(e.target===backdrop)backdrop.classList.remove('open')}));
 document.querySelectorAll('[data-claim-open]').forEach(btn=>btn.addEventListener('click',()=>document.getElementById(btn.dataset.claimOpen)?.classList.toggle('open')));

 document.querySelectorAll('.analyze-email-btn').forEach(btn=>btn.addEventListener('click',async()=>{const id=btn.dataset.emailId;const target=document.getElementById('analysis-'+id);btn.disabled=true;btn.textContent='Analyzing...';try{const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';const res=await fetch('api/analyze-email.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email_id:id,csrf})});const data=await res.json();if(!res.ok)throw new Error(data.error||'Analysis failed');const a=data.analysis;target.innerHTML='';const title=document.createElement('strong');title.textContent=a.summary||'AI email analysis';const detail=document.createElement('p');detail.textContent=[a.action_required?'Action: '+a.action_required:'',a.task_title?'Suggested task: '+a.task_title:'',a.due_date?'Due: '+a.due_date:'',a.event_title?'Event: '+a.event_title:'',a.event_date?'Event date: '+a.event_date:'',a.event_time?'Time: '+a.event_time:'',a.venue?'Venue: '+a.venue:''].filter(Boolean).join(' · ')||'No specific action or event was identified.';target.append(title,detail);const actions=document.createElement('div');actions.className='email-analysis-actions';const addAction=async(type)=>{const actionBtn=actions.querySelector('[data-action="'+type+'"]');if(actionBtn){actionBtn.disabled=true;actionBtn.textContent='Saving...';}try{const save=await fetch('api/confirm-email-action.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email_id:id,type,csrf})});const result=await save.json();if(!save.ok)throw new Error(result.error||'Could not save');if(actionBtn)actionBtn.textContent=result.message||'Saved';}catch(error){if(actionBtn){actionBtn.disabled=false;actionBtn.textContent='Try again';}alert(error.message);}};if(a.task_title){const task=document.createElement('button');task.type='button';task.className='btn btn-secondary';task.dataset.action='task';task.textContent='Add task to My Tasks';task.addEventListener('click',()=>addAction('task'));actions.append(task);}if(a.event_title){const event=document.createElement('button');event.type='button';event.className='btn btn-secondary';event.dataset.action='event';event.textContent='Publish to campus';event.addEventListener('click',()=>{if(confirm('Publish this extracted event to your university community?'))addAction('event');});actions.append(event);}if(actions.childNodes.length)target.append(actions);target.classList.add('visible');btn.textContent='Analyzed';}catch(err){target.textContent=err.message;target.classList.add('visible');btn.textContent='Try again';btn.disabled=false;}}));

 const form=document.getElementById('chatForm');if(form){const input=document.getElementById('chatInput');const messages=document.getElementById('chatMessages');const csrf=document.querySelector('meta[name="csrf-token"]')?.content||document.querySelector('input[name="csrf"]')?.value||'';
 const add=(role,text)=>{const el=document.createElement('div');el.className='chat-message '+(role==='user'?'user-message':'assistant-message');const avatar=document.createElement('div');avatar.className='chat-avatar';avatar.textContent=role==='user'?'You':'✦';const bubble=document.createElement('div');bubble.className='message-bubble';const label=document.createElement('strong');label.textContent=role==='user'?'You':'UniPulse AI';const p=document.createElement('p');p.textContent=text;bubble.append(label,p);el.append(avatar,bubble);messages.append(el);messages.scrollTop=messages.scrollHeight;return p};
 const send=async text=>{if(!text.trim())return;add('user',text);input.value='';input.style.height='auto';const loading=add('assistant','Thinking...');try{const res=await fetch('api/assistant.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:text,csrf})});const data=await res.json();loading.textContent=data.reply||data.error||'Something went wrong.';}catch(e){loading.textContent='Unable to reach the assistant. Check your connection and try again.';}messages.scrollTop=messages.scrollHeight};
 form.addEventListener('submit',e=>{e.preventDefault();send(input.value)});input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit()}});input.addEventListener('input',()=>{input.style.height='auto';input.style.height=Math.min(input.scrollHeight,130)+'px'});document.querySelectorAll('[data-prompt]').forEach(b=>b.addEventListener('click',()=>send(b.dataset.prompt)));
 }
});
