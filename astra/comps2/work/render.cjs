const {spawn}=require('child_process'), sharp=require('sharp'),{pathToFileURL}=require('url'),fs=require('fs');
const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--disable-background-networking','--no-first-run','--user-data-dir='+process.cwd()+'/work/browser','--remote-debugging-pipe'],{stdio:['ignore','ignore','pipe','pipe','pipe'],windowsHide:true});
chrome.stderr.on('data',b=>{if(b.toString().includes('FATAL')) console.log(b.toString())})
let buf='',seq=0,pending={};chrome.stdio[4].setEncoding('utf8').on('data',s=>{let a=(buf+s).split('\0');buf=a.pop();for(let b of a){let m=JSON.parse(b);if(m.id)pending[m.id](m.result||m.error)}})
function send(method,params={},sessionId){return new Promise(resolve=>{pending[++seq]=resolve;chrome.stdio[3].write(JSON.stringify({id:seq,method,params,sessionId})+'\0')})}
;(async()=>{
let {targetId}=await send('Target.createTarget',{url:'about:blank'}),{sessionId}=await send('Target.attachToTarget',{targetId,flatten:true}),call=(m,p)=>send(m,p,sessionId);
for(let sp of [true,false]){
let width=sp?390:1440,height=sp?1740:8110
await call('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:sp?2:1,mobile:false})
await call('Page.navigate',{url:pathToFileURL('work/index.html').href+'?'+width})
await new Promise(r=>setTimeout(r,450))
let result=await call('Runtime.evaluate',{expression:'document.fonts.ready.then(()=>[document.body.scrollWidth,document.body.scrollHeight, ...Array.from(document.querySelectorAll("p,h1,h2,li,button,.fact,.link,article")).filter(e=>e.scrollWidth>e.clientWidth+2).map(e=>e.innerText)])',awaitPromise:true,returnByValue:true});console.log(result.result?.value)
let {data}=await call('Page.captureScreenshot',{format:'png'})
let b=Buffer.from(data,'base64');fs.writeFileSync('images/comp-'+(sp?'sp':'pc')+'.png',b)
if(sp)await sharp(b).resize(390).toFile('work/sp.png')
else{await sharp(b).resize(500).toFile('work/all.png');await sharp(b).extract({left:0,top:0,width,height:1050}).resize(1050).toFile('work/top.png')}
}
})().catch(console.error).finally(()=>send('Browser.close'))

