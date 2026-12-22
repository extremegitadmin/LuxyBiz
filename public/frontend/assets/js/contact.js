/* Contact Us page: the enquiry form.
   Moved from js/home.js without changes to its fields, validation or messages (the form no longer lives on the homepage).
   It is still front-end only: no enquiry endpoint exists yet, so a valid form shows the confirmation below and sends nothing.
   When the backend is ready, send the form values where the success message is shown (this is the only submit handler for the page). */
(function(){
  var $=function(s,c){return (c||document).querySelector(s)};

  var form=$('#enq');
  if(!form)return;
  form.addEventListener('submit',function(e){
    e.preventDefault();
    var n=$('#f-name'),m=$('#f-mail'),p=$('#f-phone'),ok=true;
    function bad(el,id,msg){$('#'+id).textContent=msg;el.setAttribute('aria-invalid','true');ok=false}
    function good(el,id){$('#'+id).textContent='';el.removeAttribute('aria-invalid')}
    good(n,'e-name');good(m,'e-mail');good(p,'e-phone');
    if(!n.value.trim())bad(n,'e-name','Please enter your name.');
    if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(m.value.trim()))bad(m,'e-mail','Please enter a valid email address.');
    if(p.value.trim()&&!/^[0-9][0-9\s-]{5,14}$/.test(p.value.trim()))bad(p,'e-phone','Please enter a valid phone number.');
    var msg=$('#ok');
    if(!ok){msg.hidden=true;(n.hasAttribute('aria-invalid')?n:m.hasAttribute('aria-invalid')?m:p).focus();return}
    msg.textContent='Thank you, '+n.value.trim().split(' ')[0]+'. Your enquiry is ready. Once the form is connected to your backend, it will reach your planner.';
    msg.hidden=false;
  });
})();
