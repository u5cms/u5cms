const {chromium,firefox}=require('playwright');
const http=require('http');const fs=require('fs');
const common='<input name="youremail" value="sender@example.org"><input name="message_mandatory" value="A message"><input type="hidden" name="ouremail" value="owner@example.org"><input type="hidden" name="em2me" value="on"><input type="hidden" name="em2cu" value="on">';
const cases=[
 ['zero-input','<input name="x_mandatory" value="0">',true,{x_mandatory:'0'}],
 ['multiline','<textarea name="x_mandatory">Genève\nDeuxième ligne</textarea>',true,{x_mandatory:'Genève\nDeuxième ligne'}],
 ['empty-optional','<input name="optional" value="">',true,{optional:''}],
 ['select-zero','<select name="x_mandatory"><option value="0" selected>Zéro</option></select>',true,{x_mandatory:'0'}],
 ['select-entities','<select name="x_mandatory"><option value="Gen&#232;ve &amp; &#8364;" selected>French</option></select>',true,{x_mandatory:'Genève & €'}],
 ['select-label-value','<select name="x_mandatory"><option selected>  Café\n  du  Midi  </option></select>',true,{x_mandatory:'Café du Midi'}],
 ['select-nbsp','<select name="x_mandatory"><option selected>A&nbsp;B</option></select>',true,{x_mandatory:'A\u00a0B'}],
 ['disabled-input','<input name="x_mandatory" disabled>',true,{}],
 ['disabled-fieldset','<fieldset disabled><input name="x_mandatory"></fieldset>',true,{}],
 ['first-legend','<fieldset disabled><legend><input name="x_mandatory" value="legend"></legend><input name="y_mandatory"></fieldset>',true,{x_mandatory:'legend'}],
 ['second-legend','<fieldset disabled><legend>Heading</legend><legend><input name="x_mandatory"></legend></fieldset>',true,{}],
 ['nested-disabled','<fieldset disabled><legend>Heading</legend><fieldset><legend><input name="x_mandatory"></legend></fieldset></fieldset>',true,{}],
 ['legend-nested-enabled','<fieldset disabled><legend><span><input name="x_mandatory" value="nested"></span></legend></fieldset>',true,{x_mandatory:'nested'}],
 ['radio-choice','<input type="radio" name="x_mandatory" value="a"><input type="radio" name="x_mandatory" value="b" checked>',true,{x_mandatory:'b'}],
 ['checkbox-choice','<input type="checkbox" name="x_mandatory" checked>',true,{x_mandatory:'on'}],
 ['readonly-value','<input name="x_mandatory" readonly value="fixed">',true,{x_mandatory:'fixed'}],
 ['missing-input','<input name="x_mandatory">',false,{x_mandatory:''}],
 ['missing-radio','<input type="radio" name="x_mandatory" value="a">',false,{}],
 ['missing-checkbox','<input type="checkbox" name="x_mandatory">',false,{}],
 ['empty-select','<select name="x_mandatory"><option value="" selected>Choose</option></select>',false,{x_mandatory:''}],
 ['missing-first-legend','<fieldset disabled><legend><input name="x_mandatory"></legend></fieldset>',false,{x_mandatory:''}],
 ['disabled-option','<select name="x_mandatory"><option value="a" disabled selected>A</option></select>',false,{}],
 ['disabled-optgroup','<select name="x_mandatory"><optgroup disabled><option value="a" selected>A</option></optgroup></select>',false,{}],
 ['forged-option','<select name="x_mandatory"><option value="a" selected>A</option></select>',false,{x_mandatory:'a'},{x_mandatory:'forged'}]
];
(async()=>{const server=http.createServer((req,res)=>{let match=/^\/(\d+)$/.exec(req.url);let c=match?cases[Number(match[1])]:undefined;if(!c){console.log('NATIVE_AUXILIARY_REQUEST '+req.url);res.statusCode=req.url==='/favicon.ico'?204:404;res.end();return;}res.setHeader('Content-Type','text/html; charset=UTF-8');res.end('<!doctype html><form name="u5form">'+common+c[1]+'</form>');});await new Promise(r=>server.listen(0,'127.0.0.1',r));const out=[];
try{for(const [browserName,type] of [['chromium',chromium],['firefox',firefox]]){let browser=await type.launch();try{let page=await browser.newPage();for(let i=0;i<cases.length;i++){let [name,extra,allow,expected,override]=cases[i];await page.goto('http://127.0.0.1:'+server.address().port+'/'+i);let post=await page.evaluate(()=>Object.fromEntries(new FormData(document.forms.u5form).entries()));let actual=Object.fromEntries(Object.entries(post).filter(([k])=>!['youremail','message_mandatory','ouremail','em2me','em2cu'].includes(k)));if(JSON.stringify(actual)!==JSON.stringify(expected))throw Error(name+' native form mismatch '+JSON.stringify(actual));Object.assign(post,override??{});out.push({name:browserName+'/'+name,allow,html:'<form name="u5form">'+common+extra+'</form>',post});} }finally{await browser.close();}}}finally{await new Promise(r=>server.close(r));}fs.writeFileSync(process.argv[2],JSON.stringify(out));console.log('NATIVE_CONTROLS '+out.length+' serialisations checked');})().catch(e=>{console.error(e);process.exit(1);});
