// Shared shader code. One light model for the whole valley, so everything answers to the same small light.
export const COMMON = /* glsl */`
precision highp float;
uniform float uTime, uPow, uDawn, uClip, uPulseT, uCrowd;
uniform vec3 uL, uPulse;
#define SUN normalize(vec3(-.34,.075,-1.))
uniform sampler2D tN,tbark,track,tpebble,tsoil,tmoss,ttwig;
#define TILT(t) ((t).xy*2.-1.)
float h21(vec2 p){p=fract(p*vec2(123.34,345.45));p+=dot(p,p+34.345);return fract(p.x*p.y);}
float vn(vec2 p){vec2 i=floor(p),f=p-i;f=f*f*(3.-2.*f);return textureLod(tN,(i+f+.5)/256.,0.).r;}
float fbm(vec2 p){float a=.5,s=0.;for(int i=0;i<4;i++){s+=a*vn(p);p=p*2.03+17.3;a*=.5;}return s;}
float cx(float z){return 5.*sin(z*.045)+2.2*sin(z*.11+1.);}
float hop(float z){return .62+.85*abs(sin(3.14159265*z/3.));}
// where the morning has reached: it spreads outwards from the light itself
float morning(vec3 p){return smoothstep(0.,1.,(uDawn*250.-distance(p,vec3(cx(-125.),1.,-125.)))/70.);}
// what the light has already passed stays awake
float awake(vec3 p){float b=smoothstep(-6.,3.,p.z-uL.z)*smoothstep(17.,5.,abs(p.x-cx(p.z)));return max(b,morning(p));}
vec3 sky(vec3 d,float m){
  float y=max(d.y,0.); float s=max(dot(d,SUN),0.);
  vec3 n=mix(vec3(.012,.050,.078),vec3(.0022,.0085,.022),smoothstep(0.,.42,y));
  n+=vec3(.010,.050,.055)*exp(-y*9.);
  vec3 g=mix(vec3(.86,.34,.15),vec3(.27,.22,.24),smoothstep(0.,.10,y));
  g=mix(g,vec3(.030,.150,.195),smoothstep(.045,.20,y)); g=mix(g,vec3(.006,.050,.095),smoothstep(.17,.62,y));
  g+=vec3(1.,.42,.12)*(pow(s,12.)*.30+pow(s,120.)*.8);
  return mix(n,g,m);
}
// haze: colour in rgb, amount in a. Worked out per vertex, except on the water
float gM; // morning at this spot, set once per pixel
vec4 haze(vec3 p){
  vec3 v=p-cameraPosition; float d=length(v); vec3 dir=v/d; float m=smoothstep(.0,.85,uDawn);
  float f=1.-exp(-d*mix(.017,.0062,m)*(1.+.9*exp(-max(p.y,0.)*.5)));
  dir.y=abs(dir.y)*.55+.015; return vec4(sky(normalize(dir),m)*mix(.85,.82,m),f);
}
// alb: base colour, wrap: how much light passes through (leaves, grass), gloss: wet shine
vec3 lit(vec3 p,vec3 n,vec3 alb,float wrap,float gloss){
  vec3 V=normalize(cameraPosition-p); vec3 dl=uL-p; float d2=dot(dl,dl); vec3 ld=dl/sqrt(d2);
  float nl=max(mix(dot(n,ld),abs(dot(n,ld))*.4+.6,wrap),0.); float m=gM;
  float att=uPow*(.62/(1.+d2*.34)+.38/(1.+d2*.055))+uPow*uCrowd*1.1/(6.+d2*.10);
  vec3 warm=vec3(1.,.57,.25);
  vec3 c=alb*warm*nl*att*8.;
  c+=warm*att*gloss*pow(max(dot(n,normalize(ld+V)),0.),48.)*3.2;
  c+=alb*(vec3(.035,.095,.125)*(.55+.45*n.y)+vec3(.05,.17,.20)*pow(max(dot(n,normalize(vec3(-.5,.45,-.7))),0.),1.5))*(1.-.4*m);
  if(uDawn>0.){ float sn=max(mix(dot(n,SUN),abs(dot(n,SUN))*.4+.6,wrap),0.);
  float back=pow(max(dot(-V,SUN),0.),5.)*wrap;
  c+=alb*m*(vec3(2.5,1.30,.62)*sn*(1.+1.5*back)+vec3(.42,.62,.66)*(.6+.4*n.y)); }
  if(uPulseT<5.){ float r=distance(p,uPulse)-uPulseT*17.; c+=(alb*2.+.05)*mix(warm,vec3(.1,.9,.85),.45)*exp(-r*r*.22)*exp(-uPulseT*1.25)*1.6; }
  return c;
}
vec3 aces(vec3 x){return clamp((x*(2.51*x+.03))/(x*(2.43*x+.59)+.14),0.,1.);}
vec3 grade(vec3 c){c=aces(c*1.02);c=pow(c,vec3(1./2.2));float l=dot(c,vec3(.3,.6,.1));return clamp(mix(vec3(l),c,1.10),0.,1.);}
vec4 finish(vec3 c,float a){
#ifdef DIRECT
  c=grade(c);
#endif
  return vec4(c,a);}
`;
const S = b => COMMON + b;

