(function(){
  var sel='.br-native-gallery img,.br-projects-gallery img,.gallery img';
  var imgs=[].slice.call(document.querySelectorAll(sel));
  if(!imgs.length)return;
  var groups=[],lb,els={},cur=[],i=0,last=null;
  imgs.forEach(function(im){im.classList.add('br-gallery');});
  function full(im){var s=im.currentSrc||im.src;return s.replace(/-\d+x\d+(\.\w+)$/,'$1');}
  function groupOf(im){var g=im.closest('.br-grid,.gallery,.br-projects-gallery');return g?[].slice.call(g.querySelectorAll('img')).filter(function(x){return imgs.indexOf(x)>-1;}):[im];}
  function caption(im){var f=im.closest('figure'),c=f&&f.querySelector('figcaption');if(!c){var w=im.closest('.wpb_wrapper,.vc_column_container');c=w&&w.querySelector('.br-caption,.nectar-caption,figcaption');}return (c&&c.textContent.trim())||im.alt||'';}
  function build(){
    lb=document.createElement('div');lb.className='br-lb';lb.setAttribute('role','dialog');lb.setAttribute('aria-modal','true');lb.setAttribute('aria-label','Image viewer');
    lb.innerHTML='<span class="br-lb__count"></span><button class="br-lb__close" aria-label="Close">&times;</button><button class="br-lb__prev" aria-label="Previous image">&#8249;</button><img class="br-lb__img" alt=""><button class="br-lb__next" aria-label="Next image">&#8250;</button><div class="br-lb__cap"></div>';
    document.body.appendChild(lb);
    els.img=lb.querySelector('.br-lb__img');els.cap=lb.querySelector('.br-lb__cap');els.count=lb.querySelector('.br-lb__count');
    lb.querySelector('.br-lb__close').onclick=close;lb.querySelector('.br-lb__prev').onclick=function(e){e.stopPropagation();go(-1);};lb.querySelector('.br-lb__next').onclick=function(e){e.stopPropagation();go(1);};
    lb.addEventListener('click',function(e){if(e.target===lb)close();});
    var x0=null;lb.addEventListener('touchstart',function(e){x0=e.touches[0].clientX;},{passive:true});
    lb.addEventListener('touchend',function(e){if(x0===null)return;var d=e.changedTouches[0].clientX-x0;if(Math.abs(d)>50)go(d<0?1:-1);x0=null;});
  }
  function show(){var im=cur[i];els.img.onerror=function(){els.img.onerror=null;els.img.src=im.currentSrc||im.src;};els.img.src=full(im);els.img.alt=im.alt;els.cap.textContent=caption(im);els.count.textContent=cur.length>1?(i+1)+' / '+cur.length:'';lb.classList.toggle('is-single',cur.length<2);
    [].forEach.call(lb.querySelectorAll('.br-lb__prev,.br-lb__next'),function(b){b.style.display=cur.length<2?'none':'';});}
  function go(d){i=(i+d+cur.length)%cur.length;show();}
  function open(im){if(!lb)build();cur=groupOf(im);i=Math.max(0,cur.indexOf(im));last=document.activeElement;show();lb.classList.add('is-open');document.documentElement.style.overflow='hidden';lb.querySelector('.br-lb__close').focus();}
  function close(){lb.classList.remove('is-open');document.documentElement.style.overflow='';if(last&&last.focus)last.focus();}
  document.addEventListener('keydown',function(e){if(!lb||!lb.classList.contains('is-open'))return;if(e.key==='Escape')close();else if(e.key==='ArrowRight')go(1);else if(e.key==='ArrowLeft')go(-1);});
  document.addEventListener('click',function(e){var im=e.target.closest&&e.target.closest(sel);if(!im||!imgs.indexOf||imgs.indexOf(im)<0)return;e.preventDefault();open(im);});
})();
