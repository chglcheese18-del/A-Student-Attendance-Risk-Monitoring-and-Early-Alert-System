(function(){var d=document,r=d.documentElement;
function $(s,c){return (c||d).querySelector(s)}function $$(s,c){return [].slice.call((c||d).querySelectorAll(s))}
/* theme (remembered) */
var tb=$('#theme');if(tb)tb.onclick=function(){var t=r.dataset.theme==='dark'?'light':'dark';r.dataset.theme=t;try{localStorage.setItem('sarm-theme',t)}catch(e){}};
/* mobile menu */
var mb=$('#menu');if(mb){mb.onclick=function(){d.body.classList.toggle('nav-open')};$('.scrim').onclick=function(){d.body.classList.remove('nav-open')}}
d.addEventListener('keydown',function(e){if(e.key==='Escape')d.body.classList.remove('nav-open')});
/* count-up on the dashboard headline */
$$('[data-count]').forEach(function(el){var n=+el.dataset.count,t0=null;if(!n||matchMedia('(prefers-reduced-motion:reduce)').matches)return;
 function f(t){t0=t0||t;var p=Math.min((t-t0)/800,1);el.textContent=Math.round(n*p);if(p<1)requestAnimationFrame(f)}el.textContent=0;requestAnimationFrame(f)});
/* loading state on submit, auto-submit filters, toast */
$$('form[data-load]').forEach(function(f){f.addEventListener('submit',function(e){var b=e.submitter;if(b)b.classList.add('loading')})});
$$('[data-auto]').forEach(function(el){el.onchange=function(){el.form.submit()}});
var t=$('.toast');if(t){setTimeout(function(){t.classList.add('out')},4500);t.onclick=function(){t.classList.add('out')}}
/* attendance: live counts, progress, row colour, mark all present */
var ab=$('#att');if(ab){var rows=$$('.arow',ab);
 function upd(){var c={Present:0,Late:0,Absent:0,Excused:0,none:0};rows.forEach(function(row){var k=$('input:checked',row);row.dataset.s=k?k.value:'';c[k?k.value:'none']++});
  $$('[data-c]',ab).forEach(function(el){el.textContent=c[el.dataset.c]});$('#prog').style.width=Math.round((rows.length-c.none)/rows.length*100)+'%'}
 ab.addEventListener('change',upd);$('#allp').onclick=function(){$$('input[value=Present]',ab).forEach(function(i){i.checked=true});upd()};upd()}
/* students: instant search + filters */
var q=$('#q');if(q){var tr=$$('#tbl tbody tr'),fs=$('#fs'),fl=$('#fl'),sh=$('#shown'),none=$('#none');
 function flt(){var s=q.value.toLowerCase().trim(),n=0;tr.forEach(function(r){var ok=r.dataset.t.indexOf(s)>-1&&(!fs.value||r.dataset.s===fs.value)&&(!fl.value||r.dataset.l===fl.value);r.hidden=!ok;if(ok)n++});sh.textContent=n;none.hidden=n>0}
 q.oninput=fs.onchange=fl.onchange=flt}
})();
