(function(){
"use strict";
var reduced=window.matchMedia("(prefers-reduced-motion: reduce)").matches;
var fine=window.matchMedia("(pointer: fine)").matches;
function rafLerp(el,apply){
 var tx=0,ty=0,cx=0,cy=0,run=false;
 function frame(){cx+=(tx-cx)*.16;cy+=(ty-cy)*.16;apply(cx,cy);
  if(Math.abs(tx-cx)>.01||Math.abs(ty-cy)>.01){requestAnimationFrame(frame);}else{run=false;apply(tx,ty);}}
 return{set:function(x,y){tx=x;ty=y;if(!run){run=true;requestAnimationFrame(frame);}},
        reset:function(){this.set(0,0);}};
}
/* 01 Toggle Squash — subtle spring press */
document.querySelectorAll(".chip,.cp-chat-chips button,.date-chip,.form-check-label,.btn").forEach(function(el){
 el.classList.add("cp-squash");
 el.addEventListener("pointerdown",function(){el.classList.add("cp-squashing");});
 ["pointerup","pointerleave","pointercancel"].forEach(function(ev){
  el.addEventListener(ev,function(){el.classList.remove("cp-squashing");});});
});
/* 02 Hold to Confirm — clear label, smooth progress, accessible fallback */
document.querySelectorAll("form").forEach(function(form){
 var btn=form.querySelector("button[type=submit],button:not([type])"); if(!btn)return;
 var label=(btn.textContent||"").trim();
 if(!(/cancel|reject|delete/i.test(label)||btn.classList.contains("danger")))return;
 form.removeAttribute("onsubmit"); btn.classList.add("cp-hold");
 btn.title="Press and hold to confirm";
 btn.innerHTML='<span class="cp-hold-fill" aria-hidden="true"></span><span class="cp-hold-label">Hold to '+label.toLowerCase()+'</span>';
 var lbl=btn.querySelector(".cp-hold-label"),fill=btn.querySelector(".cp-hold-fill");
 var HOLD=900,timer=null,raf=null,startT=0,held=false;
 function paint(p){fill.style.transform="scaleX("+p+")";}
 function begin(e){ if(e.pointerType==="mouse"&&e.button!==0)return;
  held=false;startT=performance.now();btn.classList.add("cp-holding");
  lbl.textContent="Keep holding\u2026";
  (function step(now){var p=Math.min((now-startT)/HOLD,1);paint(p);
   if(p<1&&btn.classList.contains("cp-holding"))raf=requestAnimationFrame(step);})(startT);
  timer=setTimeout(function(){held=true;btn.classList.remove("cp-holding");
   lbl.textContent="Done";paint(1);
   if(navigator.vibrate)navigator.vibrate(12);
   form.dataset.cpConfirmed="1";
   setTimeout(function(){form.requestSubmit?form.requestSubmit(btn):form.submit();},120);},HOLD); }
 function stop(){ if(held)return; if(timer)clearTimeout(timer); if(raf)cancelAnimationFrame(raf);
  btn.classList.remove("cp-holding");btn.classList.add("cp-hold-reset");paint(0);
  lbl.textContent="Hold to "+label.toLowerCase();
  setTimeout(function(){btn.classList.remove("cp-hold-reset");},260); }
 btn.addEventListener("pointerdown",begin);
 ["pointerup","pointerleave","pointercancel"].forEach(function(ev){btn.addEventListener(ev,stop);});
 btn.addEventListener("click",function(e){ if(form.dataset.cpConfirmed)return; e.preventDefault();
  if(!held&&window.confirm(label+" \u2014 press and hold the button to confirm. Confirm now instead?")){
   form.dataset.cpConfirmed="1";form.submit();} });
 btn.addEventListener("keydown",function(e){ if((e.key==="Enter"||e.key===" ")&&!form.dataset.cpConfirmed){
  e.preventDefault();
  if(window.confirm(label+" \u2014 confirm?")){form.dataset.cpConfirmed="1";form.submit();}} });
});
/* 03 Magnetic Button — capped 4px, spring-lerped, desktop only */
if(fine&&!reduced)document.querySelectorAll(".btn-primary").forEach(function(btn){
 btn.classList.add("cp-magnetic");
 var m=rafLerp(btn,function(x,y){btn.style.transform=(x||y)?"translate("+x.toFixed(2)+"px,"+y.toFixed(2)+"px)":"";});
 btn.addEventListener("pointermove",function(e){var r=btn.getBoundingClientRect();
  var x=Math.max(-4,Math.min(4,(e.clientX-r.left-r.width/2)*.10));
  var y=Math.max(-3,Math.min(3,(e.clientY-r.top-r.height/2)*.14));m.set(x,y);});
 btn.addEventListener("pointerleave",function(){m.reset();});
});
/* 04 Tab Pill Glide — fluid spring pill */
function glide(container,itemSel,activeSel){
 if(!container||reduced)return; container.classList.add("cp-glide-wrap");
 var pill=document.createElement("span");pill.className="cp-glide-pill";pill.setAttribute("aria-hidden","true");
 container.appendChild(pill);
 function move(el){ if(!el){pill.style.opacity="0";return;}
  pill.style.transform="translate("+el.offsetLeft+"px,"+el.offsetTop+"px)";
  pill.style.width=el.offsetWidth+"px";pill.style.height=el.offsetHeight+"px";pill.style.opacity="1"; }
 requestAnimationFrame(function(){move(container.querySelector(activeSel));});
 container.querySelectorAll(itemSel).forEach(function(el){
  el.addEventListener("pointerenter",function(){move(el);});
  el.addEventListener("focus",function(){move(el);});});
 container.addEventListener("pointerleave",function(){move(container.querySelector(activeSel));});
 window.addEventListener("resize",function(){move(container.querySelector(activeSel));});
}
document.querySelectorAll(".dash-side nav").forEach(function(n){glide(n,"a","a.active");});
var chipRow=document.querySelector(".hero .d-flex.flex-wrap, .chips, main .container .d-flex.flex-wrap");
if(chipRow&&chipRow.querySelector(".chip"))glide(chipRow,".chip",".chip");
/* 05 Skeleton Handoff — skeleton matches card shape, no layout shift */
if(!reduced){
 var cards=document.querySelectorAll(".doc-card");
 if(cards.length&&/(\/doctors\/?|\/index\.php|\/)$/.test(location.pathname)){
  cards.forEach(function(c,i){
   var s=document.createElement("div");s.className="cp-skel";s.setAttribute("aria-hidden","true");
   s.innerHTML='<span class="cp-skel-img"></span><span class="cp-skel-line w70"></span><span class="cp-skel-line w45"></span><span class="cp-skel-line w85"></span><span class="cp-skel-btn"></span>';
   c.style.position=c.style.position||"relative";
   c.appendChild(s);c.classList.add("cp-skel-host");
   setTimeout(function(){s.classList.add("cp-skel-out");c.classList.add("cp-handoff");
    setTimeout(function(){s.remove();c.classList.remove("cp-skel-host");},320);},420+i*70);});
 }
}
/* 06 Silent double-submit prevention — button text unchanged, no spinner */
document.querySelectorAll("form").forEach(function(form){
 form.addEventListener("submit",function(){
  var btn=form.querySelector("button[type=submit],button:not([type])");
  if(!btn||btn.classList.contains("cp-hold")||btn.dataset.cpBusy)return;
  btn.dataset.cpBusy="1";btn.setAttribute("aria-busy","true");
  setTimeout(function(){btn.disabled=true;},0);
 });
});
/* 07 Origin-Aware Menu */
var chatWin=document.getElementById("cpChatWindow"); if(chatWin)chatWin.style.transformOrigin="bottom right";
/* 08 Search Expand: CSS :focus-within */
/* 09 Velocity Tilt — capped 3deg, spring-lerped, desktop only */
if(fine&&!reduced)document.querySelectorAll(".doc-card").forEach(function(card){
 card.classList.add("cp-tilt"); var lastX=0,lastT=0;
 var m=rafLerp(card,function(rx,ry){
  card.style.transform=(rx||ry)?"perspective(900px) rotateX("+rx.toFixed(2)+"deg) rotateY("+ry.toFixed(2)+"deg) translateY(-3px)":"";});
 card.addEventListener("pointermove",function(e){var now=performance.now();
  var vx=lastT?(e.clientX-lastX)/Math.max(now-lastT,1):0;lastX=e.clientX;lastT=now;
  var r=card.getBoundingClientRect();
  var rx=Math.max(-3,Math.min(3,((e.clientY-r.top)/r.height-.5)*-4));
  var ry=Math.max(-3.5,Math.min(3.5,((e.clientX-r.left)/r.width-.5)*5+Math.max(-1.5,Math.min(1.5,vx))));
  m.set(rx,ry);});
 card.addEventListener("pointerleave",function(){m.reset();});
});
/* 10 Liquid Heart — smooth fill, pop, persisted */
var favs=[]; try{favs=JSON.parse(localStorage.getItem("cpFavs")||"[]");}catch(e){}
document.querySelectorAll(".doc-card").forEach(function(card){
 var nameEl=card.querySelector("h3,h4,h5,.doc-name"); var name=nameEl?nameEl.textContent.trim():"doctor";
 var b=document.createElement("button"); b.type="button"; b.className="cp-heart";
 b.setAttribute("aria-label","Favourite "+name);
 b.setAttribute("aria-pressed",favs.indexOf(name)>-1?"true":"false");
 if(favs.indexOf(name)>-1)b.classList.add("cp-fav");
 b.innerHTML='<span class="cp-heart-fill" aria-hidden="true"></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="none" stroke="#e91e4c" stroke-width="1.7" stroke-linejoin="round"/></svg>';
 b.addEventListener("click",function(ev){ev.preventDefault();ev.stopPropagation();
  var i=favs.indexOf(name);
  if(i>-1){favs.splice(i,1);b.classList.remove("cp-fav");b.setAttribute("aria-pressed","false");}
  else{favs.push(name);b.classList.add("cp-fav");b.setAttribute("aria-pressed","true");
   b.classList.remove("cp-pop");void b.offsetWidth;b.classList.add("cp-pop");
   if(navigator.vibrate)navigator.vibrate(8);}
  try{localStorage.setItem("cpFavs",JSON.stringify(favs));}catch(e){}
 });
 card.appendChild(b);
});
})();
