import { useEffect, useRef, useState, type ReactNode } from 'react';
import { useI18n } from '../i18n';
import type { Scene } from '../../signageBoard';

type Config = { scenes: Scene[]; seconds: number; enabled: boolean };
type Device = { id: string; name: string; version: number; settings: Config; paired: boolean; revoked: boolean };
export function SignageDevices({scenes,seconds,valid,onLoad,children}: {scenes:Scene[];seconds:number;valid:boolean;onLoad:(v:Config)=>void;children:ReactNode}) {
    const {locale}=useI18n(); const en=locale==='en';
    const [devices,setDevices]=useState<Device[]>([]),[id,setId]=useState(''),[name,setName]=useState('');
    const [pair,setPair]=useState<{id:string;name:string;code:string}|null>(null);
    const [busy,setBusy]=useState(false),[loaded,setLoaded]=useState(false),[setup,setSetup]=useState(false),[message,setMessage]=useState('');
    const selector=useRef<HTMLSelectElement>(null),loadRef=useRef(onLoad);loadRef.current=onLoad;
    const active=devices.filter(d=>!d.revoked),selected=active.find(d=>d.id===id);
    const dirty=!!selected&&(!valid||seconds!==selected.settings.seconds||JSON.stringify(scenes)!==JSON.stringify(selected.settings.scenes));
    const discard=()=>!dirty||window.confirm(en?'Discard unsaved display settings?':'未保存の表示設定を破棄しますか？');
    async function api(path='',method='GET',body?:unknown,signal?:AbortSignal) {
        const response=await fetch('/admin/signage/devices'+path,{method,credentials:'same-origin',cache:'no-store',redirect:'error',signal,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector<HTMLMetaElement>('meta[name=csrf-token]')?.content??''},body:body===undefined?undefined:JSON.stringify(body)});
        if(!response.ok)throw new Error(response.status===409?(en?'Settings changed elsewhere. Reload saved settings before applying.':'他の画面で設定が変更されました。「保存済み設定を読み直す」を押してください。'):response.status===401||response.status===403||response.status===419?(en?'Please log in again and check your permission.':'再ログインし、権限をご確認ください。'):(en?'Operation failed. Please retry.':'操作に失敗しました。再確認してください。'));
        return response.json();
    }
    function loadList(list:Device[]) {
        setDevices(list);setLoaded(true);
        if(!id){const available=list.filter(d=>!d.revoked);if(available.length===1){setId(available[0].id);loadRef.current(available[0].settings);}if(!available.length)setSetup(true);}
    }
    useEffect(()=>{const controller=new AbortController();api('','GET',undefined,controller.signal).then(r=>{if(!controller.signal.aborted)loadList(r.devices);}).catch(()=>{if(!controller.signal.aborted)setMessage(en?'Unable to load devices. Please retry.':'端末一覧を取得できません。再読込してください。');});return()=>controller.abort();},[]);
    async function act(job:()=>Promise<void>){setBusy(true);setMessage('');try{await job();}catch(e){setMessage((e as Error).message);}finally{setBusy(false);}}
    function update(d:Device){setDevices(all=>all.map(x=>x.id===d.id?d:x));}
    return <div className="admin-signage-devices">
        <section className="admin-panel admin-signage-routine">
            <div className="admin-panel__heading"><h2>{en?'Everyday use':'毎日の使い方'}</h2><p>{en?'Published prices update automatically. You do not need to save settings again when prices change.':'公開価格は自動で反映されます。価格が更新されるたびに、設定を保存し直す必要はありません。'}</p></div>
            <p>{en?'At opening, check the price update time and any warning on the display. Change the settings below only when you want different content.':'開店時は、液晶の価格更新日時と警告の有無を確認してください。表示内容を変えたいときだけ、下の設定を操作します。'}</p>
            <p className="admin-signage-sync-note">{en?'Published prices: every 60 seconds · Display settings: every 15 seconds':'公開価格：60秒ごとに確認 ／ 表示設定：15秒ごとに確認'}</p>
        </section>
        <section className="admin-panel admin-signage-target">
            <div className="admin-panel__heading"><h2>{en?'1. Select the display':'1. 設定する液晶を選ぶ'}</h2></div>
            {loaded&&!active.length?<p>{en?'First, connect your display using Initial setup below.':'まず下の「初回だけ：液晶端末を登録する」から接続してください。'}</p>:<div className="admin-form"><label>{en?'Target device':'設定する端末'}<select ref={selector} value={id} disabled={busy||!loaded} onChange={e=>{if(!discard())return;setId(e.target.value);setMessage('');const d=active.find(x=>x.id===e.target.value);if(d)onLoad(d.settings);}}><option value="">{en?'Select a device':'端末を選択'}</option>{active.map(d=><option key={d.id} value={d.id}>{d.name}</option>)}</select></label></div>}
            {selected&&<div className="admin-signage-saved-state"><strong>{!selected.paired?(en?'Registration incomplete':'端末側の登録が未完了'):selected.settings.enabled?(en?'Saved setting: display ON':'保存済み設定：表示する'):(en?'Saved setting: display OFF':'保存済み設定：停止')}</strong><span>{dirty?(en?'Changes not yet applied':'未反映の変更があります'):(en?'No unsaved changes':'未保存の変更はありません')}</span><small>{en?'This is the saved setting, not a live connection status.':'これは保存済み設定です。液晶の現在の接続状態を示すものではありません。'}</small></div>}
            <button className="admin-button admin-button--secondary" disabled={busy} onClick={()=>{if(discard())void act(async()=>{const r=await api();loadList(r.devices);const d=r.devices.find((x:Device)=>x.id===id&&!x.revoked);if(d)onLoad(d.settings);else if(id)setId('');setMessage(en?'Saved settings reloaded.':'保存済み設定を読み直しました。');});}}>{en?'Reload saved settings':'保存済み設定を読み直す'}</button>
        </section>
        {selected&&<>
            <fieldset className="admin-signage-editor" disabled={busy}><legend>{en?'2. Display content, order and timing':'2. 表示内容・順序・時間を設定する'}</legend>{children}</fieldset>
            <section className="admin-panel admin-signage-apply"><div className="admin-panel__heading"><h2>{en?'3. Apply to the display':'3. 液晶へ反映する'}</h2><p>{en?'Save display settings for “'+selected.name+'”. Prices are not changed or published.':'「'+selected.name+'」へ表示設定を保存します。価格の変更・公開は行いません。'}</p></div>
                {!selected.paired&&<p className="admin-signage-warning">{en?'Enter the code on the display, then check registration in Initial setup.':'先に液晶側でコードを入力し、初回登録欄の「登録状態を確認」を押してください。'}</p>}
                <div className="admin-signage-device-actions">
                    <button className="admin-button" disabled={busy||!selected.paired||!valid||!scenes.length} onClick={()=>void act(async()=>{const r=await api('/'+id,'PUT',{version:selected.version,scenes,seconds,enabled:true});update(r.device);setMessage(en?'Settings saved. An online device normally applies them within 15 seconds. Check the display itself to confirm.':'設定を保存しました。通信中の液晶へ通常15秒以内に反映されます。完了は液晶の実画面でご確認ください。');})}>{busy?(en?'Processing…':'処理中…'):selected.settings.enabled?(en?'Apply to display':'液晶へ反映'):(en?'Start display with these settings':'この設定で表示を開始')}</button>
                    <button className="admin-button admin-button--secondary" disabled={busy||!selected.settings.enabled} onClick={()=>{if(window.confirm(en?'Stop this display? Unsaved changes will not be applied.':'液晶の表示を停止しますか？未反映の変更は保存しません。'))void act(async()=>{const r=await api('/'+id,'PUT',{version:selected.version,...selected.settings,enabled:false});update(r.device);setMessage(en?'Stop setting saved. Check the display within 15 seconds while online.':'停止設定を保存しました。通信中の液晶で、通常15秒以内に停止することをご確認ください。');});}}>{en?'Stop display':'液晶の表示を停止'}</button>
                </div><p className="admin-panel__foot">{en?'After applying, you can close the admin browser. The separate device keeps displaying while its server and device remain running.':'反映後は管理画面を閉じて構いません。サーバーと液晶端末が稼働していれば、独立した端末で表示を続けます。'}</p>
            </section>
        </>}
        {message&&<p className="admin-panel admin-signage-feedback" role="status">{message}</p>}
        <details className="admin-panel admin-signage-setup" open={setup} onToggle={e=>setSetup(e.currentTarget.open)}><summary>{en?'Initial setup / Add another display':'初回だけ：液晶端末を登録する・端末を追加する'}</summary>
            <p>{en?'Register once per device. Daily price updates do not require another registration.':'端末ごとに最初の1回だけ行います。毎日の価格更新で登録し直す必要はありません。'}</p>
            <ol className="admin-signage-setup-steps">
                <li><h3>{en?'Name the device and issue a code':'端末に名前を付け、登録コードを発行'}</h3><div className="admin-form"><label>{en?'New device name':'新しい端末名'}<input maxLength={80} value={name} onChange={e=>setName(e.target.value)} placeholder={en?'Front counter display':'受付の液晶'} disabled={busy}/></label><button className="admin-button" disabled={busy||!name.trim()} onClick={()=>{if(discard())void act(async()=>{const r=await api('','POST',{name:name.trim()});setDevices(all=>[...all,r.device]);setId(r.device.id);setPair({id:r.device.id,name:r.device.name,code:r.pairingCode});onLoad(r.device.settings);setName('');setLoaded(true);});}}>{en?'Register device / Issue code':'端末登録・コード発行'}</button></div></li>
                <li><h3>{en?'Enter the code on the display device':'液晶側の端末でURLを開き、コードを入力'}</h3><p><a href="/signage/device" target="_blank" rel="noopener noreferrer">{window.location.origin}/signage/device</a></p><p>{en?'Use the browser on the display device. Do not log in to admin there.':'液晶側のブラウザで操作します。液晶側で管理画面にログインする必要はありません。'}</p>
                    {pair&&<div className="admin-signage-pair-code" role="status"><span>{pair.name}</span><strong>{pair.code}</strong><p>{en?'One use, valid for 10 minutes. Do not share publicly. If expired, register a new device.':'10分間有効・1回限り。公開しないでください。期限切れの場合は新しく端末を登録してください。'}</p></div>}
                </li>
                <li><h3>{en?'Confirm registration, then choose display content':'登録を確認し、表示内容を設定'}</h3><button className="admin-button admin-button--secondary" disabled={busy||!id} onClick={()=>void act(async()=>{const r=await api();setDevices(r.devices);const d=r.devices.find((x:Device)=>x.id===(pair?.id??id)&&!x.revoked);if(d?.paired){if(d.id!==id&&!discard())return;setId(d.id);if(d.id!==id)onLoad(d.settings);setPair(null);setSetup(false);setMessage(en?'Device registered. Choose content above and start the display.':'端末登録が完了しました。上の表示内容を選び「この設定で表示を開始」を押してください。');requestAnimationFrame(()=>selector.current?.focus());}else setMessage(en?'Not registered yet. Enter the code on the display device first.':'まだ登録されていません。液晶側でコードを入力してください。');})}>{en?'Check registration':'登録状態を確認'}</button></li>
            </ol>
            {['127.0.0.1','localhost'].includes(window.location.hostname)&&<p className="admin-signage-warning">{en?'Local review: this URL works on this PC only. Use a separate browser profile to simulate the display. Turning off this PC also stops the Local server.':'Local確認用：このURLは現在のPC内だけで使えます。別ブラウザの独立セッションで液晶端末を再現してください。このPCの電源を切るとLocalサーバーも停止します。'}</p>}
        </details>
        {selected&&<details className="admin-panel admin-signage-maintenance"><summary>{en?'Device management (replacement or retirement)':'端末管理（交換・利用終了時のみ）'}</summary><p>{en?'Revoking registration requires a new code to reconnect. To pause temporarily, use Stop display above. Device authorization lasts one year.':'登録解除後の再接続には新しい登録コードが必要です。一時的に止める場合は上の「液晶の表示を停止」を使ってください。端末認証の有効期間は1年です。'}</p>
            <button className="admin-button admin-button--secondary" disabled={busy} onClick={()=>{if(window.confirm(en?'Revoke this device registration?':'この端末の登録を解除しますか？'))void act(async()=>{await api('/'+id,'DELETE');update({...selected,revoked:true});setId('');setPair(null);setMessage(en?'Device registration revoked.':'端末登録を解除しました。');});}}>{en?'Revoke device registration':'端末登録を解除'}</button>
        </details>}
    </div>;
}
