
var TXT={nl:{title:"Ontmoet de Oudegracht",play:"Afspelen",arch:"Open het archiefbeeld bij Het Utrechts Archief",ph:"Archiefbeeld",fs:"Schermvullend",fsx:"Schermvullend sluiten",big:"Grotere tekst",hc:"Hoog contrast",more:"Lees meer",scan:"Scan of klik voor meer",see:"Wat zie je?",skip:"Naar de inhoud",qrl:"Meer over deze plek bij Het Utrechts Archief",pause:"Pauzeren",snd:"Geluid uit",sndOn:"Geluid aan",info:"Over",prev:"Vorige plek",next:"Volgende plek",
 meta:"Plek {i} van {n} · vaarrichting Gaardbrug naar Bezembrug",
 iT:"Vaar mee over de Oudegracht",iP:"Tussen de Gaardbrug en de Bezembrug ligt een bijzonder stuk van de Utrechtse Oudegracht, met historische bruggen, oude handelshuizen en werfkelders. Kijk mee met een filmopname uit 1929 vanaf een varende boot. Tik op de pijlen, kies een plek onderaan of sleep de balk. Op de kaart zie je waar de boot is.",go:"Aan de slag",
 oT:"Over deze applicatie",oP:"Deze applicatie hoort bij de tentoonstelling ‘Ontmoet de Oudegracht’ van Het Utrechts Archief (maart 2027). De filmbeelden komen uit de collectie van Het Utrechts Archief.",close:"Sluiten",map:"Waar vaar je? Sleep de boot.",seek:"Positie in de film"},
 en:{title:"Meet the Oudegracht",play:"Play",arch:"Open the archive image at Het Utrechts Archief",ph:"Archive image",fs:"Full screen",fsx:"Exit full screen",big:"Larger text",hc:"High contrast",more:"Read more",scan:"Scan or click for more",see:"What you see:",skip:"Skip to content",qrl:"More about this place at Het Utrechts Archief",pause:"Pause",snd:"Sound off",sndOn:"Sound on",info:"About",prev:"Previous stop",next:"Next stop",
 meta:"Stop {i} of {n} · sailing from Gaardbrug to Bezembrug",
 iT:"Sail along the Oudegracht",iP:"Between the Gaardbrug and the Bezembrug lies a special stretch of Utrecht’s Oudegracht, with historic bridges, old merchant houses and wharf cellars. Watch 1929 film footage shot from a moving boat. Tap the arrows, pick a stop below or drag the bar. The map shows where the boat is.",go:"Start",
 oT:"About this application",oP:"This application belongs to the exhibition ‘Meet the Oudegracht’ of Het Utrechts Archief (March 2027). The film footage comes from the collection of Het Utrechts Archief.",close:"Close",map:"Where are you sailing? Drag the boat.",seek:"Position in the film"}};
