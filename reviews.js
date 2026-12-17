// Customer reviews: "Read more" for long reviews, "Show more reviews",
// and the phone carousel (arrows + counter; swiping is native scroll-snap).
document.querySelectorAll('.br-rv').forEach(function(root){
  var cards=Array.prototype.slice.call(root.querySelectorAll('.br-rv__card'));
  var shown=function(card){return card.offsetParent!==null;};

  cards.forEach(function(card){
    var text=card.querySelector('[data-clamp]'),toggle=card.querySelector('.br-rv__toggle');
    card.br_measure=function(){
      if(!shown(card)||toggle.getAttribute('aria-expanded')==='true')return;
      text.classList.add('is-clamped');
      var long=text.scrollHeight>text.clientHeight+2;
      toggle.hidden=!long;
      if(!long)text.classList.remove('is-clamped');
    };
    toggle.addEventListener('click',function(){
      var open=toggle.getAttribute('aria-expanded')==='true';
      text.classList.toggle('is-clamped',open);
      toggle.setAttribute('aria-expanded',String(!open));
      toggle.textContent=open?'Read more':'Read less';
    });
  });
  var measureAll=function(){cards.forEach(function(card){card.br_measure();});};

  var more=root.querySelector('.br-rv__more');
  if(more)more.addEventListener('click',function(){
    root.querySelectorAll('[data-more]').forEach(function(card){card.hidden=false;});
    measureAll();
    more.remove();
  });

  var grid=root.querySelector('.br-rv__grid'),nav=root.querySelector('.br-rv__nav');
  if(nav){
    var count=nav.querySelector('.br-rv__count'),arrows=nav.querySelectorAll('.br-rv__arrow');
    var step=function(){var c=cards[0];return c.offsetWidth+parseFloat(getComputedStyle(grid).columnGap||0);};
    var update=function(){
      if(!shown(nav))return;
      var max=grid.scrollWidth-grid.clientWidth,index=Math.round(grid.scrollLeft/step());
      count.textContent=Math.min(index+1,cards.length)+' / '+cards.length;
      arrows[0].disabled=grid.scrollLeft<=2;
      arrows[1].disabled=grid.scrollLeft>=max-2;
    };
    arrows.forEach(function(arrow){
      arrow.addEventListener('click',function(){
        grid.scrollBy({left:step()*Number(arrow.getAttribute('data-dir')),behavior:'smooth'});
      });
    });
    grid.addEventListener('scroll',update,{passive:true});
    window.addEventListener('resize',update);
    update();
  }

  var timer;
  window.addEventListener('resize',function(){clearTimeout(timer);timer=setTimeout(measureAll,150);});
  measureAll();
});
