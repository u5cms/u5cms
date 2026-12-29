<script>
function u5CleanFilter(value) {
return value.toLowerCase().replace(/[^a-z0-9!*]/g,'');
}

function u5UpdateFilterField(field,refresh) {
if (field.u5FilterComposing) return;
var before=field.value;
var clean=u5CleanFilter(before);
if (before!==clean) {
var start=field.selectionStart;
var end=field.selectionEnd;
var direction=field.selectionDirection;
field.value=clean;
if (typeof start==='number' && typeof end==='number') {
field.setSelectionRange(u5CleanFilter(before.slice(0,start)).length,
u5CleanFilter(before.slice(0,end)).length,direction);
}
}
field.style.width=field.value.length>6 ? field.value.length*6+'px' : '35px';
var match=document.getElementById('ifrautomatch');
if (refresh && match) match.src='fautomatch.ifr.php';
}

function u5FilterInput(field,event) {
if (!event || !event.isComposing) u5UpdateFilterField(field,true);
}

function dblftr() {
var field=document.getElementById('idgdf');
if(field.value=='**') {
if (document.cookie.indexOf('dblftr=')>-1){
// Existing saved filters are encoded with escape(), including legacy %u values.
field.value=unescape(('; '+document.cookie).split('; dblftr=')[1].split(';')[0]);
}
}
else {
document.cookie='dblftr='+escape(u5CleanFilter(field.value))+'; expires=Thu, 31 Dec 2037 12:00:00 GMT';
field.value='';
}
u5UpdateFilterField(field,false);
}
</script>
<input
id="idgdf"
type="text"
name="f"
autocapitalize="none"
spellcheck="false"
style="font-size:90%;width:30px;float:right;margin-right:-1px"
oninput="u5FilterInput(this,event)"
onmouseover="u5UpdateFilterField(this,true)"
onmouseout="u5UpdateFilterField(this,true)"
onfocus="u5UpdateFilterField(this,true)"
onblur="u5UpdateFilterField(this,true)"
onkeyup="u5FilterInput(this,event)"
ondblclick="dblftr();location.href=location.href.split('?')[0]+'?f='+this.value"
title="Filter; a-z, 0-9, !, *=Wildcard; Enter/Tab=Evoke; Dblclick=Reset"
onchange="u5UpdateFilterField(this,false);setfilter(this.value)"
value="<?php echo htmlXspecialchars($_GET['f'])?>">
<span id="fautomatch" style="float:right"></span><iframe id="ifrautomatch" style="display:none" src="fautomatch.ifr.php"></iframe>
<script>
if(location.href.indexOf('a.php')>0) document.getElementById('idgdf').style.display='none'
function setfilter(that) {
keepthat=u5CleanFilter(that);
setTimeout("location.href=location.href.split('?')[0]+'?f='+keepthat",333);
}
var u5FilterField=document.getElementById('idgdf');
u5FilterField.addEventListener('compositionstart',function() {
this.u5FilterComposing=true;
});
u5FilterField.addEventListener('compositionend',function() {
this.u5FilterComposing=false;
u5UpdateFilterField(this,true);
});
u5UpdateFilterField(u5FilterField,false);
</script>
