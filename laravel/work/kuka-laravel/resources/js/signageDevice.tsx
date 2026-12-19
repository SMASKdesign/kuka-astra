import React, { useCallback, useEffect, useRef, useState } from 'react';
import {createRoot} from 'react-dom/client';
import {SignageBoard,isData,type Data,type Scene} from './signageBoard';
import '../css/signage.css';

type Device={name:string;version:number;settings:{scenes:Scene[];seconds:number;enabled:boolean}};
function validDevice(d:Device){return d&&typeof d.name==='string'&&Number.isInteger(d.version)&&d.settings&&typeof d.settings.enabled==='boolean'&&Number.isInteger(d.settings.seconds)&&d.settings.seconds>=10&&d.settings.seconds<=300&&Array.isArray(d.settings.scenes)&&d.settings.scenes.length<=12&&d.settings.scenes.every(s=>s&&['general','business','sales'].includes(s.category)&&['ja','en','zh','ko'].includes(s.locale));}
function DevicePlayer(){
 const [device,setDevice]=useState<Device|null>(null),[data,setData]=useState<Data|null>(null),[pairing,setPairing]=useState(false),[code,setCode]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState(''),[offline,setOffline]=useState(false),[index,setIndex]=useState(0),[size,setSize]=useState({width:innerWidth,height:innerHeight});
 const active=useRef(false),blocked=useRef(false),request=useRef<AbortController|null>(null),lastPrice=useRef(0),dataRef=useRef<Data|null>(null);
 const sync=useCallback(async()=>{
  if(!active.current||blocked.current||request.current)return;
  const controller=new AbortController();request.current=controller;const current=()=>active.current&&request.current===controller;const timeout=setTimeout(()=>controller.abort(),15000);
  const read=async(path:string)=>{
   const response=await fetch('/signage/device/'+path,{credentials:'same-origin',cache:'no-store',redirect:'error',headers:{Accept:'application/json'},signal:controller.signal});
   if(response.status===401||response.status===403){if(current()){blocked.current=true;setDevice(null);setData(null);dataRef.current=null;setPairing(true);setError('未登録・登録解除・有効期限切れの端末です。管理画面で新しいコードを発行してください。');}throw new Error('auth');}
   if(!response.ok)throw new Error('network');return response.json();
  };
  try{
   const state=await read('state');if(!current())return;if(!validDevice(state.device))throw new Error('invalid');
   // Apply a stop promptly, even when the independent price read is unavailable.
   setDevice(previous=>previous?.version===state.device.version?previous:state.device);setPairing(false);
   if(!dataRef.current||Date.now()-lastPrice.current>=60000){const prices=await read('prices');if(!isData(prices))throw new Error('invalid');if(!current())return;dataRef.current=prices;lastPrice.current=Date.now();setData(prices);}
   if(current()){setOffline(false);setError('');}
  }catch{if(current()&&!blocked.current){setOffline(true);setError('更新を確認できていません。接続を確認してください。');}}
  finally{clearTimeout(timeout);if(current())request.current=null;}
 },[]);
 useEffect(()=>{active.current=true;void sync();const poll=setInterval(()=>void sync(),15000);const resize=()=>setSize({width:innerWidth,height:innerHeight});const visible=()=>{if(!document.hidden)void sync();};window.addEventListener('resize',resize);document.addEventListener('visibilitychange',visible);return()=>{active.current=false;request.current?.abort();request.current=null;clearInterval(poll);window.removeEventListener('resize',resize);document.removeEventListener('visibilitychange',visible);};},[sync]);
 const playable=device?.settings.scenes.filter(s=>(data?.categories[s.category].length??0)>0)??[];
 const signature=JSON.stringify([device?.version,playable]);
 useEffect(()=>{setIndex(0);if(!device?.settings.enabled||playable.length<2)return;const timer=setInterval(()=>setIndex(i=>(i+1)%playable.length),device.settings.seconds*1000);return()=>clearInterval(timer);},[signature,device?.settings.enabled,device?.settings.seconds]);
 async function pair(){setBusy(true);setError('');try{const response=await fetch('/signage/device/pair',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector<HTMLMetaElement>('meta[name=csrf-token]')?.content??''},body:JSON.stringify({code:code.trim().toUpperCase()})});if(!response.ok)throw new Error();setCode('');blocked.current=false;lastPrice.current=0;await sync();}catch{setError('登録できません。コードの有効期限を確認してください。ページ再読込が必要な場合があります。');}finally{setBusy(false);}}
 async function fullscreen(){try{await document.documentElement.requestFullscreen();}catch{setError('ブラウザの全画面操作をご利用ください。価格表示は継続します。');}}
 if(pairing)return <main className="sg-device-setup"><h1>KUKA 表示端末の登録</h1><p>管理画面で発行したコードを入力してください。管理者のID・パスワードは入力しません。</p><form onSubmit={e=>{e.preventDefault();void pair();}}><label>登録コード<input autoComplete="off" spellCheck={false} maxLength={16} value={code} onChange={e=>setCode(e.target.value)} /></label><button disabled={busy||!/^[A-Fa-f0-9]{16}$/.test(code)}>端末を登録</button></form>{error&&<p role="status">{error}</p>}</main>;
 if(!device?.settings.enabled||!data||!playable.length)return <main className="sg-device-setup"><h1>KUKA DISPLAY</h1><p>{device?'管理画面から表示設定が届くと、自動的に表示を開始します。':'接続を確認しています…'}</p>{error&&<p role="status">{error}</p>}<button onClick={()=>void sync()}>再確認</button></main>;
 const scene=playable[index%playable.length];
 return <div className="sg-player" lang={scene.locale}><div className="sg-player-tools"><button onClick={()=>void fullscreen()}>全画面 / Fullscreen</button>{error&&!offline&&<span role="status">{error}</span>}</div><SignageBoard data={data} scene={scene} index={index} total={playable.length} size={size} offline={offline} removed={playable.length<device.settings.scenes.length}/></div>;
}
createRoot(document.getElementById('signage-device')!).render(<DevicePlayer/>);