var P=[[175,458],[197,403],[223,338],[231,268],[247,198],[269,128],[265,63]];
// De gegevens uit het CMS staan als JSON in index.php (id="og-data")
var OG=(function(){try{return JSON.parse(document.getElementById("og-data").textContent)}catch(e){return null}})()||{settings:{},stories:[]};OG.settings=OG.settings||{};OG.stories=OG.stories||[];
var S={colofon:OG.settings.colofon||"",streets:[],chapters:(OG.stories||[]).map(function(s){return{t:+s.t||0,nr:s.nr||"",b:!!s.b,nl:s.nl,en:s.en||s.nl,nlx:s.nlx||"",enx:s.enx||s.nlx||"",alt:s.alt||"",enAlt:s.enAlt||s.alt||"",qr:s.qr||"",im:s.im||[]}}).sort(function(a,b){return a.t-b.t})};
if(!S.chapters.length)S.chapters.push({t:0,nr:"",b:false,nl:"Nog geen plekken",en:"No stops yet",nlx:"Voeg plekken toe in het CMS.",enx:"Add stops in the CMS.",alt:"",enAlt:"",qr:"",im:[]});
var lang=(navigator.language||"nl").slice(0,2)==="en"?"en":"nl",cur=-1,muted=false,ac;
var $=function(i){return document.getElementById(i)},v=$("v");
function tr(k){return TXT[lang][k]}
function save(){try{localStorage.setItem("og4",JSON.stringify(S))}catch(e){}}
function actx(){ac=ac||new (window.AudioContext||window.webkitAudioContext)();if(ac.resume)ac.resume();return ac}
function blip(br){if(muted)return;try{var c=actx(),o=c.createOscillator(),g=c.createGain(),n=c.currentTime;if(br){o.frequency.setValueAtTime(140,n);o.frequency.exponentialRampToValueAtTime(60,n+.9);g.gain.setValueAtTime(.25,n);g.gain.exponentialRampToValueAtTime(.001,n+1)}else{o.frequency.setValueAtTime(440,n);o.frequency.exponentialRampToValueAtTime(190,n+.3);g.gain.setValueAtTime(.1,n);g.gain.exponentialRampToValueAtTime(.001,n+.35)}o.connect(g);g.connect(c.destination);o.start();o.stop(n+1.05)}catch(e){}}
var amb=null;
function ambient(on){try{if(on&&!muted){if(amb)return;var c=actx(),b=c.createBuffer(1,c.sampleRate*3,c.sampleRate),d=b.getChannelData(0),l=0;for(var i=0;i<d.length;i++){l=(l+.02*(Math.random()*2-1))/1.02;d[i]=l*3.5}var s=c.createBufferSource(),f=c.createBiquadFilter(),g=c.createGain();s.buffer=b;s.loop=true;f.type="lowpass";f.frequency.value=450;g.gain.value=.09;s.connect(f);f.connect(g);g.connect(c.destination);s.start();amb=s}else if(amb){amb.stop();amb=null}}catch(e){}}
// route geometry: chapter i sits at i/(n-1) of the route length
var L=[0];for(var k=1;k<P.length;k++)L.push(L[k-1]+Math.hypot(P[k][0]-P[k-1][0],P[k][1]-P[k-1][1]));
function pt(f){var d=f*L[L.length-1],k=1;while(k<L.length-1&&L[k]<d)k++;var u=(d-L[k-1])/(L[k]-L[k-1]||1),a=P[k-1],b=P[k];return{x:a[0]+(b[0]-a[0])*u,y:a[1]+(b[1]-a[1])*u,r:Math.atan2(b[1]-a[1],b[0]-a[0])*180/Math.PI}}
function frac(t){var c=S.chapters,n=c.length;if(n<2)return 0;var i=0;for(var k=0;k<n;k++)if(t>=c[k].t)i=k;if(i>=n-1)return 1;var a=c[i].t,b=c[i+1].t;return (i+Math.min(1,Math.max(0,(t-a)/(b-a||1))))/(n-1)}
function dist(x,y){var b=1e9;for(var k=1;k<P.length;k++){var a=P[k-1],q=P[k],dx=q[0]-a[0],dy=q[1]-a[1],u=Math.max(0,Math.min(1,((x-a[0])*dx+(y-a[1])*dy)/(dx*dx+dy*dy)));b=Math.min(b,Math.hypot(x-a[0]-dx*u,y-a[1]-dy*u))}return b}
function pill(x,y,w,s,fs,bold,col){return '<rect x="'+x+'" y="'+(y-fs)+'" width="'+w+'" height="'+(fs*1.9)+'" rx="'+(fs*.95)+'" fill="#fff" stroke="#d6d0c2"/><text x="'+(x+9)+'" y="'+(y+fs*.35)+'" font-family="Arial,Helvetica,sans-serif" font-size="'+fs+'" font-weight="'+(bold?700:400)+'" fill="'+col+'">'+s+'</text>'}
function drawMap(){var c=S.chapters,n=c.length,rd='<path d="M0 130L440 100"/><path d="M0 300L440 340"/><path d="M100 0L80 480"/><path d="M385 0L405 480"/>',h='<svg viewBox="0 0 440 480" role="img" aria-label="'+esc(tr("map"))+'"><rect width="440" height="480" fill="#f1ede4"/>';
 for(var gx=6;gx<440;gx+=58)for(var gy=56;gy<470;gy+=52){var r=(gx*7+gy*13)%10;if(dist(gx+23,gy+20)<50)continue;h+='<rect x="'+(gx+r%3)+'" y="'+(gy+r%4)+'" width="'+(44+r%5)+'" height="'+(38+r%4)+'" rx="7" fill="'+(r===0?'#cfe3c2':'#e6dfcf')+'"/>'}
 h+='<g fill="none" stroke-linecap="round"><g stroke="#d9d3c4" stroke-width="13">'+rd+'</g><g stroke="#fff" stroke-width="9">'+rd+'</g></g>';
 var pts=P.map(function(p){return p.join(",")}).join(" ");
 h+='<polyline points="'+pts+'" fill="none" stroke="#9ccbd9" stroke-width="38" stroke-linejoin="round" stroke-linecap="round"/><polyline points="'+pts+'" fill="none" stroke="#bfe0ea" stroke-width="32" stroke-linejoin="round" stroke-linecap="round"/>';
 h+='<polyline points="'+pts+'" fill="none" stroke="#fff" stroke-width="9" stroke-linejoin="round" stroke-linecap="round"/><polyline points="'+pts+'" fill="none" stroke="#EE2D27" stroke-width="5" stroke-linejoin="round" stroke-linecap="round"/>';
 var lab='',pins='';
 for(var i=0;i<n;i++){var p=pt(n>1?i/(n-1):0),bg=c[i].b,nm=esc(c[i][lang]||c[i].nl);
  if(bg){var a=(p.r+90)*Math.PI/180,dx=Math.cos(a)*26,dy=Math.sin(a)*26;h+='<line x1="'+(p.x-dx)+'" y1="'+(p.y-dy)+'" x2="'+(p.x+dx)+'" y2="'+(p.y+dy)+'" stroke="#8a8577" stroke-width="13" stroke-linecap="round"/><line x1="'+(p.x-dx)+'" y1="'+(p.y-dy)+'" x2="'+(p.x+dx)+'" y2="'+(p.y+dy)+'" stroke="#fff" stroke-width="9" stroke-linecap="round"/>';
   var w=nm.length*17*.56+20;lab+=pill(p.x+26,p.y,w,nm,17,1,'#010044');pins+='<circle cx="'+p.x+'" cy="'+p.y+'" r="13" fill="#010044" stroke="#fff" stroke-width="3"/><text x="'+p.x+'" y="'+(p.y+5)+'" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="14" font-weight="700" fill="#fff">'+esc(c[i].nr||i+1)+'</text>'}
  else{var mx=Math.floor((p.x-24-30)/(15*.55)),raw=c[i][lang]||c[i].nl,tx=raw.length>mx?raw.slice(0,Math.max(3,mx-1))+'…':raw,w2=tx.length*15*.55+20;lab+=pill(p.x-24-w2,p.y,w2,esc(tx),15,0,'#333');pins+='<circle cx="'+p.x+'" cy="'+p.y+'" r="6" fill="#fff" stroke="#010044" stroke-width="3"/>'}}
 h+=lab+pins;
 S.streets.forEach(function(s){var p=pt(s.f/100),ln=String(s.t).split("|"),y=p.y-12-(ln.length-1)*18;ln.forEach(function(l,j){h+='<text x="'+(p.x-30)+'" y="'+(y+j*18)+'" text-anchor="end" font-family="Arial,Helvetica,sans-serif" font-size="16" fill="#333" stroke="#f1ede4" stroke-width="4" paint-order="stroke">'+esc(l)+'</text>'})});
 h+='<rect x="12" y="12" width="'+(esc(tr("map")).length*15*.56+26)+'" height="34" rx="17" fill="#fff" stroke="#d6d0c2"/><text x="25" y="35" font-family="Arial,Helvetica,sans-serif" font-size="15" font-weight="700" fill="#010044">'+esc(tr("map"))+'</text>';
 h+='<g id="boat"><circle r="16" fill="#EE2D27" opacity=".25"><animate attributeName="r" values="14;28;14" dur="2.2s" repeatCount="indefinite"/><animate attributeName="opacity" values=".5;0;.5" dur="2.2s" repeatCount="indefinite"/></circle><path d="M-15-9L15 0-15 9-9 0Z" fill="#EE2D27" stroke="#fff" stroke-width="3" stroke-linejoin="round"/></g></svg>';
 if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches)h=h.replace(/<animate[^>]*\/>/g,"");$("map").innerHTML=h;moveBoat()}
