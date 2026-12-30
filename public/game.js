const DOG_COLORS={teddy:'#c93636',cherry:'#181b1e',cindy:'#e5be2d',clara:'#2464b3',kiara:'#f4efe4',mel:'#227a4d'}
const dogColor=d=>DOG_COLORS[String(d||'').toLowerCase()]||'#d2a95b'
const dogText=d=>['kiara','cindy'].includes(String(d||'').toLowerCase())?'#1d1810':'#ffffff'
const esc=v=>String(v).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'","&#39;")
const money=v=>'$ '+v.toLocaleString('pt-BR'),colors=['#d85444','#368bd1','#bf6ed4','#23945b','#d79225','#6564bd']
const art=z=>'jogo/'+z+(dogsList.includes(z)||z==='compra_livre_anulada'?'.png':'.jpeg')
const title=z=>({paui:'Piauí',amapa:'Amapá',para:'Pará',rondonia:'Rondônia',maranhao:'Maranhão',ceara:'Ceará',paraiba:'Paraíba',goias:'Goiás',espirito_santo:'Espírito Santo',sao_paulo:'São Paulo',parana:'Paraná',aviao:'Avião',onibus:'Ônibus',caminhao:'Caminhão',helicoptero:'Helicóptero',taxi:'Táxi',sorte_reves:'Sorte ou Revés',inicio:'Início'}[z]||z.split('_').map(x=>x[0].toUpperCase()+x.slice(1)).join(' '))
let key=localStorage.teddyKey ||=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('')
let syncAt,ranking=[],s,busy=false,deadline,toast
function warn(m){$('msg').textContent=m;clearTimeout(toast);toast=setTimeout(()=>$('msg').textContent='',3800)}
async function rpc(payload){
 let r=await fetch('api.php',{method:'POST',headers:{'X-Game':'1','Content-Type':'application/json'},body:JSON.stringify({key,...payload})})
 let data=await r.json();if(data.error)throw Error(data.error);return data
}
async function enterRoom(a){
 if(!$('nick').value.trim())return warn('Digite seu nome.')
 const input=a==='create'?$('newList').value.trim():'';const playlist=input?listId(input):'';if(input&&!playlist)return warn('Cole o link de uma playlist do YouTube com list=');await play(a,{playlist,code:$('code').value.trim().toUpperCase(),name:$('nick').value,dog,mode:+$('mode').value,public:+$('scope').value})
}
async function play(a,params={}){
 if(busy){if(a!=='poll')warn('Sincronizando. Tente novamente.');return}
 busy=true
 try{
 let next=await rpc({a,v:s?.v,code:s?.code,...params})
 if(next.closed){localStorage.removeItem('sala'+next.code);if(localStorage.lastTeddy===next.code)localStorage.removeItem('lastTeddy');location.replace('./');return}
 let changed=next.v!==s?.v;const previous=s
 s=next;syncAt=Date.now();deadline=Date.now()+1000*(s.until-s.now)
 if(!location.hash||location.hash.slice(1)!==s.code)history.replaceState(null,'','#'+s.code)
 localStorage['sala'+s.code]='1';localStorage.lastTeddy=s.code
 $('home').style.display='none'
 if(changed){render();leaveControl();}playlistUI(s);if(s.me===0&&s.playlist&&['create','playlist'].includes(a)&&s.playlist===params.playlist)$('ytLoad').click();try{gameSounds(previous,s)}catch{}
 if($('chatlog')&&$('chatlog').textContent!==s.chat.join('')){$('chatlog').innerHTML=s.chat.map(m=>`<div>${esc(m)}</div>`).join('');$('chatlog').scrollTop=99999}
 }catch(e){warn(e.message)}finally{busy=false}
}
const btn=(a,text,k=-1)=>`<button onclick="play('${a}',{k:${k}})">${text}</button>`
const link=()=>navigator.clipboard?.writeText(location.href).then(()=>warn('Convite copiado.')).catch(()=>prompt('Link da sala',location.href))||prompt('Link da sala',location.href)
const nameOf=i=>esc(s.p[i].n)
function players(){return s.p.map((q,i)=>`<div class="player ${s.turn===i?'current':''}" style="border-color:${dogColor(q.d)}"><button class=portrait aria-label="Ver ${title(q.d)}" onclick="portrait('${q.d}',${i})"><img src="${art(q.d)}"></button><div><b>${nameOf(i)}${q.bot?" · "+["","Fácil","Média","Difícil"][q.bot]:""}${i===s.me?' · você':''}${q.warns?' <span style="color:#ffde89" title="Advertências por tempo esgotado">⚠ '+q.warns+'/3</span>':''}</b><br><small>${q.left?'Desistiu':q.out?'Eliminado':q.jail?'Confinado · sem aluguel':title(q.d)}</small></div><b>${money(q.cash)}</b>${q.bot&&s.phase==='lobby'&&s.me===0?btn('removeBot','Remover',i):''}</div>`).join('')}
function pos(i){if(s.board.length===48)return i<12?[i,0]:i<24?[12,i-12]:i<36?[36-i,12]:[0,48-i];return [Math.max(0,Math.min(11,Math.abs(i-16.5)-5.5)),Math.max(0,Math.min(11,Math.abs(i-27.5)-5.5))]}
function draw(){
 if($('board')&&!$('zoomBtn')){
  const zb=document.createElement('button');
  zb.id='zoomBtn';
  zb.className='alt';
  zb.style.cssText='margin-left:8px;padding:6px 12px;font-size:12px;';
  zb.textContent=boardZoom?'🔭 Visão geral':'🔍 Zoom no tabuleiro';
  zb.onclick=toggleBoardZoom;
  const bar=document.querySelector('#game header .row')||document.querySelector('#game header')||$('board').parentElement;
  bar.appendChild(zb);
 }
 const cell=100/(1+s.board.length/4);if(!$('board').children.length){$('board').classList.toggle('map48',s.board.length===48);
 $('board').innerHTML=s.board.map((b,i)=>{let [x,y]=pos(i);return `<button class=tile onclick="inspect(${i})" title="${title(b.name)}" style="grid-area:${y+1}/${x+1}"><img alt="${title(b.name)}" src="${art(b.name)}"><b id="flag${i}"></b></button>`}).join('')+'<div class=center id=center></div>'+s.p.map((q,i)=>`<img class=pawn id=p${i} src="${art(q.d)}">`).join('')
 }
 s.board.forEach((b,i)=>{let f=$('flag'+i),o=s.own[i];f.textContent=o?title(s.p[o[0]].d)+(o[1]?' '+o[1]+'⌂':''):'';const dg=o?s.p[o[0]].d:'';f.style.background=o?dogColor(dg):'';f.style.color=o?dogText(dg):'';f.style.textShadow=o&&['kiara','cindy'].includes(String(dg).toLowerCase())?'none':''})
 s.p.forEach((q,i)=>{let [x,y]=pos(q.x),all=s.p.filter(a=>a.x===q.x&&!a.out),n=all.indexOf(q);Object.assign($('p'+i).style,{display:q.out?'none':'',left:(x*cell+(cell-6)/2+(n-(all.length-1)/2)*1.5)+'%',top:(y*cell+(cell-7)/2)+'%',zIndex:s.turn===i?5:2})})
 let q=s.p[s.turn],z=s.phase==='jail'?'casinha':s.card
 let isTileCard=s.board.some(b=>b.name===z)
 let hideSecret=s.phase!=='jail'&&s.phase!=='over'&&s.turn!==s.me&&!isTileCard&&z
 let showCard=hideSecret?'sorte_reves':z
 let showTitle=s.phase==='jail'?nameOf(s.turn)+' está na Casinha':hideSecret?'Carta secreta (?)':title(z)
 let logMsg=s.phase==='jail'?'Aluguéis suspensos':(hideSecret||(s.turn!==s.me&&/Compra Livre|Compra anulada|Anular compra/i.test(s.log[0]||'')))?'Ação secreta':esc(s.log[0]||'')
 let prevX=window.__lastPawnPos?.[s.turn]
 if(!window.__lastPawnPos)window.__lastPawnPos={}
 let fromName=(prevX!==undefined&&prevX!==q.x&&s.board[prevX])?title(s.board[prevX].name):null
 let toTile=s.board[q.x],toName=toTile?title(toTile.name):''
 let diceKey=s.turn+'-'+q.x+'-'+s.dice.join('')
 let rolling=window.__lastDiceKey!==diceKey
 window.__lastDiceKey=diceKey
 window.__lastPawnPos[s.turn]=q.x
 let destOwn=s.own[q.x]
 let isProp=toTile&&Array.isArray(toTile.cost)&&toTile.cost.length>0
 let ownBadge=isProp?(destOwn?`<span class="move-badge owned">${nameOf(destOwn[0])}${destOwn[1]?' · '+destOwn[1]+'⌂':''}</span>`:`<span class="move-badge free">Livre</span>`):''
 let moveLine=s.phase==='jail'?'Aluguéis suspensos':`<div class="move-card"><img class="move-dog" src="${art(q.d)}" alt="${title(q.d)}"><div>${fromName?`<b>${fromName}</b> → `:''}<b>${toName}</b>${ownBadge}<div style="opacity:.85;font-size:11px">${logMsg}</div></div></div>`
 $('center').innerHTML=`<h2>${showTitle}</h2><img src="${art(showCard)}" onerror="this.onerror=null;this.src='jogo/sorte_reves.jpeg'" ${hideSecret?'':'onclick="zoom()"'} alt="${showTitle}"><div class="dice td-dice-pair" id="tdDicePair">${s.dice.map((x,idx)=>`<span class="td-die-slot"><span class="td-die${s.dice.length===2&&s.dice[0]===s.dice[1]&&!rolling?' is-double':''}" id="tdDie${idx}">${tdDieSvg(x)}</span><span class="td-die-shadow" id="tdShadow${idx}"></span></span>`).join('')}</div>${moveLine}<p>${s.paused?'Partida pausada':s.phase==='over'?'Fim da partida':'Vez de '+nameOf(s.turn)}</p>`
 if(rolling&&s.dice.length)animateTdDice(s.dice,600)
 applyBoardZoom()
}
function bankDebtPreview(){
 const plan=s.bankPlan;
 if(!plan?.length)return;
 const total=plan.reduce((sum,item)=>sum+item[2],0);
 const items=plan.map(([k,a,v])=>(a==='sell'?'Casa em ':'Propriedade: ')+title(s.board[k].name)+' · '+money(v));
 const cash=s.p[s.me].cash;
 if(confirm(['Vender ao banco para quitar '+money(-cash)+'?',...items,'Total recebido: '+money(total),'Saldo final: '+money(cash+total)].join('\n')))play('bankDebt',{plan});
}
function controls(){
 let q=s.p[s.me],cur=s.p[s.turn],my=s.turn===s.me,ph=s.phase
 if(s.paused)return s.p.filter(x=>!x.bot&&!x.left).length>=2?'Partida pausada (tempo restante de pausa será descontado).':'Partida salva e pausada.'
 if(ph==='over'){
 const ranked=Object.entries(s.scores).sort((a,b)=>b[1]-a[1])
 const [winIdx,winVal]=ranked[0]||[0,0]
 const winDog=s.p[winIdx]
 if(window.__lastTreatRoom!==s.code){window.__lastTreatRoom=s.code;setTimeout(startTreatRain,120)}
 return `<div class=winner-hero><div class=crown>👑</div>${winDog?`<img src="${art(winDog.d)}" alt="${title(winDog.d)}">`:''}<p class=winner-name>${nameOf(winIdx)} venceu!</p><p class=winner-cash>${money(winVal)}</p></div>`+
 '<h3>Classificação</h3>'+
 ranked.map(([i,v],pos)=>`<p style="margin:4px 0">${pos===0?'🥇 ':pos===1?'🥈 ':pos===2?'🥉 ':'• '}${nameOf(i)} · ${money(v)}</p>`).join('')+
 '<button class=alt style="width:100%;margin-top:10px" onclick="startTreatRain()">🦴 Repetir chuva de petiscos</button>'
}
 if(q.out)return 'Você está assistindo à partida.'
 if(ph==='auction'){
 const u=s.auction,lead=u.who===s.me,seller=u.seller===s.me,v=u.price+(u.who<0?1:10),left=u.auto?.[s.me],ak=u.k??cur.x
 if(seller)return '<h3>Leilão · '+title(s.board[ak].name)+'</h3><p>'+(u.who<0?'Aguardando lances · abertura '+money(v):nameOf(u.who)+' está vencendo por '+money(u.price))+'</p><p style="color:#ffde89;font-size:13px">Você colocou esta propriedade em leilão e receberá o valor final.</p>'
 if(u.passed?.[s.me])return '<h3>Leilão · '+title(s.board[ak].name)+'</h3><p>Você passou neste leilão.</p><small>'+(u.who<0?'Aguardando lances':nameOf(u.who)+' está vencendo por '+money(u.price))+'</small>';
 return '<h3>Leilão · '+title(s.board[ak].name)+'</h3><p>'+(u.who<0?'Abertura · '+money(v):nameOf(u.who)+' · '+money(u.price))+'</p>'+
 '<button '+(lead||v>q.cash?'disabled':'')+' onclick="play(&quot;bid&quot;,{value:'+v+'})">'+(lead?'Você está na frente':v>q.cash?'Saldo insuficiente':(u.who<0?'Abrir por ':'+ $ 10 · Ofertar ')+money(v))+'</button>'+
 (left===undefined?(q.cash>=v?btn('autoBid','Lance automático · 3×'):''):left?btn('cancelAuto','Cancelar automático · '+left+' restantes'):'<small>Automático encerrado</small>')+
 (lead?'':btn('skipAuction','Não participar do leilão'))+
 '<small>Até 3 lances neste leilão. Se você não estiver na frente, o primeiro é imediato. Cada aumento é de $ 10. Cancelar mantém o lance já feito.</small>'
 }
 if(s.trade?.to===s.me)return '<h3>Proposta de '+nameOf(s.turn)+'</h3>Receba '+bundleText(s.trade.give)+'<p>Entregue '+bundleText(s.trade.want)+'</p>'+btn('accept','Aceitar')+btn('reject','Recusar')
 if(!my)return 'Aguardando '+nameOf(s.turn)+'…'
 let ui={roll:btn('roll','Lançar dados'),end:btn('end',s.extra?'Jogar novamente':'Encerrar turno'),offer:purchaseButton(q)+btn('pass','Abrir leilão')+`<button class=alt onclick="play('skip')">Não fazer nada</button>`,debt:'Dívida de '+money(-q.cash)+'. '+(s.bankPlan?.length?'<button onclick="bankDebtPreview()">Venda automática ao banco</button>':'Seus bens não cobrem toda a dívida. ')+ 'Você também pode vender manualmente ou negociar.'+'<button onclick="if(confirm(\'Declarar falência?\'))play(\'bankrupt\')">Declarar falência</button>',jail:'<h3>Saída da Casinha</h3>Tentativa '+q.jail+' de 3'+btn('pay','Pagar $ 100 × soma dos dados')+(q.free?btn('free','Usar saída livre'):'<button disabled>Sem carta de saída</button>')+btn('try','Tentar uma dupla')}[ph]
 return ui+(s.trade?btn('reject','Cancelar proposta'):'<button class=alt onclick="trade()">Negociar</button>')
}
function render(){
 if($('board')&&document.querySelector('#game header')){const h=document.querySelector('#game header');if($('soundbar').parentElement!==h){$('soundbar').classList.remove('drawer-closed');h.append($('soundbar'))}}else if($('soundbar').parentElement!==$('roomAudio')){$('roomAudio').append($('soundbar'));$('roomAudio').hidden=false}

 if(s.phase==='lobby'){
 $('game').innerHTML=`<section class=banner><img src="jogo/00_Emblema_Central_Teddy.jpg"><h2>Sala ${s.code}</h2><p>${durationText(s)} · ${s.rules.seconds}s · ${money(s.rules.cash)} por jogador</p>${players()}${botUI()}<div class=row><button onclick="link()">Copiar convite</button>${s.me===0&&s.p.length>1?btn('start','Iniciar partida'):'Aguardando jogadores'}</div><a href="./">Início</a></section>`;return}
 if(!$('board'))$('game').innerHTML=`<header><h2>Império do Teddy</h2><span id=round></span><b id=timer></b><span id=clock></span><button class=alt onclick="link()">${s.code} · Copiar</button><span id=pause></span><a href="./">Início</a></header><div class="layout td-layout"><aside class="td-left"><div class="td-players" id=players></div><div class="td-feed"><div class="td-tabs" id="leftTabs"><button type="button" data-tab="hist" onclick="setLeftTab('hist')">Histórico</button><button type="button" data-tab="chat" onclick="setLeftTab('chat')">Conversa</button></div><div class="td-pane" id="paneHist"><div class=log id=log></div></div><div class="td-pane" id="paneChat" hidden><div id=chatlog class=log></div><form class=chat onsubmit="event.preventDefault();play('chat',{text:$('text').value});$('text').value=''"><input id=text maxlength=150 required placeholder="Mensagem"><button>Enviar</button></form></div></div></aside><div class=board id=board></div><aside class="td-right"><div class=controls id=controls></div><div class="td-assets-box"><h3>Meus bens e cartas</h3><div id="assetTabs" class="td-asset-tabs"></div><div id="assets" class="td-assets-body"></div><small class="td-hint">Toque em uma propriedade para ver a carta e as ações.</small></div></aside></div>`
 showAssets(s.assets);
$('round').textContent='Rodada '+s.round+(s.limit?' / '+s.limit:'')
 const pvp=s.p.filter(x=>!x.bot&&!x.left).length>=2,pUsed=s.pauseCount||0,pLeft=Math.max(0,300-(s.pauseSeconds||0)-(s.paused&&s.stopped?Math.floor((s.now||Date.now()/1000)-s.stopped):0)),pm=String(Math.floor(pLeft/60)).padStart(2,'0')+':'+String(pLeft%60).padStart(2,'0')
 $('pause').innerHTML=s.me===(s.host??0)&&s.phase!=='over'?(pvp?(s.paused?btn('pause','Retomar ('+pm+')'):(pUsed<3&&pLeft>0?btn('pause','Pausar ('+(3-pUsed)+'x · '+pm+')'):'<small style="color:#d8c8a0">Sem pausas</small>')):btn('pause',s.paused?'Retomar':'Salvar e pausar')):''
 updateTimer();$('players').innerHTML=players();$('controls').innerHTML=controls();$('log').innerHTML=s.log.map(l=>'<div>'+esc(l)+'</div>').join('')
 applyLeftTab();renderMyAssets(s.me)
 draw()
}
const modal=document.createElement('dialog');document.body.append(modal)
function show(html){modal.className='';modal.innerHTML='<button style="float:right" onclick="modal.close()">×</button>'+html;modal.showModal()}
function zoom(){fx('card');show($('center').querySelector('img').outerHTML.replace('onclick="zoom()"',''))}
function inspect(k){fx('card');
 let b=s.board[k],o=s.own[k],q=s.p[s.me],actions=''
 if(o&&s.turn===s.me&&!s.paused&&!['auction','over'].includes(s.phase)){
 if(o[0]===s.me){
 if(b.cost.length>1)actions+=(o[1]<4?s.builtRound?.[k]===s.round?'<small>Casa já construída nesta rodada. Aguarde a próxima.</small>':btn('build','Construir · '+money(b.cost[2]),k):'')+(o[1]?btn('sell','Vender casa · '+money(Math.floor(b.cost[2]/20)*10),k):'')
 if(!o[1])actions+=btn('sellProp','Vender ao banco · '+money(Math.floor(b.cost[0]/20)*10),k)+btn('auctionProp','Colocar em leilão',k)
}
 if(o[0]!==s.me&&q.buy&&!o[1])actions=btn('take','Compra livre · '+money(b.cost[0]),k)}
 show(`<h2>${title(b.name)}</h2><img src="${art(b.name)}"><p>${o?nameOf(o[0])+' · '+o[1]+' casas':''} ${b.cost.length>1?'Grupo '+b.group+' · '+s.board.filter(x=>x.group===b.group).map(x=>title(x.name)).join(', '):''}</p><div class=row onclick="modal.close()">${actions}</div>`)
}
const labels={free:'Saída livre',block:'Anular compra',buy:'Compra livre'}
function bundleText(b){return [money(b.cash),...b.items.map(k=>labels[k]||estateTag(k,'span'))].join(' + ')}
function options(i,id){
 i=Number(i)
 let q=s.p[i]
 if(!q||q.out)return '<small>Jogador fora da partida.</small>'
 let props=estates(i,id)
 let cards=[]
 for(let k in labels)if(i===s.me||k==='free')for(let n=0;n<Math.min(2,q[k]||0);n++)cards.push(k)
 let cardsHtml=cards.map(k=>`<label><input type=checkbox name=${id} value=${k}> ${labels[k]}</label>`).join('')
 let empty=(!props&&!cardsHtml)?'<small style="display:block;color:#b8cfc7;margin:6px 0">Sem propriedades sem casas ou cartas para negociar.</small>':''
 return `<input type=number min=0 step=10 value=0 max=${Math.max(0,q.cash)} id="${id}cash">`+props+cardsHtml+empty
}
function bundle(id){return {cash:+$(id+'cash').value,items:[...modal.querySelectorAll('input[name='+id+']:checked')].map(x=>labels[x.value]?x.value:+x.value)}}
function itemVal(i,k){
 if(typeof k==='string')return ({free:150,buy:600,block:200})[k]||0
 let b=s.board[k],o=s.own[k],price=b.cost[0]||0
 if(b.cost.length===1)return 600+(o?o[1]*(b.cost[2]||0):0)
 let missing=0,have=0
 s.board.forEach((a,j)=>{if(a.group===b.group){if((s.own[j]?.[0]??-1)===i)have++;else missing++}})
 return price+(missing===1?300:50*have)+(o?o[1]*(b.cost[2]||0):0)
}
function autoTradeMin(){
 let toEl=$('to'),gc=$('givecash'),wc=$('wantcash')
 if(!toEl||!gc||!wc)return
 let to=+toEl.value,target=s.p[to]
 let giveItems=[...modal.querySelectorAll('input[name=give]:checked')].map(x=>labels[x.value]?x.value:+x.value)
 let wantItems=[...modal.querySelectorAll('input[name=want]:checked')].map(x=>labels[x.value]?x.value:+x.value)
 let giveItemsVal=giveItems.reduce((a,k)=>a+itemVal(to,k),0)
 let wantItemsVal=wantItems.reduce((a,k)=>a+itemVal(to,k),0)
 let wantCash=+wc.value||0
 let wantTotal=wantItemsVal+wantCash
 let lvl=typeof target?.bot==='number'?target.bot:0
 let minTotal=lvl?Math.ceil(wantTotal*(1+.08*lvl)/10)*10:0
 let need=Math.max(0,minTotal-giveItemsVal)
 let maxCash=Math.max(0,s.p[s.me].cash)
 if(document.activeElement!==gc){
  gc.value=lvl&&wantTotal>0?Math.min(need,maxCash):0
 }
 let giveCash=+gc.value||0
 let giveTotal=giveItemsVal+giveCash
 let gs=$('giveSum'),ws=$('wantSum'),hint=$('tradeHint')
 if(gs)gs.textContent=`Soma Ofereço: ${money(giveItemsVal)} (itens) + ${money(giveCash)} (dinheiro) = ${money(giveTotal)}`
 if(ws)ws.textContent=`Soma Quero: ${money(wantItemsVal)} (itens) + ${money(wantCash)} (dinheiro) = ${money(wantTotal)}`
 if(hint){
  if(lvl&&wantTotal>0){
   hint.textContent=need>maxCash?`Mínimo exato da IA: ${money(minTotal)} (faltam ${money(need)} em caixa; você tem ${money(maxCash)})`:`Mínimo exato da IA: ${money(minTotal)} · dinheiro preenchido: ${money(Math.min(need,maxCash))}`
  }else if(!lvl){
   const cardBase={free:150,buy:600,block:200}
   const bSum=arr=>arr.reduce((a,k)=>a+(typeof k==='string'?(cardBase[k]||0):(s.board[k]?.cost[0]||0)),0)
   const gBase=bSum(giveItems),wBase=bSum(wantItems)
   const gTot=giveCash+gBase,wTot=wantCash+wBase
   if(wBase>0){
    const ok=gTot>=wBase&&gTot<=wBase*10
    hint.textContent=`Entre humanos · Ofereço: ${money(gTot)} · Faixa permitida: ${money(wBase)} (100%) a ${money(wBase*10)} (10×)${ok?' ✓':' — fora do limite'}`
   }else if(gBase>0){
    const ok=wTot>=gBase&&wTot<=gBase*10
    hint.textContent=`Entre humanos · Quero: ${money(wTot)} · Faixa permitida: ${money(gBase)} (100%) a ${money(gBase*10)} (10×)${ok?' ✓':' — fora do limite'}`
   }else{
    hint.textContent=''
   }
  }else{
   hint.textContent=''
  }
 }
}
function trade(){
 const targets=s.p.map((q,i)=>i!==s.me&&!q.out?i:-1).filter(i=>i>=0)
 if(!targets.length)return warn('Não há outros jogadores ativos para negociar.')
 show(`<h2>Negociar</h2><select id=to>${targets.map(i=>'<option value='+i+'>'+nameOf(i)+'</option>').join('')}</select><h3>Ofereço</h3>${options(s.me,'give')}<div id=giveSum style="font-size:13px;color:#a4f3be;margin:6px 0 10px"></div><h3>Quero receber</h3><div id=want></div><div id=wantSum style="font-size:13px;color:#a4f3be;margin:6px 0 10px"></div><p id=tradeHint style="font-size:13px;color:#ffde89;margin:8px 0 12px"></p><button onclick="play('trade',{to:+$('to').value,give:bundle('give'),want:bundle('want')});modal.close()">Enviar proposta</button>`)
 const toSel=$('to')
 const syncWant=()=>{$('want').innerHTML=options(+toSel.value,'want');autoTradeMin()}
 toSel.onchange=syncWant
 syncWant()
 modal.onchange=e=>{if(e.target!==toSel)autoTradeMin()}
 modal.oninput=autoTradeMin
 autoTradeMin()
}
setInterval(()=>{if(s&&!busy&&s.phase!=='over')play('poll')},1500)
setInterval(()=>{updateTimer();if($('clock'))$('clock').textContent=s.paused||s.phase==='over'?'':Math.max(0,Math.ceil((deadline-Date.now())/1000))+'s · turno'},250)
async function init(){
 let code=$('code').value.toUpperCase()
 if(code&&localStorage['sala'+code])return play('poll',{code})
 let last=localStorage.lastTeddy
 const resume=last&&!code&&/^[0-9A-F]{8}$/.test(last)?`<button class=alt onclick="play('poll',{code:'${last}'})">Retomar ${last}</button>` : ''
 try{let l=await rpc({a:'list',last});ranking=l.rank;if(l.resume)$('rooms').innerHTML=resume
 $('rooms').innerHTML+='<details><summary>Salas públicas ('+l.rooms.length+')</summary>'+l.rooms.map(r=>`<button onclick="$('code').value='${r.code}';enterRoom('join')">${r.code} · ${durationText(r)} · ${esc(r.players.join(', '))}</button>`).join('')+'</details><button class=alt style="width:100%" onclick="showRank()">🏆 Ranking e conquistas</button>'
 }catch(e){warn(e.message)}
}
init()

