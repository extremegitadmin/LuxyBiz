(function(){
  var $=function(s,c){return (c||document).querySelector(s)},$$=function(s,c){return [].slice.call((c||document).querySelectorAll(s))};

  /* ---- automatically changing hero images ---- */
  var scenes=$$('.scene'),rgs=$$('.rg'),sceneIndex=0;
  function showScene(index){
    sceneIndex=(index+scenes.length)%scenes.length;
    scenes.forEach(function(scene,i){scene.classList.toggle('is-active',i===sceneIndex)});
    rgs.forEach(function(button,i){
      button.setAttribute('aria-pressed',i===sceneIndex);
      $('i',button).style.width=i===sceneIndex?'100%':'0';
    });
  }
  rgs.forEach(function(button,index){button.addEventListener('click',function(){showScene(index)})});
  if(scenes.length>1)setInterval(function(){showScene(sceneIndex+1)},6500);

  /* ---- journey filter ---- */
  var cards=$$('.jc');
  var packagePages={
    'Munnar Mist & Tea Trails':'munnar-mist-tea-trails',
    'Alleppey Private Houseboat Escape':'alleppey-private-houseboat-escape',
    'Varkala Cliffside Calm':'varkala-cliffside-calm',
    'Heritage and Temple Towns':'heritage-and-temple-towns',
    'Highlands to Backwaters Grand Loop':'highlands-to-backwaters-grand-loop'
  };
  cards.forEach(function(card){
    var slug=packagePages[$('h3',card).textContent.trim()],link=$('.tlink',card);
    if(slug&&link)link.href=window.LuxyUrl.to('package-tiers?package='+encodeURIComponent(slug));
  });
  function filter(f){
    cards.forEach(function(c){c.hidden=!(f==='all'||c.dataset.cat.split(' ').indexOf(f)>-1)});
    $$('.chip').forEach(function(x){x.setAttribute('aria-pressed',x.dataset.f===f)});
  }
  $$('.chip').forEach(function(ch){ch.addEventListener('click',function(){filter(ch.dataset.f)})});

  /* ---- testimonials: 3 at a time, auto-scroll ---- */
  var qs=$$('[data-q]'),qi=0,dots=$('#qdots'),qTimer=null,qPaused=false;
  var qMQ2=window.matchMedia('(max-width:960px)'),qMQ1=window.matchMedia('(max-width:620px)');
  function perView(){return qMQ1.matches?1:qMQ2.matches?2:3}
  qs.forEach(function(_,i){var d=document.createElement('button');d.type='button';d.setAttribute('aria-label','Show testimonials from '+(i+1));d.addEventListener('click',function(){showQ(i);restartQ()});dots.appendChild(d)});
  function showQ(i){
    var n=qs.length,pv=perView();qi=(i+n)%n;
    qs.forEach(function(q,k){var off=(k-qi+n)%n;q.hidden=off>=pv});
    $$('button',dots).forEach(function(d,k){if(k===qi)d.setAttribute('aria-current','true');else d.removeAttribute('aria-current')});
  }
  function restartQ(){
    clearInterval(qTimer);
    if(window.matchMedia('(prefers-reduced-motion:reduce)').matches)return;
    qTimer=setInterval(function(){if(!qPaused&&!document.hidden)showQ(qi+1)},4500);
  }
  $('#qprev').addEventListener('click',function(){showQ(qi-1);restartQ()});
  $('#qnext').addEventListener('click',function(){showQ(qi+1);restartQ()});
  var qWrap=$('#quotes');
  [qWrap,$('.qnav',qWrap.parentNode)].forEach(function(el){
    el.addEventListener('mouseenter',function(){qPaused=true});el.addEventListener('mouseleave',function(){qPaused=false});
    el.addEventListener('focusin',function(){qPaused=true});el.addEventListener('focusout',function(){qPaused=false});
  });
  qMQ2.addEventListener('change',function(){showQ(qi)});qMQ1.addEventListener('change',function(){showQ(qi)});
  showQ(0);restartQ();

})();