export const terrain = [S(`varying vec4 vF; varying vec2 vW; varying vec3 vP,vN; void main(){vP=position;vN=normal;vF=haze(vP); vW=vec2(morning(vP),awake(vP)); gl_Position=projectionMatrix*viewMatrix*vec4(position,1.);}`),
S(`varying vec4 vF; varying vec2 vW; varying vec3 vP,vN; void main(){ if(uClip>.5&&vP.y<-.03) discard; gM=vW.x; if(vF.a>.985){ gl_FragColor=finish(vF.rgb,1.); return; }
  vec2 u=vP.xz; float n=fbm(u*.55),a=vW.y; vec3 B=normalize(vN);
  vec4 so=texture2D(tsoil,u*.46),mo=texture2D(tmoss,u*1.15+n*.15),pe=texture2D(tpebble,u*.60);
  float green=smoothstep(.10,.55,vP.y+(mo.b-.5)*.5+(n-.5)*.7)*smoothstep(.35,.7,B.y); float shore=smoothstep(.42,.10,vP.y+(so.b-pe.b)*.35);
  vec3 c=mix(vec3(.026,.021,.016),vec3(.125,.092,.060),so.a)*(.35+so.b*1.1);
  vec3 m=mix(mix(vec3(.022,.028,.018),vec3(.055,.062,.036),mo.a),mix(vec3(.018,.034,.012),vec3(.066,.090,.028),mo.a),a)*(.35+mo.b*1.2);
  vec3 g=mix(vec3(.040,.042,.040),vec3(.155,.142,.122),pe.a)*(.25+pe.b*1.05);
  vec2 t=mix(mix(TILT(so),TILT(mo),green),TILT(pe),shore); c=mix(mix(c,m,green*.85),g,shore);
  float wet=smoothstep(.20,.02,vP.y+n*.08); c*=(1.-.55*wet)*(.72+.56*n); vec3 N=normalize(B+vec3(t.x,0.,t.y)*1.15);
  gl_FragColor=finish(mix(lit(vP,N,c,0.,.05+wet*1.1),vF.rgb,vF.a),1.); }`)];

export const grass = [S(`varying vec4 vF; varying vec2 vW; attribute vec4 aP; attribute vec4 aR; varying vec3 vP,vN; varying float vH,vT,vA,vX;
void main(){ vec3 b=aP.xyz; float h=position.y,k=position.z,ra=aR.x+k*2.2; float a=awake(b); float H=aP.w*(.72+.28*a)*(1.-.20*k)*smoothstep(.9,2.8,distance(b.xz,cameraPosition.xz));
  b.xz+=vec2(cos(ra*3.),sin(ra*3.))*.055*k; float w=sin(uTime*1.1+b.x*.35+b.z*.25)*.5+sin(uTime*2.3+b.z*.9+ra*6.)*.2; vec2 dir=vec2(cos(ra),sin(ra));
  vec2 away=b.xz-uL.xz; float d=length(away); vec2 push=away/max(d,.2)*smoothstep(3.2,0.,d);
  float dp=distance(b,uPulse)-uPulseT*17.; push+=normalize(b.xz-uPulse.xz+.01)*exp(-dp*dp*.4)*exp(-uPulseT*1.4)*.7;
  float arch=.20+fract(aR.y*7.+k*.37)*.85; vec2 bend=(dir*arch+vec2(.16,.07)*w+push)*h*h*H*.62;
  vec3 side=vec3(dir.y,0.,-dir.x); vec3 p=b+side*position.x*aR.z*(1.-h*h*h)*(.72+1.1*h*(1.-h))+vec3(bend.x,h*H*(1.-.30*dot(bend,bend)/max(H*H,.01)),bend.y);
  vP=p; vH=h; vX=position.x; vT=fract(aR.w+k*.31); vA=a; vN=normalize(vec3(dir.x*.75,.35+arch*h*.6,dir.y*.75)+side*position.x*.55); vF=haze(vP); vW=vec2(morning(vP),awake(vP)); gl_Position=projectionMatrix*viewMatrix*vec4(p,1.); }`),
S(`varying vec4 vF; varying vec2 vW; varying vec3 vP,vN; varying float vH,vT,vA,vX; void main(){ gM=vW.x; if(vF.a>.985){ gl_FragColor=finish(vF.rgb,1.); return; }
  vec3 dead=mix(vec3(.030,.034,.024),vec3(.092,.090,.058),vH); vec3 young=mix(vec3(.018,.040,.012),mix(vec3(.048,.088,.024),vec3(.100,.122,.038),vT),vH);
  vec3 c=mix(dead,young,vA); c=mix(c,vec3(.200,.150,.072),smoothstep(.45,1.,vH)*step(.70,vT)*.75); // some tips have dried
  c*=(.18+.82*smoothstep(0.,.55,vH))*(.80+.20*abs(vX)); vec3 N=normalize(vN);
  gl_FragColor=finish(mix(lit(vP,N,c,.75,.10*vH),vF.rgb,vF.a),1.); }`)];