function moveBoat(){var b=$("boat");if(!b)return;var p=pt(frac(v.currentTime||0));b.setAttribute("transform","translate("+p.x+" "+p.y+") rotate("+p.r+") scale(1.4)")}
var drag=false,wasPlaying=false;
function proj(x,y){var best=1e9,bd=0;for(var k=1;k<P.length;k++){var a=P[k-1],b=P[k],dx=b[0]-a[0],dy=b[1]-a[1],u=Math.max(0,Math.min(1,((x-a[0])*dx+(y-a[1])*dy)/(dx*dx+dy*dy))),px=a[0]+dx*u,py=a[1]+dy*u,d=Math.hypot(x-px,y-py);if(d<best){best=d;bd=L[k-1]+u*Math.hypot(dx,dy)}}return bd/L[L.length-1]}
function f2t(f){var c=S.chapters,n=c.length;if(n<2)return 0;var s=Math.min(f*(n-1),n-1),i=Math.min(Math.floor(s),n-2),u=s-i;return c[i].t+u*(c[i+1].t-c[i].t)}
function dragTo(e){var svg=$("map").querySelector("svg"),q=svg.createSVGPoint();q.x=e.clientX;q.y=e.clientY;q=q.matrixTransform(svg.getScreenCTM().inverse());v.currentTime=f2t(proj(q.x,q.y));tick()}
function endDrag(){if(!drag)return;drag=false;if(wasPlaying)v.play()}
$("map").addEventListener("pointerdown",function(e){drag=true;wasPlaying=!v.paused;v.pause();this.setPointerCapture(e.pointerId);dragTo(e);e.preventDefault()});
$("map").addEventListener("pointermove",function(e){if(drag)dragTo(e)});
$("map").addEventListener("pointerup",endDrag);$("map").addEventListener("pointercancel",endDrag);
function idx(t){var i=0;S.chapters.forEach(function(c,k){if(t>=c.t)i=k});return i}
function show(i,sound){if(i===cur)return;cur=i;var c=S.chapters[i];if(!c)return;
 $("meta").textContent=tr("meta").replace("{i}",i+1).replace("{n}",S.chapters.length);$("cT").textContent=c[lang]||c.nl;$("cX").textContent=c[lang+"x"]||c.nlx;var al=(lang==="en"?c.enAlt:c.alt)||c.alt;$("alt").textContent=al?tr("see")+" "+al:"";
 var h="";S.chapters.forEach(function(ch,k){h+='<button data-k="'+k+'"'+(k===i?' aria-current="true"':'')+'>'+esc((ch.nr||k+1)+' '+(ch[lang]||ch.nl))+'</button>'});$("chips").innerHTML=h;
 document.querySelectorAll("#chips button").forEach(function(b){b.onclick=function(){go(+b.dataset.k)}});var cd="";(c.im||[]).forEach(function(m,k){cd+='<button class="card" data-m="'+k+'" aria-label="'+esc(tr("ph")+" "+(k+1)+" – "+(c[lang]||c.nl))+'">'+(m.img?'<img alt="" src="'+esc(m.img)+'">':'')+'<span>'+esc(tr("ph"))+" "+(k+1)+'</span></button>'});$("cards").innerHTML=cd;document.querySelectorAll("#cards button").forEach(function(b){b.onclick=function(){openImg(c,+b.dataset.m)}});setQR(c);if(sound)blip(c.b)}