function durationText(r){return r.duration?r.duration/60+' min':r.limit?r.limit+' rodadas':'Até o fim'}
function updateTimer(){
 if(!$('timer')||!s?.duration)return
 let left=Math.max(0,s.duration-s.elapsed-(s.paused||s.phase==='over'?0:Math.floor((Date.now()-syncAt)/1000)))
 $('timer').textContent='Partida · '+String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0')
}
function portrait(d,i){fx('card');
 let q=i===undefined?null:s.p[i]
 show(`<h2>${title(d)}</h2><img class=fullDog alt="${title(d)}" src="${art(d)}">${q?`<h3>${nameOf(i)}</h3>${money(q.cash)} · ${Object.values(s.own).filter(o=>o[0]===i).length} propriedades<p>Casinha · ${q.stats?.jail||0} confinamentos<br>Aluguel perdido · ${money(q.stats?.lost||0)}</p>`:`<p>Todos os personagens começam com as mesmas condições.</p><button onclick="modal.close()">Jogar com ${title(d)}</button>`}`)
}
function badges(r){
 const purchases=Object.values(r.props).reduce((v,n)=>v+n,0)
 const winTier=r.wins<3
  ?['🥇 Dono do tabuleiro',r.wins,3,'vitórias',false,'Vença 3 partidas no total.']
  :['👑 Imperador',r.wins,10,'vitórias',false,'Vença 10 partidas no total.']
 return [
 ['🐾 Primeiros passos',r.games,1,'partida concluída',false,'Termine sua primeira partida.'],
 winTier,
 ['🗺️ Explorador',r.rounds,100,'rodadas jogadas',false,'Some 100 rodadas em partidas concluídas.'],
 ['🏘️ Colecionador',purchases,25,'aquisições',false,'Compre 25 propriedades ou transportes.'],
 ['💎 Grande fortuna',r.cash,25000,'em caixa acumulado',false,'Acumule $ 25.000 somando saldos finais.'],
 ['⏳ Veterano',r.seconds,18000,'horas de jogo',false,'Jogue por 5 horas (sem contar pausas).'],
 ['💬 Bom de papo',r.chat||0,20,'mensagens no chat',false,'Envie 20 mensagens respeitosas no chat.'],
 ['⏱️ Relógio suíço',r.cleanGames||0,3,'partidas sem advertência',false,'Conclua 3 partidas sem estourar o tempo.'],
 ['🔨 Rei do leilão',r.auctions||0,3,'leilões vencidos',false,'Arremate 3 propriedades em leilão.'],
 ['🛑 Corta-prazer',r.blocks||0,1,'compra anulada',false,'Use a carta Anular compra contra alguém.'],
 ['🦈 Tubarão dos negócios',r.steals||0,3,'compras livres usadas',false,'Tome 3 propriedades com Compra livre.'],
 ['🏗️ Construtor nato',r.builds||0,10,'casas construídas',false,'Construa 10 casas no tabuleiro.'],
 ['🏠 Inquilino da Casinha',r.jail,5,'confinamentos',true,'Vá para a Casinha 5 vezes.'],
 ['🪙 Aluguel evaporado',r.lost,1000,'em aluguéis perdidos na Casinha',true,'Perca $ 1.000 em aluguéis na Casinha.'],
 ['🔑 Morador permanente',Math.min(1,r.jail/10,r.lost/2500),1,'10 confinamentos e $ 2.500 perdidos',true,'Cumpra os dois recordes na Casinha.']]
}
function showRank(){
 show(`<h2>🏆 Ranking</h2><p class=caption>Partidas concluídas · classificação por vitórias, caixa e rodadas. Toque no nome para ver os detalhes.</p>
 ${ranking.length?`<div class=scroll><table><thead><tr><th>Jogador</th><th>Jogos</th><th>Rodadas</th><th>Vitórias</th><th>Caixa total</th><th>Perfil</th></tr></thead><tbody>${ranking.map((r,i)=>`<tr><td><button class=alt onclick="profile(${i})">${i+1}. ${esc(r.name)}</button></td><td>${r.games}</td><td>${r.rounds}</td><td>${r.wins}</td><td>${money(r.cash)}</td><td><button onclick="profile(${i})">Detalhes</button></td></tr>`).join('')}</tbody></table></div>`:'<p>A primeira partida concluída abre o ranking.</p>'}
 <p class=caption>O caixa total soma os saldos finais. Jogadores logados com Google têm o histórico unificado pelo e-mail. Estatísticas detalhadas começam nesta atualização.</p><button class=alt onclick="medals()">Ver títulos e prêmios</button>`)
 modal.className='wide'
}
function medals(r=null){
 show(`<h2>Títulos e prêmios</h2><p>As medalhas são individuais e não alteram o saldo. Veja seu progresso real entrando em <b>Ranking → Detalhes</b>.</p><div class=badges>${badgeHTML(r||{games:0,rounds:0,wins:0,cash:0,seconds:0,jail:0,lost:0,props:{}},!r)}</div><button onclick="showRank()">Voltar ao ranking</button>`);modal.className='wide'
}
function badgePct(n){
 if(!ranking?.length)return 0
 let have=ranking.filter(p=>n==='🥇 Dono do tabuleiro'?p.wins>=3:badges(p).some(b=>b[0]===n&&b[1]>=b[2])).length
 return Math.round((have/ranking.length)*100)
}
function badgeHTML(r,catalog=false){
 return badges(r).map(([n,v,target,desc,bad,tip=''])=>{
 let cur=Math.min(Math.max(0,v),target)
 let pct=badgePct(n)
 let pctTag=ranking?.length?`<span style="display:block;font-size:11px;font-weight:600;color:${pct<=25&&v>=target?'#ffe38f':'#a8bfb4'};margin-top:2px">${pct}% dos jogadores alcançaram</span>`:''
 let fmt=x=>desc.includes('horas')?(x/3600).toLocaleString('pt-BR',{maximumFractionDigits:2}):desc.startsWith('em ')?money(x):x
 if(catalog)return `<div><b>${n}</b><small style="color:#ffe38f">Meta: ${desc.startsWith('10 ')?desc:fmt(target)+' '+desc}</small><small style="color:#c8d8d0">${tip}</small>${pctTag}</div>`
 let foot=v>=target?'Conquista concluída ✓':tip
 return `<div class="${v>=target?'earned '+(bad?'odd':''):''}"><b>${n}</b><small>${desc.startsWith('10 ')?desc:fmt(cur)+' / '+fmt(target)+' '+desc}</small><progress max="${target}" value="${cur}"></progress><small style="color:${v>=target?'#ffe38f':'#c8d8d0'}">${foot}</small>${pctTag}</div>`}).join('')
}
function profile(i){
 let r=ranking[i],props=Object.entries(r.props).sort((a,b)=>b[1]-a[1]),dogs=Object.entries(r.dogs||{}).sort((a,b)=>b[1]-a[1]),earned=badges(r).filter(b=>b[1]>=b[2])
 let stats={'Jogos':r.games,'Vitórias':r.wins,'Rodadas':r.rounds,'Caixa acumulado':money(r.cash),'Maior pagamento feito':money(r.paid),'Maior recebimento':money(r.received),'Tempo jogado':Math.floor(r.seconds/3600)+'h '+Math.floor(r.seconds%3600/60)+'min '+r.seconds%60+'s','Confinamentos':r.jail,'Aluguéis perdidos':money(r.lost),'Medalhas':earned.length}
 show(`<div class=profile><img src="${art(r.dog)}"><div><h2>${esc(r.name)}</h2>${earned.map(b=>b[0]).join(' · ')||'Em busca da primeira medalha'}</div></div><div class=stats>${Object.entries(stats).map(([k,v])=>`<div><small>${k}</small><strong>${v}</strong></div>`).join('')}</div>
 <h3>Mascotes mais utilizados</h3>${dogs.length?`<div class=dog-row>${dogs.map(([k,v],idx)=>`<div class="dog-slot${idx===0?' top':''}" title="${title(k)} · ${v}×"><img src="${art(k)}" alt="${title(k)}"><span class=dog-count>${v}×</span></div>`).join('')}</div>`:'<p>Nenhum mascote registrado.</p>'}<h3>Propriedades mais conquistadas</h3>${props.map(([k,v])=>`<p>${title(k)} · ${v}×</p>`).join('')||'Nenhuma aquisição registrada.'}
 <p class=caption>Pagamentos incluem transações com o banco e jogadores. O tempo exclui pausas e períodos após a eliminação.</p><h3>Títulos e prêmios</h3><div class=badges>${badgeHTML(r)}</div><button onclick="showRank()">Voltar ao ranking</button>`)
 modal.className='wide';modal.scrollTop=0
}