export const flower = [S(`varying vec4 vF; varying vec2 vW; attribute vec4 aP; attribute vec4 aR; attribute vec3 aC; attribute vec3 aK; varying vec3 vP,vN,vC; varying vec3 vK; varying float vR;
void main(){ vec3 b=aP.xyz; float s=aP.w; float a=smoothstep(.1,.95,awake(b)-aR.y*.25+.12); vec3 q=position; vec3 n;
  float w=sin(uTime*1.2+b.x*.5+b.z*.3+aR.x*6.)*.06; float H=aR.z*(.55+.45*a);
  if(aK.x>.5){ s*=smoothstep(1.4,4.,distance(b.xz,cameraPosition.xz)); float r=length(q.xz); float ang=mix(1.42,.34+.25*fract(aR.y*9.),a); vec2 u=r>.001?q.xz/r:vec2(0.); vec2 sd=vec2(-u.y,u.x);
    float droop=.42*a+.10*sin(q.y*40.+aR.x*20.); float o=r*cos(ang),y=r*sin(ang)-r*r*droop+aK.y*aK.y*.09*r+q.y; vR=r; n=normalize(vec3(-u.x*(sin(ang)-r*droop*2.),cos(ang)+.2,-u.y*(sin(ang)-r*droop*2.))-vec3(sd.x,0.,sd.y)*aK.y*.45); if(aK.x>1.5){ o=r; y=.10+.05*(1.-r*r*30.); n=normalize(vec3(u.x*r*5.,1.,u.y*r*5.)); }
    float ca=cos(aR.x*6.28),sa=sin(aR.x*6.28); q=vec3(u.x*o*ca-u.y*o*sa,y,u.x*o*sa+u.y*o*ca); float lean=(aR.w)*.9; q.xy=mat2(cos(lean),sin(lean),-sin(lean),cos(lean))*q.xy; q=q*s*(.35+.65*a)+vec3(0.,H,0.); }
  else { vR=0.; q=vec3(q.x*.0055,q.y*H,q.z*.05); n=normalize(vec3(.3,.7,.5)); }
  q.x+=w*q.y*1.6+aR.w*q.y*.3; vec3 p=b+q; vP=p; vN=n; vC=aC*(.35+.65*a); vK=aK; vF=haze(vP); vW=vec2(morning(vP),awake(vP)); gl_Position=projectionMatrix*viewMatrix*vec4(p,1.); }`),
S(`varying vec4 vF; varying vec2 vW; varying vec3 vP,vN,vC; varying vec3 vK; varying float vR; void main(){ gM=vW.x; if(vF.a>.985){ gl_FragColor=finish(vF.rgb,1.); return; }
  vec3 c=vec3(.035,.062,.020); vec3 N=normalize(vN); float glow=0.;
  if(vK.x>1.5){ float g=vn(vP.xz*260.); c=mix(vec3(.13,.055,.010),vec3(.62,.36,.05),g); N=normalize(N+vec3(g-.5,0.,.5-g)); }
  else if(vK.x>.5){ float v=.5+.5*sin(vK.y*17.+sin(vK.z*5.)*1.5); c=vC*(.52+.34*smoothstep(.05,.8,vK.z)+.16*v); c=mix(c,vC*vC*.55,smoothstep(.42,.08,vK.z)*.8); c*=1.-.22*smoothstep(.82,1.,abs(vK.y)); c=mix(c,vec3(dot(c,vec3(.33))),.12); glow=1.; }
  vec3 o=lit(vP,N,c*.72,.8,.03); o+=vC*glow*(.045+.30*exp(-vR*6.))*mix(1.,.10,vW.x)*vW.y; // a little of the light stays inside
  gl_FragColor=finish(mix(o,vF.rgb,vF.a),1.); }`)];

export const bark = [S(`varying vec4 vF; varying vec2 vW; varying vec2 vQ; varying vec3 vP,vN; void main(){vP=position;vN=normal;vQ=uv;vF=haze(vP); vW=vec2(morning(vP),awake(vP)); gl_Position=projectionMatrix*viewMatrix*vec4(position,1.);}`),
S(`varying vec4 vF; varying vec2 vW; varying vec2 vQ; varying vec3 vP,vN; void main(){ if(uClip>.5&&vP.y<-.03) discard; gM=vW.x; if(vF.a>.985){ gl_FragColor=finish(vF.rgb,1.); return; }
  vec4 k=texture2D(tbark,vQ); vec3 B=normalize(vN),q0=dFdx(vP),q1=dFdy(vP); vec2 s0=dFdx(vQ),s1=dFdy(vQ); float det=s0.x*s1.y-s1.x*s0.y; float sg=det<0.?-1.:1.;
  vec3 T=(q0*s1.y-q1*s0.y)*sg,Bt=(q1*s0.x-q0*s1.x)*sg; vec2 t=TILT(k); vec3 N=normalize(B+(T*t.x/max(length(T),1e-6)+Bt*t.y/max(length(Bt),1e-6))*1.5);
  vec3 c=mix(vec3(.030,.025,.021),vec3(.135,.112,.090),k.a*.6+k.b*.4)*(.34+1.0*k.b);
  float n=vn(vP.xz*2.+vP.y*1.3); float mo=smoothstep(.45,.78,n*.55+B.y*.30+max(1.4-vP.y,0.)*.22+(k.b-.5)*.35-B.x*.10); vec4 m=texture2D(tmoss,vQ*1.7); c=mix(c,mix(vec3(.022,.034,.012),vec3(.085,.110,.030),m.a)*(.4+m.b),mo*.8);
  float li=smoothstep(.66,.74,vn(vP.zy*7.+vP.x*5.)); c=mix(c,vec3(.15,.165,.135)*(.5+k.b),li*.45*(1.-mo)); // pale lichen
  gl_FragColor=finish(mix(lit(vP,N,c,0.,.05),vF.rgb,vF.a),1.); }`)];

