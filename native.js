(function(){
  'use strict';
  var root=document.querySelector('.br-native-navigation');
  if(root){
    var open=root.querySelector('.br-menu-toggle'),close=root.querySelector('.br-menu-close'),menu=root.querySelector('.br-nav-menu');
    function toggle(on){root.classList.toggle('br-menu-open',on);open?.setAttribute('aria-expanded',String(on));document.body.style.overflow=on?'hidden':'';if(on)close?.focus();else open?.focus();}
    open?.addEventListener('click',function(e){e.preventDefault();toggle(!root.classList.contains('br-menu-open'));});
    close?.addEventListener('click',function(e){e.preventDefault();toggle(false);});
    menu?.querySelectorAll('.menu-item-has-children').forEach(function(li){
      var a=li.querySelector(':scope > a'),button=document.createElement('button');
      button.className='br-submenu-toggle';button.type='button';button.setAttribute('aria-label','Toggle '+a.textContent);button.setAttribute('aria-expanded','false');button.innerHTML='<svg class="br-caret" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"></path></svg>';a.after(button);
      button.addEventListener('click',function(){var on=!li.classList.contains('br-submenu-open');li.classList.toggle('br-submenu-open',on);button.setAttribute('aria-expanded',String(on));});
    });
    document.addEventListener('keydown',function(e){if(e.key==='Escape'&&root.classList.contains('br-menu-open'))toggle(false);});
    document.addEventListener('click',function(e){if(root.classList.contains('br-menu-open')&&!menu.contains(e.target)&&!open.contains(e.target))toggle(false);});
    menu?.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){if(root.classList.contains('br-menu-open'))toggle(false);});});
  }
  var q=document.querySelector('#q-area');if(q)q.setAttribute('data-area','');
  var svc=document.querySelector('#q-svc');if(svc)svc.setAttribute('data-svc','');
  var serviceValues=['','repair','replace','metal','shingle','flat','tile','new','remodel','addition','windows','pavers','painting','mold','wind','commercial'];
  document.querySelectorAll('#q-svc,#c-service').forEach(function(select){Array.from(select.options).forEach(function(option,index){option.value=serviceValues[index]??option.value;});});
  // Preserve the reference's email-client flow rather than sending CF7 mail.
  document.querySelectorAll('.br-contact-card form,.br-quote-card form').forEach(function(form){
    form.setAttribute('novalidate','');
    form.addEventListener('submit',function(e){
      e.preventDefault();e.stopImmediatePropagation();
      if(form.closest('.br-quote-card')){location.href=(window.brHome||'')+'/contact/?service='+encodeURIComponent(form.querySelector('#q-svc')?.value||'');return;}
      var first=null;['first','last','email'].forEach(function(n){var el=form.elements.namedItem(n);var bad=!el.value.trim()||(n==='email'&&!/^\S+@\S+\.\S+$/.test(el.value.trim()));el.setAttribute('aria-invalid',String(bad));if(bad&&!first)first=el;});
      if(first){first.focus();return;}
      var value=function(n){return form.elements.namedItem(n)?.value.trim()||'-';};
      var service=form.elements.namedItem('service'),label=service.value?service.options[service.selectedIndex].text:'-';
      var lines=['Name: '+value('first')+' '+value('last'),'Email: '+value('email'),'Phone: '+value('phone'),'ZIP: '+value('zip'),'Service: '+label,'',value('message')];
      location.href='mailto:abetterroofingllc@gmail.com?subject='+encodeURIComponent('Estimate request'+(service.value?' — '+label:''))+'&body='+encodeURIComponent(lines.join('\n'));
    },true);
    var requested=new URLSearchParams(location.search).get('service');if(requested&&form.elements.namedItem('service'))form.elements.namedItem('service').value=requested;
  });
  document.querySelectorAll('.br-hero-video video').forEach(function(video){
    if(matchMedia('(prefers-reduced-motion: reduce)').matches){video.pause();return;}
    var play=video.play();if(play?.catch)play.catch(function(){});
  });
  if(window.jQuery){
    var $=window.jQuery;
    $(function(){
      $('.br-native-compare').each(function(){
        var el=$(this);function init(){if(!el.parent().hasClass('twentytwenty-wrapper')&&$.fn.twentytwenty)el.twentytwenty({before_label:'Metal',after_label:'Shingle',move_slider_on_hover:false});}
        el.find('img').on('load',init);init();
        var range=document.createElement('input');range.type='range';range.min=0;range.max=100;range.value=50;range.className='br-comparison-keyboard';range.setAttribute('aria-label','Drag to compare a metal roof and a shingle roof');
        this.after(range);range.addEventListener('input',function(){var pct=Number(this.value)/100,w=el.width();el.find('.twentytwenty-before').css('clip','rect(0px, '+(w*pct)+'px, '+el.height()+'px, 0px)');el.find('.twentytwenty-handle').css('left',(w*pct)+'px');});
      });
    });
  }
})();
