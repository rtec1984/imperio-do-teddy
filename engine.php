<?php
function check($ok,$msg='Ação indisponível.'){if(!$ok)throw new Exception($msg);}
function note(&$s,$text){array_unshift($s['log'],$text);$s['log']=array_slice($s['log'],0,60);}
function roll(&$s){$s['dice']=[random_int(1,6),random_int(1,6)];return array_sum($s['dice']);}
function groupOwned($s,$i,$k){
 $target=$s['board'][$k];
 $isRide=count($target['cost'])===1;
 foreach($s['board'] as $j=>$b){
  if($isRide){if(count($b['cost'])===1&&($s['own'][$j][0]??-1)!==$i)return false;}
  else{if($b['group']===$target['group']&&$b['group']!=='-'&&($s['own'][$j][0]??-1)!==$i)return false;}
 }
 return true;
}
const SPECIAL_PRICES=['free'=>200,'buy'=>600,'block'=>400];
function playerAssets($s,$i){
 $p=$s['p'][$i];$properties=0;$cards=0;$count=0;
 foreach($s['own'] as $k=>[$j,$h])if($j===$i){
  $c=$s['board'][$k]['cost'];$properties+=$c[0]+$h*($c[2]??0);
 }
 foreach(SPECIAL_PRICES as $key=>$price){
  $qty=(int)($p[$key]??0);$cards+=$qty*$price;$count+=$qty;
 }
 $cash=$p['cash'];$total=$cash+$properties+$cards;
 return compact('cash','properties','cards','count','total');
}
function score($s,$i){return playerAssets($s,$i)['total'];}

function startTurn(&$s){
 $s['phase']=$s['p'][$s['turn']]['jail']?'jail':'roll';$s['until']=time()+$s['rules']['seconds'];$s['double']=0;$s['extra']=false;$s['credit']=-1;
}
function advance(&$s){
 $s['trade']=null;
 if($s['extra']&&!$s['p'][$s['turn']]['out']){$s['phase']='roll';$s['extra']=false;$s['until']=time()+$s['rules']['seconds'];return;}
 do{
 $s['idx']++;if($s['idx']>=count($s['order'])){$s['idx']=0;$s['round']++;}
 $s['turn']=$s['order'][$s['idx']];
 }while($s['p'][$s['turn']]['out']);
 if(count(array_filter($s['p'],fn($q)=>!$q['out']))<2||($s['limit']&&$s['round']>$s['limit'])){
 $s['phase']='over';if($s['limit'])$s['round']=min($s['round'],$s['limit']);
 foreach($s['p'] as $i=>$q)if(!$q['out'])$s['scores'][$i]=score($s,$i);
 arsort($s['scores']);note($s,'Fim da partida!');return;
 }
 startTurn($s);
}
function debt(&$s,$amount,$to=-1){
 $q=&$s['p'][$s['turn']];$paid=min($q['cash'],$amount);$q['cash']-=$amount;transferStat($s,$s['turn'],$to,$paid);$s['instalment']=$paid;
 if($to>=0)$s['p'][$to]['cash']+=$paid;
 if($q['cash']<0){$s['credit']=$to;$s['restore']=$s['phase'];$s['phase']='debt';}
}
function recover(&$s,$before){
 if($s['phase']!=='debt')return;
 $v=$s['p'][$s['turn']]['cash'];$s['instalment']=($s['instalment']??0)+min(0,$v)-$before;transferStat($s,$s['turn'],$s['credit'],$s['instalment']);
 if($s['credit']>=0)$s['p'][$s['credit']]['cash']+=min(0,$v)-$before;
 if($v>=0)$s['phase']=$s['restore'];
}
function jail(&$s){$q=&$s['p'][$s['turn']];$q['x']=array_search('casinha',array_column($s['board'],'name'),true);$q['jail']=1;$q['stats']['jail']=($q['stats']['jail']??0)+1;$s['extra']=false;$s['phase']='end';$s['card']='va_para_casinha';note($s,$q['n'].' foi para a Casinha. Aluguéis suspensos.');}
function land(&$s,$step){
 $i=$s['turn'];$q=&$s['p'][$i];$x=&$q['x'];$s['phase']='end';
 for($loop=0;$loop<16;$loop++){
 $size=count($s['board']);if($x+$step>=$size){$v=$s['rules']['start']*(($x+$step===$size)?2:1);$q['cash']+=$v;transferStat($s,-1,$i,$v);note($s,"Início +$$v");}
 $x=($x+$step+$size)%$size;$b=$s['board'][$x];$z=$s['card']=$b['name'];$sum=abs($step);
 note($s,$q['n']." • $step → ".str_replace('_',' ',$z));
 if($z==='sorte_reves'){
 if(empty($s['deck'])){$s['deck']=explode(' ','receba pague receba_ou_pague compra_livre compra_livre_anulada saida_livre_da_casinha jogue_os_dados_e_avance jogue_os_dados_e_volte');shuffle($s['deck']);}
 $z=$s['card']=array_pop($s['deck']);note($s,str_replace('_',' ',$z));
 if(str_starts_with($z,'jogue')){$step=roll($s)*(str_ends_with($z,'volte')?-1:1);continue;}
 if($z==='receba'||($z==='receba_ou_pague'&&!($sum%2))){$q['cash']+=200;transferStat($s,-1,$i,200);}
 if($z==='pague'||($z==='receba_ou_pague'&&$sum%2))debt($s,200);
 if($z==='compra_livre'){if(array_sum(array_column($s['p'],'buy'))<2)$q['buy']++;else{$q['cash']+=200;transferStat($s,-1,$i,200);note($s,'Limite de 2 Compras Livres atingido • Receba +$200');}}
 if($z==='compra_livre_anulada'){if(array_sum(array_column($s['p'],'block'))<2)$q['block']++;else{$q['cash']+=200;transferStat($s,-1,$i,200);note($s,'Limite de 2 Anular Compra atingido • Receba +$200');}}
 if($z==='saida_livre_da_casinha'){if(array_sum(array_column($s['p'],'free'))<2)$q['free']++;else{$q['cash']+=200;transferStat($s,-1,$i,200);note($s,'Limite de 2 Saídas Livres atingido • Receba +$200');}}
 }elseif($z==='receba'){$q['cash']+=200;transferStat($s,-1,$i,200);note($s,'Receba +$200');}elseif($z==='pague'){debt($s,200);note($s,'Pague $200');}elseif($z==='va_para_casinha')jail($s);
 elseif($z==='passeio'){$q['cash']+=$sum*$s['rules']['walk'];transferStat($s,-1,$i,$sum*$s['rules']['walk']);}
 elseif(isset($s['own'][$x])){
 [$j,$h]=$s['own'][$x];if($j===$i)return;
 $rent=$b['cost'][1+$h]??($sum*$s['rules']['ride']);
 if(!$h&&groupOwned($s,$j,$x))$rent*=2;
 if($s['p'][$j]['jail']){$s['p'][$j]['stats']['lost']=($s['p'][$j]['stats']['lost']??0)+$rent;note($s,"Sem aluguel • proprietário confinado deixou de receber $$rent.");return;}
 note($s,"Aluguel de $$rent para ".$s['p'][$j]['n']);debt($s,$rent,$j);
 }elseif($b['cost'])$s['phase']='offer';
 return;
 }}