export const leaf = [S(`varying vec4 vF; varying vec2 vW; attribute vec4 aP; attribute vec4 aR; varying vec3 vP,vN; varying vec2 vQ; varying float vT,vS;
void main(){ vec3 b=aP.xyz; float g=smoothstep(.0,1.,max(smoothstep(-16.,1.,b.z-uL.z)*smoothstep(20.,9.,abs(b.x-cx(b.z))),morning(b))*1.35-aR.y*.4+.02); float s=aP.w*(.16+.84*g);
  float t=aR.x*6.28,u=aR.z*3.14-1.57; vec3 f=normalize(vec3(cos(t)*cos(u),sin(u)*.6-.12,sin(t)*cos(u))); vec3 r=normalize(cross(f,vec3(0.,1.,.01))); float ro=(aR.y-.5)*1.6; vec3 n=cross(r,f); r=normalize(r*cos(ro)+n*sin(ro)); n=cross(r,f);
  float fl=sin(uTime*1.7+aR.y*40.)*.07+sin(uTime*3.1+aR.x*70.)*.03; vec3 q=(r*position.x+f*position.y+n*(-.16*position.x*position.x-.10*position.y*position.y+fl*position.y))*s;
  vec3 p=b+q+vec3(sin(uTime*.7+b.z*.3+b.y*.2)*.10,sin(uTime*.9+b.x)*.04,0.); vP=p; vQ=vec2(position.x*.5+.5,position.y*.5); vN=normalize(n+r*position.x*.35+vec3(0.,.35,0.)); vT=aR.w; vS=g; vF=haze(vP); vW=vec2(morning(vP),awake(vP)); gl_Position=projectionMatrix*viewMatrix*vec4(p,1.); }`),
S(`varying vec4 vF; varying vec2 vW; varying vec3 vP,vN; varying vec2 vQ; varying float vT,vS; void main(){ vec4 k=texture2D(ttwig,vQ); vec2 fw=fwidth(vQ)*512.; float al=k.a*(1.+.22*max(0.,log2(max(fw.x,fw.y)))); float cut=clamp((al-.5)/max(fwidth(al),.02)+.5,0.,1.); if(cut<.12) discard; k.rgb/=max(k.a,.01);
  gM=vW.x; if(vF.a>.985){ gl_FragColor=finish(vF.rgb,cut); return; }
  float tn=clamp(vT*.75+k.b*.35-.05,0.,1.); vec3 a=tn<.6?mix(vec3(.014,.038,.012),vec3(.045,.078,.020),tn/.6):mix(vec3(.045,.078,.020),vec3(.170,.086,.018),(tn-.6)/.4);
  vec3 c=mix(vec3(.040,.036,.024),a,vS)*(.30+1.15*k.r); c=mix(vec3(.050,.036,.026),c,k.g);
  vec3 N=normalize(vN+vec3(k.r-.6,0.,.6-k.r)*.6); gl_FragColor=finish(mix(lit(vP,N,c,.8*k.g,.10*k.g),vF.rgb,vF.a),cut); }`)];

export const stone = [S(`varying vec4 vF; varying vec2 vW; attribute vec3 aP; attribute vec4 aR; varying vec3 vP,vN; varying float vZ,vStep;
void main(){ float c=cos(aR.x*6.28),s=sin(aR.x*6.28); vec3 k=vec3(aR.y,aR.z,aR.y),q=position*k,n=normal/k; q=vec3(q.x*c-q.z*s,q.y,q.x*s+q.z*c); n=normalize(vec3(n.x*c-n.z*s,n.y,n.x*s+n.z*c));
  vP=aP+q; vN=n; vZ=aP.z; vStep=aR.w; vF=haze(vP); vW=vec2(morning(vP),awake(vP)); gl_Position=projectionMatrix*viewMatrix*vec4(vP,1.); }`),
S(`varying vec4 vF; varying vec2 vW; varying vec3 vP,vN; varying float vZ,vStep; void main(){ if(uClip>.5&&vP.y<-.03) discard; gM=vW.x; if(vF.a>.985){ gl_FragColor=finish(vF.rgb,1.); return; }
  vec3 B=normalize(vN),w=pow(abs(B),vec3(4.)); w/=w.x+w.y+w.z; vec3 u=vP*.95+vZ*.17; vec4 a=texture2D(track,u.xz),b=texture2D(track,u.zy+.37),d=texture2D(track,u.xy+.71),r=a*w.y+b*w.x+d*w.z;
  vec3 tl=vec3(TILT(a).x,0.,TILT(a).y)*w.y+vec3(0.,TILT(b).y,TILT(b).x)*w.x+vec3(TILT(d),0.)*w.z; vec4 m=texture2D(tmoss,vP.xz*2.3);
  float n=vn(vP.xz*2.3+vZ); float mo=smoothstep(.56,.72,n*.55+B.y*.30+(r.b-.45)*-.35+(m.b-.5)*.30+.06)*smoothstep(.06,.20,vP.y);
  vec3 c=mix(vec3(.034,.035,.034),vec3(.150,.143,.128),r.a)*(.22+1.35*r.b*r.b+.2*r.b); c=mix(c,vec3(.170,.175,.140)*(.4+r.b),smoothstep(.64,.70,vn(vP.zx*6.+vP.y*5.))*.40*(1.-mo));
  c=mix(c,mix(mix(vec3(.020,.028,.012),vec3(.060,.072,.028),m.a),mix(vec3(.018,.029,.010),vec3(.062,.079,.026),m.a),vW.y)*(.30+1.25*m.b),mo);
  float wet=smoothstep(.17,.04,vP.y+(r.b-.5)*.10); c*=1.-.58*wet; vec3 N=normalize(B+mix(tl*1.25,vec3(TILT(m).x,0.,TILT(m).y)*.75+tl*.5,mo));
  vec3 o=lit(vP,N,c,0.,.06+wet*1.3*(1.-mo));
  float lz=vZ-uL.z; float on=smoothstep(-.6,.5,lz); float land=exp(-lz*lz*.8); // a step keeps some warmth from the light that touched it
  o+=vStep*vec3(1.,.50,.18)*(.25+r.b)*exp(-max(vP.y,0.)*11.)*(on*.022+land*.22)*(1.-.85*vW.x)*step(.01,uPow);
  gl_FragColor=finish(mix(o,vF.rgb,vF.a),1.); }`)];

