// Simple client-side chat agent "Ask Jeki" with booking flow
(function(){
  const BOT = 'Jeki';
  const CONTACT_NUMBER = '+27 (60) 633-5115';

  const chatWidget = document.getElementById('jeki-chat');
  const chatBody = document.getElementById('chat-body');
  const chatInput = document.getElementById('chat-input');
  const chatForm = document.getElementById('chat-form');
  const chatHeader = chatWidget ? chatWidget.querySelector('.chat-header') : null;
  const toggleBtn = chatWidget ? chatWidget.querySelector('.chat-toggle') : null;

  if(!chatWidget || !chatBody || !chatInput || !chatForm){
    return;
  }

  function setMinimized(min){
    chatWidget.classList.toggle('minimized', min);
    if(toggleBtn){
      toggleBtn.textContent = min ? 'Open' : 'Close';
      toggleBtn.setAttribute('aria-expanded', (!min).toString());
    }
    if(!min && chatInput){
      chatInput.focus();
    }
  }

  setMinimized(true);

  if(toggleBtn){
    toggleBtn.addEventListener('click', (e)=>{
      e.stopPropagation();
      const isMin = chatWidget.classList.contains('minimized');
      setMinimized(!isMin);
    });
  }
  if(chatHeader){
    chatHeader.addEventListener('click', (e)=>{
      if(e.target === toggleBtn) return;
      const isMin = chatWidget.classList.contains('minimized');
      setMinimized(!isMin);
    });
  }

  // open chat when hero button clicked
  document.addEventListener('click', function (e) {
    const t = e.target;
    if (!t) return;
    if (t.id === 'chat-open' || t.closest && t.closest('#chat-open')) {
      chatWidget.style.display = 'flex';
      setMinimized(false);
    }
  });

  let bookingState = null; // null | 'confirm' | 'ask_name' | 'ask_contact' | 'ask_car' | 'done'
  let bookingData = {};
  let awaitingBookingConfirmation = false;

  function addMessage(text, who='bot', isHtml=false){
    const wrap = document.createElement('div');
    wrap.className = 'message ' + (who==='user'?'user':'bot');
    const b = document.createElement('div'); b.className = 'bubble';
    if (isHtml) b.innerHTML = text; else b.innerText = text;
    wrap.appendChild(b);
    chatBody.appendChild(wrap);
    chatBody.scrollTop = chatBody.scrollHeight;
  }

  function userSend(text){
    if(!text) return;
    addMessage(text,'user');
    processUserMessage(text.trim());
  }

  function detectIssue(text){
    const t = text.toLowerCase();
    const keywords = ['noise','engine','brake','brakes','clutch','battery','won\'t start','stall','overheat','leak','oil','service','vibration','tyre','flat','steering'];
    return keywords.find(k=>t.includes(k));
  }

  function detectBookingIntent(text){
    const t = text.toLowerCase();
    return /\b(book|bring|repair|appointment|fix|fixing)\b/.test(t);
  }

  function isPositive(text){
    return /^(y(es|ea)?|sure|ok|please|affirm|yeah|yup)\b/i.test(text.trim());
  }

  function startBooking(){
    bookingState = 'ask_name';
    bookingData = {};
    addMessage('Great — to book a repair please tell me your full name.','bot');
  }

  function handleBookingInput(text){
    if(bookingState==='ask_name'){
      bookingData.name = text;
      bookingState = 'ask_contact';
      addMessage('Thanks. What is your contact number?','bot');
      return;
    }
    if(bookingState==='ask_contact'){
      bookingData.contact = text;
      bookingState = 'ask_car';
      addMessage('Got it. What is the car make & model? (e.g., Toyota Corolla 2015)','bot');
      return;
    }
    if(bookingState==='ask_car'){
      bookingData.car = text;
      bookingState = 'done';
      // store booking locally
      // attempt to send booking to server API
      (async function(){
        try{
            const resp = await fetch('/api/book.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ name: bookingData.name, contact: bookingData.contact, car: bookingData.car })
            });
            if (!resp.ok) {
              // server returned an error status (404, 500, etc.)
              const text = await resp.text().catch(()=>null);
              console.error('booking POST failed', resp.status, resp.statusText, text);
              try{ const key = 'jeki_bookings'; const all = JSON.parse(localStorage.getItem(key)||'[]'); all.push(Object.assign({timestamp:Date.now(), stored_local:true},bookingData)); localStorage.setItem(key,JSON.stringify(all)); }catch(e){}
              addMessage('Thanks, I have your booking details. Please call <a href="tel:+276063355115">+27 60 633 5115</a> to confirm while we finish processing.','bot', true);
            } else {
              const result = await resp.json().catch(()=>null);
              if(result && result.success){
                addMessage(result.message || ('Your car has been booked please contact this number ' + CONTACT_NUMBER + ' for follow-up'),'bot');
                addMessage('Booking summary: Name: '+bookingData.name+' | Contact: '+bookingData.contact+' | Car: '+bookingData.car,'bot');
              } else {
                console.error('booking POST returned success=false', result);
                try{ const key = 'jeki_bookings'; const all = JSON.parse(localStorage.getItem(key)||'[]'); all.push(Object.assign({timestamp:Date.now(), stored_local:true},bookingData)); localStorage.setItem(key,JSON.stringify(all)); }catch(e){}
                addMessage('Booking saved locally but server confirmation failed. Please <a href="tel:+276063355115">call +27 60 633 5115</a> to confirm.','bot', true);
              }
            }
          }catch(err){
            console.error('booking POST error', err);
            try{ const key = 'jeki_bookings'; const all = JSON.parse(localStorage.getItem(key)||'[]'); all.push(Object.assign({timestamp:Date.now(), stored_local:true},bookingData)); localStorage.setItem(key,JSON.stringify(all)); }catch(e){}
            addMessage('Could not reach server — booking saved locally. Contact <a href="tel:+276063355115">+27 60 633 5115</a> for follow-up. (Error: '+(err && err.message?err.message:'network error')+')','bot', true);
          }
      })();
      bookingState = null;
      awaitingBookingConfirmation = false;
      return;
    }
  }

  function processUserMessage(text){
    // if currently in booking flow
    if(bookingState){ handleBookingInput(text); return; }

    // if waiting for user to confirm booking
    if(awaitingBookingConfirmation){
      if(isPositive(text)) { startBooking(); }
      else { addMessage('No problem. If you change your mind, just say "book" or "bring my car".','bot'); awaitingBookingConfirmation=false; }
      return;
    }

    // Detect mechanical issue keywords
    const issue = detectIssue(text);
    if(issue){
      // basic canned responses by keyword
      let resp = '';
      if(/brake/.test(issue)) resp = 'If your brakes feel soft or noisy, avoid driving and get them checked — it could be pads, discs or fluid.';
      else if(/engine|stall|overheat/.test(issue)) resp = 'Engine trouble can be many things: we recommend a diagnostic scan and inspection to pinpoint the cause.';
      else if(/battery|won't start/.test(issue)) resp = 'Battery or starter issues are common. Try jump-starting; if it persists, bring it in for a test.';
      else if(/leak|oil/.test(issue)) resp = 'Fluid leaks should be inspected quickly. Bring the car in so we can identify the source.';
      else resp = 'Thanks for telling me — that sounds like something our mechanics can diagnose. Would you like to bring your car for repairs?';

      addMessage(resp,'bot');
      // If resp already included booking question, set flag
      if(/would you like to bring|bring your car|book/i.test(resp) || /bring your car/.test(text)){
        addMessage('Would you like to bring your car for repairs? (yes/no)','bot');
        awaitingBookingConfirmation = true;
      } else {
        // If no explicit question, still offer booking
        addMessage('Would you like me to book a repair for you?','bot');
        awaitingBookingConfirmation = true;
      }
      return;
    }

    // Detect explicit booking intent
    if(detectBookingIntent(text)){
      startBooking();
      return;
    }

    // default fallback
    addMessage('Hi — I am Jeki. Describe the issue (engine, brakes, battery, oil leak, flat tyre) or say "book" to make a booking.','bot');
  }

  // wire up form
  chatForm.addEventListener('submit',()=>{
    const v = chatInput.value.trim();
    if(!v) return;
    userSend(v);
    chatInput.value = '';
    chatInput.focus();
  });
  document.getElementById('chat-send').addEventListener('click',()=>chatForm.dispatchEvent(new Event('submit')));

  // greet
  setTimeout(()=>addMessage('Hello — I am Jeki. How can I help with your vehicle today?','bot'),400);
})();