function go(i){var n=S.chapters.length;i=(i+n)%n;v.currentTime=S.chapters[i].t;show(i,true);moveBoat()}
var IC={play:'<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>',pause:'<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>',l:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>',r:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>',on:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z" fill="currentColor"/><path d="M16.5 8.5a5 5 0 010 7M19 6a8.5 8.5 0 010 12"/></svg>',off:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z" fill="currentColor"/><path d="M16 9l5 6M21 9l-5 6"/></svg>',info:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.6v.01"/></svg>'};
function labels(){document.documentElement.lang=lang;document.title=tr("title");$("lang").textContent=lang==="nl"?"EN":"NL";$("lang").setAttribute("aria-label",lang==="nl"?"EN – Switch to English":"NL – Overschakelen naar Nederlands");$("lang").setAttribute("lang",lang==="nl"?"en":"nl");
 $("snd").innerHTML=muted?IC.off:IC.on;$("snd").setAttribute("aria-label",muted?tr("sndOn"):tr("snd"));$("snd").setAttribute("aria-pressed",String(muted));
 $("info").innerHTML=IC.info+tr("info");$("prev").innerHTML=IC.l;$("prev").setAttribute("aria-label",tr("prev"));$("next").innerHTML=IC.r;$("next").setAttribute("aria-label",tr("next"));
 $("seek").setAttribute("aria-label",tr("seek"));$("iT").textContent=tr("iT");$("iP").textContent=tr("iP");$("iGo").textContent=tr("go");$("oT").textContent=tr("oT");
 $("oP").textContent=S.colofon||tr("oP");$("oX").textContent=tr("close");playLbl();if(typeof labels2==="function")labels2()}