export const water = [S(`attribute float aD; varying float vD; varying vec3 vP; void main(){vP=position;vD=aD;gl_Position=projectionMatrix*viewMatrix*vec4(position,1.);}`),
S(`uniform sampler2D tR; uniform vec2 uRes; uniform float uMir; varying float vD; varying vec3 vP;
float hgt(vec2 p){ float t=uTime; return vn(p*.9+vec2(t*.10,t*.28))*.55+vn(p*2.3-vec2(t*.2,-t*.34))*.28+vn(p*4.6+vec2(-t*.35,t*.5))*.05; }
void main(){ vec3 V=vP-cameraPosition; float D=length(V); V/=D; float e=.06; float h=hgt(vP.xz);
  vec2 g=vec2(hgt(vP.xz+vec2(e,0.))-h,hgt(vP.xz+vec2(0.,e))-h)/e; float amp=.058/(1.+D*.03);
  float ph=1.-fract(uL.z/3.); float zc=uL.z+ph*3.; vec2 q=vP.xz-vec2(cx(zc),zc); float r=length(q); // rings from the last step it touched
  float fr=ph*4.6; float ring=sin((r-fr)*7.)*exp(-pow((r-fr)*1.1,2.))*(1.-ph)*smoothstep(.2,.8,r); g+=q/max(r,.1)*ring*2.4;
  vec2 q2=vP.xz-uPulse.xz; float r2=length(q2),f2=uPulseT*9.; g+=q2/max(r2,.1)*sin((r2-f2)*3.5)*exp(-pow((r2-f2)*.6,2.))*exp(-uPulseT*1.1)*2.2;
  vec3 N=normalize(vec3(-g.x*amp*2.,1.,-g.y*amp*2.)); vec3 R=reflect(V,N); R.y=abs(R.y);
  float m=smoothstep(0.,.85,uDawn); float F=.035+.965*pow(1.-max(dot(-V,N),0.),5.); F=mix(F,1.,.16);
  vec3 refl=sky(R,m);
  if(uMir>.5){ vec2 uv=gl_FragCoord.xy/uRes; uv+=N.xz*vec2(.45,.8)*clamp(4./D,.10,.36); float sp=.030*clamp(5./D,.1,1.); refl=vec3(0.); for(int i=-2;i<=2;i++) refl+=texture2D(tR,clamp(uv+vec2(0.,float(i)*sp),.002,.998)).rgb*(i==0?.28:.18); }
  else { vec3 ld=normalize(uL-vP); refl+=vec3(1.,.5,.16)*uPow*(pow(max(dot(R,ld),0.),420.)*9.+pow(max(dot(R,ld),0.),40.)*.28); }
  float d2=dot(uL-vP,uL-vP); vec3 deep=mix(vec3(.0015,.008,.013),vec3(.012,.075,.085),m);
  deep+=vec3(.9,.42,.12)*uPow*(.10/(1.+d2*.55))+vec3(.02,.13,.13)*uPow*.35/(1.+d2*.1); // the light sinks into the water
  float dp=max(vD,0.); if(dp<.9){ vec4 bd=texture2D(tpebble,(vP.xz+(V.xz/max(-V.y,.18)+N.xz*3.)*dp*.7)*.60); vec3 bc=mix(vec3(.030,.034,.030),vec3(.120,.112,.090),bd.a)*(.2+bd.b);
    vec3 li=vec3(1.,.57,.25)*uPow*(3.4/(1.+d2*.34)+.9/(1.+d2*.055))+vec3(.035,.095,.125)+vec3(1.5,1.05,.75)*m; deep=mix(deep,bc*li*exp(-dp*vec3(2.6,1.5,1.7)),exp(-dp*2.2)*(1.-F)); }
  vec3 c=deep+refl*F*1.12; float s=pow(max(dot(R,SUN),0.),220.); c+=vec3(1.6,.75,.3)*s*m*1.5;
  float pr=r2-uPulseT*17.; c+=vec3(.25,.55,.45)*exp(-pr*pr*.3)*exp(-uPulseT*1.3)*.35;
  vec4 vF=haze(vP); gl_FragColor=finish(mix(c,vF.rgb,vF.a),1.); }`)];