function botUI(){
 if(s.me!==0||s.p.length>=s.rules.max)return ''
 const dogs=['teddy','cherry','cindy','clara','kiara','mel'].filter(d=>!s.p.some(q=>q.d===d))
 return `<div class=row><select id=botDog aria-label="Personagem da IA">${dogs.map(d=>'<option value='+d+'>'+title(d)+'</option>').join('')}</select><select id=level aria-label="Dificuldade da IA"><option value=1>IA · Fácil</option><option value=2 selected>IA · Média</option><option value=3>IA · Difícil</option></select><button onclick="play('addBot',{level:+$('level').value,dog:$('botDog')?.value||''})">Adicionar IA</button></div><small>Jogue sozinho contra a IA ou convide amigos para as vagas restantes. Cada adversário joga com as mesmas regras.</small>`
}
let ac,master,shownList
const level=$('fxLevel'),mute=$('muteFx')
level.value=localStorage.teddyFxVolume||'.42'
function soundSettings(){
 const off=localStorage.teddyFxOff==='1'
 mute.textContent=off?'Efeitos desligados':'Efeitos ligados'
 mute.setAttribute('aria-pressed',String(!off))
 if(master)master.gain.setTargetAtTime(off?0:+level.value,ac.currentTime,.012)
}
function unlock(){
 try{
 if(!ac){ac=new (window.AudioContext||window.webkitAudioContext)();master=ac.createGain();master.connect(ac.destination);soundSettings()}
 if(ac.state==='suspended')ac.resume().catch(()=>{})
 const b=ac.createBuffer(1,1,ac.sampleRate),s=ac.createBufferSource();s.buffer=b;s.connect(ac.destination);s.start(0)
 }catch{}
 return ac?ac.resume():Promise.resolve()
}
document.addEventListener('pointerdown',unlock,true)
document.addEventListener('keydown',unlock,true)
soundSettings()
level.oninput=()=>{localStorage.teddyFxVolume=level.value;localStorage.teddyFxOff='0';soundSettings()}
mute.onclick=()=>{localStorage.teddyFxOff=localStorage.teddyFxOff==='1'?'0':'1';soundSettings();fx('step')}
$('testFx').onclick=()=>{Promise.resolve(unlock()).then(()=>{if(!master)return warn('Áudio indisponível neste navegador.');if(localStorage.teddyFxOff==='1'||+level.value===0)return warn('Ative os efeitos e aumente o volume.');fx('dice')})}
function fx(kind,delay=0,count=1){
 if(!master||localStorage.teddyFxOff==='1'||document.hidden)return
 const start=ac.currentTime+delay
 function hit(at,hz,len,vol,noise=false,end=hz){
 let when=start+at,src,gain=ac.createGain()
 if(noise){
 const buffer=ac.createBuffer(1,Math.ceil(ac.sampleRate*len),ac.sampleRate),data=buffer.getChannelData(0)
 for(let i=0;i<data.length;i++)data[i]=Math.random()*2-1
 src=ac.createBufferSource();src.buffer=buffer
 const filter=ac.createBiquadFilter();filter.type='bandpass';filter.frequency.setValueAtTime(hz,when);filter.frequency.exponentialRampToValueAtTime(end,when+len)
 src.connect(filter);filter.connect(gain)
 }else{
 src=ac.createOscillator();src.frequency.setValueAtTime(hz,when);src.frequency.exponentialRampToValueAtTime(end,when+len);src.connect(gain)
 }
 gain.gain.setValueAtTime(.0001,when);gain.gain.linearRampToValueAtTime(vol,when+.003);gain.gain.exponentialRampToValueAtTime(.0001,when+len)
 gain.connect(master);src.start(when);src.stop(when+len+.005)
 }
 if(kind==='dice')for(let i=0;i<11;i++){let t=.023*i+.002*i*i+Math.random()*.009;hit(t,1700+Math.random()*2400,.048,.46,true);hit(t,430+Math.random()*410,.038,.18,false,210)}
 if(kind==='card'){hit(0,1200,.24,.56,true,6400);hit(.08,5600,.17,.32,true,800);hit(.16,620,.055,.12,false,150)}
 if(kind==='step')for(let i=0;i<Math.min(count,12);i++){hit(i*.053,350,.061,.25,false,120);hit(i*.053,1200,.04,.17,true)}
 if(kind==='coins')for(let i=0;i<3;i++){let f=1710+Math.random()*330;hit(.064*i,f,.19,.15);hit(.064*i,2.38*f,.09,.06);hit(.064*i,4200,.035,.25,true)}
 if(kind==='door'){hit(0,155,.34,.5,false,44);hit(.035,480,.22,.5,true);hit(.15,3100,.1,.34,true)}
 if(kind==='build'){hit(0,230,.12,.4,false,98);hit(.14,185,.14,.36,false,76)}
 if(kind==='turn')hit(0,660,.16,.17,false,930)
 if(kind==='over')for(let i=0;i<40;i++)hit(i*.032,800+Math.random()*1300,.12,.24,true)
}
function gameSounds(old,n){
 if(!old||old.code!==n.code||old.v===n.v||n.paused)return
 const i=old.turn,q=n.p[i],prev=old.p[i]
 if(!q||!prev)return
 if(n.phase==='over')return fx('over')
 if(old.phase==='lobby'){if(n.phase!=='lobby')fx('dice');else fx('step');return}
 const rolled=(old.phase==='roll'&&!['roll','lobby'].includes(n.phase))||(old.phase==='jail'&&n.phase!=='jail'&&prev.free===q.free)
 if(rolled)fx('dice')
 const move=(q.x-prev.x+n.board.length)%n.board.length
 if(move)fx('step',rolled?.4:0,Math.min(move,n.board.length-move))
 let at=rolled?.46+Math.min(move,n.board.length-move,12)*.053:.03
 if(!prev.jail&&q.jail)fx('door',at)
 else if(rolled&&(!n.board.some(b=>b.name===n.card)||n.phase==='offer'))fx('card',at)
 if(Object.keys(n.own).some(k=>n.own[k][1]>(old.own[k]?.[1]||0)))fx('build',at)
 else if(n.p.some((u,j)=>u.cash!==old.p[j]?.cash))fx('coins',at+.11)
 if(n.turn!==old.turn&&n.turn===n.me)fx('turn',at+.18)
}
function listId(raw){
 let v=raw.trim()
 
 try{
 const url=new URL(/^https?:\/\//i.test(v)?v:'https://'+v)
 if(!['http:','https:'].includes(url.protocol)||!/(^|\.)youtube\.com$|^youtu\.be$/i.test(url.hostname))return ''
 const id=url.searchParams.get('list')||''
 return /^[A-Za-z0-9_-]{10,100}$/.test(id)?id:''
 }catch{return ''}
}
function closeYT(){window.disposeRoomYT?.();$('ytFrame').replaceChildren();$('ytBox').hidden=true;$('ytLoad').hidden=!shownList}
function playlistUI(n){
 const id=n.playlist||'',host=n.me===(n.host??0)
 $('ytToggle').hidden=!host&&!id
 $('ytForm').hidden=!host
 if(shownList===id)return
 shownList=id;closeYT()
 $('ytToggle').textContent=id?'♫ Playlist disponível':'♫ Playlist do YouTube'
 $('ytRemove').hidden=!id
 $('ytStatus').textContent=id?'Playlist compartilhada. Carregue o player e pressione ▶ para ouvir neste dispositivo. Cada jogador controla sua reprodução.':'Nenhuma playlist compartilhada.'
 $('ytLink').value=id?'https://www.youtube.com/playlist?list='+id:''
 $('ytOpen').href=$('ytLink').value
 $('ytPanel').hidden=true;if(id){$('ytBox').hidden=false;$('ytLoad').hidden=true;if(window.__mountTeddyYT)window.__mountTeddyYT(id)}
 else if(!host)$('ytPanel').hidden=true
}
$('ytToggle').onclick=e=>{e.stopPropagation();const p=$('ytPanel');p.hidden=!p.hidden;if(!p.hidden){$('ytLoad').hidden=!shownList;}}
document.addEventListener('click',e=>{const p=$('ytPanel'),t=$('ytToggle');if(p&&!p.hidden&&!p.contains(e.target)&&(!t||!t.contains(e.target)))p.hidden=true})
document.addEventListener('keydown',e=>{if(e.key==='Escape'){const p=$('ytPanel');if(p&&!p.hidden)p.hidden=true}})
$('ytForm').onsubmit=e=>{e.preventDefault();const id=listId($('ytLink').value);if(!id)return warn('Cole um link do YouTube com list=.');$('ytPanel').hidden=true;shownList=id;$('ytOpen').href='https://www.youtube.com/playlist?list='+id;$('ytBox').hidden=false;$('ytLoad').hidden=true;if(window.__mountTeddyYT)window.__mountTeddyYT(id);play('playlist',{playlist:id})}
$('ytRemove').onclick=()=>play('playlist',{playlist:''})
$('ytLoad').onclick=()=>{
 if(!shownList)return; $('ytPanel').hidden=true
 $('ytBox').hidden=false
 $('ytLoad').hidden=true
 if(window.__mountTeddyYT)window.__mountTeddyYT(shownList)
}
$('ytStop').onclick=closeYT


const setPalette={verde:['#226345','#fff'],roxo:['#68387e','#fff'],turquesa:['#087980','#fff'],vinho:['#8b2148','#fff'],amarelo:['#ffe05a','#382900'],azul:['#2464a3','#fff'],laranja:['#b34514','#fff'],ouro:['#e7a83a','#342302'],rosa:['#f1adbd','#471729'],vermelho:['#ad2127','#fff'],marinho:['#172f57','#fff'],'-':['#424846','#fff3d3']}
function estateTag(k,kind,id=''){
 const b=s.board[k],group=b.group,[bg,fg]=setPalette[group]||setPalette['-'],houses=s.own[k]?.[1]||0
 const label=title(b.name)+(houses?' · '+houses+' ⌂':'')
 const tag=kind==='button'?' onclick="inspect('+k+')"':''
 const box=kind==='label'?'<input type="checkbox" name="'+id+'" value="'+k+'">':''
 return '<'+kind+' class="estate" style="--bg:'+bg+';--fg:'+fg+'" title="'+(group==='-'?'Transporte':title(group))+' · '+money(b.cost[0])+'"'+tag+'>'+box+label+'</'+kind+'>'
}
function estates(i,id=''){
 let html=''
 for(const group of Object.keys(setPalette)){
 const all=s.board.map((b,k)=>b.group===group&&b.cost.length?k:-1).filter(k=>k>=0)
 const mine=all.filter(k=>s.own[k]?.[0]===Number(i)&&(!id||!(s.own[k]?.[1]>0)))
 if(!mine.length)continue
 const done=group!=='-'&&mine.length===all.length
 const meta=(group==='-'?'Transportes':title(group))+' '+mine.length+'/'+all.length+(done?' ✓':'')
 html+='<div class="setRow">'+mine.map(k=>estateTag(k,id?'label':'button',id)).join('')+'<small class="'+(done?'done':'')+'">'+meta+'</small></div>'
 }
 return html
}

function leaveControl(){
 const existing=$('leaveRoom');if(existing)existing.remove()
 if(s.phase==='over')return
 const lobby=s.phase==='lobby',btn=document.createElement('button')
 btn.id='leaveRoom';btn.className='alt';btn.textContent=lobby?'Sair da sala':'Desistir'
 btn.onclick=()=>show('<h2>'+(lobby?'Sair da sala?':'Desistir da partida?')+'</h2><p>'+(lobby?'Sua vaga ficará livre.':'Você sairá da partida sem poder voltar. Seus estados e transportes ficarão disponíveis para compra, as construções serão removidas e as cartas especiais voltarão ao baralho.')+'</p><div class=row><button onclick="modal.close()">Cancelar</button><button class=quitConfirm onclick="modal.close();play(&quot;withdraw&quot;)">'+(lobby?'Confirmar saída':'Confirmar desistência')+'</button></div>')
 document.querySelector(lobby?'#game .banner .row:last-of-type':'#game header').append(btn)
}

function startTreatRain(){
 let box=document.querySelector('.treat-rain')
 if(box)box.remove()
 box=document.createElement('div')
 box.className='treat-rain'
 const items=['🦴','🐾','🎾','🍪','🥓','🥩','💛','🏆','✨','🎉']
 for(let i=0;i<55;i++){
  const el=document.createElement('span')
  el.className='treat-drop'
  el.textContent=items[i%items.length]
  el.style.left=(Math.random()*100)+'vw'
  el.style.fontSize=(22+Math.floor(Math.random()*22))+'px'
  el.style.animationDuration=(2.8+Math.random()*2.6).toFixed(2)+'s'
  el.style.animationDelay=(Math.random()*1.4).toFixed(2)+'s'
  box.appendChild(el)
 }
 document.body.appendChild(box)
 setTimeout(()=>box.remove(),6500)
}

let boardZoom=false
function toggleBoardZoom(){
 boardZoom=!boardZoom
 applyBoardZoom()
 const b=$('zoomBtn');if(b)b.textContent=boardZoom?'🔭 Visão geral':'🔍 Zoom no tabuleiro'
}
function applyBoardZoom(){
 const board=$('board');if(!board||!s?.p)return
 if(!boardZoom){board.style.transform='';board.style.transformOrigin='50% 50%';return}
 const q=s.p[s.turn]??s.p[s.me];if(!q)return
 const [gx,gy]=pos(q.x),cells=s.board.length===48?13:11
 const px=Math.max(0,Math.min(100,((gx+0.5)/cells)*100))
 const py=Math.max(0,Math.min(100,((gy+0.5)/cells)*100))
 const scale=window.innerWidth<720?2.1:1.55
 board.style.transformOrigin=px+'% '+py+'%'
 board.style.transform='scale('+scale+')'
}

let activePane='play',lastLogLen=0,lastChatLen=0,unreadLog=0,unreadChat=0
function setPane(p){
 activePane=activePane===p&&p!=='play'?'play':p
 if(activePane==='log')unreadLog=0
 if(activePane==='chat')unreadChat=0
 updateDockUI()
}
function updateDockUI(){
 const dock=$('gameDock')
 if(!dock||!s||s.phase==='lobby')return
 const logBox=$('log')?.parentElement,chatBox=document.querySelector('#game .chat')||$('chat')?.parentElement,playersBox=$('players')?.parentElement
 const mobile=window.innerWidth<960
 [playersBox,logBox,chatBox].forEach(el=>{
  if(!el)return
  if(!mobile){el.classList.remove('mobile-drawer','hidden-pane');return}
  el.classList.add('mobile-drawer')
  const show=(el===playersBox&&activePane==='players')||(el===logBox&&activePane==='log')||(el===chatBox&&activePane==='chat')
  el.classList.toggle('hidden-pane',!show)
 })
 dock.querySelectorAll('button').forEach(b=>b.classList.toggle('active',b.dataset.pane===activePane))
 const bl=$('badgeLog'),bc=$('badgeChat')
 if(bl){bl.textContent=unreadLog>9?'9+':unreadLog;bl.classList.toggle('show',unreadLog>0)}
 if(bc){bc.textContent=unreadChat>9?'9+':unreadChat;bc.classList.toggle('show',unreadChat>0)}
}
function ensureDock(){
 if(!s||s.phase==='lobby'||$('gameDock'))return
 const d=document.createElement('nav');d.id='gameDock'
 d.innerHTML=`
  <button data-pane="play" class="active" onclick="setPane('play')"><span>🎲</span>Jogada</button>
  <button data-pane="players" onclick="setPane('players')"><span>👥</span>Jogadores</button>
  <button data-pane="log" onclick="setPane('log')"><span id="badgeLog" class="dock-badge"></span><span>📜</span>Histórico</button>
  <button data-pane="chat" onclick="setPane('chat')"><span id="badgeChat" class="dock-badge"></span><span>💬</span>Chat</button>`
 document.body.appendChild(d)
 lastLogLen=s.log?.length||0
 lastChatLen=s.chat?.length||0
 updateDockUI()
}
function trackUnread(){
 if(!s||s.phase==='lobby')return
 const ll=s.log?.length||0,cl=s.chat?.length||0
 if(ll>lastLogLen&&activePane!=='log')unreadLog+=ll-lastLogLen
 if(cl>lastChatLen&&activePane!=='chat')unreadChat+=cl-lastChatLen
 lastLogLen=ll;lastChatLen=cl
 ensureDock();updateDockUI()
}
window.addEventListener('resize',updateDockUI);

/* === Etapa 1: Botões de áudio fixos ao lado de Desistir === */
(function () {
  function syncAudioHeader() {
    if (!document.querySelector("#game .board")) return;
    const h = document.querySelector('#game header');
    const sb = document.getElementById('soundbar');
    if (!h || !sb) return;
    sb.classList.remove('drawer-closed');
    sb.hidden = false;
    if (sb.parentElement !== h) h.appendChild(sb);
  }
  setInterval(syncAudioHeader, 400);
})();

/* === Atualiza cor do botão Efeitos (verde = ligado, cinza = desligado) === */
(function () {
  function syncFxColor() {
    const b = document.getElementById('muteFx');
    if (!b) return;
    const isOff = /deslig|mudo|off/i.test(b.textContent);
    b.classList.toggle('fx-off', isOff);
    b.classList.toggle('fx-on', !isOff);
  }
  setInterval(syncFxColor, 250);
  document.addEventListener('click', (e) => {
    if (e.target && e.target.id === 'muteFx') setTimeout(syncFxColor, 30);
  });
})();

/* === YouTube IFrame API única e estável === */
(function () {
  let ytPlayer = null;
  let ytReady = false;
  let activeList = null;
 let retryYT,skipYT,attemptsYT=0;
 window.disposeRoomYT=()=>{
  clearTimeout(retryYT);clearTimeout(skipYT);attemptsYT=0;
  const old=ytPlayer;ytPlayer=null;ytReady=false;activeList=null;
  try{old?.destroy()}catch{}
 };
 const nativeYT=document.createElement('button');
 nativeYT.type='button';nativeYT.className='alt';nativeYT.textContent='Usar player padrão do YouTube';
 nativeYT.style.cssText='width:100%;margin:8px 0;white-space:normal';
 document.getElementById('ytFrame').after(nativeYT);
 nativeYT.onclick=()=>{
  if(!shownList)return;
  window.disposeRoomYT();
  const frame=document.createElement('iframe');
  frame.title='Playlist da sala';frame.allowFullscreen=true;
  frame.referrerPolicy='strict-origin-when-cross-origin';frame.allow='encrypted-media; picture-in-picture; fullscreen';
  frame.src='https://www.youtube.com/embed/videoseries?playsinline=1&controls=1&list='+encodeURIComponent(shownList);
  document.getElementById('ytFrame').replaceChildren(frame);
  document.getElementById('ytCtrlBar').style.setProperty('display','none','important');
  document.getElementById('ytTrackTitle').textContent='Toque no vídeo para iniciar ou escolha outra faixa na lista.';
  nativeYT.hidden=true;
 };

  function loadApi() {
    if (window.YT && window.YT.Player) return;
    if (document.getElementById('yt-iframe-api')) return;
    const s = document.createElement('script');
    s.id = 'yt-iframe-api';
    s.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(s);
  }

  function ensureControls() {
    const box = document.getElementById('ytBox');
    if (!box || document.getElementById('ytCtrlBar')) return;

    const title = document.createElement('div');
    title.id = 'ytTrackTitle';
    title.textContent = '♪ Aguardando playlist...';

    const bar = document.createElement('div');
    bar.id = 'ytCtrlBar';
    bar.innerHTML = `
      <button type="button" class="alt" id="ytPrev" title="Anterior">⏮</button>
      <button type="button" id="ytPlayPause" title="Tocar / Pausar">▶</button>
      <button type="button" class="alt" id="ytNext" title="Próxima">⏭</button>
    `;

    const frame = document.getElementById('ytFrame');
    if (frame) {
      box.insertBefore(title, frame);
      box.insertBefore(bar, frame);
    } else {
      box.prepend(bar);
      box.prepend(title);
    }

    document.getElementById('ytPrev').onclick = () => {
      if (ytPlayer && typeof ytPlayer.previousVideo === 'function') ytPlayer.previousVideo();
    };
    document.getElementById('ytNext').onclick = () => {
      if (ytPlayer && typeof ytPlayer.nextVideo === 'function') ytPlayer.nextVideo();
    };
    document.getElementById('ytPlayPause').onclick = () => {
      if (!ytPlayer || typeof ytPlayer.getPlayerState !== 'function') return;
      if (ytPlayer.getPlayerState() === 1) ytPlayer.pauseVideo();
      else ytPlayer.playVideo();
    };
  }

  function updateTitle() {
    if (!ytPlayer || !ytReady || typeof ytPlayer.getVideoData !== 'function') return;
    const el = document.getElementById('ytTrackTitle');
    const btn = document.getElementById('ytPlayPause');
    try {
      const d = ytPlayer.getVideoData();
      if (el && d && d.title && ytPlayer.getPlayerState()===1) el.textContent = '♪ ' + d.title;
      if (btn && typeof ytPlayer.getPlayerState === 'function') {
        btn.textContent = ytPlayer.getPlayerState() === 1 ? '⏸' : '▶';
      }
    } catch (e) {}
  }

  window.__mountTeddyYT = function (listId) {
    if (!listId) return;
    ensureControls();
    clearTimeout(retryYT);
    nativeYT.hidden=false;
    document.getElementById('ytCtrlBar').style.removeProperty('display');
    loadApi();
    if (!window.YT || !window.YT.Player) {
      if(++attemptsYT>25){attemptsYT=0;nativeYT.click();return}
      retryYT=setTimeout(() => window.__mountTeddyYT(listId), 300);
      return;
    }
    const frameBox = document.getElementById('ytFrame');
    if (!frameBox) return;

    if (ytPlayer && ytReady && activeList === listId && frameBox.contains(ytPlayer.getIframe())) {
      try { ytPlayer.playVideo(); } catch (e) {}
      updateTitle();
      return;
    }

    window.disposeRoomYT();
    document.getElementById('ytTrackTitle').textContent='Carregando playlist…';
    activeList = listId;
    ytReady = false;
    frameBox.innerHTML = '<div id="ytApiPlayer"></div>';
    const target = document.getElementById('ytApiPlayer');
    if (!target || !document.body.contains(target)) return;

    let skipped=0;
    ytPlayer = new YT.Player(target, {
      height: '180',
      width: '310',
      playerVars: {
        listType: 'playlist',
        list: listId,
        enablejsapi: 1,
        origin: window.location.origin,
        autoplay: 1,
        controls: 1,
        playsinline: 1,
        rel: 0
      },
      events: {
        onReady: (e) => {
          ytReady = true;
          updateTitle();
          try { e.target.playVideo(); } catch (err) {}
        },
        onStateChange: e=>{if(e.target!==ytPlayer)return;if(e.data===1){clearTimeout(skipYT);skipped=0}updateTitle()},
        onAutoplayBlocked: ()=>{const label=document.getElementById('ytTrackTitle');if(label)label.textContent='Toque em ▶ no vídeo para iniciar.'},
        onError: (e) => {
          if(e.target!==ytPlayer)return;
        clearTimeout(skipYT);
        const el=document.getElementById('ytTrackTitle'),p=e.target;
        const msg={2:'Link inválido',5:'Erro de reprodução',100:'Vídeo privado ou removido',101:'Reprodução externa desativada',150:'Reprodução externa desativada',153:'YouTube não reconheceu a origem do player'}[e.data]||'Falha no YouTube';
        const list=p.getPlaylist?.()||[],i=p.getPlaylistIndex?.()??-1;
        el.textContent=msg+' ('+e.data+'). ';
        if(![100,101,150].includes(e.data)||i<0||i+1>=list.length||++skipped>10){el.textContent+='Tente o player padrão ou abra no YouTube.';return}
        el.textContent+='Tentando a faixa '+(i+2)+' de '+list.length+'…';
        skipYT=setTimeout(()=>{if(p===ytPlayer&&p.getPlaylistIndex()===i&&p.getPlayerState()!==1){el.textContent='Faixa '+(i+2)+' · toque em ▶ se necessário.';p.playVideoAt(i+1)}},900);
        }
      }
    });
  };

  setInterval(updateTitle, 1000);
})();

window.__leftTab=window.__leftTab||'hist'
window.__assetTab=window.__assetTab||'all'
function applyLeftTab(){
 const t=window.__leftTab||'hist'
 const ph=$('paneHist'),pc=$('paneChat')
 if(ph)ph.hidden=t!=='hist'
 if(pc)pc.hidden=t!=='chat'
 document.querySelectorAll('#leftTabs button').forEach(b=>b.classList.toggle('active',b.dataset.tab===t))
}
function setLeftTab(t){window.__leftTab=t;applyLeftTab()}
function setAssetTab(t){window.__assetTab=t;if(s)renderMyAssets(s.me)}
function renderMyAssets(i){
 const box=$('assets'),tabs=$('assetTabs'),q=s.p[i]
 if(!box||!tabs||!q)return
 const cardCount=(q.free||0)+(q.buy||0)+(q.block||0)
 const groups=[]
 for(const group of Object.keys(setPalette)){
  const all=s.board.map((b,k)=>b.group===group&&b.cost.length?k:-1).filter(k=>k>=0)
  const mine=all.filter(k=>s.own[k]?.[0]===i)
  if(mine.length)groups.push({group,mine,total:all.length,done:group!=='-'&&mine.length===all.length})
 }
 const valid=new Set(['all','cards',...groups.map(g=>g.group)])
 if(!valid.has(window.__assetTab))window.__assetTab='all'
 const cur=window.__assetTab
 const totalProps=groups.reduce((a,g)=>a+g.mine.length,0)
 let th=`<button type="button" class="${cur==='all'?'active':''}" onclick="setAssetTab('all')">Tudo (${totalProps+cardCount})</button>`
 th+=`<button type="button" class="${cur==='cards'?'active':''}" onclick="setAssetTab('cards')">Cartas (${cardCount})</button>`
 for(const g of groups){
  const label=g.group==='-'?'Transportes':title(g.group)
  const [bg]=setPalette[g.group]||setPalette['-']
  th+=`<button type="button" class="${cur===g.group?'active':''}" onclick="setAssetTab('${g.group}')"><span class="td-dot" style="background:${bg}"></span>${label} ${g.mine.length}/${g.total}${g.done?' ✓':''}</button>`
 }
 tabs.innerHTML=th
 const cardItems=[
  ['Saída livre',q.free||0,'#2d5a4c','#fff'],
  ['Compra livre',q.buy||0,'#1f4e79','#fff'],
  ['Anular compra',q.block||0,'#7a2e2e','#fff']
 ].map(([lbl,n,bg,fg])=>`<span class="estate td-card-pill" style="--bg:${bg};--fg:${fg};opacity:${n?1:.45}">${lbl}: <b>${n}</b></span>`).join('')
 const cardsBlock=`<div class="setRow">${cardItems}</div>`
 let body=''
 if(cur==='all'){
  body=cardsBlock+estates(i)
  if(!groups.length)body+='<small class="td-empty">Você ainda não possui propriedades.</small>'
 }else if(cur==='cards'){
  body=cardsBlock
 }else{
  const g=groups.find(x=>x.group===cur)
  if(g){
   const meta=(g.group==='-'?'Transportes':title(g.group))+' '+g.mine.length+'/'+g.total+(g.done?' ✓':'')
   body='<div class="setRow">'+g.mine.map(k=>estateTag(k,'button')).join('')+'<small class="'+(g.done?'done':'')+'">'+meta+'</small></div>'
  }
 }
 box.innerHTML=body
}

const TD_PIPS={1:[[50,50]],2:[[26,26],[74,74]],3:[[26,26],[50,50],[74,74]],4:[[26,26],[74,26],[26,74],[74,74]],5:[[26,26],[74,26],[50,50],[26,74],[74,74]],6:[[26,24],[74,24],[26,50],[74,50],[26,76],[74,76]]}
function tdDieSvg(v){
 const n=Math.min(6,Math.max(1,Number(v)||1)),c=n===1?'#b22222':'#261a10',r=n===1?11:8.5
 return `<svg viewBox="0 0 100 100" aria-hidden="true">${TD_PIPS[n].map(([x,y])=>`<circle cx="${x}" cy="${y}" r="${r}" fill="${c}"/>`).join('')}</svg>`
}
function animateTdDice(targets,dur=600){
 if(window.__tdDiceRaf)cancelAnimationFrame(window.__tdDiceRaf)
 const els=targets.map((_,i)=>$('tdDie'+i)),shs=targets.map((_,i)=>$('tdShadow'+i))
 if(els.some(e=>!e))return
 const reduced=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches
 const isDouble=targets.length===2&&targets[0]===targets[1]
 if(reduced){
  els.forEach((e,i)=>{e.innerHTML=tdDieSvg(targets[i]);e.classList.toggle('is-double',isDouble)})
  return
 }
 const t0=performance.now()
 let last=targets.map((_,i)=>0),shown=targets.map(()=>1+Math.floor(Math.random()*6))
 const rnd=ex=>{let v=1+Math.floor(Math.random()*6);return v===ex?(v%6)+1:v}
 function step(now){
  const elapsed=now-t0,p=Math.min(1,elapsed/dur),ease=1-Math.pow(1-p,3)
  els.forEach((el,i)=>{
   const interval=40+Math.pow(p,2)*175+(i*6)
   if(p<0.92&&elapsed-last[i]>=interval){shown[i]=rnd(shown[i]);el.innerHTML=tdDieSvg(shown[i]);last[i]=elapsed}
   const bounce=Math.abs(Math.sin(p*Math.PI*3+i*0.6))*(1-p)*22
   const rot=(i%2?-1:1)*ease*720*(1-p*0.02)
   const pop=p>0.88?1+Math.sin(((p-0.88)/0.12)*Math.PI)*0.14:1
   el.style.transform=`translateY(${(-bounce).toFixed(1)}px) rotate(${rot.toFixed(1)}deg) scale(${pop.toFixed(3)})`
   if(shs[i]){shs[i].style.transform=`scale(${(1-bounce/58).toFixed(2)})`;shs[i].style.opacity=`${(0.42-bounce/100).toFixed(2)}`}
  })
  if(p<1){window.__tdDiceRaf=requestAnimationFrame(step)}
  else{
   window.__tdDiceRaf=0
   els.forEach((el,i)=>{
    el.innerHTML=tdDieSvg(targets[i])
    el.style.transform='none'
    el.classList.toggle('is-double',isDouble)
    if(shs[i]){shs[i].style.transform='scale(1)';shs[i].style.opacity='0.35'}
   })
  }
 }
 window.__tdDiceRaf=requestAnimationFrame(step)
}

;(()=>{const nav=document.createElement("nav");nav.id="tdJump";nav.setAttribute("aria-label","Atalhos da partida");["Tabuleiro","Posses","Histórico","Mensagens"].forEach((label,i)=>{const btn=document.createElement("button");btn.type="button";btn.className="alt";btn.textContent=label;btn.onclick=()=>{const game=document.querySelector("#game");if(i>=2)game.querySelectorAll("#leftTabs button")[i-2]?.click();const target=game.querySelector(["#board",".td-assets-box",".td-feed",".td-feed"][i]);if(target){target.scrollIntoView({block:i===0?"start":"center"});nav.querySelectorAll("button").forEach(b=>b.setAttribute("aria-pressed",String(b===btn)))}};nav.append(btn)});document.body.append(nav)})();

;(()=>{
 const seen=new Map();
 function refresh(){
  const log=document.getElementById('chatlog');
  if(!log||!s?.code||!s.p)return;
  const key='td-read:'+s.code+':'+s.me;
  const received=s.p.reduce((n,p,i)=>n+(i===s.me?0:Number(p.stats?.chat||0)),0);
  let last=seen.get(key)||0;
  try{last=Math.max(last,Number(localStorage.getItem(key))||0)}catch{}
  const r=log.getBoundingClientRect();
  const reading=!document.hidden&&r.height>0&&r.bottom>0&&r.bottom<=innerHeight-5&&log.scrollHeight-log.scrollTop-log.clientHeight<5&&!document.querySelector('dialog[open]');
  if(reading&&last!==received){last=received;seen.set(key,last);try{localStorage.setItem(key,String(last))}catch{}}
  const count=Math.min(35,Math.max(0,received-last));
  for(const btn of document.querySelectorAll('#tdJump button:last-child,#leftTabs button[data-tab="chat"]')){
   const label=btn.closest('#tdJump')?'Mensagens':'Conversa';
   if(count)btn.dataset.unread=count===35?'35+':String(count);else delete btn.dataset.unread;
   btn.setAttribute('aria-label',count?label+', '+count+' não lidas':label);
  }
 }
 setInterval(refresh,500);
})();

function showAssets(a){
 if(!a)return;
 let box=document.getElementById('tdWealth');
 if(!box){box=document.createElement('section');box.id='tdWealth';box.setAttribute('aria-label','Meu patrimônio');document.querySelector('#game header').after(box)}
 const rows=[['Meu saldo',a.cash],['Propriedades e casas',a.properties],['Cartas especiais ('+a.count+')',a.cards],['Patrimônio total',a.total]];
 const html=rows.map(([label,value])=>'<div>'+label+'<strong>$ '+Number(value).toLocaleString('pt-BR')+'</strong></div>').join('');
 if(box.innerHTML!==html)box.innerHTML=html;
 box.firstElementChild.lastElementChild.style.color=a.cash<0?'#ff9c90':'';
}

function purchaseButton(q){
 const price=s.board[q.x].cost?.[0]||0,missing=price-q.cash;
 if(missing<=0)return btn('buy','Comprar · '+money(price));
 return '<button disabled style="opacity:.52;cursor:not-allowed">Comprar · '+money(price)+'</button><button onclick="completeBalance()">Completar saldo · faltam '+money(missing)+'</button>';
}
function completeBalance(){
 const q=s.p[s.me],price=s.board[q.x].cost[0],v=s.v;
 const dlg=document.createElement('dialog');dlg.style.cssText='width:min(92vw,420px);max-height:80dvh;overflow:auto;background:#07352d;color:#fff2cd;border:1px solid #c8a459;border-radius:16px;padding:16px;box-sizing:border-box';
 dlg.innerHTML='<h3>Completar saldo</h3><p>Saldo '+money(q.cash)+' · Faltam '+money(price-q.cash)+'</p><p>O banco paga metade do valor. Escolha um item para vender.</p>';
 const add=(k,label,value)=>{
  let el=document.createElement('button');el.className='alt';el.style.cssText='width:100%;margin:4px 0;white-space:normal';el.textContent=label+' · +'+money(value);
  el.onclick=()=>{
   if(s.v!==v){dlg.close();alert('A partida mudou. Confira a oferta novamente.');return}
   if(!confirm('Vender '+label+' por '+money(value)+'? Novo saldo '+money(q.cash+value)+'. A compra será feita separadamente.'))return;
   dlg.close();play('fundOffer',{k});
  };dlg.append(el);
 };
 for(const [k,key,label,value] of [[-1,'free','Saída Livre',100],[-2,'buy','Compra Livre',300],[-3,'block','Anular Compra',200]])if(q[key]>0)add(k,label,value);
 for(const [k,item] of Object.entries(s.own))if(item?.[0]===s.me){
  const b=s.board[k],house=item[1]>0;
  add(Number(k),(house?'1 casa em ':'')+b.name.replaceAll('_',' '),Math.floor(b.cost[house?2:0]/2));
 }
 if(!dlg.querySelector('button'))dlg.insertAdjacentHTML('beforeend','<p>Você não tem bens para vender.</p>');
 const close=document.createElement('button');close.textContent='Voltar';close.style.cssText='width:100%;margin-top:12px';close.onclick=()=>dlg.close();dlg.append(close);dlg.onclose=()=>dlg.remove();document.body.append(dlg);dlg.showModal();
}