function swapAssets(&$s,$i,$j,$bundle){
 $value=$bundle['cash']??0;check(is_int($value)&&$value>=0&&$value<=max(0,$s['p'][$i]['cash']));
 $s['p'][$i]['cash']-=$value;$s['p'][$j]['cash']+=$value;transferStat($s,$i,$j,$value);
 foreach($bundle['items']??[] as $item){
 if(in_array($item,['free','buy','block'],true)){check($s['p'][$i][$item]>0);$s['p'][$i][$item]--;$s['p'][$j][$item]++;}
 else{check(is_int($item)&&($s['own'][$item][0]??-1)===$i&&($s['own'][$item][1]??0)===0);$s['own'][$item][0]=$j;}
 }}
function bankPlan($s){
$s=['turn'=>$s['turn'],'board'=>$s['board'],'p'=>$s['p'],'own'=>array_map(fn($v)=>[$v[0],$v[1]],$s['own'])];
 $t=$s['turn'];$need=-$s['p'][$t]['cash'];$plan=[];
 while($need>0){
  $best=null;
  foreach($s['own'] as $k=>[$owner,$houses]){
   if($owner!==$t)continue;
   $c=$s['board'][$k]['cost'];$value=floor10($c[$houses?2:0]/2);
   if($value<=0)continue;
   $rank=[$houses?0:(groupOwned($s,$t,$k)?2:1),$value<$need?1:0,abs($value-$need),$k];
   if($best===null||$rank<$best){$best=$rank;$item=[$k,$houses?'sell':'sellProp',$value];}
  }
  if($best===null)return [];
  [$k,$action,$amount]=$item;$plan[]=$item;$need-=$amount;
  if($action==='sell')$s['own'][$k][1]--;else unset($s['own'][$k]);
 }
 return $plan;
}
function fundOffer(&$s,$id,$k){
 check($s['phase']==='offer'&&$id===$s['turn']&&!isset($s['trade']),'Oferta indisponível.');
 $q=&$s['p'][$id];$x=$q['x'];
 check(!isset($s['own'][$x])&&$q['cash']<$s['board'][$x]['cost'][0],'Oferta alterada.');
 check(is_int($k),'Item inválido.');
 if($k<0){
  $cards=[-1=>['free','saida_livre_da_casinha','Saída Livre'],-2=>['buy','compra_livre','Compra Livre'],-3=>['block','compra_livre_anulada','Anular Compra']];
  check(isset($cards[$k]));[$key,$deck,$label]=$cards[$k];check(($q[$key]??0)>0);
  $value=intdiv(SPECIAL_PRICES[$key],2);$q[$key]--; $s['deck'][]=$deck;
 }else{
  check(($s['own'][$k][0]??-1)===$id,'Propriedade indisponível.');
  $houses=$s['own'][$k][1];$item=$s['board'][$k];$label=str_replace('_',' ',$item['name']);
  $value=intdiv($item['cost'][$houses?2:0],2);check($value>0);
  if($houses){$label='uma casa em '.$label;$s['own'][$k][1]--;}else unset($s['own'][$k]);
 }
 $q['cash']+=$value;transferStat($s,-1,$id,$value);note($s,$q['n']." vendeu $label ao banco por $$value.");
}
function applyMove(&$s,$id,$in){
 $a=$in['a'];$p=&$s['p'];$t=&$s['turn'];$phase=&$s['phase'];$o=&$s['own'];$k=$in['k']??-1;$b=$s['board'][$k]??null;$c=$b['cost']??[];$r=$s['rules'];
 if($a==='start'){check($phase==='lobby'&&$id===0&&count($p)>1);
 foreach($p as $i=>$q){$v[$i]=roll($s);note($s,$q['n'].' tirou '.$v[$i].' na ordem inicial.');}
 arsort($v);$s['order']=array_keys($v);$s['idx']=0;$t=$s['order'][0];startTurn($s);return;}
 check(!in_array($phase,['over','lobby']));
 if($a==='pause'){
 check($id===($s['host']??0));
 if($s['paused']){$s['until']=time()+$s['left'];$s['paused']=false;}
 else{
  if(isPvp($s)){
   check(($s['pauseCount']??0)<3,'Limite de 3 pausas atingido neste modo.');
   check(pauseLeft($s)>0,'Tempo total de pausa (5 min) esgotado.');
   $s['pauseCount']=($s['pauseCount']??0)+1;
  }
  $s['left']=max(1,$s['until']-time());$s['paused']=true;
 }
 return;
}
 check(!$s['paused']&&!$p[$id]['out']);
 $q=&$p[$t];$cash=&$q['cash'];$n=$q['n'];$before=$cash;
 if($phase==='auction'){
 $u=&$s['auction'];
  if(in_array($a,['skipAuction','bid','autoBid','cancelAuto'],true)){
   check(($u['seller']??-1)!==$id,'Você não pode ofertar na própria propriedade.');
   check(empty($u['passed'][$id]),'Você já passou neste leilão.');
   if($a==='skipAuction'){
    check($u['who']!==$id,'Seu lance ainda está vencendo.');
    $u['passed'][$id]=true;
    unset($u['auto'][$id]);
    note($s,$p[$id]['n'].' optou por não participar deste leilão.');
   }else makeOffer($s,$id,$in);
   foreach($p as $idx=>$person){
    if($person['out'] || $idx===($u['seller']??-1) || $idx===$u['who'] || !empty($u['passed'][$idx]))continue;
    if($person['cash']>=nextOffer($u))return;
   }
   $a='timeout';
  }
 check($a==='timeout');
 $ak=$u['k']??$q['x'];$seller=$u['seller']??-1;
 if($u['who']>=0){
  $p[$u['who']]['cash']-=$u['price'];
  transferStat($s,$u['who'],$seller,$u['price']);
  if($seller>=0)$p[$seller]['cash']+=$u['price'];
  $o[$ak]=[$u['who'],0];
  note($s,$p[$u['who']]['n'].' venceu o leilão de '.str_replace('_',' ',$s['board'][$ak]['name']).' por $'.$u['price'].($seller>=0?' (+$'.$u['price'].' para '.$p[$seller]['n'].')':'').'.');
 }elseif($seller>=0){note($s,'Ninguém deu lance; '.str_replace('_',' ',$s['board'][$ak]['name']).' continua com '.$p[$seller]['n'].'.');}
 else note($s,'Leilão encerrado sem lances.');
 $prev=$u['prevPhase']??null;
 unset($s['auction']);
 if($seller>=0&&in_array($prev,['offer','debt','end'],true)){
  $phase=$prev;
  $s['until']=time()+$s['rules']['seconds'];
  if($prev==='debt')recover($s,$before);
  return;
 }
 advance($s);return;
 }
 if(in_array($a,['accept','reject'])){
 $h=$s['trade'];check($h&&($id===$h['to']||($a==='reject'&&$id===$t)));
 if($a==='accept'){swapAssets($s,$t,$id,$h['give']);swapAssets($s,$id,$t,$h['want']);recover($s,$before);note($s,'Troca concluída.');}
 if($a==='reject'&&empty($in['silent']))note($s,$p[$id]['n'].' recusou a proposta.'.(!empty($in['reason'])?' ('.$in['reason'].')':''));if($a==='reject'&&empty($in['silent']))note($s,$p[$id]['n'].' recusou a proposta.'.(!empty($in['reason'])?' ('.$in['reason'].')':''));$s['trade']=null;return;}
 check($id===$t);
 if($a==='timeout'){
 $s['trade']=null;
 $q['warns']=($q['warns']??0)+1;
 if($q['warns']>=3){
  note($s,"$n foi expulso por inatividade (3/3 advertências). Suas propriedades e cartas voltaram para a mesa.");
  withdrawPlayer($s,$t);
  return;
 }
 $q['cash']-=100;transferStat($s,$t,-1,100);
 note($s,"$n recebeu advertência ({$q['warns']}/3) por tempo esgotado e perdeu $100.");
 $a=match($phase){'offer'=>'pass','debt'=>'bankrupt','jail'=>'try',default=>'end'};
 if($phase==='roll'){$phase='end';$s['extra']=false;}
}
 if($a==='trade'){
 $j=$in['to'];check(is_int($j)&&isset($p[$j])&&$t!==$j&&!$p[$j]['out']);
 $h=['to'=>$j,'give'=>$in['give'],'want'=>$in['want']];
 foreach(['give'=>$t,'want'=>$j] as $side=>$owner){
 $bundle=$h[$side];check(is_array($bundle['items'])&&is_int($bundle['cash'])&&$bundle['cash']>=0&&$bundle['cash']<=max(0,$p[$owner]['cash']));
 $avail=$p[$owner];$seen=[];
 foreach($bundle['items'] as $item){if(in_array($item,['free','buy','block'],true))check(--$avail[$item]>=0);else{check(is_int($item)&&!isset($seen[$item])&&($o[$item][0]??-1)===$owner&&($o[$item][1]??0)===0);$seen[$item]=1;}}
 }
 if(!isset($p[$t]['bot'])&&!isset($p[$j]['bot'])){
  check($h['give']['cash']%10===0&&$h['want']['cash']%10===0,'Use múltiplos de $10 na negociação.');
  $cardBase=['free'=>150,'buy'=>600,'block'=>200];
  $baseSum=function($items)use($s,$cardBase){$sum=0;foreach($items as $it)$sum+=is_int($it)?($s['board'][$it]['cost'][0]??0):($cardBase[$it]??0);return $sum;};
  $gBase=$baseSum($h['give']['items']);$wBase=$baseSum($h['want']['items']);
  $gTot=$h['give']['cash']+$gBase;$wTot=$h['want']['cash']+$wBase;
  if($wBase>0){
   check($gTot>=$wBase,'Oferta mínima entre humanos: 100% do valor pedido ($'.$wBase.').');
   check($gTot<=$wBase*10,'Oferta máxima entre humanos: 10× o valor pedido ($'.($wBase*10).').');
  }
  if($gBase>0){
   check($wTot>=$gBase,'Contraproposta mínima entre humanos: 100% do valor oferecido ($'.$gBase.').');
   check($wTot<=$gBase*10,'Contraproposta máxima entre humanos: 10× o valor oferecido ($'.($gBase*10).').');
  }
 }
 $s['trade']=$h;return;}
 $s['trade']=null;
 if($phase==='jail'&&in_array($a,['pay','free','try'])){
 if($a==='free'){check($q['free']>0);$q['free']--;array_unshift($s['deck'],'saida_livre_da_casinha');$q['jail']=0;$phase='roll';note($s,"$n usou a saída livre (devolvida ao baralho).");return;}
 $sum=roll($s);
 if($a==='pay'){$price=$sum*100;$q['jail']=0;$phase='roll';note($s,"Saída • $sum × $100 = $$price");debt($s,$price);return;}
 if($s['dice'][0]===$s['dice'][1]){$q['jail']=0;note($s,'Dupla! Saída livre.');land($s,$sum);return;}
 $phase='end';if(++$q['jail']>3){$q['jail']=0;note($s,'Terceira falha • saída por $100.');debt($s,100);}else note($s,'Sem dupla. Tente no próximo turno.');return;}
 if($a==='roll'&&$phase==='roll'){
 $sum=roll($s);$s['extra']=$s['dice'][0]===$s['dice'][1];
 if($s['extra']&&++$s['double']===3){jail($s);return;}land($s,$sum);return;}
 if($a==='fundOffer'){fundOffer($s,$id,$k);return;}
 if($a==='buy'&&$phase==='offer'){
 $x=$q['x'];$price=$s['board'][$x]['cost'][0];check($cash>=$price,'Saldo insuficiente.');$cash-=$price;transferStat($s,$t,-1,$price);$o[$x]=[$t,0];$phase='end';note($s,"$n comprou por $$price.");return;}
 if($a==='pass'&&$phase==='offer'){$s['auction']=['price'=>ceil10($s['board'][$q['x']]['cost'][0]/2)-1,'who'=>-1];$phase='auction';$s['until']=time()+25;return;}
 if($a==='skip'&&$phase==='offer'){$phase='end';note($s,"$n optou por não comprar ".str_replace('_',' ',$s['board'][$q['x']]['name']).'.');return;}
 if($a==='end'&&$phase==='end'){advance($s);return;}
 if($a==='bankDebt'){
  check($phase==='debt' && $cash<0);
  $plan=bankPlan($s);
  check($plan && $plan===($in['plan']??null),'A prévia mudou. Confira a venda novamente.');
  foreach($plan as [$key,$action,$amount]){
   applyMove($s,$id,['a'=>$action,'k'=>$key]);
   note($s,($action==='sell'?'Casa vendida em ':'Propriedade vendida: ').str_replace('_',' ',$s['board'][$key]['name']).' · $'.$amount);
  }
  check($q['cash']>=0);return;
 }
 if($a==='bankrupt'&&$phase==='debt'){
 $j=$s['credit'];foreach($o as $l=>$v)if($v[0]===$t){if($j>=0)$o[$l][0]=$j;else unset($o[$l]);}
 foreach(['free','buy','block'] as $key){if($j>=0)$p[$j][$key]+=$q[$key];$q[$key]=0;}
 $q['out']=true;$cash=0;$q['jail']=0;note($s,"$n faliu.");advance($s);return;}
 check(isset($o[$k]));
 if($a==='take'&&$q['buy']>0&&$o[$k][0]!==$t&&!$o[$k][1]&&!groupOwned($s,$o[$k][0],$k)&&$cash>=$c[0]){
 $j=$o[$k][0];$q['buy']--;if($p[$j]['block']){$p[$j]['block']--;note($s,'Compra anulada!');}
 else{$cash-=$c[0];$p[$j]['cash']+=$c[0];transferStat($s,$t,$j,$c[0]);$o[$k]=[$t,0];note($s,"$n usou Compra Livre.");}return;}
 if($a==='sellProp'){
 check($o[$k][0]===$t&&!$o[$k][1],'Venda as casas antes de vender a propriedade.');
 $val=floor10($c[0]/2);$cash+=$val;transferStat($s,-1,$t,$val);unset($o[$k]);
 note($s,"$n vendeu ".str_replace('_',' ',$b['name'])." ao banco por $$val.");
 recover($s,$before);return;
}
if($a==='auctionProp'){
 check($o[$k][0]===$t&&!$o[$k][1],'Venda as casas antes de leiloar a propriedade.');
 $s['auction']=['price'=>ceil10($c[0])-1,'who'=>-1,'k'=>$k,'seller'=>$t,'prevPhase'=>$phase];
 $phase='auction';$s['until']=time()+25;
 note($s,"$n colocou ".str_replace('_',' ',$b['name'])." em leilão!");
 return;
}
check($o[$k][0]===$t&&isset($c[2]));
 if($a==='build'){
  check(($s['builtRound'][$k]??null)!==$s['round'],'Esta propriedade já recebeu uma casa nesta rodada.');
  check(groupOwned($s,$t,$k),'Complete o grupo da mesma cor.');check($o[$k][1]<4&&$cash>=$c[2]);$cash-=$c[2];transferStat($s,$t,-1,$c[2]);$o[$k][1]++;
  $s['builtRound'][$k]=$s['round'];return;}
 check($a==='sell'&&$o[$k][1]>0);$hv=floor10($c[2]/2);$cash+=$hv;transferStat($s,-1,$t,$hv);$o[$k][1]--;recover($s,$before);
}