export const dome = [S(`varying vec3 vD; void main(){vD=position;vec4 p=projectionMatrix*mat4(mat3(viewMatrix))*vec4(position,1.);gl_Position=p.xyww;}`),
S(`varying vec3 vD;
float ridge(float a,float f,float s){float v=0.,k=.55;for(int i=0;i<4;i++){float n=1.-abs(2.*vn(vec2(a*f+s,s))-1.);v+=k*n*n;f*=2.1;k*=.48;}return v;}
void main(){ vec3 d=normalize(vD); float m=smoothstep(0.,.85,uDawn); vec3 c=sky(d,m); float az=atan(d.x,-d.z);
  if(d.y>0.){ vec2 g=vec2(az*60.,d.y*70.); vec2 id=floor(g); float r=h21(id); vec2 o=fract(g)-.5-(vec2(h21(id+3.),h21(id+7.))-.5)*.7; float st=smoothstep(.10,.0,length(o))*step(.86,r);
    c+=mix(vec3(.6,.85,1.),vec3(1.,.8,.55),h21(id+11.))*st*(.45+.3*sin(uTime*(.6+r)+r*90.))*.55*(1.-m)*smoothstep(.02,.2,d.y);
    float cl=fbm(vec2(az*2.2+uTime*.004,d.y*8.-az*.6)); float band=smoothstep(.02,.14,d.y)*smoothstep(.62,.2,d.y);
    float mw=fbm(vec2(az*3.+d.y*4.,d.y*3.-az)); c+=vec3(.010,.050,.060)*smoothstep(.45,.8,mw)*(1.-m)*1.3;
    vec3 cc=mix(vec3(.018,.045,.062),mix(vec3(.80,.32,.22),vec3(1.2,.60,.30),pow(max(dot(d,SUN),0.),6.)),m); c=mix(c,cc,smoothstep(mix(.46,.50,m),mix(.74,.80,m),cl)*band*mix(.35,.36,m)); }
  c+=vec3(3.4,1.9,.9)*smoothstep(.99935,.9997,dot(d,SUN))*m;
  if(d.y<.24) for(int i=0;i<3;i++){ float fi=float(i); float hh=(.115-.030*fi)*(.35+ridge(az,1.5+fi*.9,fi*13.+4.))-.012*fi; hh*=1.-.55*exp(-az*az*9.); float tr=vn(vec2(az*70.,fi*9.))*.5+vn(vec2(az*190.,fi*5.))*.35+vn(vec2(az*420.,fi))*.15; hh+=fi*.0045*tr*smoothstep(.0,.02,hh); float k=smoothstep(hh+.0012,hh-.0012,d.y); float sl=fbm(vec2(az*26.+fi*7.,d.y*60.));
    vec3 mc=mix(mix(vec3(.010,.036,.052),vec3(.003,.014,.024),fi*.5),mix(vec3(.50,.27,.22),vec3(.085,.15,.18),fi*.5),m); mc*=.78+.44*sl; mc=mix(mc,sky(vec3(d.x,.02,d.z),m)*.9,.6*smoothstep(hh,-.01,d.y)); c=mix(c,mc,k); }
  gl_FragColor=finish(c,1.); }`)];

const POINT = `uniform float uPx; varying vec3 vC; varying float vA; attribute vec4 aR;`;
export const pointFrag = S(`varying vec3 vC; varying float vA; void main(){ vec2 q=gl_PointCoord*2.-1.; float r=dot(q,q); if(r>1.) discard; float g=exp(-r*8.)-.0003; vec3 c=vC*g*vA+vec3(1.,.85,.65)*exp(-r*46.)*vA*.45;
#ifdef DIRECT
  c=pow(clamp(c*.75,0.,1.),vec3(.62));
#endif
  gl_FragColor=vec4(max(c,0.),1.); }`);
// lights asleep in the valley: they wake when ours passes, and follow it
export const wisps = [S(`${POINT} attribute vec3 aC;
void main(){ vec3 h=position; float k=smoothstep(-1.,-13.,uL.z-h.z-aR.y*7.); float t=uTime*(.25+aR.x*.3)+aR.y*50.;
  vec3 home=h+vec3(sin(t*.7),sin(t)*.6,cos(t*.6))*.35; float lag=1.2+aR.z*13.; float zf=uL.z+lag; float rad=.35+aR.w*2.6*(.4+lag*.09); float an=t*1.5+aR.x*6.28;
  vec3 fol=vec3(cx(zf)+cos(an)*rad,1.+max(uL.y-1.5,0.)*exp(-lag*.12)+aR.w*1.7+sin(an*1.3)*.2*rad,zf+sin(an)*rad*.6); fol.y=max(fol.y,.18);
  vec3 p=mix(home,fol,k); float tw=.75+.25*sin(uTime*2.4+aR.y*80.); vA=mix(.10+.10*sin(uTime*.8+aR.y*60.),tw*1.35,k); vC=mix(vec3(.10,.42,.46),aC,k);
  vec4 v=viewMatrix*vec4(p,1.); gl_Position=projectionMatrix*v; gl_PointSize=min(uPx*(.07+.16*aR.x*aR.x)*(.6+.6*k)/max(-v.z,.4),uPx*.05); }`), pointFrag];