function playLbl(){var p=!v.paused;$("play").innerHTML=p?IC.pause:IC.play;$("play").setAttribute("aria-label",p?tr("pause"):tr("play"));$("play").classList.toggle("playing",p)}
function tick(){var d=v.duration||1,t=v.currentTime;$("seek").value=Math.round(t/d*1000);$("tm").textContent=fmt(t)+" / "+fmt(d);show(idx(t),true);moveBoat();var cc=S.chapters[idx(t)];$("map").setAttribute("aria-valuenow",Math.round(frac(t)*100));$("map").setAttribute("aria-valuetext",cc[lang]||cc.nl)}
function fmt(s){s=Math.floor(s||0);return Math.floor(s/60)+":"+("0"+s%60).slice(-2)}
function loop(){tick();if(!v.paused)requestAnimationFrame(loop)}
v.addEventListener("play",function(){playLbl();loop();ambient(true)});v.addEventListener("pause",function(){playLbl();ambient(false)});v.addEventListener("seeked",tick);v.addEventListener("loadedmetadata",tick);
$("play").onclick=function(){v.paused?v.play():v.pause()};
$("prev").onclick=function(){go(idx(v.currentTime)-1)};$("next").onclick=function(){go(idx(v.currentTime)+1)};
$("seek").oninput=function(){v.currentTime=this.value/1000*(v.duration||0)};
$("lang").onclick=function(){lang=lang==="nl"?"en":"nl";labels();cur=-1;show(idx(v.currentTime),false);drawMap()};
$("snd").onclick=function(){muted=!muted;v.muted=muted;labels();ambient(!muted&&!v.paused)};
$("info").onclick=function(){$("colo").showModal()};$("oX").onclick=function(){$("colo").close()};
$("iGo").onclick=function(){$("intro").close();v.currentTime=0;muted=false;v.muted=false;labels();v.play();ambient(true)};
var sx=null;$("stage").addEventListener("pointerdown",function(e){if(!e.target.closest("button,input,#map"))sx=e.clientX});
$("stage").addEventListener("pointerup",function(e){if(sx===null)return;var d=e.clientX-sx;sx=null;if(Math.abs(d)>70)go(idx(v.currentTime)+(d<0?1:-1))});
function openImg(c,k){var m=c.im[k],nm=c[lang]||c.nl,alt=m.cap||(tr("ph")+" "+(k+1)+" – "+nm);$("gT").textContent=nm+" – "+tr("ph")+" "+(k+1);$("gB").innerHTML=(m.img?'<figure><img alt="'+esc(alt)+'" src="'+esc(m.img)+'">'+(m.cap?'<figcaption aria-hidden="true">'+esc(m.cap)+'</figcaption>':'')+'</figure>':'')+(m.id?'<p><a href="https://hetutrechtsarchief.nl/beeld/'+encodeURIComponent(m.id)+'" target="_blank" rel="noopener">'+esc(tr("arch"))+'</a></p>':'');$("gX").textContent=tr("close");$("img").showModal()}
$("gX").onclick=function(){$("img").close()};
function esc(s){return String(s==null?"":s).replace(/&/g,"&amp;").replace(/"/g,"&quot;").replace(/</g,"&lt;")}
function route(){labels();cur=-1;drawMap();tick()}



// ---- toegankelijkheid, schermvullend, archiefbeeld, QR, wachtstand
var KIOSK=/[?&]kiosk=1/.test(location.search),RM=window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches;
var PR={big:false,hc:false};try{PR=JSON.parse(localStorage.getItem("og_pr"))||PR}catch(e){}
IC.hc='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 010 18z" fill="currentColor"/></svg>';
IC.fs='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>';
IC.fsx='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>';
function applyPr(){var r=document.documentElement;r.classList.toggle("big",!!PR.big);r.classList.toggle("hc",!!PR.hc);try{localStorage.setItem("og_pr",JSON.stringify(PR))}catch(e){}labels2()}
function labels2(){$("big").innerHTML='<span aria-hidden="true" style="font-weight:700">Aa</span>';$("big").setAttribute("aria-label",tr("big"));$("big").setAttribute("aria-pressed",String(!!PR.big));
 $("hc").innerHTML=IC.hc;$("hc").setAttribute("aria-label",tr("hc"));$("hc").setAttribute("aria-pressed",String(!!PR.hc));
 var on=!!document.fullscreenElement;$("fs").innerHTML=on?IC.fsx:IC.fs;$("fs").setAttribute("aria-label",on?tr("fsx"):tr("fs"));if(!document.documentElement.requestFullscreen)$("fs").hidden=true;
 $("skip").textContent=tr("skip");$("map").setAttribute("aria-label",tr("map"))}
$("big").onclick=function(){PR.big=!PR.big;applyPr()};$("hc").onclick=function(){PR.hc=!PR.hc;applyPr()};
$("fs").onclick=function(){if(document.fullscreenElement)document.exitFullscreen();else document.documentElement.requestFullscreen().catch(function(){})};
document.addEventListener("fullscreenchange",labels2);
function setQR(c){var a=$("qr");if(!c.qr){a.hidden=true;return}a.href=c.qr;a.hidden=false;var b=$("qrbox");b.innerHTML="";if(window.QRCode){try{new QRCode(b,{text:c.qr,width:84,height:84,correctLevel:QRCode.CorrectLevel.M})}catch(e){}}$("qrt").textContent=tr("scan");$("qrm").textContent=tr("more");b.setAttribute("aria-hidden","true");
 // WCAG 2.5.3: de naam begint met de zichtbare tekst; de bestemming staat er onzichtbaar achter
 a.removeAttribute("aria-label");var sr=$("qrs");if(!sr){sr=document.createElement("span");sr.id="qrs";sr.className="sr";a.appendChild(sr)}sr.textContent=" – "+tr("qrl")+": "+(c[lang]||c.nl)}
var mp=$("map");mp.setAttribute("tabindex","0");mp.setAttribute("role","slider");mp.setAttribute("aria-valuemin","0");mp.setAttribute("aria-valuemax","100");
mp.addEventListener("keydown",function(e){var d=0;if(e.key==="ArrowRight"||e.key==="ArrowUp")d=5;else if(e.key==="ArrowLeft"||e.key==="ArrowDown")d=-5;else return;e.preventDefault();v.currentTime=Math.max(0,Math.min(v.duration||0,v.currentTime+d));tick()});
var idleT;
function goIdle(){document.querySelectorAll("dialog[open]").forEach(function(d){d.close()});PR={big:false,hc:false};applyPr();muted=false;v.muted=true;v.currentTime=0;v.play();ambient(false);labels();$("intro").showModal()}
function resetIdle(){if(!KIOSK)return;clearTimeout(idleT);idleT=setTimeout(goIdle,((+OG.settings.idle_seconds)||60)*1000)}
["pointerdown","keydown","touchstart"].forEach(function(e){document.addEventListener(e,resetIdle,true)});
$("iGo").addEventListener("click",function(){if(KIOSK&&!document.fullscreenElement&&document.documentElement.requestFullscreen)document.documentElement.requestFullscreen().catch(function(){})});
applyPr();route();$("intro").showModal();resetIdle();

// Op brede schermen staan de QR-code en de archiefbeelden in één kolom naast de kaart, anders onder het verhaal.
var wideMQ=window.matchMedia?matchMedia("(min-width:1200px) and (min-height:900px) and (min-aspect-ratio:1/1)"):null,aside=document.createElement("div");aside.className="aside";
function placeSide(){var wide=wideMQ&&wideMQ.matches,s=document.querySelector(".side");if(wide){if(!aside.parentNode)document.querySelector(".main").appendChild(aside);aside.appendChild($("qr"));aside.appendChild($("cards"))}else{s.appendChild($("cards"));s.appendChild($("qr"));if(aside.parentNode)aside.remove()}document.documentElement.classList.toggle("wide",!!wide)}
placeSide();if(wideMQ){if(wideMQ.addEventListener)wideMQ.addEventListener("change",placeSide);else wideMQ.addListener(placeSide)}