function ceil10($v){return (int)(ceil($v/10)*10);}
function floor10($v){return (int)(floor($v/10)*10);}
function transferStat(&$s,$from,$to,$amount){
 if($from>=0)$s['p'][$from]['stats']['paid']=max($s['p'][$from]['stats']['paid']??0,$amount);
 if($to>=0)$s['p'][$to]['stats']['received']=max($s['p'][$to]['stats']['received']??0,$amount);
}
function elapsedGame($s){
 if(!isset($s['started']))return 0;
 return max(0,($s['finished']??$s['stopped']??time())-$s['started']-($s['pauseSeconds']??0));
}
function isPvp($s){
 $h=0;foreach($s['p'] as $q)if(empty($q['bot'])&&empty($q['left']))$h++;
 return $h>=2;
}
function pauseLeft($s){
 $used=($s['pauseSeconds']??0)+($s['paused']&&isset($s['stopped'])?time()-$s['stopped']:0);
 return max(0,300-$used);
}
function expireGame(&$s){
 if(isPvp($s)&&$s['paused']&&!in_array($s['phase'],['lobby','over'])&&pauseLeft($s)<=0){
  $s['pauseSeconds']=300;unset($s['stopped']);$s['until']=time()+($s['left']??$s['rules']['seconds']);$s['paused']=false;
  note($s,'Tempo total de pausa (5 min) esgotado. Partida retomada!');
  return true;
 }
 if(empty($s['duration'])||$s['paused']||in_array($s['phase'],['lobby','over'])||elapsedGame($s)<$s['duration'])return false;
 $s['finished']=$s['started']+($s['pauseSeconds']??0)+$s['duration'];
 $s['trade']=null;$s['phase']='over';
 foreach($s['p'] as $i=>$q)if(!$q['out'])$s['scores'][$i]=score($s,$i);
 arsort($s['scores']);note($s,'Tempo esgotado! Resultado por patrimônio.');return true;
}
function act(&$s,$id,$in){
 if(expireGame($s))return;
 $a=$in['a'];$old=$s['own'];$turn=$s['turn'];$round=$s['round'];$phase=$s['phase'];
 if($phase!=='lobby'&&!isset($s['started']))$s['started']=time();
 applyMove($s,$id,$in);
 if($a==='start')$s['started']=time();
 if($a==='pause'){
 if($s['paused'])$s['stopped']=time();
 else{$s['pauseSeconds']=($s['pauseSeconds']??0)+time()-($s['stopped']??time());unset($s['stopped']);}
 }
 if($s['phase']==='over')$s['finished']=time();
 if($phase!=='lobby'&&($a==='roll'||in_array($a,['try','free','pay'])||$turn!==$s['turn']||$a==='timeout'||$s['phase']==='over')){
 $q=&$s['p'][$turn];if(($q['lastRound']??0)!==$round){$q['lastRound']=$round;$q['stats']['rounds']=($q['stats']['rounds']??0)+1;}
 if($q['out'])$q['played']=elapsedGame($s);
 }
 foreach($s['own'] as $k=>[$owner,$houses])if(($old[$k][0]??-1)!==$owner){
 $name=$s['board'][$k]['name'];$props=&$s['p'][$owner]['stats']['props'];$props[$name]=($props[$name]??0)+1;unset($props);
 }
}
function addRank(&$rank,$s){
 foreach($s['p'] as $i=>$u){
 if(isset($u['bot']))continue;$em=strtolower(trim($u['email']??''));$h=$em?'email:'.$em:$u['hash'];$st=$u['stats']??[];
 $rank[$h]??=['name'=>$u['n'],'dog'=>$u['d'],'games'=>0,'wins'=>0,'rounds'=>0,'cash'=>0,'seconds'=>0,'jail'=>0,'lost'=>0,'paid'=>0,'received'=>0,'chat'=>0,'auctions'=>0,'blocks'=>0,'steals'=>0,'builds'=>0,'cleanGames'=>0,'dogs'=>[],'props'=>[],'latest'=>0];
 $r=&$rank[$h];if(($s['finished']??0)>=$r['latest']){$r['latest']=$s['finished']??0;$r['name']=$u['n'];$r['dog']=$u['d'];}
 $r['games']++;if(isset($s['scores'][$i])&&$s['scores'][$i]===max($s['scores']))$r['wins']++;
 $r['cash']+=$u['cash'];$r['seconds']+=$u['played']??elapsedGame($s);
 foreach(['jail','lost','rounds','chat','auctions','blocks','steals','builds'] as $key)$r[$key]+=$st[$key]??0;
 if(($u['warns']??0)===0)$r['cleanGames']++;
 foreach(['paid','received'] as $key)$r[$key]=max($r[$key],$st[$key]??0);
 $dog=$u['d']??'';if($dog)$r['dogs'][$dog]=($r['dogs'][$dog]??0)+1;arsort($r['dogs']);
 foreach($st['props']??[] as $name=>$n)$r['props'][$name]=($r['props'][$name]??0)+$n;
 arsort($r['props']);unset($r);
 }
}