// sparks left hanging where the light has been
export const sparks = [S(`${POINT}
void main(){ float z=position.z; float lag=z-uL.z; float a=smoothstep(0.,.5,lag)*exp(-max(lag,0.)*.13); float t=uTime*.5+aR.y*40.;
  vec3 p=vec3(cx(z),hop(z),z)+vec3(aR.x-.5,aR.y-.4,aR.z-.5)*(.25+clamp(lag,0.,20.)*.13)+vec3(sin(t),sin(t*1.3)*.6,cos(t*.8))*.05*clamp(lag,0.,8.); p.y=max(p.y,.05);
  vA=a*(.65+.33*sin(uTime*3.+aR.w*70.))*uPow*1.2; vC=mix(vec3(1.,.52,.15),mix(vec3(1.,.25,.06),vec3(.1,.75,.72),step(.78,aR.w)),clamp(lag*.09,0.,1.));
  vec4 v=viewMatrix*vec4(p,1.); gl_Position=a<.004?vec4(2.,2.,2.,1.):projectionMatrix*v; gl_PointSize=min(uPx*(.03+.08*aR.w*aR.w)/max(-v.z,.4),uPx*.03); }`), pointFrag];
// dust in the air: only visible where there is light
export const dust = [S(`${POINT}
void main(){ vec3 B=vec3(26.,9.,30.); vec3 o=cameraPosition+vec3(0.,0.,-13.); vec3 p=position*B+vec3(sin(uTime*.12+aR.x*9.),uTime*.05+aR.y,cos(uTime*.1+aR.z*7.))*1.2; p=mod(p-o+B*.5,B)-B*.5+o; p.y=abs(p.y-.1)+.1;
  float d2=dot(p-uL,p-uL),m=morning(p); vA=(uPow*1.5/(1.+d2*.35)+m*.22)*(.7+.3*sin(uTime+aR.w*50.)); vC=mix(vec3(1.,.6,.25),vec3(1.,.8,.5),m);
  vec4 v=viewMatrix*vec4(p,1.); gl_Position=projectionMatrix*v; gl_PointSize=min(uPx*(.016+.03*aR.w*aR.w)/max(-v.z,.5),uPx*.016); }`), pointFrag];
const markFrag = S(`varying vec3 vC; varying float vA,vE; void main(){ vec2 q=gl_PointCoord*2.-1.; float r=dot(q,q); if(r>1.) discard; float g=exp(-r*5.)-.006; float a=smoothstep(1.,.25,r)*vA*vE*.9; vec3 c=mix(vC*g*.9,vC*(.55+.75*exp(-r*7.))*a,vE);
#ifdef DIRECT
  c=pow(clamp(c,0.,1.),vec3(.7));
#endif
  gl_FragColor=vec4(max(c,0.),a); }`);
// the finale: every light finds its place in the mark
export const mark = [S(`${POINT} varying float vE; attribute vec3 aC; uniform float uForm,uScale; uniform vec3 uMark;
void main(){ float k=clamp(uForm*1.75-aR.x*.75,0.,1.); float e=k*k*(3.-2.*k); vec3 T=uMark+vec3(position.xy*uScale,(aR.w-.5)*.5);
  float an=aR.y*6.28+uTime*.2; vec3 s=vec3(cx(-126.)+cos(an)*(2.+aR.z*30.),.1+aR.w*1.2,-138.+sin(an)*(3.+aR.z*26.));
  vec3 p=mix(s,T,e); float sw=sin(e*3.14159); float w=an*2.+e*7.+aR.z*4.; p+=vec3(cos(w)*(2.+aR.z*5.),sw*2.+sin(w*1.3)*1.6,sin(w)*(2.+aR.w*4.))*sw*.9;
  p+=vec3(sin(uTime*.9+aR.y*40.),cos(uTime*.8+aR.z*40.),0.)*.0035*e*uScale;
  vA=smoothstep(0.,.12,k)*(.85+.15*e)*(.85+.15*sin(uTime*1.7+aR.y*60.)); vC=mix(vec3(1.,.55,.2),aC,e);
  vec4 v=viewMatrix*vec4(p,1.); gl_Position=k<=0.?vec4(2.,2.,2.,1.):projectionMatrix*v; vE=e; gl_PointSize=min(uPx*mix(.22,(.009+.013*aR.w*aR.w)*uScale,e)/max(-v.z,1.),uPx*.04); }`), markFrag];
