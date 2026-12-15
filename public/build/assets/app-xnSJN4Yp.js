var e=64,t=256,n=12,r=.94,i=.92,a=1200,o=`
    precision highp float;
    attribute vec2 aPosition;
    varying vec2 vUv;
    varying vec2 vL;
    varying vec2 vR;
    varying vec2 vT;
    varying vec2 vB;
    uniform vec2 u_texel;

    void main () {
        vUv = aPosition * .5 + .5;
        vL = vUv - vec2(u_texel.x, 0.);
        vR = vUv + vec2(u_texel.x, 0.);
        vT = vUv + vec2(0., u_texel.y);
        vB = vUv - vec2(0., u_texel.y);
        gl_Position = vec4(aPosition, 0., 1.);
    }
`,s={splat:`
        precision highp float;
        varying vec2 vUv;
        uniform sampler2D u_input;
        uniform float u_ratio;
        uniform vec3 u_value;
        uniform vec2 u_point;
        uniform float u_radius;

        void main () {
            vec2 p = vUv - u_point;
            p.x *= u_ratio;
            vec3 splat = exp(-dot(p, p) / u_radius) * u_value;
            gl_FragColor = vec4(texture2D(u_input, vUv).xyz + splat, 1.);
        }
    `,advection:`
        precision highp float;
        varying vec2 vUv;
        uniform sampler2D u_velocity;
        uniform sampler2D u_input;
        uniform vec2 u_texel;
        uniform vec2 u_output_texel;
        uniform float u_dt;
        uniform float u_dissipation;

        vec4 bilerp (sampler2D sam, vec2 uv, vec2 tsize) {
            vec2 st = uv / tsize - 0.5;
            vec2 iuv = floor(st);
            vec2 fuv = fract(st);
            vec4 a = texture2D(sam, (iuv + vec2(0.5, 0.5)) * tsize);
            vec4 b = texture2D(sam, (iuv + vec2(1.5, 0.5)) * tsize);
            vec4 c = texture2D(sam, (iuv + vec2(0.5, 1.5)) * tsize);
            vec4 d = texture2D(sam, (iuv + vec2(1.5, 1.5)) * tsize);
            return mix(mix(a, b, fuv.x), mix(c, d, fuv.x), fuv.y);
        }

        void main () {
            vec2 coord = vUv - u_dt * bilerp(u_velocity, vUv, u_texel).xy * u_texel;
            gl_FragColor = vec4(u_dissipation * bilerp(u_input, coord, u_output_texel).xyz, 1.);
        }
    `,divergence:`
        precision highp float;
        varying vec2 vUv;
        varying vec2 vL;
        varying vec2 vR;
        varying vec2 vT;
        varying vec2 vB;
        uniform sampler2D u_velocity;

        void main () {
            float L = texture2D(u_velocity, vL).x;
            float R = texture2D(u_velocity, vR).x;
            float T = texture2D(u_velocity, vT).y;
            float B = texture2D(u_velocity, vB).y;
            gl_FragColor = vec4(.5 * (R - L + T - B), 0., 0., 1.);
        }
    `,pressure:`
        precision highp float;
        varying vec2 vUv;
        varying vec2 vL;
        varying vec2 vR;
        varying vec2 vT;
        varying vec2 vB;
        uniform sampler2D u_pressure;
        uniform sampler2D u_divergence;

        void main () {
            float L = texture2D(u_pressure, vL).x;
            float R = texture2D(u_pressure, vR).x;
            float T = texture2D(u_pressure, vT).x;
            float B = texture2D(u_pressure, vB).x;
            float divergence = texture2D(u_divergence, vUv).x;
            gl_FragColor = vec4((L + R + B + T - divergence) * .25, 0., 0., 1.);
        }
    `,gradientSubtract:`
        precision highp float;
        varying vec2 vUv;
        varying vec2 vL;
        varying vec2 vR;
        varying vec2 vT;
        varying vec2 vB;
        uniform sampler2D u_pressure;
        uniform sampler2D u_velocity;

        void main () {
            float L = texture2D(u_pressure, vL).x;
            float R = texture2D(u_pressure, vR).x;
            float T = texture2D(u_pressure, vT).x;
            float B = texture2D(u_pressure, vB).x;
            vec2 velocity = texture2D(u_velocity, vUv).xy - vec2(R - L, T - B);
            gl_FragColor = vec4(velocity, 0., 1.);
        }
    `,display:`
        precision highp float;
        varying vec2 vUv;
        uniform sampler2D u_dye;
        uniform vec2 u_dye_texel;
        uniform vec3 u_color;

        float smoothDensity (vec2 uv) {
            vec2 st = uv / u_dye_texel - 0.5;
            vec2 iuv = floor(st);
            vec2 fuv = fract(st);
            float a = texture2D(u_dye, (iuv + vec2(0.5, 0.5)) * u_dye_texel).x;
            float b = texture2D(u_dye, (iuv + vec2(1.5, 0.5)) * u_dye_texel).x;
            float c = texture2D(u_dye, (iuv + vec2(0.5, 1.5)) * u_dye_texel).x;
            float d = texture2D(u_dye, (iuv + vec2(1.5, 1.5)) * u_dye_texel).x;
            return mix(mix(a, b, fuv.x), mix(c, d, fuv.x), fuv.y);
        }

        void main () {
            float density = smoothDensity(vUv);
            float alpha = smoothstep(.04, .55, density);
            vec3 color = mix(u_color, vec3(1.), smoothstep(1.4, 3., density) * .2);
            gl_FragColor = vec4(color * alpha, alpha);
        }
    `};function c(e){let t=parseInt(e.replace(`#`,``),16);return[(t>>16&255)/255,(t>>8&255)/255,(t&255)/255]}function l(l,{opacity:u=1,amount:d=.5}={}){let f=document.createElement(`canvas`);f.style.cssText=`position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:79;transition:opacity .45s ease-out;opacity:${u}`,f.width=Math.round(window.innerWidth/2),f.height=Math.round(window.innerHeight/2);let p=f.getContext(`webgl`,{alpha:!0,premultipliedAlpha:!0,antialias:!1,depth:!1,stencil:!1});if(!p)return null;let m=p.getExtension(`OES_texture_half_float`),h=p.getExtension(`OES_texture_float`),g=[m?.HALF_FLOAT_OES,h?p.FLOAT:null].filter(Boolean),_=(e,t)=>{let n=p.createShader(e);return p.shaderSource(n,t),p.compileShader(n),p.getShaderParameter(n,p.COMPILE_STATUS)?n:null},v=_(p.VERTEX_SHADER,o),y={};for(let[e,t]of Object.entries(s)){let n=_(p.FRAGMENT_SHADER,t);if(!v||!n)return null;let r=p.createProgram();if(p.attachShader(r,v),p.attachShader(r,n),p.bindAttribLocation(r,0,`aPosition`),p.linkProgram(r),!p.getProgramParameter(r,p.LINK_STATUS))return null;let i={};for(let e=0;e<p.getProgramParameter(r,p.ACTIVE_UNIFORMS);e++){let t=p.getActiveUniform(r,e).name;i[t]=p.getUniformLocation(r,t)}y[e]={program:r,uniforms:i}}p.bindBuffer(p.ARRAY_BUFFER,p.createBuffer()),p.bufferData(p.ARRAY_BUFFER,new Float32Array([-1,-1,-1,1,1,1,1,-1]),p.STATIC_DRAW),p.bindBuffer(p.ELEMENT_ARRAY_BUFFER,p.createBuffer()),p.bufferData(p.ELEMENT_ARRAY_BUFFER,new Uint16Array([0,1,2,0,2,3]),p.STATIC_DRAW),p.vertexAttribPointer(0,2,p.FLOAT,!1,0,0),p.enableVertexAttribArray(0);let b=null,x=(e,t)=>{p.activeTexture(p.TEXTURE0);let n=p.createTexture();p.bindTexture(p.TEXTURE_2D,n),p.texParameteri(p.TEXTURE_2D,p.TEXTURE_MIN_FILTER,p.NEAREST),p.texParameteri(p.TEXTURE_2D,p.TEXTURE_MAG_FILTER,p.NEAREST),p.texParameteri(p.TEXTURE_2D,p.TEXTURE_WRAP_S,p.CLAMP_TO_EDGE),p.texParameteri(p.TEXTURE_2D,p.TEXTURE_WRAP_T,p.CLAMP_TO_EDGE),p.texImage2D(p.TEXTURE_2D,0,p.RGBA,e,t,0,p.RGBA,b,null);let r=p.createFramebuffer();return p.bindFramebuffer(p.FRAMEBUFFER,r),p.framebufferTexture2D(p.FRAMEBUFFER,p.COLOR_ATTACHMENT0,p.TEXTURE_2D,n,0),p.viewport(0,0,e,t),p.clearColor(0,0,0,1),p.clear(p.COLOR_BUFFER_BIT),{fbo:r,width:e,height:t,complete:p.checkFramebufferStatus(p.FRAMEBUFFER)===p.FRAMEBUFFER_COMPLETE,attach(e){return p.activeTexture(p.TEXTURE0+e),p.bindTexture(p.TEXTURE_2D,n),e}}},S=(e,t)=>{let n=x(e,t),r=x(e,t);return{width:e,height:t,texel:[1/e,1/t],complete:n.complete&&r.complete,read:()=>n,write:()=>r,swap(){[n,r]=[r,n]}}},C=e=>{let t=f.width/f.height;return t>=1?{width:Math.round(e*t),height:e}:{width:e,height:Math.round(e/t)}},w,T,E,D;for(let n of g){b=n;let r=C(e),i=C(t);if(w=S(r.width,r.height),T=S(i.width,i.height),E=x(r.width,r.height),D=S(r.width,r.height),w.complete&&T.complete&&E.complete&&D.complete)break;w=null}if(!w)return null;let O=e=>{e?(p.viewport(0,0,e.width,e.height),p.bindFramebuffer(p.FRAMEBUFFER,e.fbo)):(p.viewport(0,0,p.drawingBufferWidth,p.drawingBufferHeight),p.bindFramebuffer(p.FRAMEBUFFER,null)),p.drawElements(p.TRIANGLES,6,p.UNSIGNED_SHORT,0)},k=c(l),A=[],j=!0,M=performance.now(),N=e=>{if(!j)return;let t=Math.min((e-M)/1e3,1/30);M=e;let{splat:a,divergence:o,pressure:s,gradientSubtract:c,advection:l,display:u}=y;for(let e of A.splice(0))p.useProgram(a.program),p.uniform1f(a.uniforms.u_ratio,f.width/f.height),p.uniform2f(a.uniforms.u_point,e.x,e.y),p.uniform1f(a.uniforms.u_radius,e.radius),p.uniform1i(a.uniforms.u_input,w.read().attach(0)),p.uniform3f(a.uniforms.u_value,e.vx,e.vy,0),O(w.write()),w.swap(),p.uniform1i(a.uniforms.u_input,T.read().attach(0)),p.uniform3f(a.uniforms.u_value,e.amount,0,0),O(T.write()),T.swap();p.useProgram(o.program),p.uniform2fv(o.uniforms.u_texel,w.texel),p.uniform1i(o.uniforms.u_velocity,w.read().attach(0)),O(E),p.useProgram(s.program),p.uniform2fv(s.uniforms.u_texel,w.texel),p.uniform1i(s.uniforms.u_divergence,E.attach(0));for(let e=0;e<n;e++)p.uniform1i(s.uniforms.u_pressure,D.read().attach(1)),O(D.write()),D.swap();p.useProgram(c.program),p.uniform2fv(c.uniforms.u_texel,w.texel),p.uniform1i(c.uniforms.u_pressure,D.read().attach(0)),p.uniform1i(c.uniforms.u_velocity,w.read().attach(1)),O(w.write()),w.swap(),p.useProgram(l.program),p.uniform2fv(l.uniforms.u_texel,w.texel),p.uniform1f(l.uniforms.u_dt,t),p.uniform2fv(l.uniforms.u_output_texel,w.texel),p.uniform1i(l.uniforms.u_velocity,w.read().attach(0)),p.uniform1i(l.uniforms.u_input,w.read().attach(0)),p.uniform1f(l.uniforms.u_dissipation,r),O(w.write()),w.swap(),p.uniform2fv(l.uniforms.u_output_texel,T.texel),p.uniform1i(l.uniforms.u_velocity,w.read().attach(0)),p.uniform1i(l.uniforms.u_input,T.read().attach(1)),p.uniform1f(l.uniforms.u_dissipation,i),O(T.write()),T.swap(),p.useProgram(u.program),p.uniform1i(u.uniforms.u_dye,T.read().attach(0)),p.uniform2fv(u.uniforms.u_dye_texel,T.texel),p.uniform3f(u.uniforms.u_color,...k),O(null),requestAnimationFrame(N)};return document.body.appendChild(f),requestAnimationFrame(N),{splat(e,t,n,r,i=40){let o=(i/window.innerHeight)**2/2,s=Math.hypot(n,r);s>a&&(n*=a/s,r*=a/s),A.push({x:e/window.innerWidth,y:1-t/window.innerHeight,vx:n*w.width/window.innerWidth,vy:-r*w.height/window.innerHeight,amount:d,radius:o})},stop(){f.style.opacity=`0`,setTimeout(()=>{j=!1,p.getExtension(`WEBGL_lose_context`)?.loseContext(),f.remove()},450)}}}var u=360,d=3,f=24,p=`"Instrument Sans", ui-sans-serif, system-ui, sans-serif`,m=64/d,h={top:`#001a33`,middle:`#003366`,bottom:`#0b4f8a`,yellow:`#FFCC00`,navy:`#002447`,correct:`#10b981`,present:`#fbbf24`,absent:`rgba(255,255,255,0.25)`,soft:`rgba(255,255,255,0.10)`,softer:`rgba(255,255,255,0.05)`,line:`rgba(255,255,255,0.12)`,muted:`rgba(219,234,254,0.75)`},g={correct:`#f5793a`,present:`#3d8fe0`};typeof CanvasRenderingContext2D<`u`&&!CanvasRenderingContext2D.prototype.roundRect&&(CanvasRenderingContext2D.prototype.roundRect=function(e,t,n,r,i){let a=Math.max(0,Math.min(i,n/2,r/2));this.moveTo(e+a,t),this.arcTo(e+n,t,e+n,t+r,a),this.arcTo(e+n,t+r,e,t+r,a),this.arcTo(e,t+r,e,t,a),this.arcTo(e,t,e+n,t,a),this.closePath()});var _=e=>new Promise(t=>{let n=new Image;n.onload=()=>t(n),n.onerror=()=>t(null),n.src=e});function v(e,t,n){let r=[],i=``;for(let a of t.split(` `)){let t=i?`${i} ${a}`:a;e.measureText(t).width>n&&i?(r.push(i),i=a):i=t}return i?[...r,i]:r}function y(e,t,n,r,i,a){e.fillStyle=a,e.beginPath(),e.roundRect(t,n,r,i,i/2),e.fill()}async function b(e){await document.fonts?.ready;let[t,...n]=await Promise.all([_(e.avatar),...e.chips.map(e=>_(e.icon)),_(e.wordmark)]),r=n.pop(),i=document.createElement(`canvas`).getContext(`2d`);i.font=`500 14px ${p}`;let a=v(i,e.subtitle,u-f*2);i.font=`700 12px ${p}`;let o=e=>10+m+6+i.measureText(e.text).width+14,s=[];for(let t of e.chips){let e=s[s.length-1],n=e?e.reduce((e,t)=>e+o(t)+8,-8):0;e&&n+8+o(t)<=u-f*2?e.push(t):s.push([t])}let c=s.length>0?s.length*36-8+24:0,l=e.rows.length*20,b=e.results?106+e.results.distribution.length*24+(e.results.topText?30:0)+24:0,x=f+72+18+30+24+a.length*20+10+c+l+24+b+64,S=document.createElement(`canvas`);S.width=u*d,S.height=x*d;let C=S.getContext(`2d`);C.scale(d,d),C.imageSmoothingEnabled=!1;let w=C.createLinearGradient(0,0,u,x);w.addColorStop(0,h.top),w.addColorStop(.5,h.middle),w.addColorStop(1,h.bottom),C.fillStyle=w,C.beginPath(),C.roundRect(0,0,u,x,28),C.fill(),C.save(),C.clip(),C.fillStyle=`rgba(255,255,255,0.05)`,C.beginPath(),C.arc(u-20,20,80,0,Math.PI*2),C.fill(),C.fillStyle=`rgba(255,204,0,0.08)`,C.beginPath(),C.arc(10,300,70,0,Math.PI*2),C.fill(),C.restore(),C.textAlign=`center`,C.textBaseline=`alphabetic`;let T=f;t&&C.drawImage(t,u/2-32,T,64,64),T+=90,C.fillStyle=h.muted,C.font=`700 11px ${p}`,C.letterSpacing=`3px`,C.fillText(e.meta.toLocaleUpperCase(`tr-TR`),u/2,T),C.letterSpacing=`0px`,T+=30,C.fillStyle=`#ffffff`,C.font=`800 26px ${p}`,C.fillText(e.title,u/2,T),T+=24,C.fillStyle=`rgba(219,234,254,0.9)`,C.font=`500 14px ${p}`;for(let e of a)C.fillText(e,u/2,T),T+=20;T+=10,C.font=`700 12px ${p}`;for(let t of s){let r=(u-t.reduce((e,t)=>e+o(t)+8,-8))/2;for(let i of t){let t=o(i),a=n[e.chips.indexOf(i)];y(C,r,T,t,28,i.primary?h.yellow:h.soft),a&&C.drawImage(a,r+10,T+(28-m)/2,m,m),C.fillStyle=i.primary?h.navy:`#ffffff`,C.textAlign=`left`,C.fillText(i.text,r+10+m+6,T+18.5),C.textAlign=`center`,r+=t+8}T+=36}T+=s.length>0?16:0;let E=typeof document<`u`&&document.documentElement.classList.contains(`colorblind`);for(let t of e.rows){let e=(u-(t.length*16+(t.length-1)*4))/2;for(let n of t)C.fillStyle=(E?g[n]:null)??h[n]??h.absent,C.beginPath(),C.roundRect(e,T,16,16,4),C.fill(),e+=20;T+=20}if(T+=24,e.results){let t=e.results;C.fillStyle=h.line,C.fillRect(0,T,u,1),C.fillStyle=`rgba(0,0,0,0.10)`,C.fillRect(0,T+1,u,b-1),T+=28,C.textAlign=`left`,C.fillStyle=`#ffffff`,C.font=`800 14px ${p}`,C.fillText(`Bugün sınıf nasıl yaptı?`,f,T),C.textAlign=`right`,C.fillStyle=h.muted,C.font=`500 11px ${p}`,C.fillText(`${t.played} kişi oynadı`,u-f,T),T+=14;let n=(u-f*2-16)/3;t.boxes.forEach(([e,t],r)=>{let i=f+r*(n+8);C.fillStyle=h.soft,C.beginPath(),C.roundRect(i,T,n,52,12),C.fill(),C.textAlign=`center`,C.fillStyle=`#ffffff`,C.font=`800 18px ${p}`,C.fillText(e,i+n/2,T+25),C.fillStyle=h.muted,C.font=`600 9px ${p}`,C.letterSpacing=`1px`,C.fillText(t.toLocaleUpperCase(`tr-TR`),i+n/2,T+42),C.letterSpacing=`0px`}),T+=64;let r=Math.max(1,...t.distribution.map(([,e])=>e)),i=f+16,a=u-f-i;for(let[e,n,o]of t.distribution){C.textAlign=`right`,C.fillStyle=h.muted,C.font=`700 11px ${p}`,C.fillText(String(e),f+8,T+13),C.fillStyle=h.softer,C.beginPath(),C.roundRect(i,T,a,18,5),C.fill();let t=Math.max(a*.08,n/r*a);C.fillStyle=o?h.yellow:n>0?`rgba(255,255,255,0.25)`:h.soft,C.beginPath(),C.roundRect(i,T,t,18,5),C.fill(),C.fillStyle=o?h.navy:`#ffffff`,C.font=`800 11px ${p}`,C.fillText(String(n),i+t-6,T+13),T+=24}t.topText&&(C.textAlign=`center`,C.fillStyle=h.yellow,C.font=`700 12px ${p}`,C.fillText(t.topText,u/2,T+14),T+=30),T+=24}if(C.fillStyle=h.line,C.fillRect(0,T,u,1),r){let e=r.width/r.height*18;C.imageSmoothingEnabled=!0,C.drawImage(r,u/2-e/2,T+16,e,18),C.imageSmoothingEnabled=!1}return C.textAlign=`center`,C.fillStyle=h.muted,C.font=`500 10px ${p}`,C.fillText(e.signature,u/2,T+50),new Promise(e=>S.toBlob(e,`image/png`))}async function x(e){let t=await b(e),n=new File([t],e.fileName,{type:`image/png`});if(navigator.canShare?.({files:[n]})&&/Mobi|Android|iPhone|iPad/i.test(navigator.userAgent))try{return await navigator.share({files:[n]}),`shared`}catch(e){if(e.name===`AbortError`)return`cancelled`}let r=document.createElement(`a`);return r.href=URL.createObjectURL(t),r.download=e.fileName,document.body.appendChild(r),r.click(),r.remove(),setTimeout(()=>URL.revokeObjectURL(r.href),4e3),`downloaded`}var S=/Samantha|Daniel|Serena|Karen|Moira|Ava|Allison|Susan|Kate|Oliver|Sonia|Libby|Ryan|Aria|Jenny|Guy|Emma|Brian/i,C=/compact|eloquence|espeak|Albert|Bad News|Bahh|Bells|Boing|Bubbles|Cellos|Wobble|Zarvox|Whisper|Trinoids|Organ|Jester|Superstar|Fred|Junior|Ralph|Kathy|Grandma|Grandpa|Rocko|Shelley|Flo|Reed|Sandy|Hysterical|Deranged/i,w=null,T=e=>{let t=0;return/natural|neural|online/i.test(e.name)&&(t+=100),/premium/i.test(e.name)&&(t+=90),/enhanced/i.test(e.name)&&(t+=80),/^Google/i.test(e.name)&&(t+=70),S.test(e.name)&&(t+=40),C.test(e.name)&&(t-=200),/^en[-_]GB/i.test(e.lang)&&(t+=15),/^en[-_]US/i.test(e.lang)&&(t+=10),t},E=e=>e.filter(e=>/^en([-_]|$)/i.test(e.lang)).sort((e,t)=>T(t)-T(e))[0]??null,D=()=>{w=E(window.speechSynthesis.getVoices())};typeof window<`u`&&`speechSynthesis`in window&&(D(),window.speechSynthesis.addEventListener?.(`voiceschanged`,D));var O=(e,{onEnd:t}={})=>{if(!(`speechSynthesis`in window))return!1;w||D();let n=new SpeechSynthesisUtterance(e);return n.voice=w,n.lang=w?.lang??`en-GB`,n.rate=.9,n.onend=()=>t?.(),n.onerror=()=>t?.(),window.speechSynthesis.cancel(),window.speechSynthesis.speak(n),!0},k=e=>Array.from((e||``).replace(/[ıİ]/g,`I`).toUpperCase());window.createLiquidTrail=l,window.shareResultCard=x,window.tourdleSpeak=O,window.tourdleInput={cleanTyped:(e,t)=>k(e).filter(e=>/^[A-Z]$/.test(e)).slice(0,t).join(``),gameKeyOf:e=>{if(e.ctrlKey||e.metaKey||e.altKey||e.target?.closest?.(`input, textarea, select, [contenteditable], [data-flux-modal]`))return null;if(e.key===`Enter`)return`ENTER`;if(e.key===`Backspace`)return`BACK`;let t=k(e.key).join(``);return/^[A-Z]$/.test(t)?t:null},lettersOf:k,pressKey:(e,t,n)=>{let r=k(e);return t===`BACK`?r.pop():r.length<n&&r.push(t),r.join(``)}};var A=250,j=null,M=()=>document.querySelector(`[data-page-loader]`),N=()=>{clearTimeout(j),j=setTimeout(()=>M()?.removeAttribute(`hidden`),A)},P=()=>{clearTimeout(j),M()?.setAttribute(`hidden`,``)};document.addEventListener(`livewire:navigate`,N),document.addEventListener(`livewire:navigated`,P),window.addEventListener(`pageshow`,P),document.addEventListener(`submit`,e=>{let t=e.target;e.defaultPrevented||t.hasAttribute(`wire:submit`)||[...t.attributes].some(e=>e.name.startsWith(`wire:submit`))||N()});var F=e=>e instanceof Element&&e.closest(`img, svg, picture`);[`contextmenu`,`dragstart`].forEach(e=>{document.addEventListener(e,e=>{F(e.target)&&e.preventDefault()})}),window.addEventListener(`beforeinstallprompt`,e=>{e.preventDefault(),window.tourdleInstallPrompt=e,window.dispatchEvent(new CustomEvent(`tourdle-installable`))});var I=`tourdle.colorblind`;window.tourdleSetColorblind=e=>{try{localStorage.setItem(I,e?`1`:`0`)}catch{}document.documentElement.classList.toggle(`colorblind`,e)},document.addEventListener(`livewire:navigated`,()=>{try{document.documentElement.classList.toggle(`colorblind`,localStorage.getItem(I)===`1`)}catch{}}),window.tourdleShareText=e=>document.documentElement.classList.contains(`colorblind`)?e.replaceAll(`🟩`,`🟧`).replaceAll(`🟨`,`🟦`):e;var L=!0;document.addEventListener(`livewire:navigated`,()=>{if(L){L=!1;return}let e=document.querySelector(`[data-page-content]`);!e||window.matchMedia(`(prefers-reduced-motion: reduce)`).matches||(e.classList.remove(`page-enter`),e.offsetWidth,e.classList.add(`page-enter`),e.addEventListener(`animationend`,()=>e.classList.remove(`page-enter`),{once:!0}))});