function seatBot(&$s,$id,$in){
 check($s['phase']==='lobby'&&$id===0);
 if($in['a']==='removeBot'){
 $i=$in['k'];check(is_int($i)&&isset($s['p'][$i]['bot']));array_splice($s['p'],$i,1);return;
 }
 $level=$in['level'];check(in_array($level,[1,2,3],true)&&count($s['p'])<$s['rules']['max'],'Confira as vagas da sala.');
 $available=array_diff(explode(' ','teddy cherry cindy clara kiara mel'),array_column($s['p'],'d'));
 $reqDog=strtolower($in['dog']??'');
 $d=($reqDog&&in_array($reqDog,$available,true))?$reqDog:$available[array_rand($available)];
 $s['p'][]=['hash'=>'bot-'.bin2hex(random_bytes(12)),'bot'=>$level,'n'=>'IA '.ucfirst($d),'d'=>$d,'cash'=>$s['rules']['cash'],'x'=>0,'out'=>false,'jail'=>0,'free'=>0,'buy'=>0,'block'=>0];
}
function worth($s,$i,$k){
 $b=$s['board'][$k];$price=$b['cost'][0];
 if(count($b['cost'])===1)return 600;
 $missing=0;$have=0;
 foreach($s['board'] as $j=>$a)if($a['group']===$b['group']){
 if(($s['own'][$j][0]??-1)===$i)$have++;else $missing++;}
 return $price+($missing===1?300:50*$have);
}
function tradeValue($s,$i,$b){
 $v=$b['cash'];foreach($b['items'] as $k)$v+=is_int($k)?worth($s,$i,$k)+$s['own'][$k][1]*($s['board'][$k]['cost'][2]??0):SPECIAL_PRICES[$k];return $v;
}
function decideBot($s,$i){
 $p=$s['p'][$i];$l=$p['bot'];$money=$p['cash'];$x=$p['x'];$ph=$s['phase'];$t=$s['turn'];
 $floor=[0,600,320,200][$l];
 if($ph==='auction'){
 $u=$s['auction'];if($u['who']===$i)return null;
 $k=$u['k']??$s['p'][$t]['x'];$base=$s['board'][$k]['cost'][0];
 $cap=min($money-$floor,[0,floor10($base*.65),$base,worth($s,$i,$k)][$l]);
 $value=nextOffer($u);
 return $value<=$cap?['a'=>'bid','value'=>$value]:null;
 }
 if(($s['trade']['to']??-1)===$i){
 $h=$s['trade'];$v=tradeValue($s,$i,$h['give']);$cost=tradeValue($s,$i,$h['want']);
 $min=ceil10($cost*(1+.08*$l));
 if($money-$h['want']['cash']<0)return ['a'=>'reject','reason'=>'saldo insuficiente em caixa'];
 if($v>=$min)return ['a'=>'accept'];
 $diff=$min-$v;
 return ['a'=>'reject','reason'=>"ofereceu $$v, mínimo $$min (faltam $$diff)"];
 }
 if($i!==$t)return null;
 if($ph==='debt'){
 foreach($s['own'] as $k=>[$j,$h])if($j===$i&&$h)return ['a'=>'sell','k'=>$k];
 return ['a'=>'bankrupt'];
 }
 if($ph==='jail')return ['a'=>$p['free']?'free':($l===3&&$money>2100&&count($s['own'])>=8?'pay':'try')];
 if($ph==='offer'){
 $cost=$s['board'][$x]['cost'][0];$reserve=$l===3&&worth($s,$i,$x)>$cost+200?0:$floor;
 return ['a'=>$money>=$cost+$reserve&&($l!==1||random_int(0,3)!==0)?'buy':'pass'];
 }
 if($ph==='roll')return ['a'=>'roll'];
 if($ph!=='end')return null;
 $best=0;$move=null;
 foreach($s['own'] as $k=>[$j,$h]){
 $c=$s['board'][$k]['cost'];
 if($j===$i&&isset($c[2])&&$h<$l+1&&($s['builtRound'][$k]??null)!==$s['round']&&$money>=$floor+$c[2]&&groupOwned($s,$i,$k)){
 $weight=($c[2+$h]-$c[1+$h])/$c[2];
 if($weight>$best){$best=$weight;$move=['a'=>'build','k'=>$k];}
 }elseif($j!==$i&&!$h&&!groupOwned($s,$j,$k)&&$p['buy']&&$money>=$floor+$c[0]){
 $weight=$l===3?worth($s,$i,$k)/$c[0]:1;
 if($weight>$best){$best=$weight;$move=['a'=>'take','k'=>$k];}
 }}
 return $move??['a'=>'end'];
}
function botTick(&$s){
 if($s['paused']||in_array($s['phase'],['lobby','over'])||time()<($s['nextBot']??0))return false;
 foreach($s['p'] as $i=>$q){
 if(empty($q['bot'])||$q['out'])continue;
 $move=decideBot($s,$i);if(!$move)continue;
 act($s,$i,$move);$s['nextBot']=time()+3;return true;
 }
 return false;
}