// the ribbon of light behind it
export const ribbon = [S(`uniform float uO; varying vec2 vU; varying float vN;
vec3 at(float lag){ float z=uL.z+lag; float f=exp(-lag*.55); vec3 p=vec3(cx(z),1.02+.30*sin(z*.62+1.)+.10*uO,z); p=mix(p,uL+vec3(0.,0.,lag),f); float w=lag*.55-uTime*1.1+uO*2.1; p+=vec3(cos(w),sin(w)*.6,0.)*min(lag*.06,.42)*(uO+.35); return p; }
void main(){ float lag=position.x*position.x*21.; vU=position.xy; vec3 p=at(lag); vN=smoothstep(1.6,4.6,distance(p,cameraPosition)); vec3 q=at(lag+.12); vec3 t=normalize(q-p),v=normalize(p-cameraPosition); vec3 s=normalize(cross(t,v)); p+=s*position.y*(.010+.055*sin(3.14*pow(position.x,.45)))*(1.-uO*.35);
  gl_Position=projectionMatrix*viewMatrix*vec4(p,1.); }`),
S(`uniform float uO; varying vec2 vU; varying float vN; void main(){ float e=1.-abs(vU.y); float a=pow(1.-vU.x,2.2)*smoothstep(0.,.03,vU.x)*e*e*uPow*vN; vec3 c=mix(vec3(1.6,.85,.32),mix(vec3(1.3,.32,.07),vec3(.04,.6,.6),uO),smoothstep(.05,.7,vU.x)); a*=.45+.75*vn(vec2(vU.x*26.-uTime*.6+uO*9.,vU.y*1.5)); gl_FragColor=vec4(c*a*.72,1.); }`)];
// the light itself
export const orb = [S(`uniform float uSize; varying vec2 vU; void main(){ vU=position.xy; vec4 v=viewMatrix*vec4(uL,1.); v.xy+=position.xy*uSize; gl_Position=projectionMatrix*v; }`),
S(`varying vec2 vU; void main(){ float r=length(vU); if(r>1.) discard; float b=.94+.06*sin(uTime*2.1); float core=exp(-r*r*5200.)*11.; float in1=exp(-r*38.)*1.25,hal=exp(-r*8.)*.17,wide=pow(1.-r,3.)*.045;
  float an=atan(vU.y,vU.x); float ray=pow(.5+.5*sin(an*5.+uTime*.25),3.)*pow(.5+.5*sin(an*3.-uTime*.17+1.),2.)*exp(-r*13.)*.5;
  vec3 c=vec3(1.,.93,.80)*core+vec3(1.,.62,.24)*(in1+ray)+vec3(1.,.42,.10)*(hal+wide); c*=uPow*b*(1.-r*r);
#ifdef DIRECT
  c=pow(clamp(c*.42,0.,1.),vec3(.72))*smoothstep(1.,.5,r);
#endif
  gl_FragColor=vec4(c,1.); }`)];
export const mist = [S(`attribute vec4 aP; varying vec2 vU; varying vec3 vP; varying float vS; void main(){ vU=position.xy; vS=aP.w; vec3 r=vec3(viewMatrix[0][0],0.,viewMatrix[2][0]); vP=aP.xyz+normalize(r)*position.x*15.+vec3(0.,position.y*1.5+1.5,0.); gl_Position=projectionMatrix*viewMatrix*vec4(vP,1.); }`),
S(`varying vec2 vU; varying vec3 vP; varying float vS; void main(){ float e=(1.-vU.x*vU.x)*(1.-vU.y*vU.y); float n=fbm(vec2(vP.x*.22+uTime*.05+vS*9.,vP.y*.7-uTime*.02+vS)); float a=e*e*smoothstep(.34,.8,n); float m=morning(vP); float d2=dot(uL-vP,uL-vP);
  a*=smoothstep(1.5,7.,distance(vP,cameraPosition)); vec3 c=vec3(.02,.075,.09)*(1.-m)+vec3(.62,.36,.22)*m+vec3(1.,.48,.16)*uPow*1.5/(1.+d2*.16); gl_FragColor=vec4(finish(c,1.).rgb,a*mix(.42,.34,m)); }`)];
// full-screen passes
export const FS = `varying vec2 vU; void main(){vU=position.xy*.5+.5;gl_Position=vec4(position.xy,0.,1.);}`;
export const DOWN = `precision highp float; uniform sampler2D t; uniform vec2 px; uniform float first; varying vec2 vU; void main(){ vec3 a=texture2D(t,vU+px*vec2(-1.,-1.)).rgb,b=texture2D(t,vU+px*vec2(1.,-1.)).rgb,c=texture2D(t,vU+px*vec2(-1.,1.)).rgb,d=texture2D(t,vU+px).rgb; vec3 o=min((a+b+c+d)*.25,vec3(12.)); if(first>.5){float l=max(o.r,max(o.g,o.b)); o*=smoothstep(.35,1.5,l);} gl_FragColor=vec4(o,1.); }`;
export const UP = `precision highp float; uniform sampler2D t; uniform vec2 px; uniform float k; varying vec2 vU; void main(){ vec3 o=vec3(0.); for(int i=-1;i<=1;i++)for(int j=-1;j<=1;j++){ vec2 w=vec2(i,j); o+=texture2D(t,vU+w*px).rgb*(2.-abs(w.x))*(2.-abs(w.y)); } gl_FragColor=vec4(o/16.*k,1.); }`;
export const LAST = COMMON + `uniform sampler2D t,tB; uniform float uB; varying vec2 vU; void main(){ vec3 c=texture2D(t,vU).rgb+texture2D(tB,vU).rgb*uB; vec2 q=vU-.5; c*=1.-dot(q,q)*.62*(1.-.6*uDawn); c=grade(c); c+=(h21(vU*913.+fract(uTime))-.5)*.014; gl_FragColor=vec4(c,1.); }`;
