/* CDS v4.8.3: slider isolado, sem scroll nativo nem barra, com drag e teclado. */
(function(){'use strict';
  function init(section){
    if(section.dataset.ready==='1')return;
    const viewport=section.querySelector('.cds-achadinhos-native__viewport');
    const track=section.querySelector('.cds-achadinhos-native__track');
    const cards=track?Array.from(track.querySelectorAll('.cds-achadinhos-native__card')):[];
    if(!viewport||!track||!cards.length)return;
    section.dataset.ready='1';
    const prev=section.querySelector('.cds-achadinhos-native__nav.is-prev');
    const next=section.querySelector('.cds-achadinhos-native__nav.is-next');
    const reduced=!!(window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    const autoplay=section.dataset.autoplay==='1'&&!reduced;
    const interval=Math.max(2000,Number(section.dataset.interval)||5000);
    let position=0,step=1,max=0,index=0,timer=null,paused=false,dragging=false,activeId=null,startX=0,startY=0,startOffset=0,justDragged=false;
    function clamp(n,a,b){return Math.max(a,Math.min(b,n));}
    function measure(){
      const gap=parseFloat(getComputedStyle(track).columnGap)||0;
      step=Math.max(1,cards[0].getBoundingClientRect().width+gap);
      max=Math.max(0,track.scrollWidth-viewport.clientWidth);
    }
    function paint(x,instant){
      position=clamp(x,0,max);
      if(instant)track.style.transition='none';
      track.style.transform='translate3d('+(-position)+'px,0,0)';
      if(instant){void track.offsetHeight;track.style.transition='';}
    }
    function goto(i,instant){
      measure();index=clamp(i,0,Math.ceil(max/step));
      paint(Math.min(index*step,max),instant);
      if(prev)prev.disabled=max<2;
      if(next)next.disabled=max<2;
    }
    function advance(dir){
      measure();if(max<2)return;
      const last=Math.ceil(max/step);
      if(dir>0&&index>=last)goto(0,true);
      else if(dir<0&&index<=0)goto(last,true);
      else goto(index+dir,false);
    }
    function stop(){if(timer!==null){clearInterval(timer);timer=null;}}
    function play(){stop();if(!autoplay||paused||document.hidden||max<2)return;timer=setInterval(function(){advance(1);},interval);}
    if(prev)prev.addEventListener('click',function(){advance(-1);play();});
    if(next)next.addEventListener('click',function(){advance(1);play();});
    track.addEventListener('pointerdown',function(e){
      if(e.button!==0||activeId!==null||e.isPrimary===false)return;
      activeId=e.pointerId;startX=e.clientX;startY=e.clientY;startOffset=position;dragging=false;justDragged=false;
      stop();
    });
    track.addEventListener('pointermove',function(e){
      if(activeId!==e.pointerId)return;
      const dx=e.clientX-startX,dy=e.clientY-startY;
      if(!dragging){
        if(Math.abs(dy)>Math.abs(dx)+5)return;
        if(Math.abs(dx)<7)return;
        dragging=true;justDragged=true;
        section.classList.add('is-dragging');
        try{track.setPointerCapture(activeId);}catch(_){}
      }
      paint(startOffset-dx,true);
    });
    function finish(e){
      if(e.pointerId!==activeId)return;
      activeId=null;
      if(dragging){
        dragging=false;section.classList.remove('is-dragging');
        const dx=e.clientX-startX;
        measure();index=clamp(Math.round((startOffset-dx)/step),0,Math.ceil(max/step));goto(index,false);
        setTimeout(function(){justDragged=false;},80);
      }
      play();
    }
    track.addEventListener('pointerup',finish);
    track.addEventListener('pointercancel',finish);
    track.addEventListener('dragstart',function(e){e.preventDefault();});
    track.addEventListener('click',function(e){if(justDragged){e.preventDefault();e.stopImmediatePropagation();justDragged=false;}},true);
    track.addEventListener('keydown',function(e){
      if(e.key==='ArrowRight'||e.key==='ArrowLeft'){
        e.preventDefault();advance(e.key==='ArrowRight'?1:-1);
      }
    });
    section.addEventListener('mouseenter',function(){paused=true;stop();});
    section.addEventListener('mouseleave',function(){paused=false;play();});
    section.addEventListener('focusin',function(){paused=true;stop();});
    section.addEventListener('focusout',function(){paused=false;play();});
    document.addEventListener('visibilitychange',play);
    let resizeRAF=0;
    function resize(){cancelAnimationFrame(resizeRAF);resizeRAF=requestAnimationFrame(function(){goto(index,true);play();});}
    if('ResizeObserver'in window){const ro=new ResizeObserver(resize);ro.observe(viewport);}else window.addEventListener('resize',resize,{passive:true});
    goto(0,true);play();
  }
  function boot(){document.querySelectorAll('.cds-achadinhos-native.is-carousel').forEach(init);}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