function withdrawPlayer(&$s,$id){
 check($s['phase']!=='over'&&empty($s['p'][$id]['left']));
 $p=&$s['p'];$name=$p[$id]['n'];
 if($s['phase']==='lobby'){
 array_splice($p,$id,1);
 foreach($p as $i=>$q)if(empty($q['bot'])){
 if($i!==0){$first=array_splice($p,$i,1);array_unshift($p,$first[0]);}
 return;
 }
 $s['phase']='abandoned';return;
 }
 $current=$s['turn']===$id;
 $p[$id]['left']=true;$p[$id]['out']=true;$p[$id]['played']??=elapsedGame($s);
 foreach($s['own'] as $k=>$item)if($item[0]===$id)unset($s['own'][$k]);
 foreach(['free'=>'saida_livre_da_casinha','buy'=>'compra_livre','block'=>'compra_livre_anulada'] as $key=>$card){
 for($n=0;$n<$p[$id][$key];$n++)$s['deck'][]=$card;
 $p[$id][$key]=0;
 }
 if(!empty($s['deck']))shuffle($s['deck']);
 $p[$id]['cash']=0;$p[$id]['jail']=0;
 if($current||($s['trade']['to']??-1)===$id)$s['trade']=null;
 if(($s['credit']??-1)===$id)$s['credit']=-1;
 if($s['phase']==='auction')unset($s['auction']['auto'][$id]);
 if($s['phase']==='auction'&&($s['auction']['who']??-1)===$id){
 $s['auction']=['price'=>(int)ceil($s['board'][$p[$s['turn']]['x']]['cost'][0]/2)-1,'who'=>-1,'auto'=>$s['auction']['auto']??[]];autoOffers($s);}
 note($s,$name.' desistiu. As propriedades voltaram ao tabuleiro.');
 $active=array_filter($p,fn($q)=>!$q['out']);
 $people=array_filter($active,fn($q)=>empty($q['bot']));
 if(!$people){$s['phase']='abandoned';return;}
 if(($s['host']??0)===$id){
 $s['host']=array_key_first($people);note($s,$p[$s['host']]['n'].' assumiu a sala.');
 }
 if(count($active)===1){
 $winner=array_key_first($active);$s['scores']=[$winner=>score($s,$winner)];
 $s['phase']='over';$s['finished']=$s['stopped']??time();$s['paused']=false;$s['trade']=null;
 note($s,'Vitória de '.$p[$winner]['n'].' por desistência.');return;
 }
 if($current){
 unset($s['auction']);$s['extra']=false;advance($s);
 if($s['phase']==='over'){$s['finished']=$s['stopped']??time();$s['paused']=false;}
 elseif($s['paused'])$s['left']=$s['rules']['seconds'];
 }
}


function nextOffer($u){return $u['price']+($u['who']<0?1:10);}
function autoOffers(&$s){
 $u=&$s['auction'];
 do{
 $placed=false;
 foreach($u['auto']??[] as $i=>$left){
 if(!$left||$u['who']===$i||$s['p'][$i]['out'])continue;
 $v=nextOffer($u);
 if($v>$s['p'][$i]['cash']){$u['auto'][$i]=0;continue;}
 $u['auto'][$i]--;$u['who']=$i;$u['price']=$v;$placed=true;
 note($s,$s['p'][$i]['n'].' • lance automático de $'.$v);
 $s['until']=max($s['until'],time()+6);
 break;
 }
 }while($placed);
}
function makeOffer(&$s,$id,$in){
 $u=&$s['auction'];$v=nextOffer($u);
 if($in['a']==='cancelAuto'){$u['auto'][$id]=0;return;}
 check($v<=$s['p'][$id]['cash'],'Saldo insuficiente.');
 if($in['a']==='autoBid'){
 check(!isset($u['auto'][$id]),'Automático já utilizado neste leilão.');
 $u['auto'][$id]=3;
 }else{
 check($u['who']!==$id&&($in['value']??null)===$v,'O lance deve ser o próximo valor indicado.');
 $u['price']=$v;$u['who']=$id;$s['until']=max($s['until'],time()+6);
 note($s,$s['p'][$id]['n'].' • lance de $'.$v);
 }
 autoOffers($s);
}
