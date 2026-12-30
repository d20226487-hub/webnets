<?php
/**
 * Website network generator app: /generator (UI) and /generator/api/* (JSON). Served by build/local-router.php.
 * Local use only: it writes data/ (SQLite, site configs) and dist/generated/.
 */
require_once __DIR__ . '/uiversion.php';
header('X-Gen-UI: ' . gen_ui_version()); // the UI's version, so an open tab notices an update (uiStale below)
if (str_starts_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/generator/api')) {
    require __DIR__ . '/api.php';
    return;
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache'); // the browser checks for a newer page every time instead of showing a cached one
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>WebNets</title>
<script>try { var t = localStorage.getItem('gen-theme'); if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t; } catch (e) {}</script>
<style>
:root{--bg:#F6F7F9;--panel:#FFFFFF;--line:#E1E4EA;--text:#14171F;--muted:#5D6575;--accent:#4F46E5;--accent-2:#EEF0FF;--ok:#13795B;--okbg:#E7F6EF;--warn:#A15C00;--warnbg:#FFF4E0;--bad:#B42318;--badbg:#FDECEA;color-scheme:light}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]){--bg:#0E1116;--panel:#161A22;--line:#262C38;--text:#E7EAF0;--muted:#99A1B3;--accent:#8B85FF;--accent-2:#1E2140;--ok:#4ADE9B;--okbg:#12291F;--warn:#F2B35B;--warnbg:#2B2112;--bad:#FF8A80;--badbg:#2E1513;color-scheme:dark}}
:root[data-theme=dark]{--bg:#0E1116;--panel:#161A22;--line:#262C38;--text:#E7EAF0;--muted:#99A1B3;--accent:#8B85FF;--accent-2:#1E2140;--ok:#4ADE9B;--okbg:#12291F;--warn:#F2B35B;--warnbg:#2B2112;--bad:#FF8A80;--badbg:#2E1513;color-scheme:dark}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
a{color:var(--accent)}header.top{display:flex;flex-wrap:wrap;align-items:center;gap:8px 18px;padding:12px 24px;border-bottom:1px solid var(--line);background:var(--panel)}
header.top h1{margin:0;font-size:18px}header.top nav{display:flex;flex-wrap:wrap;gap:4px;font-size:14px}header.top .sp{flex:1}
header.top nav a{padding:6px 12px;border-radius:8px;color:var(--muted);text-decoration:none;font-weight:600}
header.top nav a:hover{color:var(--text);background:var(--bg)}header.top nav a[aria-current]{color:var(--accent);background:var(--accent-2)}
.prefs{display:flex;gap:6px;align-items:center}.prefs select{padding:5px 8px;font-size:13px}
details.more{margin-top:16px}details.more>summary{cursor:pointer;font-weight:600;padding:10px 14px;border:1px solid var(--line);border-radius:10px;background:var(--panel);list-style-position:inside}
details.more[open]>summary{margin-bottom:6px}#types{min-width:0}.tset-box{grid-template-columns:minmax(0,1fr)}.tset-box label:has(>select){max-width:100%}.tset-box select{min-width:0;max-width:100%}.pwhy{flex-basis:100%;font-size:13px;color:var(--warn)}.pwhy button{padding:3px 10px;font-size:13px;margin-left:4px}#jmoresum{display:block;margin:2px 0 0 18px;font-size:13px;font-weight:400}#jmore[open] #jmoresum{display:none}#jmore{margin:0 0 18px}#jmore[open]>summary{margin-bottom:14px}
.bpanel{margin:10px 0 4px;padding:14px 16px;border:1px solid var(--line);border-radius:10px;background:var(--panel);display:grid;gap:12px;max-width:760px}
.bhead{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px}.bhead b{margin-right:auto}
button.link{background:none;border:0;padding:4px 2px;color:var(--accent);font-weight:600}
.btypes{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,240px),1fr));gap:8px 16px}.btypes label{display:flex;gap:8px;align-items:center;font-size:14px}
[hidden]{display:none!important}
/* markets */.mtop{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr));gap:16px;margin:14px 0}.mtop h3{margin-top:0}.mtop p{margin:6px 0;font-size:14px}
.mnav{position:sticky;top:0;z-index:3;display:flex;flex-wrap:wrap;gap:4px;padding:10px 0;background:var(--bg);border-bottom:1px solid var(--line);margin-bottom:14px}.mnav a{padding:6px 10px;border-radius:8px;font-size:14px;font-weight:600;text-decoration:none;color:var(--muted)}.mnav a:hover{background:var(--panel);color:var(--text)}
.mform{display:grid;gap:16px}.msec h3{margin:0 0 14px;font-size:18px}.msec h4{margin:18px 0 6px}.msec{scroll-margin-top:60px}.mhelp{font-size:13px!important;line-height:1.5}
.mform .field{display:grid;gap:6px;margin-bottom:18px}.mform .lbl{font-weight:650}.mform input[type=text],.mform textarea{font:14px system-ui,sans-serif;padding:8px 10px;border-radius:8px;border:1px solid var(--line);background:var(--panel);color:var(--text);max-width:100%}
.mform textarea{width:100%;resize:vertical}.inl{display:inline-flex;align-items:center;gap:8px;font-size:14px}.mchecks{display:flex;flex-wrap:wrap;gap:8px 20px}
.mgrid{display:flex;flex-wrap:wrap;gap:4px 18px}.mstack{display:grid;gap:6px}.mloc{display:grid;grid-template-columns:34px 1fr;align-items:center;gap:8px}.mloc>span:first-child{font:600 12px ui-monospace,monospace;color:var(--muted)}
.mloc input{width:100%}.mloc3{display:flex;gap:6px;align-items:center}.mprev{display:grid;gap:4px;font-size:15px}.mshare{margin:0;padding-left:22px;display:grid;gap:4px;max-width:360px}.mshare li{display:flex;align-items:center;gap:6px}.mshare button{padding:2px 8px}
.ferr{color:var(--bad);font-size:13px}.bad-f>input,.bad-f input,.bad-f select{border-color:var(--bad)!important}.okmsg{color:var(--ok);font-size:14px}
.msavebar{position:sticky;bottom:0;z-index:3;display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:12px 16px;background:var(--panel);border:1px solid var(--line);border-radius:12px;box-shadow:0 -4px 16px rgba(0,0,0,.06)}
.mkt-table td{vertical-align:middle}.tdes{display:flex;flex-wrap:wrap;gap:4px 12px}.tdes .inl{font-size:13px}.tsec td{vertical-align:top}.tsec td button{padding:2px 7px;font-size:12px}.tpages{display:flex;flex-wrap:wrap;gap:6px}.tpages button{padding:6px 10px;font-size:13px}.tangles{display:grid;gap:10px}.tangle{display:grid;gap:8px;padding:12px 14px}.tangle .field{margin-bottom:6px}.tlim{gap:6px 12px;font-size:13px}.trules{display:grid;gap:6px;margin-bottom:8px}.mform select{max-width:380px}
.dsites{display:grid;gap:6px}.dsites h4{margin:6px 0 0;font-size:13px;color:var(--muted);font-weight:600}.dsite{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,240px);gap:6px 12px;align-items:center;font-size:14px}.dsite label{display:flex;gap:8px;align-items:center;min-width:0}.dsite input[type=text]{width:100%;padding:5px 8px;font-size:13px}.dsite .err{grid-column:1/-1;margin:0;font-size:13px}
.bfoot{display:flex;flex-wrap:wrap;align-items:center;gap:12px}.bfoot a[aria-disabled]{opacity:.5;pointer-events:none}.bnote{margin:0;font-size:13px}
main{max-width:1280px;margin:0 auto;padding:20px 24px 60px}h2{margin:0 0 4px;font-size:22px}h3{margin:22px 0 10px;font-size:16px}
.muted{color:var(--muted)}.row{display:flex;flex-wrap:wrap;align-items:center;gap:10px}.sp{flex:1}
button,.btn{font:600 14px system-ui,sans-serif;border-radius:8px;border:1px solid var(--line);background:var(--panel);color:var(--text);padding:8px 14px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
button.primary,.btn.primary{background:var(--accent);border-color:var(--accent);color:#fff}button.danger{color:var(--bad)}button:disabled{opacity:.5;cursor:default}
button:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
input[type=text],input[type=number],input[type=search],select{font:14px system-ui,sans-serif;padding:8px 10px;border-radius:8px;border:1px solid var(--line);background:var(--panel);color:var(--text);max-width:100%}
.pfiles{margin-top:16px;padding-top:14px;border-top:1px solid var(--line)}.pflist{list-style:none;margin:10px 0 0;padding:0;display:grid;gap:6px}.pflist li{display:flex;flex-wrap:wrap;align-items:center;gap:4px 12px}.pflist .muted{font-size:13px}.pflist button{padding:4px 10px;font-size:13px}#pf-msg{margin-top:6px;font-size:13px}
.stabs{display:flex;flex-wrap:wrap;gap:4px;margin:0 0 18px;border-bottom:1px solid var(--line)}.stabs a{padding:8px 14px;color:var(--muted);text-decoration:none;font-weight:600;border-bottom:2px solid transparent;margin-bottom:-1px}.stabs a:hover{color:var(--text)}.stabs a[aria-current]{color:var(--accent);border-bottom-color:var(--accent)}
.bfacts{margin:14px 0}.bfgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:4px 18px}.bfgrid .field{margin-bottom:12px}.bfstate{display:flex;flex-wrap:wrap;gap:6px;align-items:center;font-size:13px}.bfq{font-size:12px}.bffound input{border-color:var(--ok)}.linkish{border:0;background:none;padding:0;color:var(--accent);font-weight:600;font-size:13px;cursor:pointer}.bf-msg.ok{color:var(--ok)}
.vlgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:0 16px}.vlgrid input[type=number]{width:100%}
.usage{margin:8px 0;font-size:14px}.usage .warnx{color:var(--warn)}.pusage{margin:0 0 22px}.utable{width:100%;border-collapse:collapse;font-size:14px}.utable th,.utable td{text-align:left;padding:6px 8px;border-bottom:1px solid var(--line)}
.seo{margin:14px 0}.seorow{margin-top:8px;padding-top:8px;border-top:1px dashed var(--line)}.seorow .acts button{padding:4px 10px;font-size:13px}.seonote{margin:6px 0 0;font-size:13px;white-space:pre-wrap}#v-msg.ok{color:var(--ok)}#v-msg.err{color:var(--bad)}#vf .inl{display:flex}
.poffers{display:grid;gap:10px;margin:6px 0 8px}.pofr{padding:12px;display:grid;gap:8px}.pofg{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px}.pofg .pof:has([data-f="title"]){grid-column:span 2}.pof{display:grid;gap:3px;font-size:13px}.pof[hidden]{display:none}.pof span{color:var(--muted)}
.pfacts{display:grid;gap:6px;margin:6px 0 8px}.pfrow{display:grid;grid-template-columns:minmax(160px,260px) 1fr auto;gap:6px 10px;align-items:center}.pfrow .pf-fq{grid-column:1/-1;font-size:12px}.pfrow .pf-fname{font-size:14px}.pfrow button{padding:4px 10px}@media (max-width:640px){.pfrow{grid-template-columns:1fr auto}.pfrow .pf-fval{grid-column:1/-1;grid-row:2}}
.pout{margin:0 0 22px}.poutlist{display:grid;gap:6px;margin:10px 0}.poutlist .inl{display:flex}
.pinfo{margin:14px 0 22px}.pcsw{display:inline-flex;align-items:center;gap:6px;margin:0 14px 4px 0}.pcsw i{display:inline-block;width:18px;height:18px;border:1px solid var(--line);border-radius:5px}.pf-cwhy{max-width:230px;font-size:12px}.plogo{display:inline-flex;gap:8px;align-items:center}.plogo span{display:inline-flex;align-items:center;justify-content:center;min-width:64px;height:56px;padding:6px 10px;border:1px solid var(--line);border-radius:10px}.plogo img{max-height:40px;max-width:220px}.spgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:12px;margin:12px 0}.spcard{border:1px solid var(--line);border-radius:10px;padding:14px 16px;font-size:14px}.spcard header{display:flex;align-items:center;gap:12px}.spcard svg{flex:none}.spcard h3{margin:0;flex:1}.spcard p{margin:10px 0 0;overflow-wrap:anywhere}.spcard .lbl{display:block;margin:0 0 2px}.spset{display:grid;gap:8px}.spset>*{margin:0}.sppin{display:flex;align-items:center;gap:8px;max-width:420px;border:1px solid var(--line);border-radius:8px;padding:4px 4px 4px 10px}.sppin svg,.spex svg{flex:none;width:20px;height:20px}.sppin b{flex:1;min-width:0;font-weight:500}.sppin button{padding:4px 9px}.spset select{max-width:420px;width:100%}.spset .inl select,.spset .inl input[type=number]{width:auto}.spex{display:grid;gap:4px;font-size:13px}.spedit{display:grid;gap:8px;margin:10px 0 0}.spl{display:flex;gap:4px;align-items:center}.spl>div{flex:1;display:grid;gap:4px;min-width:0}.spl label{display:flex;gap:6px;align-items:center;font-size:12px}.spl label span{flex:none;width:24px}.spl input{flex:1;min-width:0;width:100%;padding:6px 8px}.spl button{padding:6px 9px}.spedit select{width:100%;min-width:0}.sphead{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.sphead .lbl{margin:0!important}.sphead button{margin-left:auto;padding:3px 10px;font-size:13px}.sppics{display:grid;grid-template-columns:repeat(4,1fr);gap:4px;margin:12px 0 0}.sppics a{display:block;border-radius:6px;overflow:hidden}.sppics a:first-child{grid-column:1/-1}.sppics img{display:block;width:100%;height:auto;aspect-ratio:3/2;object-fit:cover}.sppics a:first-child img{aspect-ratio:2/1}.slgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin:12px 0}.slcard{margin:0;border:1px solid var(--line);border-radius:10px;overflow:hidden}.slcard.pool{border-color:var(--accent,#4f46e5)}.slcard img{display:block;width:100%;height:auto;aspect-ratio:36/25;object-fit:cover}.slcard figcaption{display:grid;gap:2px;padding:8px 10px;font-size:13px}.slres{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:6px;max-height:320px;overflow:auto;margin:8px 0;padding:2px}.slopt{display:flex;gap:8px;align-items:center;padding:4px;text-align:left;font-weight:400;font-size:13px;line-height:1.3}.slopt img{width:72px;height:auto;aspect-ratio:36/25;object-fit:cover;border-radius:4px;flex:none}.slopt>span{display:grid;min-width:0}.slopt b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.slopt.on{border-color:var(--accent,#6d5dfc);box-shadow:inset 0 0 0 1px var(--accent,#6d5dfc)}.slsel{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.slchip{display:inline-flex;align-items:center;gap:6px;padding:2px 2px 2px 4px;border:1px solid var(--line);border-radius:8px;font-size:13px}.slchip img{width:40px;height:auto;border-radius:3px}.slchip button{padding:0 7px;min-width:0}#jf-slots input[type=number]{width:84px}.pdl{display:grid;grid-template-columns:minmax(140px,220px) 1fr;gap:8px 16px;margin:14px 0 0}.pdl dt{font-weight:650}.pdl dd{margin:0}@media (max-width:640px){.pdl{grid-template-columns:1fr}.pdl dd{margin-bottom:6px}}#pf .inl{display:flex}
.card{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:16px}
.list{display:grid;gap:10px;margin-top:14px}.list a.item{display:flex;align-items:center;gap:12px;padding:14px 16px;background:var(--panel);border:1px solid var(--line);border-radius:12px;color:var(--text);text-decoration:none}
.list a.item:hover{border-color:var(--accent)}.chip{display:inline-block;padding:2px 9px;border-radius:999px;background:var(--bg);border:1px solid var(--line);font-size:12px;color:var(--muted);white-space:nowrap}
.chip.ok{background:var(--okbg);color:var(--ok);border-color:transparent}.chip.warn{background:var(--warnbg);color:var(--warn);border-color:transparent}.chip.bad{background:var(--badbg);color:var(--bad);border-color:transparent}.chip.auto{border-style:dashed}
form .field{display:grid;gap:6px;margin-bottom:16px}form label.lbl{font-weight:600}
table{border-collapse:collapse;width:100%}th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line);vertical-align:top;font-size:14px}th{font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.types td{padding:10px}.wn{display:block;margin-top:4px;padding:6px 8px;border-radius:8px;background:var(--warnbg);color:var(--warn);font-size:12px;max-width:300px}
.axis label.blk{color:var(--warn)}.axis label.off{opacity:.45;text-decoration:line-through;cursor:not-allowed}.axis label.blk::after{content:"⚠";font-size:12px}
.brows{display:grid;gap:8px}tr.tset>td{padding:4px 10px 14px 34px;border-top:0}.tset .tset-box{margin:0;padding:12px 14px;border:1px solid var(--line);border-left:3px solid var(--accent,#6d5dfc);border-radius:10px;background:var(--panel)}.tset .tset-box+.tset-box{margin-top:10px}.tset-for{font-weight:400;font-size:13px}@media (max-width:720px){tr.tset>td{padding:4px 0 12px}}.shots{display:flex;flex-wrap:wrap;gap:12px;margin:4px 0 8px}.shot{display:grid;gap:8px;width:196px;padding:10px;border:1px solid var(--line);border-radius:12px;background:var(--panel)}.shot.main{border-color:var(--accent,#6d5dfc)}.shot-head{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:13px}.shot-rm{min-width:30px;padding:2px 8px}.shot-frames{display:flex;gap:8px;align-items:flex-end;justify-content:center}.shot-f{overflow:hidden;border:4px solid #15171c;border-radius:16px;background:#000}.shot-f img{display:block;width:100%;height:100%;object-fit:cover}.shot-f.n{width:76px;aspect-ratio:9/19.5}.shot-f.w{width:86px;aspect-ratio:9/16}.shot-l{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:13px}.shot-l select{padding:4px 6px}.shot .shot-alt{width:100%;font-size:13px;padding:6px 8px}.shot-add{min-height:120px;width:196px;border-style:dashed}.shot-add.main{min-height:160px}.jrrow{gap:8px 14px;align-items:center;flex-wrap:wrap;margin:2px 0 6px}.jrrow input{width:84px}.jkrow{display:grid;gap:8px;align-items:center;grid-template-columns:minmax(140px,1.3fr) minmax(120px,1fr) minmax(150px,1fr) auto auto}.jkrow .jkp0,.jkrow .jkp1{width:60px}@media (max-width:720px){.jkrow{grid-template-columns:1fr auto}.jkrow .jkdom,.jkrow .jkpay{grid-column:1/-1}}.jlrows{display:grid;gap:8px;margin:6px 0 8px}.jlrow{flex-wrap:nowrap}.jlrow .jlq{flex:1;min-width:0;appearance:none}.jlq::-webkit-search-cancel-button{display:none}.jlq::-webkit-calendar-picker-indicator{opacity:.55}.jlq.bad{border-color:#e5484d}.brow{display:grid;grid-template-columns:minmax(140px,1.4fr) minmax(140px,1.4fr) auto minmax(120px,1fr) auto;gap:8px;align-items:center}
.brow .cl{display:inline-flex;align-items:center;gap:6px;font-size:13px;white-space:nowrap}
@media (max-width:720px){.types table,.types tbody,.types tr,.types td{display:block;width:auto}.types thead{display:none}.types tr{border-top:1px solid var(--line);padding:6px 0}.types td{padding:6px 4px}.wn{max-width:none}}
@media (max-width:720px){.brow{grid-template-columns:1fr 1fr;padding:10px;border:1px solid var(--line);border-radius:10px}.brow input[type=text]{grid-column:1/-1}}.axis{display:flex;flex-wrap:wrap;gap:6px 14px;margin:2px 0 6px}.axis b{font-size:12px;color:var(--muted);font-weight:600;width:100%}
.axis label,.brands label{display:inline-flex;align-items:center;gap:6px;font-size:14px}.brands{display:flex;flex-wrap:wrap;gap:8px 18px}
.colors{display:flex;flex-wrap:wrap;gap:14px}.colors .c{display:grid;gap:6px;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:var(--panel)}
.colors input[type=color]{width:56px;height:36px;padding:0;border:1px solid var(--line);border-radius:8px;background:none}
.note{padding:10px 12px;border-radius:10px;background:var(--warnbg);color:var(--warn);font-size:14px}.err{padding:10px 12px;border-radius:10px;background:var(--badbg);color:var(--bad)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px}
/* forms (job form, editors, settings): larger, calmer type */#jf .lbl,#ef .lbl,.card .lbl{font-size:15px;font-weight:650;letter-spacing:-.005em}#jf .field,#ef .field{gap:8px;margin-bottom:22px}#jf .field>.muted,#ef .muted,#jf .field>span.muted{font-size:14px!important;line-height:1.55}#jf input[type=text],#jf input[type=number],#jf input[type=search],#jf select,#ef select,#ef input{font-size:15px;padding:10px 12px}#jf .axis b{font-size:13px;color:var(--text);opacity:.75;letter-spacing:.02em}#jf .axis label{font-size:15px}#jf .axis{gap:8px 18px;margin:4px 0 10px}#jf .axis small{font-size:13px!important;line-height:1.5}#jf .types td{padding:12px 10px}#jf .types strong{font-size:16px}
#sites>section{margin-top:40px;padding-top:28px;border-top:1px solid var(--line)}#sites>section:first-child{margin-top:16px;padding-top:0;border-top:0}#sites>section>h3{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 18px;font-size:24px;font-weight:700;letter-spacing:-.01em}#sites>section>h3 .muted{font-size:18px;font-weight:500}@media (max-width:720px){#sites>section{margin-top:28px;padding-top:20px}#sites>section>h3{font-size:20px}}
.site{background:var(--panel);border:1px solid var(--line);border-radius:12px;overflow:hidden;display:flex;flex-direction:column}
.thumb{position:relative;aspect-ratio:16/10;overflow:hidden;background:var(--bg);border-bottom:1px solid var(--line)}
.thumb iframe{position:absolute;top:0;left:0;width:1280px;height:800px;border:0;transform-origin:0 0;pointer-events:none}
.thumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:top}
.pager{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:10px 0 4px}.pager button{padding:5px 11px;font-size:13px}.pager button[aria-current]{background:var(--accent);border-color:var(--accent);color:#fff}
.thumb .st{position:absolute;inset:0;display:grid;place-items:center;color:var(--muted);font-size:14px;text-align:center;padding:12px}
.site .body{padding:12px 14px;display:grid;gap:8px}.site .name{font-weight:700}.chips{display:flex;flex-wrap:wrap;gap:6px}
.site .acts{display:flex;flex-wrap:wrap;gap:8px;padding:0}.site .acts .btn{padding:6px 10px;font-size:13px}
.bar{height:6px;border-radius:6px;background:var(--line);overflow:hidden;margin:10px 0}.bar i{display:block;height:100%;background:var(--accent);transition:width .3s}
.matrix{overflow-x:auto}.matrix td.v{text-align:center;font-variant-numeric:tabular-nums;white-space:nowrap}.matrix td.v small{display:block;color:var(--muted);font-size:11px}
.matrix td.low{background:var(--warnbg)}.matrix td.self{background:var(--bg)}
.dt td,.dt th{vertical-align:top}.dt .pct{font-weight:700;font-variant-numeric:tabular-nums}.dt small{display:block;color:var(--muted);font-size:12px}
.notice{display:flex;gap:10px;align-items:flex-start;margin:10px 0;padding:10px 12px;border-radius:10px;background:var(--warnbg);color:var(--warn);font-size:14px}
.mamsg{padding:8px 12px;border-radius:10px;white-space:pre-wrap;font-size:14px}.mamsg.u{background:var(--accent,#4F46E5);color:#fff;justify-self:end;max-width:85%}.mamsg.a{background:rgba(127,127,127,.12);display:grid;gap:8px}.mamsg.w{opacity:.75;font-size:13px}.mamsg.e{color:#DC2626}
.masug{border:1px solid rgba(127,127,127,.3);border-radius:8px;padding:8px;display:grid;gap:4px;white-space:normal}.masug .old{text-decoration:line-through;opacity:.6}.masug .new{font-weight:500}.masug button{justify-self:start;padding:2px 10px;font-size:13px}
.spin{flex:none;width:14px;height:14px;margin-top:2px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion:reduce){.spin{animation:none}}
#diff.stale table,#diff.stale .ov{opacity:.45}
.ov td,.ov th{text-align:left}.ov a{color:inherit}
.legend{display:flex;flex-wrap:wrap;gap:6px 10px;margin:8px 0 4px;font-size:13px}
details.warn summary{cursor:pointer;color:var(--warn);font-size:13px}details.warn ul{margin:6px 0 0;padding-left:18px;font-size:12px;color:var(--muted)}
/* Справка (user guide) */
.docs{display:grid;grid-template-columns:240px minmax(0,1fr);gap:40px;align-items:start}
.dtoc{position:sticky;top:16px;max-height:calc(100vh - 32px);overflow:auto;font-size:14px}
.dtoc summary{font-weight:650;cursor:pointer;padding:6px 0;list-style:none}.dtoc summary::-webkit-details-marker{display:none}
.dtoc ol{margin:6px 0 0;padding:0;list-style:none;counter-reset:d;display:grid;gap:2px}
.dtoc li{counter-increment:d}.dtoc a{display:block;padding:6px 10px;border-radius:8px;color:var(--muted);text-decoration:none;line-height:1.35}
.dtoc a::before{content:counter(d) ". ";font-variant-numeric:tabular-nums;opacity:.7}
.dtoc a:hover{background:var(--accent-2);color:var(--text)}.dtoc a[aria-current]{background:var(--accent-2);color:var(--accent);font-weight:600}
.dbody{max-width:780px;font-size:16px;line-height:1.65;min-width:0}
.dkicker{margin:0;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--accent);font-weight:600}
.dh1{margin:6px 0 18px;font-size:30px;line-height:1.15;letter-spacing:-.01em}
.dbody section{padding:18px 0 22px;border-top:1px solid var(--line);scroll-margin-top:16px}
.dbody section:first-of-type{border-top:0;padding-top:0}
.dbody h2{font-size:22px;margin:0 0 10px}.dbody h3{font-size:17px;margin:20px 0 8px}
.dbody p,.dbody ul,.dbody ol{margin:0 0 12px}.dbody li{margin:4px 0}
.dbody code{font:13px/1.4 ui-monospace,SFMono-Regular,Consolas,monospace;background:var(--bg);border:1px solid var(--line);border-radius:6px;padding:1px 6px;overflow-wrap:anywhere}
.dbody .steps{padding-left:22px}.dbody .steps li{margin:8px 0}
.dtable{width:100%;border-collapse:collapse;margin:8px 0 14px;font-size:15px}
.dtable th,.dtable td{border-top:1px solid var(--line);padding:10px 12px;vertical-align:top;text-align:left}
.dtable th{width:30%;font-weight:600}.dtable tr:first-child th,.dtable tr:first-child td{border-top:0}
.dnote,.dtip{margin:14px 0;padding:12px 14px;border-radius:10px;font-size:15px}
.dnote{background:var(--accent-2);border-left:3px solid var(--accent)}.dtip{background:var(--okbg);border-left:3px solid var(--ok)}
.dmuted{color:var(--muted);font-size:14px}
.dbody details{border:1px solid var(--line);border-radius:10px;padding:0 14px;margin:8px 0;background:var(--panel)}
.dbody details summary{cursor:pointer;padding:12px 0;font-weight:600}.dbody details p{margin:0 0 12px}
@media (max-width:860px){.docs{grid-template-columns:1fr;gap:16px}.dtoc{position:static;max-height:none;border:1px solid var(--line);border-radius:10px;padding:4px 12px;background:var(--panel)}
.dtoc summary::after{content:" ▾";color:var(--muted)}.dh1{font-size:24px}.dtable,.dtable tbody,.dtable tr,.dtable th,.dtable td{display:block;width:auto}
.dtable th{padding:10px 0 2px;border-top:1px solid var(--line)}.dtable td{border-top:0;padding:0 0 10px}}
@media (max-width:640px){main{padding:16px}header.top{padding:12px 16px}.types th:nth-child(3){display:none}}
</style>
</head>
<body>
<header class="top"><h1 id="apptitle">WebNets</h1><nav id="topnav"></nav><span class="sp"></span>
<div class="prefs"><select id="ui-lang"><option value="en">EN</option><option value="ru">RU</option></select><select id="ui-theme"></select></div></header>
<main id="main" aria-live="polite"></main>
<template id="gen-docs"><?php readfile(__DIR__ . '/docs.html'); ?></template>
<script>
(function () {
  var main = document.getElementById('main'), CAT = null, poll = null;
  var RU = {
    'User guide': 'Справка',
    'Projects': 'Проекты', 'Thresholds': 'Пороги', 'Settings': 'Настройки', 'Gallery': 'Галерея',
    'Language': 'Язык', 'Theme': 'Тема', 'Auto': 'Авто', 'Light': 'Светлая', 'Dark': 'Тёмная',
    'Difference thresholds': 'Пороги различий',
    'How different every generated site must be from the sites it is compared with (same type). The generator checks each site after it is built; a site under a threshold gets a new plan (new seed, another style, the next hero layout, then a free section order and free layouts) and is rebuilt, up to the rebuilds limit. It keeps the best version; a site that still misses a threshold is flagged on the job page.':
      'Насколько каждый сгенерированный сайт должен отличаться от сайтов, с которыми его сравнивают (того же типа). Генератор проверяет каждый сайт после сборки; сайт ниже порога получает новый план (новый seed, другой стиль, следующий макет первого экрана, затем свободный порядок секций и свободные макеты) и пересобирается, но не больше заданного числа раз. Сохраняется лучшая версия; сайт, который так и не достиг порога, отмечается на странице задания.',
    'Minimum code difference, %': 'Минимальное различие кода, %',
    'Share of CSS rules and HTML that differ (renamed classes, whitespace and order do not count). Checked in milliseconds after each build. Default {0}.':
      'Доля отличающихся CSS-правил и HTML (переименованные классы, пробелы и порядок не учитываются). Проверяется за миллисекунды после каждой сборки. По умолчанию {0}.',
    'Check visual difference': 'Проверять визуальное различие',
    'Minimum visual difference, %': 'Минимальное визуальное различие, %',
    'Share of the first screen that visibly changes, desktop (1280×800) and phone (375×667) averaged. Measured from screenshots once the job is built, which adds about 2 seconds per site. Default {0}.':
      'Доля первого экрана, которая заметно отличается, в среднем для компьютера (1280×800) и телефона (375×667). Измеряется по скриншотам после сборки задания, около 2 секунд на сайт. По умолчанию {0}.',
    'Style variants': 'Варианты стилей', 'Each preset also in its light or dark version and in 6 colour rotations (120 styles instead of 10); a site that only looks too alike swaps light and dark first. Off: the 10 presets as they are.': 'Каждый пресет также в светлой или тёмной версии и в 6 поворотах цвета (120 стилей вместо 10); сайт, который похож только внешне, сначала меняет светлую тему на тёмную или наоборот. Выключено: 10 пресетов как есть.',
    'Compare with': 'Сравнивать с', 'Sites of every job': 'Сайтами всех заданий', 'Sites of the same project': 'Сайтами того же проекта', 'Sites of the same job only': 'Только сайтами того же задания',
    'Rebuilds per check': 'Пересборок на проверку',
    'How many times a site under a threshold is re-planned and rebuilt, for the code check and again for the visual check. 0 = measure only, never rebuild. Default {0}.':
      'Сколько раз сайт ниже порога перепланируется и пересобирается: для проверки кода и ещё раз для визуальной проверки. 0 = только измерять, не пересобирать. По умолчанию {0}.',
    'Save': 'Сохранить', 'Saved.': 'Сохранено.',
    'New thresholds apply to the next build. Use Rebuild all on a job to check its sites again.': 'Новые пороги действуют со следующей сборки. Чтобы проверить сайты задания заново, нажмите «Пересобрать всё».',
    'A project holds the jobs that generate its sites. Sites are compared inside the project and against every other job.': 'Проект объединяет задания, которые генерируют его сайты. Сайты сравниваются внутри проекта и со всеми остальными заданиями.',
    'New project name': 'Название нового проекта', 'Create project': 'Создать проект', 'No projects yet.': 'Проектов пока нет.',
    '{0} jobs': 'заданий: {0}', '{0} sites': 'сайтов: {0}', '{0} / {1} sites': '{0} / {1} сайтов',
    'New job': 'Новое задание', 'Delete project': 'Удалить проект', 'Jobs': 'Задания',
    'Project information': 'Информация о проекте', 'Project name': 'Название проекта', 'Licence issued by': 'Кем выдана лицензия',
    'Who issued the brand\'s licence, as it reads in the footer line «… licence no. …, issued by …», e.g. «Curaçao Gaming Control Board». Empty: the market\'s regulator.': 'Кто выдал лицензию бренда — так, как читается в строке подвала «… лицензия № …, выдана …», например «Curaçao Gaming Control Board». Пусто — регулятор рынка.',
    'The licence number shown on every site of the project (brand facts can give a brand its own). Empty: the brand\'s.': 'Номер лицензии на всех сайтах проекта (в фактах бренда можно задать бренду свой). Пусто — номер бренда.',
    'The short label in trust badges and app info, e.g. «Лицензия Кюрасао». Empty: «Licence issued by» above (or the number; without any project licence, the market\'s «Лицензия РК»).': 'Короткая подпись в значках доверия и данных приложения, например «Лицензия Кюрасао». Пусто — «Кем выдана лицензия» выше (или номер; а если лицензия проекта не задана — значок рынка «Лицензия РК»).',
    'The brand data changed (licence, facts, offers or logo). These jobs\u2019 sites still show the previous data:': 'Данные бренда изменились (лицензия, факты, акции или логотип). На сайтах этих заданий пока прежние:',
    'Update the data': 'Обновить данные', '{0} left as the template: figures not in the brand data': 'оставлено как в шаблоне: {0} (цифры не из данных бренда)', 'Offers': 'Акции', '+ Add an offer': '+ Добавить акцию', 'No offers: the sites show example offers.': 'Акций нет: сайты показывают пример акций.',
    'The brand\u2019s real offers. They replace the example offers on every site of the project (offer cards, promo codes, bonus tables) and go to the AI. «Fill from the project» lists the offers the information and files describe.':
      'Настоящие акции бренда. Они заменяют пример акций на всех сайтах проекта (карточки акций, промокоды, таблицы бонусов) и передаются ИИ. «Заполнить из проекта» находит акции, описанные в информации и файлах.',
    '{0} offers found in the project. Check them and save.': 'Найдено акций в проекте: {0}. Проверьте и сохраните.', 'The project information and documents describe no other offers.': 'В информации и документах проекта других акций нет.',
    'Welcome bonus': 'Приветственный бонус', 'Deposit bonus': 'Бонус на депозит', 'Free bets': 'Фрибеты', 'Promo code': 'Промокод', 'Odds boost': 'Повышенные коэффициенты', 'Cashback': 'Кешбэк',
    'Loyalty programme': 'Программа лояльности', 'Tournament': 'Турнир', 'Deposit match (%, up to)': 'Процент к депозиту (%, до)', 'Boost (%)': 'Повышение (%)', 'Cashback (%, up to)': 'Кешбэк (%, до)',
    'Free bet amount': 'Сумма фрибета', 'Free spins': 'Фриспины', 'Prize pool': 'Призовой фонд', 'Title': 'Название', 'Percent': 'Процент', 'Up to (amount)': 'До (сумма)', 'Amount': 'Сумма',
    'Number of free spins': 'Количество фриспинов', 'Wagering (×)': 'Вейджер (×)', 'Min deposit': 'Мин. депозит', 'Max bet': 'Макс. ставка', 'Min odds': 'Мин. коэффициент', 'Days to use it': 'Дней на использование',
    'Valid until': 'Действует до', 'Conditions (who can claim, main terms)': 'Условия (кто может получить, главные условия)', 'Type': 'Тип', 'Value': 'Размер',
    'The project has no information or documents to read the offers from. Fill in «Project information» or upload a document first.': 'В проекте нет информации или документов, из которых можно взять акции. Сначала заполните «Информацию о проекте» или загрузите документ.', 'Minimum deposit (in the market currency)': 'Минимальный депозит (в валюте рынка)', 'Fastest withdrawal, minutes': 'Самый быстрый вывод, минут', 'Payment methods (comma separated)': 'Способы оплаты (через запятую)',
    'Tagline': 'Слоган', 'Its position: from 1 to {0} (the number of brands in the ranking), the first number not above the second.': 'Место: от 1 до {0} (число брендов в рейтинге), первое число не больше второго.', 'Rankings': 'Рейтинги', 'for every casino review site of this job': 'для всех сайтов-обзоров казино в этом задании', 'Your brand’s score: from': 'Оценка вашего бренда: от', 'Its position: from': 'Его место: от',
    'places': 'места', 'Highest place': 'Самое высокое место', 'Lowest place': 'Самое низкое место',
    '«{0}»: its places from 1 to {1} (the number of brands in the ranking), the first number not above the second.': '«{0}»: места от 1 до {1} (число брендов в рейтинге), первое число не больше второго.',
    'These places do not fit together: two competitors would need the same place, or a competitor would need your brand’s place. Widen a range of places.': 'Эти места не сочетаются: двум конкурентам понадобилось бы одно место или конкуренту — место вашего бренда. Расширьте диапазон мест.',
    '«{0}»: its places, the first number not above the second.': '«{0}»: места — первое число не больше второго.',
    'Competitors': 'Конкуренты', '+ Add competitor': '+ Добавить конкурента', 'Competitor name': 'Название конкурента', 'Withdrawal time per reviews, e.g. 10 min – 1 h (optional)': 'Срок вывода по отзывам, напр. 10 min – 1 h (необязательно)', 'Shown as reported by reviews. Leave empty when unknown: no time is shown then.': 'Показывается как «по отзывам». Если неизвестно — оставьте пустым, срок не покажется.', 'Domain (optional)': 'Домен (необязательно)', 'score': 'оценка', 'Lowest score': 'Наименьшая оценка', 'Highest score': 'Наибольшая оценка',
    'Without competitors: made-up operators': 'Без конкурентов: вымышленных операторов', '{0} brands in each ranking.': 'Брендов в каждом рейтинге: {0}.', '{0} brands in each ranking; your brand can be at position {1}.': 'Брендов в каждом рейтинге: {0}; ваш бренд может быть на месте {1}.',
    'With these score ranges your brand cannot take these positions: competitors that must score higher (or lower) leave no room, or a range is closer than 0.2 to your brand’s score. Widen a range or the positions.': 'С такими диапазонами оценок ваш бренд не может занять эти места: конкуренты, которые обязаны быть выше (или ниже), не оставляют места, или диапазон ближе 0,2 к оценке вашего бренда. Расширьте диапазон или места.',
    'Each site draws its own ranking: your brand’s position and score within these ranges, and the competitors’ scores (from 6.5 to 9.4, set so that your brand gets its position), so the rankings differ from site to site. The order always follows the scores: whoever is above your brand scores higher, overall and on every criterion, whoever is below scores lower. Empty score fields: your brand keeps its master review data. Above 9.2 your brand can only be first, below 6.7 only last. A competitor’s places (optional) keep it within those places on every site; empty: any place. Competitors you name replace the made-up operators; their data (bonuses, payouts, texts) is example data until you replace it, so check it before a site goes live.': 'Каждый сайт получает свой рейтинг: место и оценку вашего бренда в этих диапазонах и оценки конкурентов (от 6,5 до 9,4, так, чтобы ваш бренд встал на своё место) — рейтинги на сайтах разные. Порядок всегда следует оценкам: кто выше вашего бренда, у того оценка выше — и общая, и по каждому критерию; кто ниже — ниже. Пустые поля оценки: у вашего бренда остаются данные «Мастер обзора». С оценкой выше 9,2 ваш бренд может быть только первым, ниже 6,7 — только последним. Места конкурента (необязательно) держат его в этих местах на каждом сайте; пусто — любое место. Названные конкуренты заменяют вымышленных операторов; их данные (бонусы, выплаты, тексты) — примерные, пока вы их не замените, поэтому проверьте их до запуска сайта.',
    '«{0}»: a score range from 1 to 10, the first number not above the second.': '«{0}»: диапазон оценки от 1 до 10, первое число не больше второго.', 'Your brand’s score: from 1 to 10, the first number not above the second.': 'Оценка вашего бренда: от 1 до 10, первое число не больше второго.', 'App screenshots': 'Скриншоты приложения', 'for every app site of this job': 'для всех сайтов приложения в этом задании', 'Sample user reviews': 'Примеры отзывов',
    'for every site of this job that shows user reviews (brand reviews, app pages)': 'для всех сайтов задания с отзывами пользователей (отзывы о бренде, страницы приложения)', 'App screenshots (app sites)': 'Скриншоты приложения (сайты приложения)', 'Main screenshot': 'Главный скриншот', 'Screenshot {0}': 'Скриншот {0}', 'Remove screenshot': 'Убрать скриншот',
    'Narrow phone': 'Узкий телефон', 'Wider phone': 'Телефон шире', 'Keep in view': 'Оставить в кадре', 'Top': 'Верх', 'Middle': 'Середину', 'Bottom': 'Низ', 'What it shows, e.g. live betting': 'Что на нём, напр. лайв-ставки', 'What the screenshot shows': 'Что показывает скриншот',
    '+ Main screenshot': '+ Главный скриншот', '+ More screenshots ({0} of {1})': '+ Ещё скриншоты ({0} из {1})',
    '«{0}» is not portrait: app screenshots are taller than wide.': '«{0}» не вертикальный: скриншоты приложения выше, чем шире.', '«{0}» is {1} px wide: at least 600 px are needed for a sharp phone.': '«{0}» шириной {1} px: для чёткой картинки нужно не меньше 600 px.',
    'Real screenshots of your app, portrait, at least 600 px wide. The main one takes the most prominent phone in every section; the others fill the rest, never twice in one section, in a different order on each site. A section shows no more phones than you upload. A screenshot always fills its phone and is trimmed, never stretched: «Keep in view» picks the part that stays visible, the two previews show a narrow and a wider phone. «What it shows» is used for the image description and the captions.': 'Настоящие скриншоты вашего приложения, вертикальные, шириной от 600 px. Главный занимает самый заметный телефон в каждой секции; остальные заполняют другие телефоны — в одной секции без повторов, на каждом сайте в своём порядке. В секции не больше телефонов, чем загружено скриншотов. Скриншот всегда заполняет телефон и обрезается, а не растягивается: «Оставить в кадре» выбирает, какая часть видна; два превью показывают узкий и более широкий телефон. «Что на нём» идёт в описание картинки и подписи.',
    'The screenshot is not a prepared WebP or JPEG image.': 'Скриншот не подготовлен как WebP или JPEG.', 'The screenshot is too large.': 'Скриншот слишком большой.', 'The screenshot is not a readable image.': 'Файл скриншота не читается как изображение.',
    'Screenshots must be portrait (taller than wide) and at least 600 px wide.': 'Скриншоты должны быть вертикальными и шириной от 600 px.', 'Add the main screenshot first: it takes the most prominent phone.': 'Сначала добавьте главный скриншот: он занимает самый заметный телефон.',
    'The main screenshot was not found. Upload it again.': 'Главный скриншот не найден. Загрузите его снова.', 'Sample user reviews (brand review sites, app pages)': 'Примеры отзывов (сайты отзывов о бренде, страницы приложения)', 'From': 'От', 'to': 'до', 'reviews per site': 'отзывов на сайт',
    'Fewest reviews per site': 'Минимум отзывов на сайт', 'Most reviews per site': 'Максимум отзывов на сайт', 'Share of {0}-star reviews, %': 'Доля отзывов на {0} звёзд, %', 'Total: {0}%': 'Сумма: {0}%',
    'The AI writes your brands’ sample reviews from the master review in these shares by stars. Each site shows its own random number of them within the range, in the same shares, so review sites do not all look alike. At least 20% must have 1–3 stars.': 'ИИ пишет примеры отзывов о ваших брендах по «Мастер обзору» в этих долях по звёздам. Каждый сайт показывает своё случайное число отзывов в этом диапазоне, в тех же долях, — так сайты отзывов не похожи друг на друга. Не меньше 20% отзывов — на 1–3 звезды.',
    'Reviews per site: from 1 to 60, the first number not above the second.': 'Отзывов на сайт: от 1 до 60, первое число не больше второго.', 'The shares of reviews by stars must add up to 100%.': 'Доли отзывов по звёздам должны в сумме давать 100%.',
    'At least 20% of reviews must have 1–3 stars, so the reviews look real and negative ones stay visible.': 'Не меньше 20% отзывов должны быть на 1–3 звезды: так отзывы выглядят настоящими, а негативные остаются видны.', 'The database stayed busy (a build or an AI run was writing to it), so this was not saved. Try again in a minute.': 'База данных была занята (шла сборка или ИИ записывал данные), поэтому изменения не сохранены. Попробуйте ещё раз через минуту.', 'Type a language or market…': 'Начните вводить язык или рынок…', 'Also rewrite the sites that have AI text ({0})': 'Переписать и сайты с текстом ИИ ({0})', 'Also translate the translated sites again ({0})': 'Перевести заново и переведённые сайты ({0})',
    'Every approved site already has AI text. Tick «Also rewrite the sites that have AI text» to write it again.': 'У всех одобренных сайтов уже есть текст ИИ. Отметьте «Переписать и сайты с текстом ИИ», чтобы написать его заново.',
    'Every approved site with AI text is already translated. Tick «Also translate the translated sites again» to translate them anew.': 'Все одобренные сайты с текстом ИИ уже переведены. Отметьте «Перевести заново и переведённые сайты», чтобы перевести их заново.', 'Max output tokens: translations': 'Макс. токенов ответа: переводы', 'Max output tokens: sample reviews': 'Макс. токенов ответа: примеры отзывов', 'Multi-language sites': 'Многоязычные сайты', '+ Add language': '+ Добавить язык',
    'Multi-language sites: the market is the main language’s.': 'Многоязычные сайты: рынок — рынок основного языка.', 'Language and its market': 'Язык и его рынок', 'Main': 'Основной',
    'Every site in several languages: the main one at the site’s root, each other one in its own folder (/kk/, /en/), with a language switcher placed and styled differently on each site. Each language follows the rules of the market chosen for it (age, licence and responsible-gambling texts, allowed offers). The other languages are written by «Translate» on the job page, after the main text.': 'Каждый сайт на нескольких языках: основной — в корне сайта, остальные — каждый в своей папке (/kk/, /en/), с переключателем языка, который на каждом сайте стоит в своём месте и выглядит по-своему. Каждый язык следует правилам выбранного для него рынка (возраст, тексты о лицензии и ответственной игре, разрешённые акции). Остальные языки пишет кнопка «Перевести» на странице задачи, после основного текста.',
    'Add at least two languages, or turn multi-language sites off.': 'Добавьте хотя бы два языка или выключите многоязычные сайты.', 'Each language can be added once.': 'Каждый язык можно добавить один раз.',
    'A language must be one of its market’s languages.': 'Язык должен быть одним из языков своего рынка.', 'English': 'Английский', 'Russian': 'Русский', 'Kazakh': 'Казахский', 'Portuguese': 'Португальский', 'main language': 'основной язык',
    'Translate ({0})': 'Перевести ({0})', 'Translate': 'Перевести', 'Write the text first: the AI translates the sites’ AI text.': 'Сначала напишите тексты: ИИ переводит тексты сайтов, написанные ИИ.', 'The AI is translating now.': 'ИИ сейчас переводит.',
    '3. «Translate»: the approved sites with AI text get their other languages ({0}), each under its market’s rules, and are updated with them. Run it again after new text: only new or changed text is translated.': '3. «Перевести»: одобренные сайты с текстом ИИ получают остальные языки ({0}), каждый по правилам своего рынка, и обновляются с ними. После нового текста запустите снова: переводится только новый или изменённый текст.',
    'Translated: {0}': 'Переведено: {0}', 'Translation failed: {0}': 'Ошибка перевода: {0}', 'Translating: {0} sites left': 'Перевод: осталось сайтов: {0}', 'Each site is updated with its languages when its translation is done; you can leave this page.': 'Каждый сайт обновляется со своими языками, когда его перевод готов; страницу можно закрыть.',
    'Translation queued': 'Перевод в очереди', 'AI is translating…': 'ИИ переводит…', 'Translation failed': 'Ошибка перевода', '{0} texts left in the main language: their figures came back changed': 'Текстов на основном языке: {0} — в переводе изменились цифры',
    'Open the {0} version': 'Открыть версию: {0}', 'This job has one language. Turn on multi-language sites in the job first.': 'В этой задаче один язык. Сначала включите многоязычные сайты в задаче.',
    'No approved, built site with AI text is waiting for translation. Write the text first.': 'Нет одобренных собранных сайтов с текстом ИИ, ожидающих перевода. Сначала напишите тексты.', 'Answer length': 'Длина ответа', 'The most tokens one answer may have, per task (1 024–65 536). Thinking models spend part of it on thinking. If an answer is «cut off at the limit», raise the one the error names; a higher limit costs only what is used.': 'Сколько токенов может быть в одном ответе, по задачам (1 024–65 536). Модели с рассуждением тратят часть лимита на рассуждение. Если ответ «обрезан на лимите», увеличьте лимит, который назван в ошибке; больший лимит стоит только того, что реально использовано.',
    'Max output tokens: site texts': 'Макс. токенов ответа: тексты сайтов', 'Max output tokens: «Fill from the project» (master review)': 'Макс. токенов ответа: «Заполнить из проекта» (мастер обзор)',
    'Max output tokens: brand texts (summary, verdict)': 'Макс. токенов ответа: тексты бренда (описание, вердикт)', 'Max output tokens: «Fill from the project» (offers)': 'Макс. токенов ответа: «Заполнить из проекта» (акции)', 'Licence badge': 'Плашка лицензии', 'Minimum withdrawal (in the market currency)': 'Минимальный вывод (в валюте рынка)', 'Deposit and withdrawal times': 'Время депозита и вывода',
    'Top game providers (comma separated)': 'Топ провайдеров игр (через запятую)', 'Game types (comma separated)': 'Виды игр (через запятую)', 'Top live casino games (comma separated)': 'Топ игр live-казино (через запятую)',
    'Bet types (comma separated)': 'Виды ставок (через запятую)', 'Minimum bet (in the market currency)': 'Минимальная ставка (в валюте рынка)', 'Support (channels, hours)': 'Служба поддержки (каналы, часы)',
    'Support email': 'Email службы поддержки', 'Verification': 'Верификация', 'Site languages (comma separated)': 'Языки сайта (через запятую)', 'e.g. Curaçao Gaming Control Board': 'например, Curaçao Gaming Control Board',
    'e.g. Лицензия Кюрасао (empty: who issued it)': 'например, Лицензия Кюрасао (пусто: кем выдана)', 'Short description (in rankings)': 'Короткое описание (в рейтингах)', 'Verdict': 'Вердикт', 'Pros (one per line)': 'Плюсы (по одному в строке)', 'Cons (one per line)': 'Минусы (по одному в строке)', 'App languages (comma separated)': 'Языки приложения (через запятую)', 'Field name': 'Название поля', 'No fields: add one below.': 'Полей нет: добавьте ниже.',
    '+ Add a field': '+ Добавить поле', 'Your own field…': 'Своё поле…', 'Add a field': 'Добавить поле', 'Fill from the project (AI)': 'Заполнить из проекта (ИИ)',
    'The brand\u2019s real data: licence, figures and texts. They replace the example data on every site of the project and go to the AI. Remove what does not apply, add your own fields (your own fields are not shown on the sites; the AI and the briefs get them). «Fill from the project» reads «About the project», «Facts and messages» and the files. Short description, verdict, pros and cons replace the example texts in rankings and on the review page; the ones left empty are written by «Write the text».':
      'Настоящие данные бренда: лицензия, цифры и тексты. Они заменяют пример данных на всех сайтах проекта и передаются ИИ. Удалите лишнее, добавьте свои поля (свои поля на сайтах не показываются — их получают ИИ и брифы). «Заполнить из проекта» читает «О проекте», «Факты и тезисы» и файлы. Короткое описание, вердикт, плюсы и минусы заменяют пример текстов в рейтингах и на странице обзора; пустые пишет «Написать тексты».', 'Casino and sports betting': 'Казино и ставки на спорт', 'Casino only': 'Только казино', 'Sports betting only': 'Только ставки на спорт',
    'What the project\u2019s sites are about. With one product, the job form shows only what fits it, and the AI writes about that product only.': 'О чём сайты проекта. Если выбран один продукт, в форме задания видно только то, что ему подходит, и ИИ пишет только о нём.',
    'This project is «{0}»: the form shows only what fits it. Change it in the project information.': 'Проект — «{0}»: в форме видно только то, что ему подходит. Изменить можно в информации о проекте.', 'Limits': 'Лимиты', 'Requests per minute': 'Запросов в минуту', 'Max parallel requests': 'Макс. параллельных запросов',
    'Batch size (sites)': 'Размер пакета (сайтов)', 'Delay between requests (ms)': 'Задержка между запросами (мс)', 'Max retries': 'Максимум повторов', 'Base retry delay (ms)': 'Базовая задержка отката (мс)',
    'Random retry spread (ms)': 'Случайный разброс отката (мс)', 'Honour the Retry-After header': 'Учитывать заголовок Retry-After',
    'How the text step sends requests to Vertex AI. Lower them if Google answers «too many requests» (an API key has small quotas); raise them for a service account with larger quotas.': 'Как шаг текстов отправляет запросы в Vertex AI. Уменьшите, если Google отвечает «слишком много запросов» (у API-ключа небольшие квоты); увеличьте для сервисного аккаунта с большими квотами.', '{0} requests': 'запросов: {0}', '{0} tokens in, {1} out': 'токенов: {0} на входе, {1} на выходе',
    '{0} requests without a price ({1}):': 'без цены запросов: {0} ({1}) —', 'set the price': 'задать цену', 'site text': 'тексты сайтов', 'brand facts': 'факты бренда', 'connection test': 'проверка подключения',
    'Vertex AI cost': 'Расходы Vertex AI', 'Job': 'Задание', 'Requests': 'Запросы', 'Tokens': 'Токены', 'Cost': 'Стоимость', 'Project (no job)': 'Проект (без задания)', 'Deleted job {0}': 'Удалённое задание {0}',
    'Prices': 'Цены', 'Input, $ / 1M': 'Вход, $ за 1 млн', 'Output, $ / 1M': 'Выход, $ за 1 млн', 'Cached input, $ / 1M': 'Вход из кэша, $ за 1 млн', 'used': 'используется', 'Save prices': 'Сохранить цены',
    'USD per 1 million tokens, from the Vertex AI price list of your Google Cloud account. Cached input is the part of a request the model read from its cache (a repeated start, such as the AI assistant\u2019s instructions); left empty, it costs a tenth of the input price. A request\u2019s cost is worked out when it is made; requests made before a price was set get it when you save.': 'Доллары за 1 млн токенов — по прайсу Vertex AI вашего аккаунта Google Cloud. Вход из кэша — часть запроса, которую модель прочитала из кэша (повторяющееся начало, например инструкции ИИ Помощника); если поле пустое, он стоит десятую часть цены входа. Стоимость запроса считается в момент запроса; запросы, сделанные до того, как цена задана, получат её при сохранении.', 'Updating the data: {0} sites left': 'Обновляю данные: осталось сайтов — {0}',
    'Pages are written again and new preview pictures taken, a few sites at a time; each card comes back when its site is done. Design and text stay. You can leave this page.': 'Страницы записываются заново и снимаются новые превью, по несколько сайтов; карточка возвращается, когда её сайт готов. Дизайн и тексты не меняются. Страницу можно закрыть.', 'Update the data ({0})': 'Обновить данные ({0})', 'Rebuild fully': 'Пересобрать полностью', 'Leave them as they are': 'Оставить как есть',
    '«Update the data»: the pages are written again with the new data and new preview pictures are taken, about 2 seconds per site; design and text stay. «Rebuild fully» also runs the difference checks, as «Rebuild all» on a job page.': '«Обновить данные»: страницы записываются заново с новыми данными и снимаются новые превью — около 2 секунд на сайт; дизайн и тексты не меняются. «Пересобрать полностью» — ещё и с проверками различий, как «Пересобрать всё» на странице задания.',
    'Pages written again with the current brand data, licence and AI text, and new preview pictures; design and text stay, no difference checks. About 2 seconds per site.': 'Страницы записываются заново с текущими данными бренда, лицензией и текстом ИИ, снимаются новые превью; дизайн и тексты не меняются, без проверок различий. Около 2 секунд на сайт.',
    'Save and update the sites': 'Сохранить и обновить сайты', 'refresh': 'ждёт обновления', 'refreshing': 'обновляется',
    'A rebuild keeps each site\u2019s design and text; jobs build one at a time. You can also rebuild a job later with «Rebuild all» on its page.': 'Пересборка сохраняет дизайн и тексты сайтов; задания собираются по очереди. Задание можно пересобрать и позже кнопкой «Пересобрать всё» на его странице.', 'from the project': 'из проекта', 'Files': 'Файлы', 'Add files': 'Добавить файлы', 'Remove': 'Удалить', 'Remove this file from the project?': 'Удалить этот файл из проекта?',
    'Everything here, the files included, goes to the AI: it writes the text of the sites once the SEO approves them, and it is in every AI brief. Changes apply to the next text run and brief download; no rebuild is needed.':
      'Всё, что здесь есть, включая файлы, получает ИИ: по этому он пишет тексты сайтов после одобрения SEO, и это же попадает в каждый ИИ-бриф. Изменения действуют со следующего написания текстов и скачивания брифов; пересобирать сайты не нужно.',
    'Nothing filled in yet: the AI uses only the site and market information.': 'Пока ничего не заполнено: ИИ опирается только на данные сайта и рынка.',
    'Brand overviews, bonus tables, briefs: .txt, .md, .csv, .docx or .odt, up to 3 MB each, at most 10. The AI reads them with the fields above. An old .doc: save it as .docx first.':
      'Обзоры бренда, таблицы бонусов, брифы: .txt, .md, .csv, .docx или .odt, до 3 МБ каждый, не больше 10. ИИ читает их вместе с полями выше. Старый .doc сначала сохраните как .docx.',
    'Vertex AI is not connected. Add an API key or a service account in Settings → Vertex AI.': 'Vertex AI не подключён. Добавьте API-ключ или сервисный аккаунт в «Настройки» → «Vertex AI».',
    'No approved, built site is waiting for text. Approve sites first.': 'Нет одобренных собранных сайтов без текста. Сначала одобрите сайты.',
    'The site has no build yet. Build it first.': 'Сайт ещё не собран. Сначала соберите его.',
    'The service account JSON is not valid: it needs client_email and private_key (download a key for the service account in Google Cloud → IAM → Service accounts → Keys).': 'JSON сервисного аккаунта неверный: нужны client_email и private_key (скачайте ключ в Google Cloud → IAM → Сервисные аккаунты → Ключи).',
    'SEO review and text': 'SEO-проверка и тексты', 'Brand facts': 'Факты бренда', 'Master review': 'Мастер обзор', 'Brand facts confirmed': 'Мастер обзор заполнен',
    'The sites still show example brand data.': 'На сайтах ещё пример данных бренда.', ' and {0} more': ' и ещё {0}',
    'Confirm the real facts before approving, so no made-up licence number or date goes live.': 'Подтвердите настоящие факты до одобрения, чтобы на живой сайт не попал выдуманный номер лицензии или дата.',
    'A new brand starts with example data so the templates look real: licence number, start year, payout times, app details. Enter the real facts here; the sites are rebuilt with them. A field left empty keeps the example data (marked «example»); «Hide» removes the fact from the pages where they can do without it.':
      'Новый бренд получает пример данных, чтобы шаблоны выглядели настоящими: номер лицензии, год запуска, сроки выплат, данные приложения. Впишите здесь настоящие факты — сайты пересоберутся с ними. Пустое поле оставляет пример (метка «пример»); «Скрыть» убирает факт со страниц, где без него можно обойтись.',
    'Fill from the project': 'Заполнить из проекта', '«Fill from the project»: Vertex AI reads the project information and documents and fills in only what they state, with the quoted words. Check the values, then save.':
      '«Заполнить из проекта»: Vertex AI читает информацию и документы проекта и заполняет только то, что там написано, с цитатой. Проверьте значения и сохраните.',
    'hidden': 'скрыто', 'confirmed': 'подтверждено', 'example': 'пример', 'not shown': 'не показывается', 'keep the example': 'оставить пример', 'Hide': 'Скрыть',
    'Save and rebuild the sites': 'Сохранить и пересобрать сайты', 'This job has no brands of its own.': 'В задании нет своих брендов.', 'Reading the project…': 'Читаю проект…',
    'From the project: «{0}»': 'Из проекта: «{0}»', '{0} facts found in the project. Check them and save.': 'Найдено в проекте фактов: {0}. Проверьте и сохраните.',
    'The project information and documents do not state any of these facts. Add them there, or type them here.': 'В информации и документах проекта этих фактов нет. Добавьте их туда или впишите здесь.',
    'The project has no information or documents to read the facts from. Fill in «Project information» or upload a document first.': 'В проекте нет информации или документов, из которых можно взять факты. Сначала заполните «Информацию о проекте» или загрузите документ.',
    'Licence number': 'Номер лицензии', 'Operating since (year)': 'Работает с (год)', 'Minimum deposit ({0})': 'Минимальный депозит ({0})', 'Casino games': 'Игр в казино', 'Live tables': 'Live-столов', 'Withdrawal time, minutes: {0}': 'Срок вывода, минут: {0}', 'Tagline ({0})': 'Слоган ({0})',
    'App developer': 'Разработчик приложения', 'App version': 'Версия приложения', 'App updated (YYYY-MM-DD)': 'Обновлено (ГГГГ-ММ-ДД)', 'iPhone app size, MB': 'Размер для iPhone, МБ',
    'Android app size, MB': 'Размер для Android, МБ', 'Minimum iOS': 'Минимальная iOS', 'Minimum Android': 'Минимальный Android', 'App languages ({0}, comma separated)': 'Языки приложения ({0}, через запятую)', 'Approve all ({0})': 'Одобрить все ({0})', 'Withdraw approvals': 'Снять одобрения', 'Write the text ({0})': 'Написать тексты ({0})',
    'Approve sites first: the AI writes the text of approved sites only.': 'Сначала одобрите сайты: ИИ пишет тексты только для одобренных.', 'The AI is writing now.': 'ИИ сейчас пишет тексты.',
    'All {0} approved sites already have AI text. Write it again for all of them?': 'У всех одобренных сайтов ({0}) уже есть текст ИИ. Написать его заново для всех?',
    '{0} of the {1} approved sites already have AI text; it will be written again for them too. Go on?': 'У {0} из {1} одобренных сайтов уже есть текст ИИ — для них он будет написан заново. Продолжить?',
    '1. Look at each template and approve it, or mark it «Needs changes» with a note. 2. «Write the text»: Vertex AI rewrites the approved sites’ text from the project information and documents, then the sites are updated with it (the design stays).':
      '1. Посмотрите каждый шаблон и одобрите его или отметьте «Нужны правки» с комментарием. 2. «Написать тексты»: Vertex AI переписывает тексты одобренных сайтов по информации и документам проекта, затем сайты обновляются с ними (дизайн не меняется).',
    'Vertex AI connection': 'Подключение Vertex AI', 'Approved: {0} of {1}': 'Одобрено: {0} из {1}', 'Needs changes: {0}': 'Нужны правки: {0}', 'With AI text: {0}': 'С текстом ИИ: {0}', 'Text failed: {0}': 'Ошибка текста: {0}',
    'Writing the text: {0} sites left': 'ИИ пишет тексты: осталось сайтов — {0}', 'About half a minute per page. Then each site is updated with its new text (pages written again, new preview; the design stays); you can leave this page.': 'Около полуминуты на страницу. Затем каждый сайт обновляется с новым текстом (страницы записываются заново, снимается новое превью; дизайн не меняется); страницу можно закрыть.',
    'Withdraw the SEO approval of every site in this job?': 'Снять SEO-одобрение со всех сайтов задания?', 'What should change in this template? (the note stays on the card)': 'Что поправить в этом шаблоне? (комментарий останется на карточке)',
    'Put the template’s text back on this site? The AI text is removed and the site is rebuilt.': 'Вернуть сайту текст шаблона? Текст ИИ удалится, сайт пересоберётся.',
    'Approved by SEO': 'Одобрено SEO', 'Needs changes': 'Нужны правки', 'Not reviewed': 'Не проверен', 'Text queued': 'Текст в очереди', 'AI is writing…': 'ИИ пишет…', 'Text failed': 'Ошибка текста', 'AI text': 'Текст ИИ',
    '{0} texts rewritten, {1} below sections · {2}': 'Переписано текстов: {0}, под секциями: {1} · {2}', 'Approve': 'Одобрить', 'Withdraw approval': 'Снять одобрение', 'Write again': 'Написать заново', 'Write the text': 'Написать текст', 'Template text back': 'Вернуть текст шаблона',
    'The model that writes the sites’ text after the SEO review. Connect with an API key (Vertex Express: Gemini models, small quotas) or a service account key (your Google Cloud project’s quotas; also Claude models). Keys are stored on the server and never shown again.':
      'Модель, которая пишет тексты сайтов после SEO-проверки. Подключение по API-ключу (Vertex Express: модели Gemini, небольшие квоты) или по ключу сервисного аккаунта (квоты вашего проекта Google Cloud; также модели Claude). Ключи хранятся на сервере и больше не показываются.',
    'Connect with': 'Способ подключения', 'API key (Vertex Express)': 'API-ключ (Vertex Express)', 'Service account (JSON key)': 'Сервисный аккаунт (JSON-ключ)', 'API key': 'API-ключ',
    'Saved (ends in {0}). Leave empty to keep it.': 'Сохранён (заканчивается на {0}). Оставьте пустым, чтобы не менять.', 'Google Cloud console → Vertex AI → API keys (Express mode).': 'Консоль Google Cloud → Vertex AI → API-ключи (режим Express).',
    'Remove the saved key': 'Удалить сохранённый ключ', 'Service account key (JSON)': 'Ключ сервисного аккаунта (JSON)', 'Saved: {0}. Leave empty to keep it.': 'Сохранён: {0}. Оставьте пустым, чтобы не менять.',
    'IAM → Service accounts → Keys → Add key → JSON. The account needs the «Vertex AI User» role.': 'IAM → Сервисные аккаунты → Ключи → Добавить ключ → JSON. Аккаунту нужна роль «Vertex AI User».',
    'Choose the .json file': 'Выбрать файл .json', 'Project ID': 'ID проекта', 'Taken from the key when empty.': 'Если пусто — берётся из ключа.', 'Region': 'Регион', 'e.g. us-central1, europe-west4, or global.': 'например: us-central1, europe-west4 или global.',
    'Region for Claude models': 'Регион для моделей Claude', 'Only if Claude runs in another region (e.g. us-east5). Empty = the region above.': 'Только если Claude работает в другом регионе (например, us-east5). Пусто — регион выше.',
    'Model': 'Модель', 'A Gemini model id, or a Claude model id (service account only). Pick one or type another.': 'ID модели Gemini или Claude (Claude — только через сервисный аккаунт). Выберите из списка или впишите свою.',
    'Test the connection': 'Проверить подключение', 'Testing…': 'Проверка…', 'Connected: {0} answered in {1} ms.': 'Подключено: {0} ответила за {1} мс.', 'Documents': 'Документы', 'Upload files': 'Загрузить файлы',
    '.txt, .md, .csv, .docx or .odt, up to 3 MB each, at most 10. Their text goes into the briefs as source material; for an old .doc, save it as .docx first.':
      '.txt, .md, .csv, .docx или .odt, до 3 МБ каждый, не больше 10. Их текст попадает в брифы как исходный материал; старый .doc сначала сохраните как .docx.',
    '{0} characters': 'знаков: {0}', 'Delete this document from the project?': 'Удалить этот документ из проекта?', 'Uploading…': 'Загрузка…',
    '{0}: the file is over 3 MB.': '{0}: файл больше 3 МБ.', 'Delete': 'Удалить',
    'old Word (.doc) and .rtf files cannot be read. Save it as .docx (File → Save as) and upload that.': 'старый Word (.doc) и .rtf прочитать нельзя. Сохраните файл как .docx (Файл → Сохранить как) и загрузите его.',
    'only .txt, .md, .csv, .docx and .odt files can be uploaded.': 'можно загрузить только файлы .txt, .md, .csv, .docx и .odt.',
    'the file is over 3 MB.': 'файл больше 3 МБ.', 'no text found in the file.': 'в файле не найден текст.',
    'this is not a readable .docx file.': 'это не читаемый файл .docx.', 'this is not a readable .odt file.': 'это не читаемый файл .odt.',
    'A project holds at most 10 files. Delete one first.': 'В проекте может быть не больше 10 файлов. Сначала удалите один.', 'The file did not arrive. Try again.': 'Файл не дошёл. Попробуйте ещё раз.',
    'Used by the AI briefs of every site in this project to write relevant text in the sections and, if you choose, below them. Changes apply to the next brief download; no rebuild is needed.':
      'ИИ-брифы всех сайтов проекта используют эту информацию, чтобы писать подходящий текст в секциях и, если вы выберете, под ними. Изменения попадают в следующее скачивание брифов, пересобирать сайты не нужно.',
    'Nothing filled in yet: the briefs use only the site and market information.': 'Пока ничего не заполнено: брифы опираются только на данные сайта и рынка.',
    'Write in any language: the AI writes each site in its own language. Leave a field empty to skip it.': 'Пишите на любом языке: ИИ пишет каждый сайт на его языке. Пустые поля пропускаются.',
    'About the project': 'О проекте', 'What the project is and what its sites are for: the brand or offer, what makes it different, the goal of the sites.': 'Что это за проект и зачем его сайты: бренд или предложение, чем он отличается, цель сайтов.',
    'Facts and messages to use': 'Факты и тезисы', 'Facts the text may state and points it should make (licence, payout times, app features, support hours…), one per line. No length limit.': 'Факты, которые можно упоминать, и мысли, которые текст должен донести (лицензия, сроки выплат, функции приложения, часы поддержки…), по одному в строке. Без ограничения длины.',
    'Audience': 'Аудитория', 'Who the sites are for and what they want to know.': 'Для кого сайты и что эти люди хотят узнать.',
    'Tone of voice': 'Тон', 'e.g. friendly and plain, expert and calm, no hype.': 'например: дружелюбно и просто, экспертно и спокойно, без хайпа.',
    'Topics and search phrases': 'Темы и поисковые фразы', 'One per line: what the text should cover and the phrases people search for.': 'По одной в строке: о чём писать и что люди ищут.',
    'Avoid': 'Избегать', 'One per line: words, claims and topics the text must not use.': 'По одному в строке: слова, обещания и темы, которых в тексте быть не должно.',
    'Text below sections': 'Текст под секциями', 'Whether the AI adds a short text below sections, written from this information (useful for search).': 'Добавляет ли ИИ короткий текст под секциями на основе этой информации (полезно для поиска).',
    'No: text only inside the sections': 'Нет: текст только внутри секций', 'Where it helps: a short text below some sections': 'Где полезно: короткий текст под некоторыми секциями', 'Below every main section': 'Под каждой основной секцией',
    'Other jobs are not compared with this one': 'Другие задания с этим не сравниваются', 'left out of comparisons': 'не участвует в сравнении',
    'No jobs yet. Create one to generate sites.': 'Заданий пока нет. Создайте задание, чтобы сгенерировать сайты.',
    'Delete this project, its jobs and every generated site?': 'Удалить проект, его задания и все сгенерированные сайты?',
    'Project': 'Проект', 'Edit job': 'Изменить задание',
    'Saving rebuilds the job. Sites that stay (same type and number) keep their seed and style; extra sites are added, sites over the new count are deleted.':
      'Сохранение пересобирает задание. Сайты, которые остаются (тот же тип и номер), сохраняют seed и стиль; недостающие добавляются, лишние удаляются.',
    'Each site gets its own seed, style, layouts, code style and implementation; the generator spreads them so sites differ.': 'Каждый сайт получает свой seed, стиль, макеты, стиль кода и реализацию; генератор распределяет их, чтобы сайты различались.',
    'Job name': 'Название задания', 'e.g. Brazil casino network, wave 1': 'например, Сеть казино Бразилия, волна 1', 'Market': 'Рынок',
    'Site types, how many and which variations': 'Типы сайтов, сколько и какие вариации', 'Checking what this market allows…': 'Проверяем, что разрешено на этом рынке…',
    'Brands': 'Бренды', '+ Add brand': '+ Добавить бренд',
    'Your own brands. Single-brand sites are spread across them; casino reviews and news sites list all of them. Domain is optional (links use it); colour is used by the "brand colours" design. Logos are generated from the initials, other brand data (bonuses, reviews, ratings, games) is placeholder.':
      'Ваши бренды. Сайты одного бренда распределяются между ними; обзоры казино и новостные сайты показывают все. Домен необязателен (на него ведут ссылки); цвет используется в дизайне «Цвета бренда». Логотипы строятся из инициалов, остальные данные бренда (бонусы, отзывы, рейтинги, игры) — заглушки.',
    'Crossed out because of «Brands» above: {0}.': 'Зачёркнуто из-за настройки в «Брендах» выше: {0}.', 'Switch to «Casino + sport»': 'Переключить на «Казино + спорт»',
    'More options': 'Дополнительные настройки', 'Card rows': 'Ряды карточек', 'Affiliate disclosure': 'Раскрытие партнёрских ссылок',
    'Copy': 'Тексты', 'Demo copy, with your brand names': 'Демо-тексты с вашими брендами', 'Placeholder text': 'Текст-заглушка',
    'The demo copy is in Russian: sites in Russian (demo market, Kazakhstan) get it; sites in other languages (Australia, Brazil) get placeholder text.':
      'Демо-тексты на русском: их получают русскоязычные сайты (демо-рынок, Казахстан); сайты на других языках (Австралия, Бразилия) получают заглушки.',
    'Colours': 'Цвета', 'Brand colours': 'Цвета бренда',
    'Brand logo': 'Логотип бренда',
    'The brand’s own logo: PNG, JPG, WebP or SVG, ideally with a transparent background. On the project’s sites it replaces the logo made from the initials: a wide logo (with the name) stands alone in the header and footer; a square icon shows next to the brand name and is also used for the app icon and the brand’s mark in rankings. Jobs that already have sites are marked out of date when it changes, and you choose which to rebuild.': 'Собственный логотип бренда: PNG, JPG, WebP или SVG, лучше с прозрачным фоном. На сайтах проекта он заменяет логотип из инициалов: широкий логотип (с названием) стоит один в шапке и подвале; квадратный значок стоит рядом с названием бренда и используется также для иконки приложения и значка бренда в рейтингах. Когда логотип меняется, задания с готовыми сайтами отмечаются как устаревшие, и вы выбираете, какие пересобрать.',
    'Upload a logo': 'Загрузить логотип',
    'Remove the logo': 'Убрать логотип',
    'No logo: the sites show the brand’s initials.': 'Логотипа нет: на сайтах — инициалы бренда.',
    'Preparing the logo…': 'Готовим логотип…',
    'Logo ready ({0} × {1} px, {2}). Save to keep it.': 'Логотип готов ({0} × {1} px, {2}). Сохраните, чтобы оставить его.',
    'wide: shown alone': 'широкий: стоит один',
    'square: shown next to the name': 'квадратный: рядом с названием',
    'The logo could not be read. Try a PNG or SVG file.': 'Не удалось прочитать логотип. Попробуйте файл PNG или SVG.',
    'The logo is not a prepared WebP or PNG image.': 'Логотип не подготовлен как WebP или PNG.',
    'The logo is too large.': 'Логотип слишком большой.',
    'The logo is not a readable image.': 'Логотип не читается как изображение.',
    'The logo must be between 16 and 1280 px wide and 16 and 640 px high.': 'Логотип должен быть от 16 до 1280 px в ширину и от 16 до 640 px в высоту.',
    'With «Auto», a brand takes the primary brand colour below when one is set.': 'С «Авто» бренд берёт основной цвет из «Цвета бренда» ниже, если он задан.',
    'The brand’s colours for its sites. Upload a screenshot of the brand’s site (the top of the home page works best): the AI reads the primary, secondary and accent colours, and you can adjust them. Useful when the site blocks bots or visitors from other countries. New jobs of the project start with these colours; an existing job changes only when you press «Take the project colours» in «Edit job». The screenshot is not stored.': 'Цвета бренда для его сайтов. Загрузите скриншот сайта бренда (лучше всего — верх главной страницы): ИИ определит основной, дополнительный и акцентный цвета, их можно поправить. Удобно, когда сайт закрыт от ботов или посетителей из других стран. Новые задания проекта начинаются с этих цветов; у существующего задания цвета меняются, только когда вы нажмёте «Взять цвета проекта» в «Изменить задание». Скриншот не сохраняется.',
    'Upload a screenshot (AI)': 'Загрузить скриншот (ИИ)',
    'Not set': 'Не задан',
    'Reading the colours…': 'ИИ определяет цвета…',
    'Colours read from the screenshot by {0} ({1} tokens, {2}). Check them and save.': 'Цвета определены по скриншоту: {0} ({1} токенов, {2}). Проверьте их и сохраните.',
    'no price set': 'цена не задана', 'brand colours': 'цвета бренда',
    'Take the project colours': 'Взять цвета проекта',
    'The colours come from the project information. Tick «Automatic» to let each site pick its own.': 'Цвета взяты из информации о проекте. Отметьте «Автоматически», чтобы каждый сайт подбирал свои.',
    'Project colours applied. Save to rebuild the job with them.': 'Цвета проекта подставлены. Сохраните, чтобы пересобрать задание с ними.',
    'Upload a PNG, JPG or WebP screenshot.': 'Загрузите скриншот в PNG, JPG или WebP.',
    'The screenshot could not be read.': 'Не удалось прочитать скриншот.',
    'The screenshot is too large (more than 4 MB).': 'Скриншот слишком большой (больше 4 МБ).',
    'Upload a screenshot of the site, at least 200 × 150 px.': 'Загрузите скриншот сайта не меньше 200 × 150 px.',
    'Vertex AI did not return three colours for this screenshot. Try again, or try a screenshot of the top of the home page.': 'Vertex AI не вернул три цвета для этого скриншота. Попробуйте ещё раз или загрузите скриншот верха главной страницы.',
    'Any (each design in turn)': 'Любой (все по очереди)', 'Comparison table': 'Таблица сравнения', 'Cards': 'Карточки', 'Podium': 'Пьедестал', 'Download catalog (like uptodown)': 'Каталог загрузок (как uptodown)', 'APK page (like apkpure)': 'Страница APK (как apkpure)',
    'Download hub (like softonic)': 'Центр загрузок (как softonic)', 'Logo grid (like casino.ru)': 'Сетка логотипов (как casino.ru)', 'Offer cards (like liga.net)': 'Карточки бонусов (как liga.net)',
    'Portal (like affgambler.ru)': 'Портал (как affgambler.ru)', 'Bonus cards (like slotcatalog)': 'Карточки «Получить бонус» (как slotcatalog)',
    'Brand colours: the colour of the site itself, as it lists several brands.': '«Цвета бренда»: собственный цвет сайта, ведь на нём несколько брендов.',
    'The first screen. Google Play and App Store looks bring their own colours, so Colours does not change them.': 'Первый экран. У видов «Как Google Play» и «Как App Store» свои цвета: «Цвета» на них не влияют.',
    'The ranking on the first screen.': 'Рейтинг на первом экране.', 'Primary': 'Основной', 'buttons, links, highlights': 'кнопки, ссылки, акценты', 'Secondary': 'Дополнительный', 'second highlight colour': 'второй цвет акцентов',
    'Accent': 'Акцентный', 'hero background': 'фон первого экрана', 'Automatic': 'Автоматически',
    'Fixed colours are shared by every site in the job, so the sites look more alike. Leave them automatic for the most different sites.': 'Заданные цвета общие для всех сайтов задания, поэтому сайты выглядят похожее. Оставьте автоматический выбор для максимально разных сайтов.',
    'Generate sites': 'Сгенерировать сайты', 'Save and rebuild': 'Сохранить и пересобрать',
    '{0} sites will be generated': 'Будет сгенерировано сайтов: {0}',
    'Brand name': 'Название бренда', 'Domain (optional), e.g. mybrand.com': 'Домен (необязательно), например mybrand.com', 'Brand domain': 'Домен бренда', 'Brand colour': 'Цвет бренда',
    'Products': 'Продукты', 'Remove brand': 'Удалить бренд',
    'Checking the market rules… warnings appear here in a few seconds. You can fill in the form meanwhile.': 'Проверяем правила рынка… предупреждения появятся здесь через несколько секунд. Форму можно заполнять.',
    'Type': 'Тип', 'Sites': 'Сайты', 'Variations (tick one or more)': 'Вариации (одна или несколько)',
    'No content variations; layouts and angles differ per site.': 'Вариаций контента нет; макеты и подачи различаются по сайтам.',
    'You can still build it: the sites will carry this warning.': 'Собрать всё равно можно: сайты получат это предупреждение.', 'No warning with: {0}.': 'Без предупреждения: {0}.',
    'How many {0} sites': 'Сколько сайтов «{0}»',
    'Tick at least one site type.': 'Отметьте хотя бы один тип сайта.', 'Add at least one brand.': 'Добавьте хотя бы один бренд.',
    'Give the job a name.': 'Назовите задание.', 'Pick a market.': 'Выберите рынок.', 'Give the project a name.': 'Назовите проект.',
    'No such job.': 'Задание не найдено.', 'No such project.': 'Проект не найден.', 'Not found': 'Не найдено',
    'The job is still building. Edit it when it is done.': 'Задание ещё собирается. Измените его после завершения.',
    'Phone check pending': 'Проверка на телефоне ожидается', 'Scrolls sideways on phones': 'На телефоне есть горизонтальная прокрутка', 'Fits phones': 'Помещается на телефоне',
    'CTA below the fold ({0} px)': 'Кнопка ниже первого экрана ({0} px)', 'CTA on the first screen': 'Кнопка на первом экране',
    'Failed: {0}': 'Ошибка: {0}', 'picked by the generator': 'выбрано генератором', 'from the job form': 'из формы задания', 'style: {0}': 'стиль: {0}', '{0} pages': 'страниц: {0}',
    'Market rule overridden: {0}': 'Правило рынка обойдено: {0}', '{0} build notes': 'Заметок сборки: {0}', '1 build note': '1 заметка сборки',
    'Open site': 'Открыть сайт', 'AI brief': 'ИИ-бриф', 'Rebuild': 'Пересобрать',
    'Build this site again: the same plan (seed, style, variations) with the current engine, brand data and settings.': 'Собрать этот сайт заново: тот же план (сид, стиль, вариации) с текущим движком, данными бренда и настройками.',
    'The job is building. Rebuild the site when it has finished.': 'Задание собирается. Пересоберите сайт, когда сборка закончится.',
    'Screenshots are compared once every site of the job is built': 'Скриншоты сравниваются, когда собраны все сайты задания', '{0}: checked after the build': '{0}: проверка после сборки',
    'No other site of this type to compare with': 'Нет других сайтов этого типа для сравнения', '{0}: nothing to compare': '{0}: не с чем сравнить',
    'Most similar: {0} · threshold {1}%': 'Самый похожий: {0} · порог {1}%', ' · under {0}%': ' · ниже {0}%', 'Code': 'Код', 'Visual': 'Визуально',
    'Re-planned and rebuilt to meet the thresholds': 'Перепланирован и пересобран, чтобы достичь порогов', 'rebuilt {0}×': 'пересобран {0}×',
    'How different are the sites?': 'Насколько различаются сайты?', 'Working out the differences… On a big network this takes up to a minute.': 'Считаем различия… В большой сети это занимает до минуты.', 'Shown when the sites are built.': 'Появится, когда сайты будут собраны.',
    'Retry failed ({0})': 'Повторить неудачные ({0})', 'Continue the build': 'Продолжить сборку',
    'Waiting for another job': 'Ожидает другое задание', 'Job "{0}" is building now. This job starts automatically when it is done; one job builds at a time, so the generator stays responsive.': 'Сейчас собирается задание «{0}». Это задание запустится автоматически, когда оно завершится: одновременно собирается одно задание, чтобы генератор не тормозил.',
    'The build was stopped before it finished ({0} of {1} sites built). Continue the build to finish the rest.': 'Сборка была остановлена до завершения (собрано {0} из {1}). Продолжите сборку, чтобы достроить остальное.', 'New looks': 'Новый облик', 'Rebuild all': 'Пересобрать всё', 'Delete job': 'Удалить задание',
    'New seed, style, palette and hero layout for every site; the variations stay': 'Новые seed, стиль, палитра и макет первого экрана для каждого сайта; вариации остаются',
    'Same plans (seeds, styles, variations), current engine; sites under the difference thresholds are re-planned': 'Те же планы (seed, стили, вариации), текущий движок; сайты ниже порогов перепланируются',
    'Count this job in comparisons': 'Учитывать задание в сравнениях',
    'Untick for a draft or test job: other jobs are not compared with its sites or rebuilt to differ from them. Its own sites are still checked.': 'Снимите отметку для черновика или тестового задания: другие задания не сравниваются с его сайтами и не пересобираются, чтобы от них отличаться. Его собственные сайты по-прежнему проверяются.',
    '{0} of {1} sites built': 'Собрано сайтов: {0} из {1}', ', {0} failed': ', с ошибкой: {0}',
    'Open a site to see every page, the phone view, the developer panel and the AI brief.': 'Откройте сайт, чтобы увидеть все страницы, вид на телефоне, панель разработчика и ИИ-бриф.',
    'Checking the sites': 'Проверяем сайты',
    'Screenshots are compared site by site and a site that looks too alike is rebuilt; then each site is checked on phone, tablet and desktop for broken layout, and fixed where another layout of the block helps. Cards can still change.': 'Скриншоты сравниваются по очереди, слишком похожий сайт пересобирается; затем каждый сайт проверяется на телефоне, планшете и компьютере на поломки вёрстки и исправляется, где помогает другой вариант блока. Карточки ещё могут измениться.',
    'Layout OK': 'Вёрстка в порядке', 'Layout: {0} problems': 'Вёрстка: проблем — {0}', 'Layout: 1 problem': 'Вёрстка: 1 проблема', 'Layout not checked': 'Вёрстка не проверена',
    'auto-fixed: {0}': 'исправлено: {0}', 'Rebuilt with another layout of: {0}': 'Пересобрано с другим вариантом блоков: {0}',
    'Checked on phone (375 px), tablet (768 px) and desktop (1280 px), one page of each layout.': 'Проверено на телефоне (375 px), планшете (768 px) и компьютере (1280 px), по одной странице каждого макета.',
    'Sticks out of its box': 'Выходит за край блока', 'Text wider than its box': 'Текст шире своего блока', 'Cut off': 'Обрезано', 'Covered by another element': 'Перекрыто другим элементом',
    'Fixed bar off the screen': 'Закреплённая панель за краем экрана', 'Scrolls sideways': 'Прокрутка вбок', 'phone': 'телефон', 'tablet': 'планшет', 'desktop': 'компьютер',
    'by {0}': 'на {0}', 'and {0} more': 'и ещё {0}', 'Not fixed automatically: another layout of the block did not help, or the problem is outside the blocks.': 'Не исправлено автоматически: другой вариант блока не помог, или проблема вне блоков.',
    'Checking the differences': 'Проверяем различия', 'Starting the build': 'Запускаем сборку', 'Rebuilding: {0} of {1} sites done': 'Пересборка: готово {0} из {1}',
    'Screenshots are compared site by site; a site that looks too alike is rebuilt, so its card can still change.': 'Скриншоты сравниваются по очереди; слишком похожий сайт пересобирается, поэтому его карточка ещё может измениться.',
    'Sites are built one by one; each card comes back when its site is ready.': 'Сайты собираются по одному; карточка появляется, когда сайт готов.',
    'The comparison table updates when the job is done. You can leave this page; the build carries on.': 'Таблица сравнения обновится, когда задание завершится. Страницу можно закрыть, сборка продолжится.',
    'These numbers are from the previous build. They update when the rebuild is done.': 'Это цифры предыдущей сборки. Они обновятся после пересборки.',
    'The comparison appears when the build is done.': 'Сравнение появится после сборки.',
    'Delete this job and its sites?': 'Удалить задание и его сайты?', 'Starting…': 'Запуск…',
    'Give every site of this job a new seed, style, palette and hero layout? The variations stay the same.': 'Дать каждому сайту задания новые seed, стиль, палитру и макет первого экрана? Вариации останутся прежними.',
    'Very different': 'Очень разные', 'Different': 'Разные', 'Somewhat alike': 'Довольно похожи', 'Too alike': 'Слишком похожи',
    'job {0} · ': 'задание {0} · ', 'code': 'код', 'visual': 'визуально', 'Under {0}%': 'Ниже {0}%', 'Meets {0}%': 'Не ниже {0}%',
    'vs {0} · structure {1}% different': 'с {0} · структура отличается на {1}%', 'vs {0}': 'с {0}', 'No screenshots yet': 'Скриншотов пока нет',
    'Site by site: {0} types, {1} sites': 'По сайтам: типов {0}, сайтов {1}',
    '{0}–{1} of {2}': '{0}–{1} из {2}',
    'Edit mode': 'Режим правки', 'Done editing': 'Готово', 'Shows the links to edit a whole type or a single site': 'Показывает ссылки для правки целого типа или одного сайта',
    'Edit mode: change a whole type with “Edit all” next to its name, or one site with “Edit blocks” on its card. Your settings stay when the job is rebuilt.': 'Режим правки: меняйте целый тип кнопкой «Изменить все» рядом с его названием или один сайт кнопкой «Изменить блоки» на карточке. Ваши настройки сохраняются при пересборке задания.',
    'AI briefs': 'ИИ-брифы', 'Download AI briefs': 'Скачать ИИ-брифы', 'All': 'Все', 'None': 'Ни одного', 'Download .zip': 'Скачать .zip',
    'Download the AI brief for the whole site (.txt)': 'Скачать ИИ-бриф всего сайта (.txt)', '{0} sites in {1} folders': 'Сайтов: {0}, папок: {1}', '{0} sites': 'Сайтов: {0}',
    'Choose at least one site type.': 'Выберите хотя бы один тип сайтов.',
    'Text': 'Текст', 'The main text of each page: HTML below all the sections': 'Основной текст каждой страницы: HTML под всеми секциями', 'Main text: {0}': 'Основной текст: {0}',
    'Shown below all the sections of the page, before the footer, in this site’s own layout of the text (whole, «Read the full text», accordion, summary first or cards). Saving updates the site’s pages; the design stays.':
      'Показывается под всеми секциями страницы, перед подвалом, в своём для этого сайта оформлении текста (целиком, «Читать полностью», аккордеон, сначала краткое содержание или карточки). Сохранение обновляет страницы сайта; дизайн остаётся.',
    'Page': 'Страница', 'Open page': 'Открыть страницу', 'Text (HTML)': 'Текст (HTML)', 'Save and update the site': 'Сохранить и обновить сайт', '{0} words': 'Слов: {0}',
    'under 250 words: always shown whole': 'меньше 250 слов: всегда показывается целиком', 'No text: the page has no main text.': 'Текста нет: у страницы нет основного текста.', 'The site is not built yet.': 'Сайт ещё не собран.',
    'Kept: headings H2–H4 (H1 becomes H2 unless the job takes the page’s H1 from the main text; H5 becomes H3, H6 H4), paragraphs, lists, bold, italic, links (https://, or page:<id> for this site’s pages), tables, quotes, pictures with captions. Styles, classes, scripts and embeds are removed. Start sections with H2; a heading before the first paragraph is the text’s title.':
      'Сохраняются: заголовки H2–H4 (H1 становится H2, если в задании H1 страницы не берётся из главного текста; H5 становится H3, H6 — H4), абзацы, списки, жирный, курсив, ссылки (https:// или page:<id> на страницы этого сайта), таблицы, цитаты, картинки с подписями. Стили, классы, скрипты и встраивания удаляются. Начинайте разделы с H2; заголовок перед первым абзацем — заголовок всего текста.',
    'The job is still building. Edit the text when it is done.': 'Задание ещё собирается. Измените текст, когда оно закончится.', 'No such page on this site.': 'На сайте нет такой страницы.', 'The text is too long (300 KB at most).': 'Текст слишком длинный (не больше 300 КБ).',
    'Language': 'Язык', 'main': 'основной', 'This site has no such language.': 'У сайта нет такого языка.',
    'Saved. These pictures could not be downloaded, so they still load from their own server:': 'Сохранено. Эти картинки не удалось скачать, поэтому они по-прежнему грузятся со своего сервера:',
    'Prompts': 'Промпты', 'none': 'нет', 'Back to the original': 'Вернуть исходный', 'The original is back.': 'Исходный промпт возвращён.',
    'Put back the original prompt? Your wording is removed.': 'Вернуть исходный промпт? Ваш вариант будет удалён.', 'Always added at the end:': 'Всегда добавляется в конце:', 'Fields ({0})': 'Поля ({0})', '(required)': '(обязательно)',
    'Every prompt the generator sends to the AI to write texts. Edit the wording and save: the next texts written use it.': 'Все промпты, которые генератор отправляет ИИ, чтобы написать тексты. Измените формулировки и сохраните: следующие тексты пишутся уже по ним.',
    '{{name}} is filled in by the generator (the list under each prompt says with what); {{#name}}…{{/name}} is kept only when name has a value, {{^name}}…{{/name}} only when it has none. The line that says how to answer is always added as it is: the generator reads the answer in that shape.':
      '{{name}} генератор заполняет сам (что именно — в списке под каждым промптом); {{#name}}…{{/name}} остаётся, только когда у name есть значение, {{^name}}…{{/name}} — только когда его нет. Строка о формате ответа всегда добавляется как есть: генератор читает ответ именно в таком виде.',
    'Texts already written stay as they are: write them again on the job page. Translations are kept per text, so an edited translation prompt applies to new or changed texts.':
      'Уже написанные тексты не меняются: напишите их заново на странице задания. Переводы хранятся для каждого текста, поэтому изменённый промпт перевода действует на новые и изменённые тексты.',
    'Unknown field {0}. This prompt’s fields: {1}.': 'Неизвестное поле {0}. Поля этого промпта: {1}.', '{0} closes a section that is not open.': '{0} закрывает блок, который не открыт.',
    '{0} is not closed with {1}.': '{0} не закрыт тегом {1}.', 'The prompt needs {0}: without it the model does not get the texts.': 'В промпте нужно {0}: без него модель не получит тексты.',
    'The prompt is empty.': 'Промпт пустой.', 'No such prompt.': 'Нет такого промпта.',
    'AI assistant': 'ИИ Помощник', 'AI assistant for this text': 'ИИ Помощник для этого текста', 'Clear chat': 'Очистить чат', 'The AI knows the project and this page’s main text. «Apply» changes the text above; save with the button above. The chat is kept in this browser.': 'ИИ знает проект и главный текст этой страницы. «Применить» меняет текст выше; сохраните кнопкой выше. Чат хранится в этом браузере.', 'What should change? For example: «shorter intro», «add a section about withdrawals», «friendlier tone»': 'Что изменить? Например: «короче вступление», «добавь раздел о выводе», «тон дружелюбнее»', 'Ask': 'Спросить', 'Apply': 'Применить', 'Applied': 'Применено', 'Apply all': 'Применить всё', 'The text has changed: not applied': 'Текст изменился — не применено', 'The whole text, new ({0} words)': 'Весь текст заново ({0} слов)', 'Not applied: {0}': 'Не применено: {0}', 'found more than once': 'встречается несколько раз', 'not found in the text': 'нет в тексте', 'The AI is thinking…': 'ИИ думает…', 'No changes.': 'Изменений нет.', 'Model per task': 'Модель для задачи', 'Leave empty to use the main model. Type any Gemini model id from your Google Cloud account (Claude: service account only); it is added to the list and to the price table.': 'Пусто — используется основная модель. Впишите любой id модели Gemini из вашего аккаунта Google Cloud (Claude — только с сервисным аккаунтом); она появится в списке и в таблице цен.', 'Brand facts and texts': 'Факты и тексты брендов', '«Fill from the project» (offers)': '«Заполнить из проекта» (офферы)', 'Translations': 'Переводы', 'Max output tokens: AI assistant': 'Макс. токенов ответа: ИИ Помощник',
    'Sent first with every request of the AI assistant on a site’s preview (the chat in a block’s pencil panel and the «AI assistant» button): the project information, the market rules and how to edit. Keep the parts that do not change at the top: the model then re-reads them at a lower price (Gemini’s cache).': 'Отправляется первым с каждым запросом ИИ Помощника на просмотре сайта (чат в панели карандаша блока и кнопка «ИИ Помощник»): информация о проекте, правила рынка и как править. Неизменные части держите вверху: тогда модель перечитывает их дешевле (кэш Gemini).',
    'Site texts': 'Тексты сайтов', 'Brand texts': 'Тексты брендов', 'Sample player reviews': 'Примеры отзывов игроков', 'Translation': 'Перевод',
    'Instructions': 'Инструкции', 'Request for one page': 'Запрос для одной страницы', 'Second request: figures not in the data': 'Второй запрос: цифры, которых нет в данных', 'Role': 'Роль', 'Request': 'Запрос', 'Note for the second try': 'Пометка для второй попытки',
    'Sent with every page of a site when its texts are written: who the model is, the brand, the market rules, the project information and how to rewrite.': 'Отправляется с каждой страницей сайта, когда пишутся его тексты: кто такая модель, бренд, правила рынка, информация о проекте и как переписывать.',
    'One request per page (or shared part) of a site, with its current texts.': 'Один запрос на каждую страницу (или общую часть) сайта, с её текущими текстами.',
    'Sent when written texts state figures that are not in the brand figures or the project information.': 'Отправляется, когда в написанных текстах есть цифры, которых нет в цифрах бренда или в информации о проекте.',
    'The model’s role when it writes a brand’s rating texts (summary, verdict, pros, cons).': 'Роль модели, когда она пишет тексты рейтинга бренда (кратко, вердикт, плюсы, минусы).',
    'Writes a project brand’s summary, verdict, pros and cons, in each language of the market.': 'Пишет для бренда проекта краткое описание, вердикт, плюсы и минусы на каждом языке рынка.',
    'The model’s role when it writes a brand’s sample player reviews for demo sites.': 'Роль модели, когда она пишет примеры отзывов игроков о бренде для демо-сайтов.',
    'Writes a brand’s set of sample player reviews (as many as the most a site of the job shows).': 'Пишет набор примеров отзывов о бренде (столько, сколько показывает сайт задания с наибольшим числом отзывов).',
    'Sent with every translation request: the language versions of sites, and the project’s offers.': 'Отправляется с каждым запросом перевода: языковые версии сайтов и предложения проекта.',
    'One request per batch of texts.': 'Один запрос на каждую пачку текстов.', 'Added to the request when some translations changed or dropped a figure and are asked again.': 'Добавляется к запросу, когда в части переводов цифра изменилась или пропала и их просят перевести ещё раз.',
    'The site’s language, in English (for example Russian)': 'Язык сайта, по-английски (например Russian)', 'Its code (for example ru)': 'Его код (например ru)', 'The site’s name': 'Название сайта', 'The site type': 'Тип сайта',
    'The site’s angle, if it has one': 'Ракурс сайта, если есть', 'The brand (on a ranking or news site: the brand it promotes), if any': 'Бренд (на рейтинге или новостном сайте — продвигаемый бренд), если есть', 'The brand in lower case': 'Бренд строчными буквами',
    'Set on ranking and news sites (several brands)': 'Есть у рейтингов и новостных сайтов (несколько брендов)', 'Who runs a ranking or news site': 'Кто ведёт рейтинг или новостной сайт', 'The brands a ranking or news site compares': 'Бренды, которые сравнивает рейтинг или новостной сайт',
    'The brand’s figures, one “- name: value” line each': 'Цифры бренда, по строке «- название: значение»', 'What the brand offers (for example sports betting and casino)': 'Что предлагает бренд (например sports betting and casino)',
    'The market’s rules and facts (a section of its own)': 'Правила и факты рынка (отдельный раздел)', 'The project information (a section of its own), if any': 'Информация о проекте (отдельный раздел), если есть',
    'Which page (for example “the home page”)': 'Какая страница (например «the home page»)', 'The page’s sections in order': 'Секции страницы по порядку', 'The page’s texts as JSON: path → current text (required)': 'Тексты страницы в JSON: путь → текущий текст (обязательно)',
    'Set when the page has compared brands’ own texts': 'Есть, когда на странице есть собственные тексты сравниваемых брендов', 'The pictures beside texts, one “- path: what it shows” line each': 'Картинки рядом с текстами, по строке «- путь: что на ней»',
    'Set when the job asks for a text below every section': 'Есть, когда задание просит текст под каждой секцией', 'Set when the job asks for texts below sections where useful': 'Есть, когда задание просит тексты под секциями там, где это полезно',
    'Set when no texts below sections are asked for': 'Есть, когда тексты под секциями не нужны', 'The sections that may get a text below them': 'Секции, под которыми может быть текст',
    'Each text and its figures, one “- path: figures” line each (required)': 'Каждый текст и его цифры, по строке «- путь: цифры» (обязательно)', 'Those texts as JSON (required)': 'Эти тексты в JSON (обязательно)',
    'The brand': 'Бренд', 'What it offers': 'Что он предлагает', 'The texts asked for (for example summary, verdict, pros, cons)': 'Какие тексты нужны (например summary, verdict, pros, cons)', 'The market’s rules and facts': 'Правила и факты рынка',
    'The project information, if any': 'Информация о проекте, если есть', 'Example texts of another brand, as JSON, for length and tone': 'Примеры текстов другого бренда в JSON — для длины и тона',
    'The languages to write (for example Russian (ru), Kazakh (kk))': 'На каких языках писать (например Russian (ru), Kazakh (kk))', 'How many reviews': 'Сколько отзывов', 'The market’s country': 'Страна рынка',
    'The language, in English': 'Язык, по-английски', 'Its code': 'Его код', 'How many reviews per star rating (for example 6 at 5 stars, 3 at 4 stars)': 'Сколько отзывов на каждую оценку (например 6 at 5 stars, 3 at 4 stars)',
    'How many reviews get a reply from the brand': 'Сколько отзывов получают ответ бренда', 'The language to translate into, in English': 'Язык перевода, по-английски', 'The language translated from (“its language” for the project’s own texts)': 'Язык оригинала («its language» для собственных текстов проекта)',
    'The market’s minimum age': 'Минимальный возраст на рынке', 'The note for a second try (below), when there is one': 'Пометка для второй попытки (ниже), когда она есть', 'The texts as JSON: key → text (required)': 'Тексты в JSON: ключ → текст (обязательно)',
    'Reading project documents': 'Чтение документов проекта', 'Brand colours': 'Цвета бренда', 'Brand facts (project form)': 'Факты бренда (форма проекта)', 'Brand facts (job)': 'Факты бренда (задание)', 'Offers': 'Предложения',
    'The model’s role when it reads facts and offers from the project information and documents.': 'Роль модели, когда она читает факты и предложения из информации о проекте и документов.',
    '«Fill from documents» in the project form: the brand’s facts (licence, payments, payout times…) read from the project information and documents.': '«Заполнить из документов» в форме проекта: факты бренда (лицензия, платежи, сроки выплат…) из информации о проекте и документов.',
    'Fills the missing facts of one of a job’s brands from the project information and documents.': 'Заполняет недостающие факты одного из брендов задания из информации о проекте и документов.',
    '«Fill from documents» for the project’s offers: bonuses and promotions read from the project information and documents.': '«Заполнить из документов» для предложений проекта: бонусы и акции из информации о проекте и документов.',
    'The model’s role when it reads a brand’s colours from a screenshot of its site.': 'Роль модели, когда она определяет цвета бренда по скриншоту его сайта.',
    'Sent with the uploaded screenshot: picks the brand’s primary, secondary and accent colours.': 'Отправляется вместе с загруженным скриншотом: выбирает основной, второй и акцентный цвета бренда.',
    'The facts to find, as JSON: key → what it is (required)': 'Какие факты найти, в JSON: ключ → что это (обязательно)', 'The offer types the generator knows': 'Типы предложений, которые знает генератор', 'The offer kinds the generator knows': 'Виды предложений, которые знает генератор',
    'The language of the explanations (the interface’s: English or Russian)': 'Язык пояснений (язык интерфейса: English или Russian)', 'then a line «---» and the project information and documents': 'затем строка «---» и информация о проекте с документами',
    'Every prompt the generator sends to the AI: writing texts, translating, and reading facts, offers and colours. Edit the wording and save: the next requests use it.': 'Все промпты, которые генератор отправляет ИИ: тексты, перевод, а также чтение фактов, предложений и цветов. Измените формулировки и сохраните: следующие запросы пойдут уже по ним.',
    'Pages from a CSV file': 'Страницы из CSV-файла', 'Upload CSV': 'Загрузить CSV', 'Checking {0}…': 'Проверяем {0}…', 'Line {0}': 'Строка {0}', '…and {0} more.': '…и ещё {0}.',
    'One row per page. Columns: site name, domain, language, slug, SEO title, SEO description, H1, content (HTML). Site name (e.g. {0}), domain and slug («home» or «/» for the home page) are required; language only on multi-language jobs (empty: the main language). An empty cell leaves that value as it is. A header row is optional.': 'Одна строка — одна страница. Столбцы: название сайта, домен, язык, slug, SEO title, SEO description, H1, контент (HTML). Название сайта (например, {0}), домен и slug («home» или «/» для главной) обязательны; язык — только в многоязычных заданиях (пусто — основной язык). Пустая ячейка оставляет значение как есть. Строка заголовков необязательна.',
    'This job takes the page’s H1 from the main text: leave the H1 column empty and write the H1 in the content as <h1>.': 'В этом задании H1 страницы берётся из главного текста: оставьте столбец H1 пустым и напишите H1 в контенте как <h1>.',
    'The file is checked whole first: if a row has a mistake, nothing is saved. The sites it changes are then rebuilt (design and other texts stay).': 'Сначала проверяется весь файл: если в строке ошибка, ничего не сохраняется. Затем сайты, которые он меняет, пересобираются (дизайн и другие тексты остаются).',
    'Nothing was saved: fix these rows and upload the file again.': 'Ничего не сохранено: исправьте эти строки и загрузите файл снова.',
    'The file has nothing new: no site changed.': 'В файле нет ничего нового: ни один сайт не изменился.', 'Download template': 'Скачать шаблон',
    'The template lists every page of the job’s sites with their site, domain and slug filled in (and what a CSV or the text editor set before): fill in what you want to change.': 'В шаблоне есть все страницы сайтов задания, с уже заполненными сайтом, доменом и slug (и тем, что задали раньше через CSV или редактор текста): заполните то, что хотите изменить.',
    'Saved {0} rows for {1} sites. The sites are being rebuilt.': 'Сохранено строк: {0}, сайтов: {1}. Сайты пересобираются.',
    'Some pictures could not be downloaded; they are left out:': 'Некоторые картинки не удалось скачать, они пропущены:',
    'The file is empty.': 'Файл пустой.', 'The file has no rows.': 'В файле нет строк.', 'Site name, domain and slug are required.': 'Название сайта, домен и slug обязательны.',
    'This job has no site «{0}».': 'В этом задании нет сайта «{0}».', '«{0}» is not built yet.': '«{0}» ещё не собран.', '«{0}» is not a domain: write it like example.com.': '«{0}» — не домен: напишите как example.com.',
    '«{0}» has two domains in the file: {1} and {2}.': 'У «{0}» в файле два домена: {1} и {2}.', 'This job’s languages are {0}; «{1}» is not one of them.': 'Языки этого задания: {0}; «{1}» среди них нет.',
    'This job has one language ({0}); leave the language empty.': 'В этом задании один язык ({0}); оставьте язык пустым.', '«{0}» has no page «{1}». Its pages: {2}.': 'У «{0}» нет страницы «{1}». Его страницы: {2}.',
    'The same page as on line {0} («{1}», {2}).': 'Та же страница, что в строке {0} («{1}», {2}).',
    'H1 can be set only when the job’s «Page H1» is «The top block’s heading»: this job takes the H1 from the main text (write it there as <h1>).': 'H1 можно задать, только если в задании «H1 страницы» — «Заголовок верхнего блока»: это задание берёт H1 из главного текста (напишите его там как <h1>).',
    '{0} is too long: {1} characters at most.': '{0} слишком длинный: не больше {1} символов.', 'The content is too long (300 KB at most).': 'Контент слишком длинный (не больше 300 КБ).',
    'The job is still building. Upload the file when it is done.': 'Задание ещё собирается. Загрузите файл, когда сборка закончится.', 'The file is too large (20 MB at most).': 'Файл слишком большой (не больше 20 МБ).',
    'Loading…': 'Загрузка…', 'Description': 'Описание', 'Name': 'Название',
    'Site labels: menu, captions and buttons of the blocks': 'Надписи сайта: меню, подписи и кнопки блоков', 'Offer': 'Бонус', 'title': 'название', 'who can claim': 'кто может получить', 'Menu item': 'Пункт меню',
    'Site name': 'Название сайта',
    'Saving…': 'Сохраняем…', 'Texts in blocks': 'Тексты в блоках', 'Main text': 'Главный текст', 'Download': 'Скачать', 'Edit blocks': 'Изменить блоки', 'Every text of the site: headings, intros, FAQ, buttons, brand texts, page titles': 'Все тексты сайта: заголовки, вступления, FAQ, кнопки, тексты брендов, заголовки страниц',
    'Texts in blocks: {0}': 'Тексты в блоках: {0}', 'Find a text…': 'Найти текст…', 'Only edited': 'Только изменённые', 'edited': 'изменён', 'Reset': 'Вернуть',
    'Save {0} changes and update the site': 'Сохранить изменения ({0}) и обновить сайт', 'On every page (header, footer, buttons)': 'На всех страницах (шапка, подвал, кнопки)',
    'Brand text: {0}': 'Текст бренда: {0}', 'Page: {0}': 'Страница: {0}', '{0} texts': 'текстов: {0}', '{0} edited': 'изменено: {0}',
    'Template page «{0}»: one text for each of its pages ({item} is the brand or article)': 'Шаблон страниц «{0}»: один текст для всех таких страниц ({item} — бренд или статья)',
    'Page title and description (SEO)': 'Заголовок и описание страницы (SEO)',
    'Every text of the site as the generator, the template and the AI wrote it. Change what you want and save: your wording stays, also when the AI writes the text again; «Reset» gives a text back to the generator. Page titles and descriptions set by a CSV file win over the ones here.': 'Все тексты сайта — как их сделали генератор, шаблон и ИИ. Измените нужное и сохраните: ваши формулировки остаются, даже когда ИИ пишет тексты заново; «Вернуть» отдаёт текст обратно генератору. Заголовки и описания страниц из CSV-файла важнее заданных здесь.',
    'These are the main language’s texts. After saving, press «Translate» on the site’s card: the language versions get the changed texts translated.': 'Это тексты основного языка. После сохранения нажмите «Перевести» на карточке сайта: языковые версии получат перевод изменённых текстов.',
    'Heading': 'Заголовок', 'Subheading': 'Подзаголовок', 'Small heading': 'Надзаголовок', 'Intro': 'Вступление', 'Note': 'Примечание', 'Question': 'Вопрос', 'Answer': 'Ответ',
    'Label': 'Надпись', 'Button': 'Кнопка', 'Second button': 'Вторая кнопка', 'Summary': 'Кратко', 'Verdict': 'Вывод', 'Pros': 'Плюс', 'Cons': 'Минус', 'Score reasons': 'Причина оценки',
    'Item': 'Пункт', 'Row': 'Строка', 'Tab': 'Вкладка', 'Tile': 'Плитка', 'Caption': 'Подпись', 'Picture description': 'Описание картинки',
    'This site has no such text: ': 'На этом сайте нет такого текста: ', 'The job is still building. Edit the texts when it is done.': 'Задание ещё собирается. Измените тексты, когда сборка закончится.',
    'Download sites': 'Скачать сайты', 'Domain of {0}': 'Домен {0}', 'Choose at least one site.': 'Выберите хотя бы один сайт.', 'Site': 'Сайт',
    'Every page, language version, image, logo and font of each site, ready to upload to a host. The domain goes into the canonical links and schema addresses; a site without one gets no canonical links. With several site types, each type gets its own folder.':
      'Все страницы, языковые версии, картинки, логотипы и шрифты каждого сайта — готово к загрузке на хостинг. Домен попадает в canonical-ссылки и адреса в схемах; у сайта без домена canonical-ссылок нет. Если типов сайтов несколько, у каждого своя папка.',
    'Download the site, ready to upload (.zip). Set its domain in «Download sites» at the top.': 'Скачать сайт, готовый к загрузке (.zip). Домен задаётся в «Скачать сайты» вверху.',
    'Not a domain: write it like example.com.': 'Это не домен: напишите как example.com.',
    'One .txt file per built site: the system prompt and the rebuild brief for all its pages. With several site types, each type gets its own folder.':
      'По одному .txt на каждый собранный сайт: системный промпт и бриф на все его страницы. Если выбрано несколько типов, у каждого типа своя папка.',
    'Server error ({0}): {1}': 'Ошибка сервера ({0}): {1}', 'The server is not set up completely:': 'Сервер настроен не полностью:',
    'Edit all': 'Изменить все', 'Edit': 'Изменить', 'edited': 'изменён', 'This site has its own settings': 'У сайта свои настройки',
    'Edit: {0}': 'Изменить: {0}', 'Edit site {0}': 'Изменить сайт {0}',
    'Applies to all {0} sites of this type in the job. What stays on Automatic is left to the generator, which keeps the sites different. Saving rebuilds these sites and checks their differences again.': 'Применяется ко всем сайтам этого типа в задании ({0}). То, что оставлено на «Автоматически», выбирает генератор, чтобы сайты различались. Сохранение пересобирает эти сайты и заново проверяет различия.',
    'Settings for this site only; they go on top of its type\u2019s settings. What stays on Automatic follows the type and the generator.': 'Настройки только для этого сайта, поверх настроек его типа. Оставленное на «Автоматически» следует типу и генератору.',
    'The type has its own settings: <a href="{0}">edit the type</a>.': 'У типа есть свои настройки: <a href="{0}">изменить тип</a>.',
    'Fixed choices make sites more alike: change only what you need.': 'Зафиксированные настройки делают сайты похожее: меняйте только нужное.',
    'Look': 'Внешний вид', 'Style': 'Стиль', 'Light / dark': 'Светлая / тёмная', 'As the style': 'Как в стиле', 'Swapped': 'Наоборот',
    'Navigation': 'Навигация', 'On desktop': 'На компьютере', 'Top menu': 'Меню сверху', 'Sidebar on the left': 'Боковое меню слева', 'Sidebar on the right': 'Боковое меню справа',
    'Hub (the home page links to every page)': 'Хаб (главная ведёт на все страницы)', 'Sidebar look': 'Вид бокового меню', 'Panel': 'Панель', 'Rail': 'Полоса', 'Cards': 'Карточки',
    'Phone menu side': 'Сторона меню на телефоне', 'Left': 'Слева', 'Right': 'Справа', 'Phone menu opens as': 'Меню на телефоне открывается', 'Dropdown': 'Выпадающим списком',
    'Side drawer': 'Шторкой сбоку', 'Under the header': 'Панелью под шапкой', 'Full screen': 'На весь экран', 'Phone menu': 'Меню на телефоне', 'Show': 'Показывать',
    'None (the sidebar shows under the content)': 'Нет (боковое меню под содержимым)', 'Sections': 'Секции',
    'One page per item (brand or article): the settings apply to each of them.': 'По странице на каждый элемент (бренд или статью): настройки действуют на каждую.',
    'Set the order of the middle sections': 'Задать порядок средних секций', 'Order rules: {0}': 'Правила порядка: {0}', '“{0}” before “{1}”': '«{0}» перед «{1}»', '“{0}” not first': '«{0}» не первой',
    'Order': 'Порядок', 'Section': 'Секция', 'Where': 'Где', 'Shown': 'Показ', 'Layout': 'Макет', 'Move up': 'Выше', 'Move down': 'Ниже',
    'no demo copy: the block shows its defaults': 'нет демо-текста: блок покажет значения по умолчанию', 'On': 'Вкл', 'Off': 'Выкл', 'Always': 'Всегда', 'With an APK download': 'Если есть APK',
    'Rows of cards (bonuses, games, screenshots, reviews)': 'Ряды карточек (бонусы, игры, скриншоты, отзывы)', 'Rows of cards': 'Ряды карточек',
    'Both: swipe on some sites, stacked on others': 'Оба: на одних сайтах листаются, на других сеткой', 'Swipe: one row you scroll sideways': 'Листаются: один ряд с прокруткой вбок',
    'Stacked: cards wrap into a grid': 'Сеткой: карточки переносятся в сетку', 'Wide tables keep their sideways scroll either way.': 'Широкие таблицы в любом случае прокручиваются вбок.',
    'Swipe': 'Листаются', 'Stacked': 'Сеткой',
    'Affiliate disclosure (casino reviews, brand reviews, news)': 'Раскрытие партнёрских ссылок (обзоры казино, отзывы, новости)', 'A strip at the top of every page': 'Полоса вверху каждой страницы',
    'Page H1': 'H1 страницы', 'The top block’s heading': 'Заголовок верхнего блока', 'From the main text (its H1)': 'Из главного текста (его H1)',
    'From the main text: the H1 you write in a page’s main text is the page’s H1, and the top block’s heading stays as it looks, but not as a heading. A page whose main text has no H1 keeps the top block’s.': 'Из главного текста: H1, написанный в главном тексте страницы, становится H1 страницы, а заголовок верхнего блока выглядит как прежде, но уже не является заголовком. Страница, в главном тексте которой нет H1, оставляет H1 верхнего блока.',
    'In the footer': 'В подвале', 'Affiliate disclosure': 'Раскрытие партнёрских ссылок', 'Strip at the top': 'Полоса вверху',
    'The line saying the site earns a commission through its links. Most gambling advertising rules require it: with Off, checking the market’s rules is up to you, and each site carries a build note. Off also labels a ranking’s partner slot «Our pick» and leaves out the template’s texts about paid places and commissions.': 'Строка о том, что сайт получает комиссию по своим ссылкам. Её требуют большинство правил рекламы азартных игр: при «Выкл» проверка правил рынка — на вас, а у каждого сайта будет заметка сборки. При «Выкл» место партнёра в рейтингах подписано «Наш выбор», а тексты шаблона о платных местах и комиссиях не выводятся.',
    'Off (no disclosure)': 'Выкл (без раскрытия)',
    'Close': 'Закрыть',
    'Sample brands in casino rankings': 'Примерные бренды в рейтингах казино',
    'Made-up operators listed next to your brands on casino review sites, so a ranking looks like a real one. Their data is placeholder; the featured (paid) slot is always one of your brands. 0 = your brands only.': 'Вымышленные операторы рядом с вашими брендами на сайтах-обзорах казино, чтобы рейтинг выглядел как настоящий. Их данные — заглушки; платное место «Партнёр» всегда у вашего бренда. 0 — только ваши бренды.',
    'Pages': 'Страницы', 'Page': 'Страница', 'Keep': 'Оставить', 'Remove': 'Удалить', 'Add': 'Добавить', 'Keep (over the type)': 'Оставить (вопреки типу)',
    'On this site': 'Сейчас на сайте', 'Yes': 'Есть', 'No': 'Нет', 'Removed': 'Удалена',
    'Always: first screen': 'Всегда: первый экран', 'Always: compliance': 'Всегда: комплаенс', 'Always: home page': 'Всегда: главная', 'Always: one page per item': 'Всегда: страница на каждый элемент',
    'Always: policy': 'Всегда: правила', 'Required in {0}': 'Обязательна в {0}',
    'This page is removed: its sections are not built.': 'Эта страница удалена: её секции не собираются.',
    '“Add” turns on a section the generator left off. Sections outside this type’s design cannot be added: the generator has no copy for them.': '«Добавить» включает секцию, которую генератор не поставил. Секции вне макета этого типа добавить нельзя: для них у генератора нет текста.',
    'Removing pages and sections makes sites shorter and more alike: remove only what you need.': 'Удаление страниц и секций делает сайты короче и похожее друг на друга: удаляйте только нужное.',
    'middle': 'середина', 'bottom': 'низ', 'Save and rebuild {0} sites': 'Сохранить и пересобрать сайты ({0})', 'Save and rebuild this site': 'Сохранить и пересобрать сайт',
    'Reset everything to Automatic': 'Сбросить всё на «Автоматически»', 'Cancel': 'Отмена', 'Reset every setting here to Automatic and rebuild?': 'Сбросить все настройки здесь на «Автоматически» и пересобрать?',
    'This job has no sites of that type.': 'В задании нет сайтов этого типа.', 'No such site.': 'Сайт не найден.',
    'Home': 'Главная', 'Sign-up': 'Регистрация', 'Betting': 'Ставки', 'Bonus': 'Бонус', 'Responsible gambling': 'Ответственная игра', 'Review (per brand)': 'Обзор (на бренд)',
    'Comparison': 'Сравнение', 'Fast payouts': 'Быстрый вывод', 'Live casino': 'Живое казино', 'How we rate': 'Как мы оцениваем', 'iPhone': 'iPhone', 'Features': 'Возможности',
    'What\u2019s new': 'Что нового', 'Help': 'Помощь', 'Guides': 'Гайды', 'Partner content': 'Партнёрские материалы', 'About': 'О нас', 'Article (per article)': 'Статья (на статью)',
    'Reviews': 'Отзывы', 'Payout reviews': 'Отзывы о выплатах', 'Support reviews': 'Отзывы о поддержке', 'Write a review': 'Написать отзыв', 'How we moderate': 'Как мы модерируем',
    'Affiliate Disclosure': 'Раскрытие партнёрства', 'App Hero': 'Первый экран приложения', 'App Information': 'О приложении', 'App Privacy': 'Конфиденциальность приложения',
    'App Screenshots': 'Скриншоты приложения', 'Article List': 'Список статей', 'Bonus / Feature Card': 'Карточка бонуса', 'Brand Facts': 'Факты о бренде', 'Brand Ranking': 'Рейтинг брендов',
    'Brand Review Header': 'Шапка обзора бренда', 'Comparison Table': 'Таблица сравнения', 'Download Panel': 'Панель загрузки', 'Editor Box': 'Блок редакции', 'FAQ': 'Вопросы и ответы',
    'Final CTA': 'Финальный призыв', 'Game Grid': 'Сетка игр', 'Hero': 'Первый экран', 'How To Start': 'Как начать', 'Install Guide': 'Как установить', 'Lead Stories': 'Главные новости',
    'More Promotions': 'Другие акции', 'More Providers': 'Другие провайдеры', 'Offer Hero': 'Первый экран акции', 'Offer Terms': 'Условия акции', 'Page Hero (inner pages)': 'Заголовок страницы',
    'Page Links': 'Ссылки на страницы', 'Product Showcase': 'Витрина продукта', 'Pros and Cons': 'Плюсы и минусы', 'Prose (page text)': 'Текст страницы', 'RTP & Volatility Explainer': 'RTP и волатильность',
    'Rating Summary': 'Сводка рейтинга', 'Review Form': 'Форма отзыва', 'Review List': 'Список отзывов', 'Score Breakdown': 'Разбор оценки', 'Scoring Criteria': 'Критерии оценки',
    'Store About': 'Об игре в магазине', 'Store Header': 'Шапка магазина', 'Store Reviews': 'Отзывы в магазине', 'Topic Scores': 'Оценки по темам', 'Trust Bar': 'Полоса доверия', 'Vendor Hero': 'Первый экран провайдера',
    "What's New": 'Что нового', 'Article': 'Статья',
    'Overview': 'Сводка', 'Per type, against the most similar site in this job or any other job.': 'По типам, относительно самого похожего сайта в этом или любом другом задании.',
    '{0} under a threshold': 'Ниже порога: {0}', 'Nothing under a threshold, ': 'Ниже порогов ничего нет, ',
    '{0} somewhat alike (code {1}–74%), out of {2} sites. Click a type for its sites.': 'довольно похожих (код {1}–74%): {0}, всего сайтов: {2}. Нажмите на тип, чтобы увидеть его сайты.',
    'Under code {0}%': 'Код ниже {0}%', 'Under visual {0}%': 'Визуально ниже {0}%', 'Lowest code': 'Мин. код', 'Lowest visual': 'Мин. визуально',
    'Each site compared with the <b>most similar</b> site of the same type, in this job, in the project’s other jobs and in every other job. <b>Code</b> = how much of the CSS and HTML differs (renamed classes, whitespace and order do not count). <b>Visual</b> = how much of the first screen looks different, desktop and phone. Higher is better; 100% = nothing in common.':
      'Каждый сайт сравнивается с <b>самым похожим</b> сайтом того же типа: в этом задании, в других заданиях проекта и во всех остальных заданиях. <b>Код</b> — насколько отличаются CSS и HTML (переименованные классы, пробелы и порядок не учитываются). <b>Визуально</b> — насколько отличается первый экран на компьютере и телефоне. Чем больше, тем лучше; 100% — ничего общего.',
    'Thresholds: code {0}%': 'Пороги: код {0}%', ', visual {0}%': ', визуально {0}%', ' (visual check off)': ' (визуальная проверка выключена)',
    'compared with {0}': 'сравнение с: {0}', 'every job': 'все задания', 'the project': 'проект', 'this job': 'это задание', 'change': 'изменить',
    'code 90%+ very different': 'код 90%+ очень разные', '75–89% different': '75–89% разные', '50–74% somewhat alike': '50–74% довольно похожи', 'under the threshold': 'ниже порога',
    'Site': 'Сайт', 'Closest in this job': 'Ближайший в этом задании', 'Closest in other jobs of the project': 'Ближайший в других заданиях проекта', 'Closest in all other jobs': 'Ближайший во всех остальных заданиях',
    'only site of this type': 'единственный сайт этого типа', 'no other jobs in this project': 'других заданий в проекте нет', 'no other jobs': 'других заданий нет',
    'Branded landing': 'Брендовый лендинг', 'App page (landing)': 'Страница приложения (лендинг)', 'App site (multi-page)': 'Сайт приложения (многостраничный)',
    'Bonuses and promo codes': 'Бонусы и промокоды', 'Game provider overview': 'Обзор провайдера игр', 'Multi-page satellite': 'Многостраничный сателлит',
    'Casino reviews (several brands)': 'Обзоры казино (несколько брендов)', 'Casino reviews, one page (several brands)': 'Обзоры нескольких казино, одна страница', 'Gambling news': 'Новости гемблинга', 'Brand reviews (user reviews)': 'Отзывы о бренде (пользовательские)',
    'Product': 'Продукт', 'Platform': 'Платформа', 'Design': 'Дизайн', 'Offers': 'Предложения', 'Providers': 'Провайдеры', 'News': 'Новости', 'Paid articles': 'Платные статьи',
    'Your brands do not offer this product': 'Ваши бренды не предлагают этот продукт',
    'Casino + sport': 'Казино + спорт', 'Casino': 'Казино', 'Sport': 'Спорт', 'Live betting': 'Лайв-ставки', 'iOS + Android': 'iOS + Android',
    'Site style': 'Стиль сайта', 'Random style': 'Случайный стиль', 'Neutral': 'Нейтральный', 'Brand colours': 'Цвета бренда', 'Google Play look': 'Как Google Play', 'App Store look': 'Как App Store', 'Provider colours': 'Цвета провайдера',
    'Banners + promo codes': 'Баннеры + промокоды', 'Bonus banners': 'Бонусные баннеры', 'Promo codes': 'Промокоды', 'One provider': 'Один провайдер', 'Several providers': 'Несколько провайдеров',
    'General iGaming news': 'Общие новости iGaming', 'Brand news': 'Новости бренда', 'As a separate block': 'Отдельным блоком', 'In the news feed': 'В ленте новостей',
    'Australia': 'Австралия', 'Brazil': 'Бразилия', 'Kazakhstan': 'Казахстан', 'Demoland (demo only)': 'Демоленд (только демо)',
    'planned': 'запускается', 'queued': 'в очереди', 'stopped': 'остановлено', 'running': 'собирается', 'checking': 'проверка', 'done': 'готово', 'done-with-errors': 'готово с ошибками', 'building': 'собирается', 'built': 'собран', 'failed': 'ошибка',
    'length': 'длина', 'nav': 'навигация', 'rank': 'рейтинг', 'images': 'картинки', 'size': 'размер', 'full': 'полная', 'compact': 'компактная', 'top': 'сверху', 'sidebar': 'боковая', 'hub': 'хаб',
    'on': 'вкл', 'off': 'выкл', 'lite': 'лёгкий', 'standard': 'стандарт', 'live': 'лайв', 'overall': 'общий'
  };
  var LANG = 'en';
  try { LANG = localStorage.getItem('gen-lang') === 'ru' ? 'ru' : 'en'; } catch (e) {}
  function L(str) {
    var out = LANG === 'ru' && RU[str] !== undefined ? RU[str] : str, args = arguments;
    return out.replace(/\{(\d)\}/g, function (m, i) { return args[+i + 1]; });
  }
  function optLabel(lbl) {
    var m = /^([\w-]+): (.+)$/.exec(lbl);
    return m ? L(m[1]) + ': ' + L(m[2]) : L(lbl);
  }
  function chrome() {
    document.documentElement.lang = LANG;
    document.title = 'WebNets';
    var h = location.hash.replace(/^#\/?/, '').split('/')[0];
    document.getElementById('topnav').innerHTML = '<a href="#/"' + (['settings', 'markets', 'languages', 'types', 'docs', 'slots', 'sports'].indexOf(h) < 0 ? ' aria-current="page"' : '') + '>' + L('Projects') + '</a><a href="#/types"' + (h === 'types' ? ' aria-current="page"' : '') + '>' + L('Site types') + '</a><a href="#/markets"' + (h === 'markets' ? ' aria-current="page"' : '') + '>' + L('Markets') + '</a><a href="#/languages"' + (h === 'languages' ? ' aria-current="page"' : '') + '>' + L('Languages') + '</a><a href="#/slots"' + (h === 'slots' ? ' aria-current="page"' : '') + '>' + L('Slots') + '</a><a href="#/sports"' + (h === 'sports' ? ' aria-current="page"' : '') + '>' + L('Sports') + '</a><a href="#/settings"' + (h === 'settings' ? ' aria-current="page"' : '') + '>' + L('Settings') + '</a><a href="/">' + L('Gallery') + '</a><a href="/settings/">' + L('AI brief') + '</a><a href="#/docs"' + (h === 'docs' ? ' aria-current="page"' : '') + '>' + L('User guide') + '</a>';
    var lang = document.getElementById('ui-lang'), th = document.getElementById('ui-theme'), cur = document.documentElement.dataset.theme || 'auto';
    lang.value = LANG;
    lang.setAttribute('aria-label', L('Language'));
    th.setAttribute('aria-label', L('Theme'));
    th.innerHTML = [['auto', 'Auto'], ['light', 'Light'], ['dark', 'Dark']].map(function (o) { return '<option value="' + o[0] + '"' + (o[0] === cur ? ' selected' : '') + '>' + L(o[1]) + '</option>'; }).join('');
  }
  document.getElementById('ui-lang').onchange = function () {
    LANG = this.value;
    try { localStorage.setItem('gen-lang', LANG); } catch (e) {}
    chrome();
    main.innerHTML = '';
    route();
  };
  document.getElementById('ui-theme').onchange = function () {
    var v = this.value;
    if (v === 'auto') delete document.documentElement.dataset.theme; else document.documentElement.dataset.theme = v;
    try { localStorage.setItem('gen-theme', v); } catch (e) {}
  };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  // An updated generator: every API answer carries the UI's version (generator/uiversion.php). When it differs from this
  // page's, the next move to another page reloads it, and a bar offers to reload now; a half-filled form is never reloaded
  // on its own. Coming back to the tab checks too.
  var GEN_UI = '<?= gen_ui_version() ?>', UI_STALE = false;
  Object.assign(RU, { 'The generator was updated. The page reloads when you go to another page.': 'Генератор обновлён. Страница перезагрузится при переходе на другую страницу.', 'Reload now': 'Обновить сейчас' });
  function uiCheck(v) {
    if (!v || v === GEN_UI || UI_STALE) return;
    UI_STALE = true;
    if (!main.querySelector('form')) { location.reload(); return; } // nothing typed to lose
    var bar = document.createElement('div');
    bar.className = 'note row';
    bar.id = 'ui-stale';
    bar.style.cssText = 'position:sticky;top:0;z-index:50;margin:0 0 12px;align-items:center;gap:12px';
    bar.innerHTML = '<span>' + L('The generator was updated. The page reloads when you go to another page.') + '</span><span class="sp"></span><button type="button">' + L('Reload now') + '</button>';
    bar.querySelector('button').onclick = function () { location.reload(); };
    main.parentNode.insertBefore(bar, main);
  }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible' && !UI_STALE) fetch('/generator/api/health', { method: 'HEAD' }).then(function (r) { uiCheck(r.headers.get('X-Gen-UI')); }).catch(function () {});
  });
  function api(path, body, method) {
    return fetch('/generator/api/' + path, body || method ? { method: method || 'POST', headers: { 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined } : {})
      .then(function (r) {
        uiCheck(r.headers.get('X-Gen-UI'));
        return r.text().then(function (t) {
          var j;
          try { j = JSON.parse(t); } catch (e) { // not JSON: show what the server said (a PHP error page, a proxy error), not "not valid JSON"
            var msg = t.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 400);
            throw new Error(L('Server error ({0}): {1}', r.status, msg || r.statusText));
          }
          if (!r.ok) { var bad = new Error(j.error || r.statusText); bad.data = j; throw bad; }
          return j;
        });
      });
  }
  // the server's setup (PHP extensions, writable folders, tools): problems shown on the Projects page
  function healthNote() {
    return fetch('/generator/api/health').then(function (r) { return r.json(); }).then(function (h) {
      return h.ok ? '' : '<div class="err" role="alert" style="margin-bottom:16px"><b>' + L('The server is not set up completely:') + '</b><ul style="margin:6px 0 0;padding-left:20px">'
        + h.problems.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('') + '</ul></div>';
    }).catch(function () { return ''; });
  }
  var AVAIL = {};
  function catalog() { return CAT ? Promise.resolve(CAT) : api('catalog').then(function (c) { CAT = c; return c; }); }
  /* language tags browsers and search engines do not recognize (lib/langdata.php sx_lang_tag_problem) */
  Object.assign(RU, {
    '«{0}» is not a language tag. Write the language and the country, for example es-MX.': '«{0}» — не языковой тег. Укажите язык и страну, например es-MX.',
    '«{0}»: «{1}» is not a recognized language code. Did you mean «{2}»?': '«{0}»: код языка «{1}» не распознан. Возможно, нужен «{2}»?',
    '«{0}»: «{1}» is not a recognized language code.': '«{0}»: код языка «{1}» не распознан.',
    '«{0}»: search engines read two-letter language codes only, and «{1}» has three letters.': '«{0}»: поисковые системы понимают только двухбуквенные коды языков, а в «{1}» три буквы.',
    '«{0}»: search engines read a country as two letters, and «{1}» is a region number.': '«{0}»: поисковые системы понимают страну только из двух букв, а «{1}» — номер региона.',
    '«{0}»: «{1}» is not a recognized country code. Did you mean «{2}»?': '«{0}»: код страны «{1}» не распознан. Возможно, нужен «{2}»?',
    '«{0}»: «{1}» is not a recognized country code.': '«{0}»: код страны «{1}» не распознан.',
    'Language tag not recognized': 'Языковой тег не распознан', 'Search engines may not understand which language and country these pages are for.': 'Поисковые системы могут не понять, для какого языка и страны эти страницы.',
    'Fix it in the market {0}: «Page language tags»': 'Исправить в рынке {0}: «Языковые теги страниц»',
    'Two of the languages have the same page language tag. Choose other languages, or change the tag in the market («Page language tags»).': 'У двух языков одинаковый языковой тег страниц. Выберите другие языки или измените тег в рынке («Языковые теги страниц»).'
  });
  function tagMsg(p) { return L.apply(null, [p.msg].concat(p.args)); }
  function tagWarn(list, noLink) {
    if (!list || !list.length) return '';
    var mks = list.map(function (w) { return w.market; }).filter(function (m, i, a) { return m && a.indexOf(m) === i; });
    return '<div class="note tagwarn" role="alert"><b>⚠ ' + L('Language tag not recognized') + '.</b> ' + list.map(function (w) { return esc(tagMsg(w)); }).join(' ') + ' ' + L('Search engines may not understand which language and country these pages are for.')
      + (noLink ? '' : ' ' + mks.map(function (m) { return '<a href="#/markets/' + m + '">' + L('Fix it in the market {0}: «Page language tags»', m.toUpperCase()) + '</a>'; }).join(' ')) + '</div>';
  }
  function langName(c) { return L((CAT && CAT.languages && CAT.languages[c]) || { en: 'English', ru: 'Russian', kk: 'Kazakh', pt: 'Portuguese' }[c] || c); }
  function jobLangs(j) { return j && j.spec && j.spec.langs && j.spec.langs.list && j.spec.langs.list.length > 1 ? j.spec.langs.list : null; }
  var JLANGS = null; // the shown job's languages (multi-language jobs), for the site cards
  function fail(e) { main.innerHTML = '<p class="err">' + esc(L(e.message || String(e))) + '</p>'; }
  function when(s) { return esc(String(s).replace('T', ' ').slice(0, 16)); }

  /* ---------- thresholds */
  /* Settings: one page, a tab per area */
  function settingsTabs(on) {
    return '<h2>' + L('Settings') + '</h2><nav class="stabs" aria-label="' + L('Settings') + '">'
      + [['thresholds', '#/settings', L('Thresholds')], ['vertex', '#/settings/vertex', 'Vertex AI'], ['prompts', '#/settings/prompts', L('Prompts')]].map(function (t) {
        return '<a href="' + t[1] + '"' + (t[0] === on ? ' aria-current="page"' : '') + '>' + t[2] + '</a>';
      }).join('') + '</nav>';
  }
  function settings() {
    api('settings').then(function (d) {
      var st = d.settings, df = d.defaults;
      main.innerHTML = settingsTabs('thresholds') + '<h3>' + L('Difference thresholds') + '</h3><p class="muted">' + L('How different every generated site must be from the sites it is compared with (same type). The generator checks each site after it is built; a site under a threshold gets a new plan (new seed, another style, the next hero layout, then a free section order and free layouts) and is rebuilt, up to the rebuilds limit. It keeps the best version; a site that still misses a threshold is flagged on the job page.') + '</p>'
        + '<form class="card" id="sf" style="display:grid;gap:14px;max-width:640px">'
        + '<div class="field"><label class="lbl" for="scode">' + L('Minimum code difference, %') + '</label><input type="number" id="scode" min="0" max="100" value="' + st.code_min + '" style="width:110px"><span class="muted" style="font-size:13px">' + L('Share of CSS rules and HTML that differ (renamed classes, whitespace and order do not count). Checked in milliseconds after each build. Default {0}.', df.code_min) + '</span></div>'
        + '<div class="field"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" id="svis"' + (st.visual ? ' checked' : '') + '> <span class="lbl" style="margin:0">' + L('Check visual difference') + '</span></label>'
        + '<label class="lbl" for="svmin">' + L('Minimum visual difference, %') + '</label><input type="number" id="svmin" min="0" max="100" value="' + st.visual_min + '" style="width:110px"><span class="muted" style="font-size:13px">' + L('Share of the first screen that visibly changes, desktop (1280×800) and phone (375×667) averaged. Measured from screenshots once the job is built, which adds about 2 seconds per site. Default {0}.', df.visual_min) + '</span></div>'
        + '<div class="field"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" id="svar"' + (st.variants ? ' checked' : '') + '> <span class="lbl" style="margin:0">' + L('Style variants') + '</span></label><span class="muted" style="font-size:13px">' + L('Each preset also in its light or dark version and in 6 colour rotations (120 styles instead of 10); a site that only looks too alike swaps light and dark first. Off: the 10 presets as they are.') + '</span></div>'
        + '<div class="field"><label class="lbl" for="sscope">' + L('Compare with') + '</label><select id="sscope"><option value="all">' + L('Sites of every job') + '</option><option value="project">' + L('Sites of the same project') + '</option><option value="job">' + L('Sites of the same job only') + '</option></select></div>'
        + '<div class="field"><label class="lbl" for="satt">' + L('Rebuilds per check') + '</label><input type="number" id="satt" min="0" max="5" value="' + st.rebuilds + '" style="width:110px"><span class="muted" style="font-size:13px">' + L('How many times a site under a threshold is re-planned and rebuilt, for the code check and again for the visual check. 0 = measure only, never rebuild. Default {0}.', df.rebuilds) + '</span></div>'
        + '<div class="row"><button class="primary">' + L('Save') + '</button><span class="muted" id="smsg"></span></div></form>'
        + '<p class="muted">' + L('New thresholds apply to the next build. Use Rebuild all on a job to check its sites again.') + '</p>';
      document.getElementById('sscope').value = st.scope;
      document.getElementById('sf').onsubmit = function (e) {
        e.preventDefault();
        api('settings', { code_min: +document.getElementById('scode').value, visual_min: +document.getElementById('svmin').value, visual: document.getElementById('svis').checked, variants: document.getElementById('svar').checked,
          scope: document.getElementById('sscope').value, rebuilds: +document.getElementById('satt').value }, 'PUT')
          .then(function () { document.getElementById('smsg').textContent = L('Saved.'); }).catch(function (x) { document.getElementById('smsg').textContent = L(x.message); });
      };
    }).catch(fail);
  }

  /* ---------- settings: the prompts that write texts (generator/prompts.php) */
  function promptErr(m) { // the server's check, in the interface's language
    var x;
    if ((x = /^Unknown field \{\{(\w+)\}\}\. This prompt’s fields: (.*)\.$/.exec(m))) return L('Unknown field {0}. This prompt’s fields: {1}.', '{{' + x[1] + '}}', x[2] === 'none' ? L('none') : x[2]);
    if ((x = /^\{\{\/(\w+)\}\} closes a section that is not open\.$/.exec(m))) return L('{0} closes a section that is not open.', '{{/' + x[1] + '}}');
    if ((x = /^\{\{#(\w+)\}\} is not closed with/.exec(m))) return L('{0} is not closed with {1}.', '{{#' + x[1] + '}}', '{{/' + x[1] + '}}');
    if ((x = /^The prompt needs \{\{(\w+)\}\}/.exec(m))) return L('The prompt needs {0}: without it the model does not get the texts.', '{{' + x[1] + '}}');
    return L(m);
  }
  function promptsPage() {
    api('prompts').then(function (d) {
      var groups = [];
      d.prompts.forEach(function (p) { if (groups.indexOf(p.group) < 0) groups.push(p.group); });
      main.innerHTML = settingsTabs('prompts') + '<h3>' + L('Prompts') + '</h3>'
        + '<p class="muted" style="max-width:820px">' + L('Every prompt the generator sends to the AI to write texts. Edit the wording and save: the next texts written use it.') + ' '
        + L('{{name}} is filled in by the generator (the list under each prompt says with what); {{#name}}…{{/name}} is kept only when name has a value, {{^name}}…{{/name}} only when it has none. The line that says how to answer is always added as it is: the generator reads the answer in that shape.') + '</p>'
        + '<p class="muted" style="max-width:820px">' + L('Texts already written stay as they are: write them again on the job page. Translations are kept per text, so an edited translation prompt applies to new or changed texts.') + '</p>'
        + groups.map(function (g) {
          return '<h3 style="margin-top:28px">' + esc(L(g)) + '</h3>' + d.prompts.filter(function (p) { return p.group === g; }).map(function (p) {
            var vars = Object.keys(p.vars);
            return '<form class="card pform" data-id="' + esc(p.id) + '" style="display:grid;gap:10px;margin-bottom:16px;max-width:1000px">'
              + '<div class="row" style="justify-content:space-between;align-items:baseline"><b>' + esc(L(p.title)) + '</b><span class="chip pedit"' + (p.edited ? '' : ' hidden') + '>' + L('edited') + '</span></div>'
              + '<span class="muted" style="font-size:13px">' + esc(L(p.about)) + '</span>'
              + '<textarea class="ptext" aria-label="' + esc(L(g) + ' — ' + L(p.title)) + '" spellcheck="false" rows="' + Math.min(30, Math.max(3, p.text.split('\n').length + 1)) + '" style="width:100%;font:13px/1.5 ui-monospace,Consolas,monospace">' + esc(p.text) + '</textarea>'
              + (p.answer ? '<div class="muted" style="font-size:13px">' + L('Always added at the end:') + ' <code>' + esc(p.answer) + '</code>' + (p.tail_about ? ', ' + esc(L(p.tail_about)) : '') + '</div>' : '')
              + (vars.length ? '<details><summary class="muted" style="font-size:13px;cursor:pointer">' + L('Fields ({0})', vars.length) + '</summary><ul style="margin:6px 0 0;padding-left:18px;list-style:disc;font-size:13px">'
                + vars.map(function (v) { return '<li><code>{{' + esc(v) + '}}</code> — ' + esc(L(p.vars[v])) + (p.required.indexOf(v) >= 0 ? ' <b>' + L('(required)') + '</b>' : '') + '</li>'; }).join('') + '</ul></details>' : '')
              + '<div class="row"><button class="primary psave">' + L('Save') + '</button><button type="button" class="btn preset"' + (p.edited ? '' : ' hidden') + '>' + L('Back to the original') + '</button><span class="muted pmsg" role="status"></span></div>'
              + '</form>';
          }).join('');
        }).join('');
      var fit = function (t) { t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight + 4, 640) + 'px'; }; // the whole prompt in view (long ones scroll)
      [].forEach.call(document.querySelectorAll('.ptext'), function (t) { fit(t); t.addEventListener('input', function () { fit(t); }); });
      [].forEach.call(document.querySelectorAll('.pform'), function (f) {
        var id = f.dataset.id, msg = f.querySelector('.pmsg'), def = d.prompts.filter(function (p) { return p.id === id; })[0].default;
        var mark = function (edited) { f.querySelector('.pedit').hidden = !edited; f.querySelector('.preset').hidden = !edited; };
        var send = function (method, body) {
          msg.textContent = ''; msg.classList.remove('err');
          api('prompts/' + encodeURIComponent(id), body, method).then(function () {
            var t = f.querySelector('.ptext');
            if (method === 'DELETE') { t.value = def; fit(t); }
            var edited = method !== 'DELETE' && t.value.replace(/\s+$/, '') !== def;
            mark(edited);
            msg.textContent = method === 'DELETE' ? L('The original is back.') : L('Saved.');
          }).catch(function (x) { msg.textContent = promptErr(x.message || String(x)); msg.classList.add('err'); });
        };
        f.onsubmit = function (e) { e.preventDefault(); send('PUT', { text: f.querySelector('.ptext').value }); };
        f.querySelector('.preset').onclick = function () { if (confirm(L('Put back the original prompt? Your wording is removed.'))) send('DELETE'); };
      });
    }).catch(fail);
  }

  /* ---------- projects */
  var PFACTS = [['licence_regulator', 'Licence issued by'], ['licence_no', 'Licence number'], ['licence_short', 'Licence badge'], ['founded', 'Operating since (year)'],
    ['min_deposit', 'Minimum deposit (in the market currency)'], ['min_withdrawal', 'Minimum withdrawal (in the market currency)'], ['payments', 'Payment methods (comma separated)'],
    ['payout_minutes', 'Fastest withdrawal, minutes'], ['payment_times', 'Deposit and withdrawal times'], ['games', 'Casino games'], ['live_tables', 'Live tables'],
    ['providers', 'Top game providers (comma separated)'], ['game_types', 'Game types (comma separated)'], ['live_games', 'Top live casino games (comma separated)'],
    ['bet_types', 'Bet types (comma separated)'], ['min_bet', 'Minimum bet (in the market currency)'], ['support', 'Support (channels, hours)'], ['support_email', 'Support email'],
    ['verification', 'Verification'], ['site_languages', 'Site languages (comma separated)'], ['tagline', 'Tagline'], ['summary', 'Short description (in rankings)'], ['verdict', 'Verdict'],
    ['pros', 'Pros (one per line)'], ['cons', 'Cons (one per line)'],
    ['developer', 'App developer'], ['version', 'App version'], ['updated', 'App updated (YYYY-MM-DD)'], ['size_ios', 'iPhone app size, MB'], ['size_android', 'Android app size, MB'],
    ['min_ios', 'Minimum iOS'], ['min_android', 'Minimum Android'], ['languages', 'App languages (comma separated)']];
  var PFACTS_APP = ['developer', 'version', 'updated', 'size_ios', 'size_android', 'min_ios', 'min_android', 'languages'];
  var PFACTS_HINT = { licence_regulator: 'e.g. Curaçao Gaming Control Board', licence_short: 'e.g. Лицензия Кюрасао (empty: who issued it)' };
  function factsSorted(list) { // known facts by importance, then own fields, then the app's (as the server keeps them)
    var rank = {};
    PFACTS.forEach(function (x, i) { rank[x[0]] = PFACTS_APP.indexOf(x[0]) >= 0 ? 2000 + i : i; });
    return list.map(function (f, i) { return { f: f, r: rank[f.key] !== undefined ? rank[f.key] : 1000, i: i }; })
      .sort(function (a, b) { return a.r - b.r || a.i - b.i; }).map(function (x) { return x.f; });
  }
  var VTOKENS = [['tok_text', 'Max output tokens: site texts'], ['tok_facts', 'Max output tokens: «Fill from the project» (master review)'],
    ['tok_brand', 'Max output tokens: brand texts (summary, verdict)'], ['tok_offers', 'Max output tokens: «Fill from the project» (offers)'], ['tok_translate', 'Max output tokens: translations'], ['tok_reviews', 'Max output tokens: sample reviews'], ['tok_assist', 'Max output tokens: AI assistant']];
  var PFACTS_LONG = { summary: 2, verdict: 3, pros: 4, cons: 3, payment_times: 3, verification: 2 };
  var OTYPES = [['welcome_bonus', 'Welcome bonus'], ['deposit_bonus', 'Deposit bonus'], ['free_bets', 'Free bets'], ['promo_code', 'Promo code'], ['odds_boost', 'Odds boost'],
    ['cashback', 'Cashback'], ['loyalty', 'Loyalty programme'], ['tournaments', 'Tournament']];
  var OTYPE_LABEL = {};
  OTYPES.forEach(function (x) { OTYPE_LABEL[x[0]] = x[1]; });
  var OKINDS = { match: ['percent', 'max'], boost: ['percent'], cashback: ['percent', 'max'], free_bets: ['amount'], free_spins: ['count'], prize_pool: ['amount'] };
  var OKIND_LABEL = { match: 'Deposit match (%, up to)', boost: 'Boost (%)', cashback: 'Cashback (%, up to)', free_bets: 'Free bet amount', free_spins: 'Free spins', prize_pool: 'Prize pool' };
  var OFIELD = { title: 'Title', percent: 'Percent', max: 'Up to (amount)', amount: 'Amount', count: 'Number of free spins', code: 'Promo code', wagering: 'Wagering (×)', min_deposit: 'Min deposit',
    max_bet: 'Max bet', min_odds: 'Min odds', expiry_days: 'Days to use it', valid_to: 'Valid until', conditions: 'Conditions (who can claim, main terms)' };
  var PFACTS_LABEL = {};
  PFACTS.forEach(function (x) { PFACTS_LABEL[x[0]] = x[1]; });
  function factName(f) { return PFACTS_LABEL[f.key] ? L(PFACTS_LABEL[f.key]) : f.label; }
  var PPROD = [['both', 'Casino and sports betting'], ['casino', 'Casino only'], ['sports', 'Sports betting only']];
  function projects() {
    Promise.all([api('projects'), healthNote()]).then(function (res) {
      var list = res[0];
      main.innerHTML = res[1] + '<div class="row"><div><h2>' + L('Projects') + '</h2><p class="muted">' + L('A project holds the jobs that generate its sites. Sites are compared inside the project and against every other job.') + '</p></div></div>'
        + '<form class="card row" id="np"><input type="text" id="pname" placeholder="' + L('New project name') + '" aria-label="' + L('New project name') + '" required style="flex:1;min-width:220px">'
        + '<select id="pprod" aria-label="' + L('Products') + '">' + PPROD.map(function (o) { return '<option value="' + o[0] + '">' + L(o[1]) + '</option>'; }).join('') + '</select>'
        + '<button class="primary">' + L('Create project') + '</button></form>'
        + '<div class="list">' + (list.length ? list.map(function (p) {
          return '<a class="item" href="#/p/' + p.id + '"><strong>' + esc(p.name) + '</strong><span class="sp"></span><span class="chip">' + L('{0} jobs', p.jobs) + '</span><span class="chip">' + L('{0} sites', p.sites) + '</span>' + (+p.ai_calls ? '<span class="chip" title="Vertex AI">' + usd(p.ai_cost) + '</span>' : '') + '<span class="muted">' + when(p.created) + '</span></a>';
        }).join('') : '<p class="muted">' + L('No projects yet.') + '</p>') + '</div>';
      document.getElementById('np').onsubmit = function (e) {
        e.preventDefault();
        api('projects', { name: document.getElementById('pname').value, product: document.getElementById('pprod').value }).then(function (r) { location.hash = '#/p/' + r.id + '/edit'; }).catch(fail); // straight to the information and brand facts
      };
    }).catch(fail);
  }
  function project(id, edit) {
    api('projects/' + id).then(function (d) {
      main.innerHTML = '<p><a href="#/">← ' + L('Projects') + '</a></p><div class="row"><h2>' + esc(d.project.name) + '</h2><span class="sp"></span><a class="btn primary" href="#/p/' + id + '/new">' + L('New job') + '</a><button class="danger" id="delp">' + L('Delete project') + '</button></div>'
        + '<div id="pinfo"></div><div id="pout"></div>' + projectUsage(d) + '<h3>' + L('Jobs') + '</h3>'
        + '<div class="list">' + (d.jobs.length ? d.jobs.map(function (j) {
          return '<a class="item" href="#/j/' + j.id + '"><strong>' + esc(j.name) + '</strong><span class="chip">' + esc(j.market.toUpperCase()) + '</span>' + (+j.compare ? '' : '<span class="chip auto" title="' + L('Other jobs are not compared with this one') + '">' + L('left out of comparisons') + '</span>') + '<span class="sp"></span>'
            + '<span class="chip ' + (j.status === 'done' ? 'ok' : j.status === 'done-with-errors' || j.status === 'stopped' ? 'bad' : 'warn') + '">' + esc(L(j.status)) + '</span><span class="chip">' + L('{0} / {1} sites', j.built, j.sites) + '</span><span class="muted">' + when(j.created) + '</span></a>';
        }).join('') : '<p class="muted">' + L('No jobs yet. Create one to generate sites.') + '</p>') + '</div>';
      document.getElementById('delp').onclick = function () {
        if (confirm(L('Delete this project, its jobs and every generated site?'))) api('projects/' + id, null, 'DELETE').then(function () { location.hash = '#/'; }).catch(fail);
      };
      d.project.files = d.files || [];
      projectInfo(id, d.project, !!edit);
      outdatedPanel(id, d.jobs);
    }).catch(fail);
  }

  /* Project information: what the AI briefs of the project's sites use to write relevant text (added to every brief when it is downloaded) */
  var PINFO = [
    ['about', 'About the project', 'What the project is and what its sites are for: the brand or offer, what makes it different, the goal of the sites.', 4],
    ['audience', 'Audience', 'Who the sites are for and what they want to know.', 2],
    ['tone', 'Tone of voice', 'e.g. friendly and plain, expert and calm, no hype.', 1],
    ['facts', 'Facts and messages to use', 'Facts the text may state and points it should make (licence, payout times, app features, support hours…), one per line. No length limit.', 8],
    ['keywords', 'Topics and search phrases', 'One per line: what the text should cover and the phrases people search for.', 3],
    ['avoid', 'Avoid', 'One per line: words, claims and topics the text must not use.', 2]
  ];
  var PCOL = [['primary', 'Primary', 'buttons, links, highlights', '#4F46E5'], ['secondary', 'Secondary', 'second highlight colour', '#14B8A6'], ['accent', 'Accent', 'hero background', '#111827']];
  function logoPreview(lg) { // the project's logo on a light and a dark background
    return lg && lg.id ? '<span class="plogo"><span style="background:#fff"><img src="/generator/api/logos/' + esc(lg.id) + '" alt=""></span><span style="background:#111"><img src="/generator/api/logos/' + esc(lg.id) + '" alt=""></span></span>' : '';
  }
  function colorSwatches(c) { // the project's brand colours as small swatches
    return PCOL.filter(function (r) { return c[r[0]]; }).map(function (r) { return '<span class="pcsw"><i style="background:' + esc(c[r[0]]) + '"></i>' + L(r[1]) + ' <span class="muted">' + esc(c[r[0]]) + '</span></span>'; }).join('');
  }
  var PBELOW = [['none', 'No: text only inside the sections'], ['useful', 'Where it helps: a short text below some sections'], ['every', 'Below every main section']];
  function projectUsage(d) {
    var u = d.usage;
    if (!u || !u.calls) return '';
    var names = {};
    d.jobs.forEach(function (j) { names[j.id] = j.name; });
    return '<section class="card pusage"><h3 style="margin:0 0 6px">' + L('Vertex AI cost') + '</h3>' + usageLine(u, true)
      + '<table class="utable"><thead><tr><th>' + L('Job') + '</th><th>' + L('Requests') + '</th><th>' + L('Tokens') + '</th><th>' + L('Cost') + '</th></tr></thead><tbody>'
      + u.by_job.map(function (r) {
        var name = r.k === null ? L('Project (no job)') : names[r.k] ? '<a href="#/j/' + r.k + '">' + esc(names[r.k]) + '</a>' : L('Deleted job {0}', r.k);
        return '<tr><td>' + name + '</td><td>' + num(r.calls) + '</td><td>' + num(r.tokens) + '</td><td>' + usd(r.cost) + '</td></tr>';
      }).join('') + '</tbody></table></section>';
  }

  /* Jobs whose sites still show the project's previous licence: the user picks which to rebuild */
  function outdatedPanel(id, jobs) {
    var box = document.getElementById('pout'), old = jobs.filter(function (j) { return +j.outdated; });
    if (!box) return;
    if (!old.length) { box.innerHTML = ''; return; }
    box.innerHTML = '<section class="card note pout"><b>' + L('The brand data changed (licence, facts, offers or logo). These jobs\u2019 sites still show the previous data:') + '</b>'
      + '<div class="poutlist">' + old.map(function (j) {
        return '<label class="inl"><input type="checkbox" value="' + j.id + '"> ' + esc(j.name) + ' <span class="muted">· ' + esc(j.market.toUpperCase()) + ' · ' + L('{0} sites', j.sites) + '</span></label>';
      }).join('') + '</div>'
      + '<div class="row"><button type="button" class="primary" id="pout-go" disabled>' + L('Update the data') + '</button><button type="button" id="pout-full" disabled>' + L('Rebuild fully') + '</button><button type="button" id="pout-skip">' + L('Leave them as they are') + '</button><span class="err" id="pout-err"></span></div>'
      + '<p class="muted" style="margin:6px 0 0;font-size:13px">' + L('«Update the data»: the pages are written again with the new data and new preview pictures are taken, about 2 seconds per site; design and text stay. «Rebuild fully» also runs the difference checks, as «Rebuild all» on a job page.') + '</p></section>';
    var go = document.getElementById('pout-go'), full = document.getElementById('pout-full'), boxes = [].slice.call(box.querySelectorAll('input[type=checkbox]')), err = document.getElementById('pout-err');
    var picked = function () { return boxes.filter(function (c) { return c.checked; }).map(function (c) { return +c.value; }); };
    boxes.forEach(function (c) { c.onchange = function () { var n = picked().length; go.disabled = full.disabled = !n; go.textContent = n ? L('Update the data ({0})', n) : L('Update the data'); }; });
    var send = function (kind, btn) { go.disabled = full.disabled = true; var body = {}; body[kind] = picked(); api('projects/' + id + '/outdated', body, 'POST').then(function () { project(id); }).catch(function (x) { err.textContent = L(x.message || String(x)); go.disabled = full.disabled = false; }); };
    go.onclick = function () { send('refresh'); };
    full.onclick = function () { send('rebuild'); };
    document.getElementById('pout-skip').onclick = function () { api('projects/' + id + '/outdated', { rebuild: [], dismiss: true }, 'POST').then(function () { project(id); }).catch(function (x) { err.textContent = L(x.message || String(x)); }); };
  }
  function fileLink(id, f) {
    return '<a href="/generator/api/projects/' + id + '/files/' + f.id + '" target="_blank" rel="noopener"><b>' + esc(f.name) + '</b></a> <span class="muted">' + L('{0} characters', f.chars.toLocaleString()) + ' · ' + Math.max(1, Math.round(f.size / 1024)) + ' KB</span>';
  }
  function projectInfo(id, p, editing) {
    var box = document.getElementById('pinfo'), info = p.info || {};
    if (!box) return;
    var filled = PINFO.filter(function (f) { return info[f[0]]; }), below = info.below || 'none', files = p.files || [];
    var facts = (info.brand_facts || []).map(function (f) { return { key: f.key, label: f.label || '', value: f.value || '' }; });
    var offers = (info.offers || []).map(function (o) { return Object.assign({}, o); });
    if (!editing) {
      box.innerHTML = '<section class="card pinfo"><div class="row"><h3 style="margin:0">' + L('Project information') + '</h3><span class="sp"></span><button type="button" id="pedit">' + L('Edit') + '</button></div>'
        + '<p class="muted" style="margin:8px 0 0;font-size:14px">' + L('Everything here, the files included, goes to the AI: it writes the text of the sites once the SEO approves them, and it is in every AI brief. Changes apply to the next text run and brief download; no rebuild is needed.') + '</p>'
        + (filled.length || files.length || (info.sports && info.product !== 'casino') || below !== 'none' || (info.product || 'both') !== 'both' || Object.keys(info.colors || {}).length || (info.logo && info.logo.id)
          ? '<dl class="pdl">' + filled.map(function (f) { return '<dt>' + L(f[1]) + '</dt><dd>' + esc(info[f[0]]).replace(/\n/g, '<br>') + '</dd>'; }).join('')
            + (facts.filter(function (f) { return f.value; }).length ? '<dt>' + L('Master review') + '</dt><dd><ul class="pflist">' + facts.filter(function (f) { return f.value; }).map(function (f) { return '<li><span class="muted">' + esc(factName(f)) + ':</span> ' + esc(f.value) + '</li>'; }).join('') + '</ul></dd>' : '')
            + (offers.length ? '<dt>' + L('Offers') + '</dt><dd><ul class="pflist">' + offers.map(function (o) { return '<li>' + esc(o.title) + ' <span class="muted">' + esc(L(OTYPE_LABEL[o.type] || o.type)) + (o.code ? ' · ' + esc(o.code) : '') + '</span></li>'; }).join('') + '</ul></dd>' : '')
            + (info.sports && info.product !== 'casino' ? '<dt>' + L('Sports') + '</dt><dd id="psports"></dd>' : '')
            + '<dt>' + L('Products') + '</dt><dd>' + L(PPROD.filter(function (o) { return o[0] === (info.product || 'both'); })[0][1]) + '</dd>'
            + (Object.keys(info.colors || {}).length ? '<dt>' + L('Brand colours') + '</dt><dd>' + colorSwatches(info.colors) + '</dd>' : '')
            + (info.logo && info.logo.id ? '<dt>' + L('Brand logo') + '</dt><dd>' + logoPreview(info.logo) + '</dd>' : '')
            + (files.length ? '<dt>' + L('Files') + '</dt><dd><ul class="pflist">' + files.map(function (f) { return '<li>' + fileLink(id, f) + '</li>'; }).join('') + '</ul></dd>' : '')
            + '<dt>' + L('Text below sections') + '</dt><dd>' + L(PBELOW.filter(function (b) { return b[0] === below; })[0][1]) + '</dd></dl>'
          : '<p style="margin:10px 0 0">' + L('Nothing filled in yet: the AI uses only the site and market information.') + '</p>')
        + '</section>';
      document.getElementById('pedit').onclick = function () { projectInfo(id, p, true); };
      if (document.getElementById('psports')) GEN.sportsLine(document.getElementById('psports'), info.sports);
      return;
    }
    box.innerHTML = '<form class="card mform pinfo" id="pf"><h3 style="margin-top:0">' + L('Project information') + '</h3>'
      + '<p class="muted" style="margin-top:0;font-size:14px">' + L('Write in any language: the AI writes each site in its own language. Leave a field empty to skip it.') + '</p>'
      + '<div class="field"><label class="lbl" for="pf-name">' + L('Project name') + '</label><input type="text" id="pf-name" required maxlength="120" value="' + esc(p.name) + '"></div>'
      + '<div class="field"><span class="lbl">' + L('Products') + '</span><span class="muted" style="font-size:13px">' + L('What the project\u2019s sites are about. With one product, the job form shows only what fits it, and the AI writes about that product only.') + '</span>'
      + PPROD.map(function (o) { return '<label class="inl"><input type="radio" name="pf-product" value="' + o[0] + '"' + ((info.product || 'both') === o[0] ? ' checked' : '') + '> ' + L(o[1]) + '</label>'; }).join('') + '</div>'
      + '<div class="field" id="pf-sports"' + (info.product === 'casino' ? ' hidden' : '') + '><span class="lbl">' + L('Sports') + '</span><span class="muted" style="font-size:13px">' + L('The sports of the betting sections on the project’s sites. A job can have its own. Built sites change when they are rebuilt. The pinned sports also go to the AI.') + '</span><div id="pf-spbox"></div></div>'
      + PINFO.map(function (f) {
        var max = f[0] === 'facts' ? '' : ' maxlength="3000"';
        return '<div class="field"><label class="lbl" for="pf-' + f[0] + '">' + L(f[1]) + '</label><span class="muted" style="font-size:13px">' + L(f[2]) + '</span>'
          + (f[3] > 1 ? '<textarea id="pf-' + f[0] + '" rows="' + f[3] + '"' + max + '>' + esc(info[f[0]] || '') + '</textarea>' : '<input type="text" id="pf-' + f[0] + '"' + max + ' value="' + esc(info[f[0]] || '') + '">') + '</div>';
      }).join('')
      + '<div class="field"><span class="lbl">' + L('Master review') + '</span><span class="muted" style="font-size:13px">' + L('The brand\u2019s real data: licence, figures and texts. They replace the example data on every site of the project and go to the AI. Remove what does not apply, add your own fields (your own fields are not shown on the sites; the AI and the briefs get them). «Fill from the project» reads «About the project», «Facts and messages» and the files. Short description, verdict, pros and cons replace the example texts in rankings and on the review page; the ones left empty are written by «Write the text».') + '</span>'
      + '<div id="pf-bfacts" class="pfacts"></div>'
      + '<div class="row"><select id="pf-addf" aria-label="' + L('Add a field') + '"></select><button type="button" id="pf-fill">' + L('Fill from the project (AI)') + '</button><span id="pf-fmsg" class="muted" role="status" style="font-size:13px"></span></div></div>'
      + '<div class="field"><span class="lbl">' + L('Offers') + '</span><span class="muted" style="font-size:13px">' + L('The brand\u2019s real offers. They replace the example offers on every site of the project (offer cards, promo codes, bonus tables) and go to the AI. «Fill from the project» lists the offers the information and files describe.') + '</span>'
      + '<div id="pf-offers" class="poffers"></div>'
      + '<div class="row"><button type="button" id="pf-addo">' + L('+ Add an offer') + '</button><button type="button" id="pf-ofill">' + L('Fill from the project (AI)') + '</button><span id="pf-omsg" class="muted" role="status" style="font-size:13px"></span></div></div>'
      + '<div class="field"><span class="lbl">' + L('Brand colours') + '</span><span class="muted" style="font-size:13px">' + L('The brand’s colours for its sites. Upload a screenshot of the brand’s site (the top of the home page works best): the AI reads the primary, secondary and accent colours, and you can adjust them. Useful when the site blocks bots or visitors from other countries. New jobs of the project start with these colours; an existing job changes only when you press «Take the project colours» in «Edit job». The screenshot is not stored.') + '</span><div class="colors">'
      + PCOL.map(function (c) {
        var v = (info.colors || {})[c[0]];
        return '<div class="c"><label class="lbl" for="pf-c-' + c[0] + '">' + L(c[1]) + '</label><span class="muted" style="font-size:12px">' + L(c[2]) + '</span><div class="row"><input type="color" id="pf-c-' + c[0] + '" value="' + (v || c[3]).toLowerCase() + '"' + (v ? '' : ' disabled') + '><label><input type="checkbox" class="pf-cnone" data-c="' + c[0] + '"' + (v ? '' : ' checked') + '> ' + L('Not set') + '</label></div><span class="muted pf-cwhy" id="pf-cwhy-' + c[0] + '"></span></div>';
      }).join('') + '</div><div class="row"><label class="btn" for="pf-shot">' + L('Upload a screenshot (AI)') + '</label><input type="file" id="pf-shot" accept="image/png,image/jpeg,image/webp" hidden><span id="pf-cmsg" class="muted" role="status" style="font-size:13px"></span></div></div>'
      + '<div class="field"><span class="lbl">' + L('Brand logo') + '</span><span class="muted" style="font-size:13px">' + L('The brand’s own logo: PNG, JPG, WebP or SVG, ideally with a transparent background. On the project’s sites it replaces the logo made from the initials: a wide logo (with the name) stands alone in the header and footer; a square icon shows next to the brand name and is also used for the app icon and the brand’s mark in rankings. Jobs that already have sites are marked out of date when it changes, and you choose which to rebuild.') + '</span>'
      + '<div class="row"><span id="pf-logo-prev">' + (logoPreview(info.logo) || '<span class="muted" style="font-size:13px">' + L('No logo: the sites show the brand\u2019s initials.') + '</span>') + '</span></div>'
      + '<div class="row"><label class="btn" for="pf-logo">' + L('Upload a logo') + '</label><input type="file" id="pf-logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" hidden><button type="button" id="pf-logo-rm"' + (info.logo && info.logo.id ? '' : ' hidden') + '>' + L('Remove the logo') + '</button><span id="pf-lmsg" class="muted" role="status" style="font-size:13px"></span></div></div>'
      + '<div class="field"><span class="lbl">' + L('Files') + '</span><span class="muted" style="font-size:13px">' + L('Brand overviews, bonus tables, briefs: .txt, .md, .csv, .docx or .odt, up to 3 MB each, at most 10. The AI reads them with the fields above. An old .doc: save it as .docx first.') + '</span>'
      + '<ul class="pflist" id="pf-files"></ul><div class="row"><label class="btn" for="pf-up">' + L('Add files') + '</label><input type="file" id="pf-up" multiple accept=".txt,.md,.csv,.tsv,.docx,.odt" hidden><span id="pf-msg" role="status"></span></div></div>'
      + '<div class="field"><span class="lbl">' + L('Text below sections') + '</span><span class="muted" style="font-size:13px">' + L('Whether the AI adds a short text below sections, written from this information (useful for search).') + '</span>'
      + PBELOW.map(function (b) { return '<label class="inl"><input type="radio" name="pf-below" value="' + b[0] + '"' + (below === b[0] ? ' checked' : '') + '> ' + L(b[1]) + '</label>'; }).join('') + '</div>'
      + '<div class="row"><button class="primary" type="submit">' + L('Save') + '</button><button type="button" id="pf-cancel">' + L('Cancel') + '</button><span class="err" id="pf-err"></span></div></form>';
    var PSPORTS = GEN.sportsBox(document.getElementById('pf-spbox'), info.sports, '');
    [].forEach.call(document.querySelectorAll('input[name="pf-product"]'), function (r) { r.addEventListener('change', function () { document.getElementById('pf-sports').hidden = r.value === 'casino'; }); });
    var fbox = document.getElementById('pf-bfacts'), addf = document.getElementById('pf-addf'), fmsg = document.getElementById('pf-fmsg');
    function readFacts() { // the rows as they are now, typed values included
      return [].map.call(fbox.querySelectorAll('.pfrow'), function (r) {
        var lab = r.querySelector('.pf-flabel');
        return { key: r.dataset.k, label: lab ? lab.value.trim() : '', value: r.querySelector('.pf-fval').value.trim() };
      });
    }
    function drawFacts() {
      facts = factsSorted(facts);
      fbox.innerHTML = facts.map(function (f) {
        var own = !PFACTS_LABEL[f.key];
        return '<div class="pfrow" data-k="' + esc(f.key) + '">' + (own ? '<input type="text" class="pf-flabel" maxlength="100" placeholder="' + L('Field name') + '" value="' + esc(f.label) + '">' : '<span class="pf-fname">' + esc(L(PFACTS_LABEL[f.key])) + '</span>')
          + (PFACTS_LONG[f.key] ? '<textarea class="pf-fval" maxlength="2000" rows="' + PFACTS_LONG[f.key] + '" aria-label="' + esc(L(PFACTS_LABEL[f.key])) + '">' + esc(f.value) + '</textarea>'
            : '<input type="text" class="pf-fval" maxlength="2000" value="' + esc(f.value) + '"' + (PFACTS_HINT[f.key] ? ' placeholder="' + esc(L(PFACTS_HINT[f.key])) + '"' : '') + ' aria-label="' + esc(own ? f.label : L(PFACTS_LABEL[f.key])) + '">')
          + '<button type="button" class="pf-frm" aria-label="' + L('Remove') + '" title="' + L('Remove') + '">✕</button><small class="pf-fq muted"></small></div>';
      }).join('') || '<p class="muted" style="margin:0">' + L('No fields: add one below.') + '</p>';
      [].forEach.call(fbox.querySelectorAll('.pf-frm'), function (b) {
        b.onclick = function () { facts = readFacts(); var k = b.closest('.pfrow').dataset.k; facts = facts.filter(function (f) { return f.key !== k; }); drawFacts(); };
      });
      var have = facts.map(function (f) { return f.key; });
      addf.innerHTML = '<option value="">' + L('+ Add a field') + '</option>' + PFACTS.filter(function (x) { return have.indexOf(x[0]) < 0; }).map(function (x) { return '<option value="' + x[0] + '">' + esc(L(x[1])) + '</option>'; }).join('')
        + '<option value="own">' + L('Your own field…') + '</option>';
    }
    addf.onchange = function () {
      var v = addf.value;
      if (!v) return;
      facts = readFacts();
      if (v === 'own') {
        var n = 1;
        while (facts.some(function (f) { return f.key === 'c' + n; })) n++;
        facts.push({ key: 'c' + n, label: '', value: '' });
      } else facts.push({ key: v, label: '', value: '' });
      drawFacts();
      var rows = fbox.querySelectorAll('.pfrow'), last = rows[rows.length - 1];
      (last.querySelector('.pf-flabel') || last.querySelector('.pf-fval')).focus();
    };
    document.getElementById('pf-fill').onclick = function () {
      var btn = this, cur = readFacts().filter(function (f) { return PFACTS_LABEL[f.key] || f.label; });
      if (!cur.length) return;
      btn.disabled = true;
      fmsg.className = 'muted';
      fmsg.textContent = L('Reading the project…');
      api('projects/' + id + '/facts/fill', { fields: cur.map(function (f) { return { key: f.key, label: f.label }; }) }, 'POST').then(function (x) {
        btn.disabled = false;
        var keys = Object.keys(x.facts || {});
        keys.forEach(function (k) {
          var row = fbox.querySelector('.pfrow[data-k="' + k + '"]');
          if (!row) return;
          row.querySelector('.pf-fval').value = x.facts[k].value;
          row.querySelector('.pf-fq').textContent = L('From the project: «{0}»', x.facts[k].quote);
          row.classList.add('bffound');
        });
        fmsg.className = keys.length ? 'ok' : 'muted';
        fmsg.textContent = keys.length ? L('{0} facts found in the project. Check them and save.', keys.length) : L('The project information and documents do not state any of these facts. Add them there, or type them here.');
      }).catch(function (e) { btn.disabled = false; fmsg.className = 'err'; fmsg.textContent = L(e.message || String(e)); });
    };
    drawFacts();
    var obox = document.getElementById('pf-offers'), omsg = document.getElementById('pf-omsg');
    function readOffers() {
      return [].map.call(obox.querySelectorAll('.pofr'), function (r) {
        var o = {};
        [].forEach.call(r.querySelectorAll('[data-f]'), function (x) { o[x.dataset.f] = x.value.trim(); });
        return o;
      });
    }
    function fitKind(r) { // only the figures the kind of value takes
      var k = r.querySelector('[data-f="kind"]').value;
      [].forEach.call(r.querySelectorAll('[data-v]'), function (x) { x.hidden = (OKINDS[k] || []).indexOf(x.dataset.v) < 0; });
    }
    function drawOffers() {
      var sel = function (f, list, cur) { return '<select data-f="' + f + '">' + list.map(function (x) { return '<option value="' + x[0] + '"' + (x[0] === cur ? ' selected' : '') + '>' + esc(L(x[1])) + '</option>'; }).join('') + '</select>'; };
      var inp = function (f, o, v, type) { return '<label class="pof"' + (v ? ' data-v="' + f + '"' : '') + '><span>' + L(OFIELD[f]) + '</span><input type="' + (type || 'text') + '" data-f="' + f + '"' + (type === 'text' || !type ? ' maxlength="' + (f === 'title' ? 200 : 40) + '"' : '') + ' inputmode="' + (/^(percent|max|amount|count|wagering|min_deposit|max_bet|expiry_days)$/.test(f) ? 'numeric' : 'text') + '" value="' + esc(o[f] || '') + '"></label>'; };
      obox.innerHTML = offers.map(function (o) {
        return '<div class="pofr card">'
          + '<div class="pofg"><label class="pof"><span>' + L('Type') + '</span>' + sel('type', OTYPES, o.type || 'welcome_bonus') + '</label>' + inp('title', o) + '</div>'
          + '<div class="pofg"><label class="pof"><span>' + L('Value') + '</span>' + sel('kind', Object.keys(OKINDS).map(function (k) { return [k, OKIND_LABEL[k]]; }), o.kind || 'match') + '</label>'
          + inp('percent', o, 1) + inp('max', o, 1) + inp('amount', o, 1) + inp('count', o, 1) + '</div>'
          + '<div class="pofg">' + inp('code', o) + inp('wagering', o) + inp('min_deposit', o) + inp('max_bet', o) + inp('min_odds', o) + inp('expiry_days', o) + inp('valid_to', o, 0, 'date') + '</div>'
          + '<label class="pof"><span>' + L(OFIELD.conditions) + '</span><textarea data-f="conditions" rows="2" maxlength="600">' + esc(o.conditions || '') + '</textarea></label>'
          + '<div class="row"><span class="sp"></span><button type="button" class="danger pf-orm">' + L('Remove') + '</button></div></div>';
      }).join('') || '<p class="muted" style="margin:0">' + L('No offers: the sites show example offers.') + '</p>';
      [].forEach.call(obox.querySelectorAll('.pofr'), function (r, i) {
        fitKind(r);
        r.querySelector('[data-f="kind"]').onchange = function () { fitKind(r); };
        r.querySelector('.pf-orm').onclick = function () { offers = readOffers(); offers.splice(i, 1); drawOffers(); };
      });
    }
    document.getElementById('pf-addo').onclick = function () {
      offers = readOffers();
      offers.push({ type: 'welcome_bonus', kind: 'match' });
      drawOffers();
      var rows = obox.querySelectorAll('.pofr');
      rows[rows.length - 1].querySelector('[data-f="title"]').focus();
    };
    document.getElementById('pf-ofill').onclick = function () {
      var btn = this;
      btn.disabled = true;
      omsg.className = 'muted';
      omsg.textContent = L('Reading the project…');
      api('projects/' + id + '/offers/fill', {}, 'POST').then(function (x) {
        btn.disabled = false;
        offers = readOffers();
        var have = offers.map(function (o) { return (o.title || '').toLowerCase(); }), found = (x.offers || []).filter(function (o) { return have.indexOf(o.title.toLowerCase()) < 0; });
        offers = offers.concat(found);
        drawOffers();
        omsg.className = found.length ? 'ok' : 'muted';
        omsg.textContent = found.length ? L('{0} offers found in the project. Check them and save.', found.length) : L('The project information and documents describe no other offers.');
      }).catch(function (e) { btn.disabled = false; omsg.className = 'err'; omsg.textContent = L(e.message || String(e)); });
    };
    drawOffers();
    var list = document.getElementById('pf-files'), msg = document.getElementById('pf-msg');
    function drawFiles() { // files are saved as soon as they are added or removed; the typed fields stay as they are
      list.innerHTML = files.map(function (f) { return '<li>' + fileLink(id, f) + '<span class="sp"></span><button type="button" class="danger pf-del" data-id="' + f.id + '">' + L('Remove') + '</button></li>'; }).join('');
      [].forEach.call(list.querySelectorAll('.pf-del'), function (b) {
        b.onclick = function () {
          if (!confirm(L('Remove this file from the project?'))) return;
          api('projects/' + id + '/files/' + b.dataset.id, null, 'DELETE').then(refresh).catch(function (x) { msg.className = 'err'; msg.textContent = L(x.message || String(x)); });
        };
      });
    }
    function refresh() { return api('projects/' + id).then(function (d) { files = p.files = d.files || []; drawFiles(); }); }
    drawFiles();
    document.getElementById('pf-up').onchange = function () {
      var chosen = [].slice.call(this.files), errs = [];
      this.value = '';
      msg.className = 'muted';
      msg.textContent = L('Uploading…');
      chosen.reduce(function (chain, f) {
        return chain.then(function () {
          if (f.size > 3 * 1024 * 1024) { errs.push(L('{0}: the file is over 3 MB.', f.name)); return; }
          return new Promise(function (ok) {
            var r = new FileReader();
            r.onload = function () { ok(String(r.result).split(',')[1] || ''); };
            r.onerror = function () { ok(''); };
            r.readAsDataURL(f);
          }).then(function (data) {
            return api('projects/' + id + '/files', { name: f.name, data: data }).catch(function (e) {
              var m = e.message || String(e), at = m.indexOf(': ');
              errs.push(at > 0 && m.slice(0, at) === f.name ? f.name + ': ' + L(m.slice(at + 2)) : L(m)); // "<file>: message", the message translated
            });
          });
        });
      }, Promise.resolve()).then(refresh).then(function () {
        msg.className = errs.length ? 'err' : 'muted';
        msg.innerHTML = errs.length ? errs.map(esc).join('<br>') : '';
      });
    };
    [].forEach.call(document.querySelectorAll('.pf-cnone'), function (cb) { cb.onchange = function () { document.getElementById('pf-c-' + cb.dataset.c).disabled = cb.checked; }; });
    document.getElementById('pf-shot').onchange = function () { // brand colours from a screenshot: shrunk in the browser, read by Vertex AI, not stored
      var f = this.files[0], cmsg = document.getElementById('pf-cmsg');
      this.value = '';
      if (!f) return;
      cmsg.className = 'muted'; cmsg.textContent = L('Reading the colours…');
      var pal = []; // the screenshot's own colours, to snap the AI's estimates to an exact one
      function hexRgb(h) { return [parseInt(h.slice(1, 3), 16), parseInt(h.slice(3, 5), 16), parseInt(h.slice(5, 7), 16)]; }
      function snap(hex) { // the closest colour that really covers part of the screenshot, when the estimate is near one
        var t = hexRgb(hex), best = null, bd = 40 * 40;
        pal.forEach(function (q) { var d = (q[0] - t[0]) * (q[0] - t[0]) + (q[1] - t[1]) * (q[1] - t[1]) + (q[2] - t[2]) * (q[2] - t[2]); if (d < bd) { bd = d; best = q; } });
        return best ? '#' + best.map(function (v) { return ('0' + v.toString(16)).slice(-2); }).join('').toUpperCase() : hex;
      }
      createImageBitmap(f).then(function (bm) {
        var w = Math.min(1600, bm.width), h = Math.round(bm.height * w / bm.width), c = document.createElement('canvas'), g = c.getContext('2d');
        c.width = w; c.height = Math.min(h, 2400); // a long full-page screenshot: its top part is enough
        g.drawImage(bm, 0, 0, w, h);
        var px = g.getImageData(0, 0, c.width, c.height).data, n = {}, step = 4 * Math.max(1, Math.floor(c.width * c.height / 120000));
        for (var i = 0; i < px.length; i += step) { var k = px[i] + ',' + px[i + 1] + ',' + px[i + 2]; n[k] = (n[k] || 0) + 1; }
        pal = Object.keys(n).filter(function (k) { return n[k] >= 12; }).map(function (k) { return k.split(',').map(Number); }); // colours that fill an area, not edge pixels
        return api('projects/' + id + '/colors', { image: c.toDataURL('image/jpeg', 0.9), lang: LANG }, 'POST');
      }).then(function (r) {
        PCOL.forEach(function (c) {
          var x = (r.colors || {})[c[0]];
          if (!x) return;
          x.hex = snap(x.hex);
          var inp = document.getElementById('pf-c-' + c[0]);
          inp.value = x.hex.toLowerCase(); inp.disabled = false;
          document.querySelector('.pf-cnone[data-c="' + c[0] + '"]').checked = false;
          document.getElementById('pf-cwhy-' + c[0]).textContent = x.hex + (x.why ? ' — ' + x.why : '');
        });
        cmsg.className = 'muted';
        cmsg.textContent = L('Colours read from the screenshot by {0} ({1} tokens, {2}). Check them and save.', r.model, num((r.input || 0) + (r.output || 0)), r.cost === null || r.cost === undefined ? L('no price set') : usd(r.cost));
      }).catch(function (er) { cmsg.className = 'err'; cmsg.textContent = L(er.message || String(er)); });
    };
    var LOGO = info.logo && info.logo.id ? info.logo : null;
    function logoShow() {
      document.getElementById('pf-logo-prev').innerHTML = logoPreview(LOGO) || '<span class="muted" style="font-size:13px">' + L('No logo: the sites show the brand\u2019s initials.') + '</span>';
      document.getElementById('pf-logo-rm').hidden = !LOGO;
    }
    document.getElementById('pf-logo-rm').onclick = function () { LOGO = null; logoShow(); document.getElementById('pf-lmsg').textContent = ''; };
    document.getElementById('pf-logo').onchange = function () { // drawn in the browser (SVG included) into a trimmed WebP or PNG, at most 640 × 160 px
      var f = this.files[0], lmsg = document.getElementById('pf-lmsg');
      this.value = '';
      if (!f) return;
      lmsg.className = 'muted'; lmsg.textContent = L('Preparing the logo…');
      new Promise(function (ok, no) {
        var im = new Image(), url = URL.createObjectURL(f);
        im.onload = function () { ok(im); }; im.onerror = function () { no(new Error(L('The logo could not be read. Try a PNG or SVG file.'))); };
        im.src = url;
      }).then(function (im) {
        var w0 = im.naturalWidth || 512, h0 = im.naturalHeight || 512, k = Math.max(1, 1024 / Math.max(w0, h0)); // an SVG without a size is drawn large
        var c = document.createElement('canvas'), g = c.getContext('2d');
        c.width = Math.round(w0 * k); c.height = Math.round(h0 * k);
        g.drawImage(im, 0, 0, c.width, c.height);
        var px = g.getImageData(0, 0, c.width, c.height).data, x0 = c.width, y0 = c.height, x1 = -1, y1 = -1;
        for (var y = 0; y < c.height; y++) for (var x = 0; x < c.width; x++) if (px[(y * c.width + x) * 4 + 3] > 8) { if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y; }
        if (x1 < 0) { x0 = 0; y0 = 0; x1 = c.width - 1; y1 = c.height - 1; } // nothing transparent to trim
        var tw = x1 - x0 + 1, th = y1 - y0 + 1, s = Math.min(1, 640 / tw, 160 / th), o = document.createElement('canvas');
        o.width = Math.max(16, Math.round(tw * s)); o.height = Math.max(16, Math.round(th * s));
        o.getContext('2d').drawImage(c, x0, y0, tw, th, 0, 0, o.width, o.height);
        var d = o.toDataURL('image/webp', 0.92);
        if (d.indexOf('data:image/webp') !== 0) d = o.toDataURL('image/png');
        return api('logos', { image: d }, 'POST');
      }).then(function (r) {
        LOGO = { id: r.id, w: r.w, h: r.h }; logoShow();
        lmsg.className = 'muted'; lmsg.textContent = L('Logo ready ({0} × {1} px, {2}). Save to keep it.', r.w, r.h, L(r.w >= 1.6 * r.h ? 'wide: shown alone' : 'square: shown next to the name'));
      }).catch(function (er) { lmsg.className = 'err'; lmsg.textContent = L(er.message || String(er)); });
    };
    document.getElementById('pf-cancel').onclick = function () { projectInfo(id, p, false); };
    document.getElementById('pf').onsubmit = function (e) {
      e.preventDefault();
      var next = { below: document.querySelector('input[name="pf-below"]:checked').value, product: document.querySelector('input[name="pf-product"]:checked').value };
      PINFO.forEach(function (f) { next[f[0]] = document.getElementById('pf-' + f[0]).value.trim(); });
      next.brand_facts = readFacts().filter(function (f) { return PFACTS_LABEL[f.key] || f.label; });
      next.offers = readOffers().filter(function (o) { return o.title; });
      next.logo = LOGO || {};
      next.sports = PSPORTS.touched() || info.sports ? PSPORTS.value() : null;
      next.colors = {};
      [].forEach.call(document.querySelectorAll('.pf-cnone'), function (cb) { if (!cb.checked) next.colors[cb.dataset.c] = document.getElementById('pf-c-' + cb.dataset.c).value.toUpperCase(); });
      api('projects/' + id, { name: document.getElementById('pf-name').value.trim(), info: next }, 'PUT').then(function () { project(id); })
        .catch(function (er) { document.getElementById('pf-err').textContent = L(er.message || String(er)); });
    };
  }

  /* ---------- job form */
  function jobForm(pid, editId) {
    Promise.all([catalog(), editId ? api('jobs/' + editId) : null]).then(function (r) {
      var cat = r[0], ed = r[1] && r[1].job, prefilled = false;
      if (ed) pid = ed.project_id;
      return api('projects/' + pid).then(function (pd) { var pi = (pd.project || {}).info || {}; return [cat, ed, pi.product || 'both', pi.colors || {}, pi.sports || null]; });
    }).then(function (r) {
      var cat = r[0], ed = r[1], prod = r[2], PCOLS = r[3] || {}, PROJSPORTS = r[4], prefilled = false;
      // a project of one product: the job form offers only what fits it (brands, product variations, site types)
      var FITS = { casino: ['casino'], sports: ['sports', 'live'] }[prod] || null;
      main.innerHTML = '<p><a href="' + (ed ? '#/j/' + ed.id : '#/p/' + pid) + '">← ' + (ed ? esc(ed.name) : L('Project')) + '</a></p><h2>' + (ed ? L('Edit job') : L('New job')) + '</h2>'
        + (ed ? '<p class="note">' + L('Saving rebuilds the job. Sites that stay (same type and number) keep their seed and style; extra sites are added, sites over the new count are deleted.') + '</p>' : '')
        + '<p class="muted">' + L('Each site gets its own seed, style, layouts, code style and implementation; the generator spreads them so sites differ.') + '</p>'
        + '<form id="jf" class="card"><div class="field"><label class="lbl" for="jname">' + L('Job name') + '</label><input type="text" id="jname" required maxlength="120" placeholder="' + L('e.g. Brazil casino network, wave 1') + '"></div>'
        + '<div class="field"><label class="lbl" for="jmarket">' + L('Market') + '</label><select id="jmarket">' + cat.markets.map(function (m) { return '<option value="' + m.id + '"' + (m.id === 'xx' ? ' selected' : '') + '>' + esc(L(m.name)) + ' (' + m.id.toUpperCase() + ')</option>'; }).join('') + '</select>'
        + '<span class="muted" id="jmnote" style="font-size:13px" hidden>' + L('Multi-language sites: the market is the main language’s.') + '</span></div>'
        + '<div class="field"><label class="inl"><input type="checkbox" id="jml"> ' + L('Multi-language sites') + '</label>'
        + '<div id="jlangs" hidden><datalist id="jlist"></datalist><div id="jlrows" class="jlrows"></div><div class="row"><button type="button" id="jladd">' + L('+ Add language') + '</button></div></div>'
        + '<span class="muted" style="font-size:13px">' + L('Every site in several languages: the main one at the site’s root, each other one in its own folder (/kk/, /en/), with a language switcher placed and styled differently on each site. Each language follows the rules of the market chosen for it (age, licence and responsible-gambling texts, allowed offers). The other languages are written by «Translate» on the job page, after the main text.') + '</span></div>'
        + (FITS ? '<p class="note">' + L('This project is «{0}»: the form shows only what fits it. Change it in the project information.', L(PPROD.filter(function (o) { return o[0] === prod; })[0][1])) + '</p>' : '')
        + '<div class="field"><span class="lbl">' + L('Brands') + '</span><div id="brows" class="brows"></div><div class="row"><button type="button" id="addb">' + L('+ Add brand') + '</button></div>'
        + '<span class="muted" style="font-size:13px">' + esc(L('Your own brands. Single-brand sites are spread across them; casino reviews and news sites list all of them. Domain is optional (links use it); colour is used by the "brand colours" design. Logos are generated from the initials, other brand data (bonuses, reviews, ratings, games) is placeholder.')) + ' ' + esc(L('With «Auto», a brand takes the primary brand colour below when one is set.')) + '</span></div>'
        + '<div class="field"><span class="lbl">' + L('Brand colours') + '</span><div class="colors">'
        + [['primary', 'Primary', 'buttons, links, highlights', '#4F46E5'], ['secondary', 'Secondary', 'second highlight colour', '#14B8A6'], ['accent', 'Accent', 'hero background', '#111827']].map(function (c) {
          return '<div class="c"><label class="lbl" for="c-' + c[0] + '">' + L(c[1]) + '</label><span class="muted" style="font-size:12px">' + L(c[2]) + '</span><div class="row"><input type="color" id="c-' + c[0] + '" value="' + c[3] + '" disabled><label><input type="checkbox" class="cauto" data-c="' + c[0] + '" checked> ' + L('Automatic') + '</label></div></div>';
        }).join('') + '</div><p class="note" id="cnote" hidden>' + L('Fixed colours are shared by every site in the job, so the sites look more alike. Leave them automatic for the most different sites.') + '</p>'
        + '<div class="row" id="cprow"' + (Object.keys(PCOLS).length ? '' : ' hidden') + '><button type="button" id="cfromp">' + L('Take the project colours') + '</button><span class="muted" id="cpmsg" role="status" style="font-size:13px"></span></div></div>'
        + '<div class="field"><span class="lbl">' + L('Site types, how many and which variations') + '</span><div id="types" class="muted">' + L('Checking what this market allows…') + '</div></div>'
        + '<details class="more" id="jmore"><summary>' + L('More options') + '<span class="muted" id="jmoresum"></span></summary>'
        + '<div class="field"><label class="lbl" for="jcopy">' + L('Copy') + '</label><select id="jcopy"><option value="demo">' + L('Demo copy, with your brand names') + '</option><option value="placeholder">' + L('Placeholder text') + '</option></select>'
        + '<span class="muted" style="font-size:13px">' + L('The demo copy is in Russian: sites in Russian (demo market, Kazakhstan) get it; sites in other languages (Australia, Brazil) get placeholder text.') + '</span></div>'
        + '<div class="field"><label class="lbl" for="jrows">' + L('Rows of cards (bonuses, games, screenshots, reviews)') + '</label><select id="jrows"><option value="both">' + L('Both: swipe on some sites, stacked on others') + '</option><option value="swipe">' + L('Swipe: one row you scroll sideways') + '</option><option value="stack">' + L('Stacked: cards wrap into a grid') + '</option></select>'
        + '<span class="muted" style="font-size:13px">' + L('Wide tables keep their sideways scroll either way.') + '</span></div>'
        + '<div class="field"><label class="lbl" for="jdisc">' + L('Affiliate disclosure (casino reviews, brand reviews, news)') + '</label><select id="jdisc"><option value="off" selected>' + L('Off (no disclosure)') + '</option><option value="top">' + L('A strip at the top of every page') + '</option><option value="footer">' + L('In the footer') + '</option></select>'
        + '<span class="muted" style="font-size:13px">' + L('The line saying the site earns a commission through its links. Most gambling advertising rules require it: with Off, checking the market’s rules is up to you, and each site carries a build note. Off also labels a ranking’s partner slot «Our pick» and leaves out the template’s texts about paid places and commissions.') + '</span></div></details>'
        + '<div class="field"><label class="lbl" for="jh1">' + L('Page H1') + '</label><select id="jh1"><option value="top" selected>' + L('The top block’s heading') + '</option><option value="text">' + L('From the main text (its H1)') + '</option></select>'
        + '<span class="muted" style="font-size:13px">' + L('From the main text: the H1 you write in a page’s main text is the page’s H1, and the top block’s heading stays as it looks, but not as a heading. A page whose main text has no H1 keeps the top block’s.') + '</span></div>'
        + '<div id="jf-park" hidden><div class="field tset-box" id="jf-rank"><span class="lbl">' + L('Rankings') + ' <span class="muted tset-for">' + L('for every casino review site of this job') + '</span></span>'
        + '<div class="row jrrow">' + L('Your brand’s score: from') + ' <input type="text" inputmode="decimal" id="jkown0" placeholder="8.5"> ' + L('to') + ' <input type="text" inputmode="decimal" id="jkown1" placeholder="9.2"></div>'
        + '<div class="row jrrow">' + L('Its position: from') + ' <input type="number" id="jkpos0" min="1" max="17" placeholder="1"> ' + L('to') + ' <input type="number" id="jkpos1" min="1" max="17" placeholder="3"></div>'
        + '<span class="lbl" style="margin-top:6px">' + L('Competitors') + '</span><div id="jkriv" class="brows"></div><div class="row"><button type="button" id="jkadd">' + L('+ Add competitor') + '</button></div>'
        + '<div class="row jrrow" id="jksample">' + L('Without competitors: made-up operators') + ' <input type="number" id="jsample" min="0" max="16" value="7"></div>'
        + '<p class="muted" id="jkmsg" style="margin:4px 0 0;font-size:13px"></p>'
        + '<span class="muted" style="font-size:13px">' + L('Each site draws its own ranking: your brand’s position and score within these ranges, and the competitors’ scores (from 6.5 to 9.4, set so that your brand gets its position), so the rankings differ from site to site. The order always follows the scores: whoever is above your brand scores higher, overall and on every criterion, whoever is below scores lower. Empty score fields: your brand keeps its master review data. Above 9.2 your brand can only be first, below 6.7 only last. A competitor’s places (optional) keep it within those places on every site; empty: any place. Competitors you name replace the made-up operators; their data (bonuses, payouts, texts) is example data until you replace it, so check it before a site goes live.') + '</span></div><div class="field tset-box" id="jf-shots"><span class="lbl">' + L('App screenshots') + ' <span class="muted tset-for">' + L('for every app site of this job') + '</span></span><div id="jshots" class="shots"></div>'
        + '<input type="file" id="jshotfile" accept="image/png,image/jpeg,image/webp" hidden><input type="file" id="jshotmore" accept="image/png,image/jpeg,image/webp" multiple hidden>'
        + '<p class="err" id="jshoterr" hidden></p>'
        + '<span class="muted" style="font-size:13px">' + L('Real screenshots of your app, portrait, at least 600 px wide. The main one takes the most prominent phone in every section; the others fill the rest, never twice in one section, in a different order on each site. A section shows no more phones than you upload. A screenshot always fills its phone and is trimmed, never stretched: «Keep in view» picks the part that stays visible, the two previews show a narrow and a wider phone. «What it shows» is used for the image description and the captions.') + '</span></div>'
        + '<div class="field tset-box" id="jf-slots"></div>'
        + '<div class="field tset-box" id="jf-sports"></div>'
        + '<div class="field tset-box" id="jf-reviews"><span class="lbl">' + L('Sample user reviews') + ' <span class="muted tset-for">' + L('for every site of this job that shows user reviews (brand reviews, app pages)') + '</span></span>'
        + '<div class="row jrrow">' + L('From') + ' <input type="number" id="jrmin" min="1" max="60" value="12" aria-label="' + L('Fewest reviews per site') + '"> ' + L('to') + ' <input type="number" id="jrmax" min="1" max="60" value="30" aria-label="' + L('Most reviews per site') + '"> ' + L('reviews per site') + '</div>'
        + '<div class="row jrrow">' + [['5', 40], ['4', 25], ['3', 15], ['2', 10], ['1', 10]].map(function (x) { return '<label class="inl">' + x[0] + '★ <input type="number" class="jrstar" data-s="' + x[0] + '" min="0" max="100" value="' + x[1] + '" aria-label="' + L('Share of {0}-star reviews, %', x[0]) + '"> %</label>'; }).join('') + '<span class="muted" id="jrsum"></span></div>'
        + '<span class="muted" style="font-size:13px">' + L('The AI writes your brands’ sample reviews from the master review in these shares by stars. Each site shows its own random number of them within the range, in the same shares, so review sites do not all look alike. At least 20% must have 1–3 stars.') + '</span></div></div>'
        + '<div class="row"><span class="muted" id="total"></span><span class="sp"></span><button class="primary" id="go">' + L('Generate sites') + '</button></div><p class="err" id="ferr" hidden></p></form>';
      function moreSum() { // what the closed «More options» are set to
        document.getElementById('jmoresum').textContent = [['jcopy', 'Copy'], ['jrows', 'Card rows'], ['jdisc', 'Affiliate disclosure']].map(function (x) {
          return L(x[1]) + ': ' + document.getElementById(x[0]).selectedOptions[0].textContent.split(/[:(]/)[0].trim();
        }).join(' · ');
      }
      ['jcopy', 'jrows', 'jdisc'].forEach(function (id) { document.getElementById(id).addEventListener('change', moreSum); });
      moreSum();
      function reviewsValue() {
        var stars = {};
        [].forEach.call(document.querySelectorAll('.jrstar'), function (i) { stars[i.dataset.s] = +i.value || 0; });
        return { min: +document.getElementById('jrmin').value || 0, max: +document.getElementById('jrmax').value || 0, stars: stars };
      }
      function reviewsSum() {
        var v = reviewsValue(), sum = 0;
        Object.keys(v.stars).forEach(function (s) { sum += v.stars[s]; });
        var el = document.getElementById('jrsum');
        el.textContent = L('Total: {0}%', sum);
        el.className = sum === 100 ? 'muted' : 'err';
        return sum;
      }
      [].forEach.call(document.querySelectorAll('.jrstar'), function (i) { i.oninput = reviewsSum; });
      reviewsSum();
      // app screenshots: prepared in the browser (780 px and a 390 px copy, WebP or JPEG), then stored by the server
      var SHOTS = { main: null, more: [] }, SHOT_MORE = 8;
      function shotErr(m) { var e = document.getElementById('jshoterr'); e.hidden = !m; e.textContent = m || ''; }
      function shotPrep(file) {
        return createImageBitmap(file).then(function (bm) {
          if (bm.height <= bm.width) throw new Error(L('«{0}» is not portrait: app screenshots are taller than wide.', file.name));
          if (bm.width < 600) throw new Error(L('«{0}» is {1} px wide: at least 600 px are needed for a sharp phone.', file.name, bm.width));
          var draw = function (w, type) {
            var c = document.createElement('canvas');
            c.width = w; c.height = Math.round(bm.height * w / bm.width);
            c.getContext('2d').drawImage(bm, 0, 0, c.width, c.height);
            return c.toDataURL(type, 0.86);
          };
          var big = draw(780, 'image/webp'), type = big.indexOf('data:image/webp') === 0 ? 'image/webp' : 'image/jpeg'; // browsers without WebP: JPEG
          if (type === 'image/jpeg') big = draw(780, type);
          return { big: big, small: draw(390, type) };
        });
      }
      function shotUpload(file) {
        return shotPrep(file).then(function (d) { return api('shots', d, 'POST').then(function (r) { return { id: r.id, focus: 'top', alt: '', url: d.small }; }); });
      }
      function shotCard(s, main, i) {
        var pos = { top: 'center top', center: 'center', bottom: 'center bottom' }[s.focus] || 'center top';
        return '<div class="shot' + (main ? ' main' : '') + '" data-i="' + i + '"><div class="shot-head"><b>' + (main ? L('Main screenshot') : L('Screenshot {0}', i + 2)) + '</b><button type="button" class="shot-rm" aria-label="' + L('Remove screenshot') + '">×</button></div>'
          + '<div class="shot-frames"><div class="shot-f n" title="' + L('Narrow phone') + '"><img src="' + esc(s.url) + '" alt="" style="object-position:' + pos + '"></div><div class="shot-f w" title="' + L('Wider phone') + '"><img src="' + esc(s.url) + '" alt="" style="object-position:' + pos + '"></div></div>'
          + '<label class="shot-l">' + L('Keep in view') + ' <select class="shot-focus">' + [['top', 'Top'], ['center', 'Middle'], ['bottom', 'Bottom']].map(function (o) { return '<option value="' + o[0] + '"' + (s.focus === o[0] ? ' selected' : '') + '>' + L(o[1]) + '</option>'; }).join('') + '</select></label>'
          + '<input type="text" class="shot-alt" maxlength="120" value="' + esc(s.alt) + '" placeholder="' + L('What it shows, e.g. live betting') + '" aria-label="' + L('What the screenshot shows') + '"></div>';
      }
      function shotsDraw() {
        var box = document.getElementById('jshots');
        box.innerHTML = (SHOTS.main ? shotCard(SHOTS.main, true, -1) : '<button type="button" class="shot-add main" id="jshotmain">' + L('+ Main screenshot') + '</button>')
          + SHOTS.more.map(function (s, i) { return shotCard(s, false, i); }).join('')
          + (SHOTS.main && SHOTS.more.length < SHOT_MORE ? '<button type="button" class="shot-add" id="jshotadd">' + L('+ More screenshots ({0} of {1})', SHOTS.more.length, SHOT_MORE) + '</button>' : '');
        var m = document.getElementById('jshotmain'), a = document.getElementById('jshotadd');
        if (m) m.onclick = function () { document.getElementById('jshotfile').click(); };
        if (a) a.onclick = function () { document.getElementById('jshotmore').click(); };
        [].forEach.call(box.querySelectorAll('.shot'), function (card) {
          var i = +card.dataset.i, s = i < 0 ? SHOTS.main : SHOTS.more[i];
          card.querySelector('.shot-rm').onclick = function () { if (i < 0) { SHOTS.main = SHOTS.more.shift() || null; } else { SHOTS.more.splice(i, 1); } shotsDraw(); };
          card.querySelector('.shot-focus').onchange = function (e) { s.focus = e.target.value; shotsDraw(); };
          card.querySelector('.shot-alt').oninput = function (e) { s.alt = e.target.value; };
        });
      }
      function shotsBusy(on) { var b = document.getElementById('jshots'); b.style.opacity = on ? '.5' : ''; b.style.pointerEvents = on ? 'none' : ''; }
      document.getElementById('jshotfile').onchange = function (e) {
        var f = e.target.files[0]; e.target.value = '';
        if (!f) return;
        shotErr(''); shotsBusy(true);
        shotUpload(f).then(function (s) { SHOTS.main = s; }).catch(function (x) { shotErr(L(x.message || String(x))); }).then(function () { shotsBusy(false); shotsDraw(); });
      };
      document.getElementById('jshotmore').onchange = function (e) {
        var files = [].slice.call(e.target.files, 0, SHOT_MORE - SHOTS.more.length), errs = []; e.target.value = '';
        shotErr(''); shotsBusy(true);
        files.reduce(function (p, f) { return p.then(function () { return shotUpload(f).then(function (s) { SHOTS.more.push(s); }).catch(function (x) { errs.push(L(x.message || String(x))); }); }); }, Promise.resolve())
          .then(function () { shotErr(errs.join(' ')); shotsBusy(false); shotsDraw(); });
      };
      function shotsValue() {
        var one = function (s) { return { id: s.id, focus: s.focus, alt: s.alt }; };
        return SHOTS.main ? { main: one(SHOTS.main), more: SHOTS.more.map(one) } : null;
      }
      shotsDraw();
      var form = document.getElementById('jf'), mk = document.getElementById('jmarket'), avail = {}, jml = document.getElementById('jml'), jlrows = document.getElementById('jlrows');
      var PAIRS = [];
      cat.markets.forEach(function (m) { (m.locales || []).forEach(function (l) { PAIRS.push([l + '|' + m.id, langName(l) + ' (' + l + ') — ' + L(m.name) + ' (' + m.id.toUpperCase() + ')']); }); });
      document.getElementById('jlist').innerHTML = PAIRS.map(function (p) { return '<option value="' + esc(p[1]) + '"></option>'; }).join('');
      function pairOf(text) { // the pair a typed or picked text names: its label, else the best label holding every word typed (the language's name first)
        var q = text.trim().toLowerCase(), words = q.split(/\s+/).filter(Boolean);
        if (!q) return null;
        var hit = PAIRS.filter(function (p) { return p[1].toLowerCase() === q; });
        if (hit.length) return hit[0];
        hit = PAIRS.filter(function (p) { var t = p[1].toLowerCase(); return words.every(function (w) { return t.indexOf(w) > -1; }); });
        hit.sort(function (a, b) { return (b[1].toLowerCase().indexOf(words[0]) === 0) - (a[1].toLowerCase().indexOf(words[0]) === 0); });
        return hit[0] || null;
      }
      function langRow(v, main) {
        var r = document.createElement('div');
        r.className = 'row jlrow';
        var cur = PAIRS.filter(function (p) { return p[0] === v; })[0] || PAIRS[0];
        // a search field over every language and market (type «kk», «Kaz», «AU»…), the pair it names kept in .jlpair
        r.innerHTML = '<input type="search" class="jlq" list="jlist" autocomplete="off" value="' + esc(cur[1]) + '" placeholder="' + L('Type a language or market…') + '" aria-label="' + L('Language and its market') + '">'
          + '<input type="hidden" class="jlpair" value="' + cur[0] + '">'
          + '<label class="inl"><input type="radio" name="jldef" class="jldef"' + (main ? ' checked' : '') + '> ' + L('Main') + '</label><button type="button" class="jlrm" aria-label="' + L('Remove') + '">×</button>';
        var q = r.querySelector('.jlq'), h = r.querySelector('.jlpair'), last = cur[1];
        q.onfocus = function () { last = q.value; q.value = ''; }; // the whole list to pick from
        q.oninput = function () { var p = pairOf(q.value); q.classList.toggle('bad', !p && q.value.trim() !== ''); if (p && p[1] === q.value) { h.value = p[0]; last = p[1]; langSync(); } };
        q.onblur = function () { var p = pairOf(q.value); if (p) { h.value = p[0]; last = p[1]; langSync(); } q.value = last; q.classList.remove('bad'); };
        r.querySelector('.jldef').onchange = langSync;
        r.querySelector('.jlrm').onclick = function () { r.remove(); langSync(); };
        jlrows.appendChild(r);
      }
      function langSync() { // the job's market is the main language's
        var on = jml.checked;
        document.getElementById('jlangs').hidden = !on;
        document.getElementById('jmnote').hidden = !on;
        mk.disabled = on;
        if (!on) return;
        var d = jlrows.querySelector('.jldef:checked') || jlrows.querySelector('.jldef');
        if (!d) return;
        d.checked = true;
        var m = d.closest('.jlrow').querySelector('.jlpair').value.split('|')[1];
        if (mk.value !== m) { mk.value = m; loadMarket(); }
      }
      function langsValue() {
        if (!jml.checked) return { on: false };
        var list = [], def = '';
        [].forEach.call(jlrows.querySelectorAll('.jlrow'), function (r) {
          var v = r.querySelector('.jlpair').value.split('|');
          list.push({ lang: v[0], market: v[1] });
          if (r.querySelector('.jldef').checked) def = v[0];
        });
        return { on: true, list: list, default: def };
      }
      jml.onchange = function () {
        if (jml.checked && !jlrows.children.length) {
          var m = (cat.markets.filter(function (x) { return x.id === mk.value; })[0]) || cat.markets[0], first = m.default_locale + '|' + m.id;
          var other = PAIRS.filter(function (p) { return p[0].split('|')[0] !== m.default_locale && p[0].split('|')[1] === m.id; })[0] || PAIRS.filter(function (p) { return p[0].split('|')[0] !== m.default_locale; })[0];
          langRow(first, true);
          if (other) langRow(other[0], false);
        }
        langSync();
      };
      document.getElementById('jladd').onclick = function () {
        var used = [].map.call(jlrows.querySelectorAll('.jlpair'), function (s) { return s.value.split('|')[0]; });
        var p = PAIRS.filter(function (x) { return used.indexOf(x[0].split('|')[0]) < 0; })[0] || PAIRS[0];
        langRow(p[0], !jlrows.children.length);
        langSync();
      };
      [].forEach.call(document.querySelectorAll('.cauto'), function (cb) {
        cb.onchange = function (e) {
          document.getElementById('c-' + cb.dataset.c).disabled = cb.checked;
          document.getElementById('cnote').hidden = ![].some.call(document.querySelectorAll('.cauto'), function (x) { return !x.checked; });
          brandAutoSync();
          if (e) brandPalettes(); // the user's change (a saved job's colours are restored without an event)
        };
      });
      // Fixed brand colours tick «Brand colours» in every site type's colour axis (palette, or look for providers), so the
      // sites use them; back to all «Automatic», those rows return to their first option. Rows whose colour options the user
      // ticked themselves are left alone.
      var PAL_USER = {}, PAL_AUTO = {}, PAL_SEL = '.opt[data-a=palette][value=brand], .opt[data-a=look][value=brand]'; // news has a «brand» topic too
      function brandPalettes() {
        var fixed = [].some.call(document.querySelectorAll('.cauto'), function (x) { return !x.checked; });
        [].forEach.call(document.querySelectorAll('.ton'), function (cb) {
          var t = cb.dataset.t, row = cb.closest('tr'), brand = row.querySelector(PAL_SEL);
          if (!brand || PAL_USER[t] || brand.disabled) return;
          var opts = row.querySelectorAll('.opt[data-a="' + brand.dataset.a + '"]');
          if (fixed) {
            [].forEach.call(opts, function (o) { o.checked = o === brand; });
            PAL_AUTO[t] = true;
          } else if (PAL_AUTO[t]) {
            [].forEach.call(opts, function (o, k) { o.checked = k === 0; });
            delete PAL_AUTO[t];
          }
        });
      }
      document.getElementById('types').addEventListener('change', function (e) { // the user's own colour choice for a type
        var o = e.target;
        if (o.classList.contains('opt') && (o.dataset.a === 'palette' || o.dataset.a === 'look') && o.closest('tr').querySelector('.opt[value=brand][data-a="' + o.dataset.a + '"]')) PAL_USER[o.dataset.t] = true;
      });
      document.getElementById('c-primary').addEventListener('input', function () { brandAutoSync(); }); // «Auto» brands follow the primary as it is picked
      function useProjectColors(msg) { // the project's brand colours into the job's fixed colours
        Object.keys(PCOLS).forEach(function (c) {
          var cb = document.querySelector('.cauto[data-c="' + c + '"]');
          if (!cb) return;
          cb.checked = false; document.getElementById('c-' + c).value = PCOLS[c].toLowerCase(); cb.onchange();
        });
        brandPalettes();
        document.getElementById('cpmsg').textContent = msg;
      }
      document.getElementById('cfromp').onclick = function () { useProjectColors(ed ? L('Project colours applied. Save to rebuild the job with them.') : L('The colours come from the project information. Tick «Automatic» to let each site pick its own.')); };
      if (!ed && Object.keys(PCOLS).length) useProjectColors(L('The colours come from the project information. Tick «Automatic» to let each site pick its own.')); // a new job starts with the project's colours
      function totals() {
        var n = 0;
        [].forEach.call(document.querySelectorAll('.tcount'), function (i) { if (i.closest('tr').querySelector('.ton').checked) n += +i.value || 0; });
        document.getElementById('total').textContent = L('{0} sites will be generated', n);
        placeSettings();
        return n;
      }
      var bkey = 'gen-brands-' + pid;
      function brandRow(b) {
        b = b || {};
        var r = document.createElement('div');
        r.className = 'brow';
        r.innerHTML = '<input type="text" class="bname" maxlength="40" placeholder="' + L('Brand name') + '" aria-label="' + L('Brand name') + '">'
          + '<input type="text" class="bdom" maxlength="80" placeholder="' + L('Domain (optional), e.g. mybrand.com') + '" aria-label="' + L('Brand domain') + '">'
          + '<span class="cl"><input type="color" class="bcol" aria-label="' + L('Brand colour') + '"><label><input type="checkbox" class="bauto" checked> ' + L('Auto') + '</label></span>'
          + '<select class="bprod" aria-label="' + L('Products') + '"><option value="both">' + L('Casino + sport') + '</option><option value="casino">' + L('Casino') + '</option><option value="sports">' + L('Sport') + '</option></select>'
          + '<button type="button" class="bdel" aria-label="' + L('Remove brand') + '">✕</button>';
        r.querySelector('.bname').value = b.name || '';
        r.querySelector('.bdom').value = b.domain || '';
        r.querySelector('.bcol').value = b.color || brandAutoColor();
        r.querySelector('.bauto').checked = !b.color;
        r.querySelector('.bcol').disabled = !b.color;
        r.querySelector('.bprod').value = FITS ? prod : (b.products || 'both');
        if (FITS) r.querySelector('.bprod').hidden = true;
        r.querySelector('.bauto').onchange = function () { r.querySelector('.bcol').disabled = this.checked; if (this.checked) r.querySelector('.bcol').value = brandAutoColor(); };
        r.querySelector('.bdel').onclick = function () { r.remove(); if (!document.querySelector('.brow')) document.getElementById('brows').appendChild(brandRow()); };
        return r;
      }
      function brandAutoColor() { // «Auto»: the job's primary brand colour when it is fixed, else the picker's default
        var cb = document.querySelector('.cauto[data-c="primary"]');
        return cb && !cb.checked ? document.getElementById('c-primary').value : '#4F46E5';
      }
      function brandAutoSync() { [].forEach.call(document.querySelectorAll('.brow .bauto:checked'), function (a) { a.closest('.brow').querySelector('.bcol').value = brandAutoColor(); }); }
      function brandsValue() {
        return [].map.call(document.querySelectorAll('.brow'), function (r) {
          return { name: r.querySelector('.bname').value.trim(), domain: r.querySelector('.bdom').value.trim(), products: r.querySelector('.bprod').value,
            color: r.querySelector('.bauto').checked ? '' : r.querySelector('.bcol').value };
        }).filter(function (b) { return b.name; });
      }
      var saved = [];
      try { saved = JSON.parse(localStorage.getItem(bkey) || '[]'); } catch (e) { saved = []; }
      saved.forEach(function (b) { delete b.products; }); // the last job's brands come back, but not its products: a new job starts on the project's
      (saved.length ? saved : [{}]).forEach(function (b) { document.getElementById('brows').appendChild(brandRow(b)); });
      document.getElementById('addb').onclick = function () { var r = brandRow(); document.getElementById('brows').appendChild(r); r.querySelector('.bname').focus(); };
      function readTypes() {
        var sp = { types: {} }, any = false;
        [].forEach.call(document.querySelectorAll('.ton'), function (cb) {
          any = true;
          var row = cb.closest('tr'), v = {};
          [].forEach.call(row.querySelectorAll('.opt:checked'), function (o) { (v[o.dataset.a] = v[o.dataset.a] || []).push(o.value); });
          sp.types[cb.dataset.t] = { on: cb.checked, count: +row.querySelector('.tcount').value || 0, variations: v };
        });
        return any ? sp : null;
      }
      // per-type settings (screenshots, sample reviews) sit under the first ticked site type they apply to, and are
      // hidden while none of those types is ticked; the table is redrawn on market changes, so they are parked first
      var TSET = [['jf-rank', ['casinos', 'casinos-one']], ['jf-shots', ['app', 'app-multi']], ['jf-reviews', ['reviews', 'app', 'app-multi']], ['jf-slots', ['landing', 'satellite']]].concat(prod === 'casino' ? [] : [['jf-sports', ['landing', 'satellite']]]);
      var SPORTS = GEN.jobSports(document.getElementById('jf-sports'), PROJSPORTS, ed && ed.spec.sports, function () { return mk.value; }); // sports of the betting sections (generator/sports.js)
      var SLOTS = GEN.slotsBox(document.getElementById('jf-slots')); // slots of the casino game strips (generator/slots.js)
      // rankings: the competitors, and whether the ranges leave room for the positions (as the server checks it)
      function rankRow(r) {
        r = r || {};
        var row = document.createElement('div');
        row.className = 'jkrow';
        row.dataset.min = r.min == null ? '' : r.min; // a score range saved on an older job stays as it was (new competitors: 6.5–9.4)
        row.dataset.max = r.max == null ? '' : r.max;
        row.innerHTML = '<input type="text" class="jkname" maxlength="60" placeholder="' + L('Competitor name') + '" value="' + esc(r.name || '') + '">'
          + '<input type="text" class="jkdom" maxlength="120" placeholder="' + L('Domain (optional)') + '" value="' + esc(r.domain || '') + '">'
          + '<input type="text" class="jkpay" maxlength="40" placeholder="' + L('Withdrawal time per reviews, e.g. 10 min – 1 h (optional)') + '" title="' + L('Shown as reported by reviews. Leave empty when unknown: no time is shown then.') + '" value="' + esc(r.payout ? payText(r.payout) : '') + '">'
          + '<span class="row" style="gap:6px;flex-wrap:nowrap">' + L('places') + ' <input type="number" class="jkp0" min="1" max="17" placeholder="–" value="' + esc(r.pos ? r.pos[0] : '') + '" aria-label="' + L('Highest place') + '"> – <input type="number" class="jkp1" min="1" max="17" placeholder="–" value="' + esc(r.pos ? r.pos[1] : '') + '" aria-label="' + L('Lowest place') + '"></span>'
          + '<button type="button" class="jkrm" aria-label="' + L('Remove') + '">×</button>';
        row.querySelector('.jkrm').onclick = function () { row.remove(); rankCheck(); };
        [].forEach.call(row.querySelectorAll('input'), function (i) { i.oninput = rankCheck; });
        document.getElementById('jkriv').appendChild(row);
      }
      function payText(p) { // [fastest, slowest] minutes as the form shows it: «10 min – 1 h»
        var one = function (m) { return m % 1440 === 0 ? m / 1440 + ' d' : m % 60 === 0 && m >= 60 ? m / 60 + ' h' : m + ' min'; };
        return p[0] === p[1] ? one(p[0]) : one(p[0]) + ' – ' + one(p[1]);
      }
      function rankNum(v) { v = String(v == null ? '' : v).trim().replace(',', '.'); return v === '' || isNaN(+v) ? null : Math.round(+v * 10) / 10; }
      function rankValue() {
        var rivals = [].map.call(document.querySelectorAll('.jkrow'), function (r) {
          return { name: r.querySelector('.jkname').value.trim(), domain: r.querySelector('.jkdom').value.trim(), payout: r.querySelector('.jkpay').value.trim(), min: r.dataset.min, max: r.dataset.max, pos: [+r.querySelector('.jkp0').value || 0, +r.querySelector('.jkp1').value || 0] };
        }).filter(function (r) { return r.name; });
        return { own: [document.getElementById('jkown0').value, document.getElementById('jkown1').value], pos: [+document.getElementById('jkpos0').value || 0, +document.getElementById('jkpos1').value || 0], rivals: rivals };
      }
      function rankCheck() { // the same rule as the server (generator/ranking.php gen_rank_options)
        var v = rankValue(), msg = document.getElementById('jkmsg'), GAP = 0.2;
        document.getElementById('jksample').hidden = v.rivals.length > 0;
        var ranges = v.rivals.length ? v.rivals.map(function (r) { return [rankNum(r.min) == null ? 6.5 : rankNum(r.min), rankNum(r.max) == null ? 9.4 : rankNum(r.max)]; })
          : Array.apply(null, Array(+document.getElementById('jsample').value || 0)).map(function () { return [6.5, 9.4]; });
        var n = ranges.length + 1, a = rankNum(v.own[0]), b = rankNum(v.own[1]);
        if (a == null) a = b; if (b == null) b = a;
        var p0 = v.pos[0] || v.pos[1] || 1, p1 = v.pos[1] || v.pos[0] || n;
        if (p1 > n || p0 > p1) { msg.className = 'err'; msg.textContent = L('Its position: from 1 to {0} (the number of brands in the ranking), the first number not above the second.', n); return false; }
        var places = v.rivals.map(function (r) { var x = r.pos[0] || r.pos[1], y = r.pos[1] || r.pos[0]; return x ? [x, y] : null; }), anyPlace = places.some(Boolean);
        for (var i = 0; i < places.length; i++) {
          if (places[i] && (places[i][0] > places[i][1] || places[i][1] > n)) { msg.className = 'err'; msg.textContent = L('«{0}»: its places from 1 to {1} (the number of brands in the ranking), the first number not above the second.', v.rivals[i].name, n); return false; }
        }
        var match = function (free, iv) { // the same as the server (generator/ranking.php gen_rank_match)
          iv = iv.slice();
          for (var j = 0; j < free.length; j++) {
            var q = free[j], best = -1;
            iv.forEach(function (x, k) { if (x && x[0] <= q && q <= x[1] && (best < 0 || x[1] < iv[best][1])) best = k; });
            if (best < 0) return false;
            iv[best] = null;
          }
          return true;
        };
        var fits = function (s, p) { // can every competitor take a place, with the brand at p and score s?
          var iv = [];
          for (var k = 0; k < ranges.length; k++) {
            var r = ranges[k], up = r[1] >= s + GAP - 1e-9, down = r[0] <= s - GAP + 1e-9, pl = places[k] || [1, n];
            if (!up && !down) return false;
            iv.push([up ? pl[0] : Math.max(pl[0], p + 1), down ? pl[1] : Math.min(pl[1], p - 1)]);
          }
          var free = []; for (var q = 1; q <= n; q++) if (q !== p) free.push(q);
          return match(free, iv);
        };
        var ok = [];
        var noScore = a == null;
        if (noScore && !anyPlace) { msg.className = 'muted'; msg.textContent = L('{0} brands in each ranking.', n); return true; }
        if (noScore) { a = b = 5; ranges = ranges.map(function () { return [1, 10]; }); }
        for (var s = a; s <= b + 1e-9; s = Math.round((s + 0.1) * 10) / 10) {
          if (anyPlace) {
            for (var pp = p0; pp <= p1; pp++) if (ok.indexOf(pp) < 0 && fits(s, pp)) ok.push(pp);
            continue;
          }
          var above = 0, flex = 0, bad = false;
          ranges.forEach(function (r) { var up = r[1] >= s + GAP - 1e-9, down = r[0] <= s - GAP + 1e-9; if (!up && !down) bad = true; else if (up && !down) above++; else if (up) flex++; });
          if (bad) continue;
          for (var p = Math.max(p0, above + 1); p <= Math.min(p1, above + flex + 1); p++) if (ok.indexOf(p) < 0) ok.push(p);
        }
        if (!ok.length && anyPlace) {
          var any = false; for (var pq = p0; pq <= p1 && !any; pq++) { var keep = ranges; ranges = ranges.map(function () { return [1, 10]; }); any = fits(5, pq); ranges = keep; }
          if (!any) { msg.className = 'err'; msg.textContent = L('These places do not fit together: two competitors would need the same place, or a competitor would need your brand’s place. Widen a range of places.'); return false; }
        }
        ok.sort(function (x, y) { return x - y; });
        msg.className = ok.length ? 'muted' : 'err';
        msg.textContent = ok.length ? L('{0} brands in each ranking; your brand can be at position {1}.', n, ok.join(', ')) : L('With these score ranges your brand cannot take these positions: competitors that must score higher (or lower) leave no room, or a range is closer than 0.2 to your brand’s score. Widen a range or the positions.');
        return ok.length > 0;
      }
      document.getElementById('jkadd').onclick = function () { rankRow(); rankCheck(); };
      ['jkown0', 'jkown1', 'jkpos0', 'jkpos1', 'jsample'].forEach(function (id) { document.getElementById(id).oninput = rankCheck; });
      rankCheck();
      function parkSettings() {
        var park = document.getElementById('jf-park');
        TSET.forEach(function (x) { var b = document.getElementById(x[0]); if (b) park.appendChild(b); });
        [].forEach.call(document.querySelectorAll('tr.tset'), function (tr) { tr.remove(); });
      }
      function placeSettings() {
        parkSettings();
        var at = {};
        TSET.forEach(function (x) {
          var cb = [].filter.call(document.querySelectorAll('.ton:checked'), function (c) { var T = cat.types[c.dataset.t]; return T && x[1].indexOf(T.base || c.dataset.t) > -1; })[0];
          if (cb) (at[cb.dataset.t] = at[cb.dataset.t] || []).push(x[0]);
        });
        Object.keys(at).forEach(function (t) {
          var row = document.querySelector('.ton[data-t="' + t + '"]').closest('tr'), tr = document.createElement('tr'), td = document.createElement('td');
          tr.className = 'tset';
          td.colSpan = 3;
          at[t].forEach(function (id) { td.appendChild(document.getElementById(id)); });
          tr.appendChild(td);
          row.parentNode.insertBefore(tr, row.nextSibling);
        });
      }
      function drawTypes(checking) {
        var keep = readTypes();
        parkSettings();
        document.getElementById('types').innerHTML = (checking ? '<p class="muted" id="tcheck" style="margin:0 0 8px">' + L('Checking the market rules… warnings appear here in a few seconds. You can fill in the form meanwhile.') + '</p>' : '')
          + '<div class="types" style="overflow-x:auto"><table><thead><tr><th>' + L('Type') + '</th><th>' + L('Sites') + '</th><th>' + L('Variations (tick one or more)') + '</th></tr></thead><tbody>'
          + Object.keys(cat.types).filter(function (t) { return (!cat.types[t].hidden || (ed && ed.spec.types[t])) && !(FITS && cat.types[t].needs && cat.types[t].needs !== prod && !cat.types[t].axes.product); }).map(function (t) { // a type with a product choice (rankings) can be about either product
            var a = avail[t] || { ok: true, reason: null, options: {} }, T = cat.types[t], notes = [];
            var axes = Object.keys(T.axes).map(function (ax) {
              var blk = (a.options && a.options[ax]) || {};
              var opts = Object.keys(T.axes[ax].options).filter(function (o) { return !(FITS && ax === 'product' && FITS.indexOf(o) < 0); });
              if (FITS && ax === 'product' && opts.length < 2) { // one product left: nothing to choose, it is ticked unseen
                return opts.map(function (o) { return '<input type="checkbox" class="opt" hidden data-t="' + t + '" data-a="' + ax + '" value="' + o + '" checked>'; }).join('');
              }
              return '<div class="axis"><b>' + esc(L(T.axes[ax].label)) + '</b>' + opts.map(function (o, k) {
                if (blk[o]) notes.push(L(T.axes[ax].options[o]) + ': ' + blk[o]);
                return '<label' + (blk[o] ? ' class="blk" title="' + esc(blk[o]) + '"' : '') + '><input type="checkbox" class="opt" data-t="' + t + '" data-a="' + ax + '" value="' + o + '"' + (k === 0 ? ' checked' : '') + '> ' + esc(L(T.axes[ax].options[o])) + '</label>';
              }).join('') + (T.axes[ax].hint ? '<small class="muted" style="width:100%;font-size:12px">' + esc(L(T.axes[ax].hint)) + '</small>' : '') + '</div>';
            }).join('') || '<span class="muted">' + L('No content variations; layouts and angles differ per site.') + '</span>';
            return '<tr><td><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" class="ton" data-t="' + t + '"> <strong>' + esc(L(T.label)) + '</strong></label>'
              + (a.ok ? '' : '<span class="wn">⚠ ' + esc(a.reason) + ' ' + L('You can still build it: the sites will carry this warning.')
                + ((a.clean || []).length ? ' ' + L('No warning with: {0}.', esc(a.clean.map(function (o) { for (var ax in T.axes) if (T.axes[ax].options[o]) return L(T.axes[ax].options[o]); return o; }).join(', '))) : '') + '</span>') + '</td>'
              + '<td><input type="number" class="tcount" min="1" max="50" value="3" aria-label="' + esc(L('How many {0} sites', L(T.label))) + '" style="width:76px"></td><td>' + axes
              + notes.map(function (n) { return '<span class="wn">⚠ ' + esc(n) + '</span>'; }).join('') + '</td></tr>';
          }).join('') + '</tbody></table></div>';
        [].forEach.call(document.querySelectorAll('.ton,.tcount'), function (x) { x.oninput = x.onchange = totals; });
        if (keep) prefillTypes(keep, true);
        if (!ed) brandPalettes(); // a new job with fixed colours: its rows start on «Brand colours»
        fitProducts();
        totals();
      }
      // Product options the job's brands do not all offer are switched off: a casino-only brand gets no "Casino + sport" site
      function fitProducts() {
        var bs = brandsValue(), offer = { casino: true, sports: true };
        bs.forEach(function (b) { if (b.products === 'casino') offer.sports = false; if (b.products === 'sports') offer.casino = false; });
        var needs = { both: ['casino', 'sports'], casino: ['casino'], sports: ['sports'], live: ['sports'] };
        var why = bs.length ? L('Your brands do not offer this product') : '';
        [].forEach.call(document.querySelectorAll('.opt[data-a=product]'), function (o) {
          var ok = !bs.length || (needs[o.value] || []).every(function (n) { return offer[n]; }), lab = o.closest('label');
          if (!lab) return; // the project's one product, ticked unseen
          o.disabled = !ok;
          if (!ok) o.checked = false;
          lab.classList.toggle('off', !ok);
          lab.title = ok ? '' : why;
        });
        // why products are crossed out, and one click to allow them
        var limit = bs.filter(function (b) { return b.products !== 'both'; });
        [].forEach.call(document.querySelectorAll('.pwhy'), function (n) { n.remove(); });
        if (limit.length) [].forEach.call(document.querySelectorAll('.ton'), function (cb) {
          var off = cb.closest('tr').querySelector('label.off .opt[data-a=product]');
          if (!off) return;
          var n = document.createElement('div'), go = document.createElement('button');
          n.className = 'pwhy';
          n.textContent = L('Crossed out because of «Brands» above: {0}.', limit.map(function (b) { return b.name + ' — ' + L(b.products === 'casino' ? 'Casino' : 'Sport'); }).join(', ')) + ' ';
          go.type = 'button';
          go.textContent = L('Switch to «Casino + sport»');
          go.onclick = function () {
            [].forEach.call(document.querySelectorAll('.brow'), function (r) { if (r.querySelector('.bname').value.trim()) r.querySelector('.bprod').value = 'both'; });
            fitProducts();
            totals();
          };
          n.appendChild(go);
          off.closest('.axis').appendChild(n);
        });
        [].forEach.call(document.querySelectorAll('.ton'), function (cb) { // keep one product ticked per type
          var row = cb.closest('tr'), opts = row.querySelectorAll('.opt[data-a=product]');
          if (opts.length && !row.querySelector('.opt[data-a=product]:checked')) {
            var first = [].filter.call(opts, function (o) { return !o.disabled; })[0];
            if (first) first.checked = true;
          }
        });
      }
      document.getElementById('brows').addEventListener('change', fitProducts);
      var asked = 0;
      function loadMarket() {
        var n = ++asked, m = mk.value;
        SPORTS.market();
        avail = AVAIL[m] || {};
        drawTypes(!AVAIL[m]);
        if (ed && !prefilled) { prefilled = true; prefillTypes(ed.spec); }
        if (AVAIL[m]) return;
        api('availability?market=' + m).then(function (a) { AVAIL[m] = a; if (n === asked) { avail = a; drawTypes(); } }).catch(fail);
      }
      function prefillTypes(sp, all) {
        Object.keys(sp.types || {}).forEach(function (t) {
          var cb = document.querySelector('.ton[data-t="' + t + '"]');
          if (!cb) return;
          var row = cb.closest('tr'), v = sp.types[t].variations || {};
          cb.checked = all ? sp.types[t].on : true;
          row.querySelector('.tcount').value = sp.types[t].count;
          [].forEach.call(row.querySelectorAll('.opt'), function (o) { if (v[o.dataset.a]) o.checked = v[o.dataset.a].indexOf(o.value) > -1; });
        });
        fitProducts();
        totals();
      }
      if (ed) {
        document.getElementById('jname').value = ed.name;
        document.getElementById('jcopy').value = ed.spec.copy || 'demo';
        document.getElementById('jrows').value = ed.spec.rows || 'swipe';
        document.getElementById('jdisc').value = ed.spec.disclosure || 'off';
        moreSum();
        document.getElementById('jh1').value = ed.spec.h1 || 'top';
        document.getElementById('jsample').value = ed.spec.sample_brands == null ? 0 : ed.spec.sample_brands;
        if (ed.spec.shots && ed.spec.shots.main) {
          var withUrl = function (s) { return { id: s.id, focus: s.focus || 'top', alt: s.alt || '', url: '/generator/api/shots/' + s.id + '?s=1' }; };
          SHOTS.main = withUrl(ed.spec.shots.main);
          SHOTS.more = (ed.spec.shots.more || []).map(withUrl);
          shotsDraw();
        }
        if (ed.spec.rank) {
          var rk = ed.spec.rank;
          if (rk.own) { document.getElementById('jkown0').value = rk.own[0]; document.getElementById('jkown1').value = rk.own[1]; }
          if (rk.pos) { document.getElementById('jkpos0').value = rk.pos[0]; document.getElementById('jkpos1').value = rk.pos[1]; }
          (rk.rivals || []).forEach(rankRow);
          rankCheck();
        }
        SLOTS.set(ed.spec.slots);
        if (ed.spec.reviews) {
          document.getElementById('jrmin').value = ed.spec.reviews.min;
          document.getElementById('jrmax').value = ed.spec.reviews.max;
          [].forEach.call(document.querySelectorAll('.jrstar'), function (i) { i.value = ed.spec.reviews.stars[i.dataset.s]; });
          reviewsSum();
        }
        mk.value = ed.market;
        if (ed.spec.langs && ed.spec.langs.list) {
          jml.checked = true;
          ed.spec.langs.list.forEach(function (x) { langRow(x.lang + '|' + x.market, x.lang === ed.spec.langs.default); });
          langSync();
        }
        var bl = (ed.spec.brands || []).map(function (b) { return typeof b === 'string' ? { name: b.charAt(0).toUpperCase() + b.slice(1) } : b; });
        document.getElementById('brows').innerHTML = '';
        (bl.length ? bl : [{}]).forEach(function (b) { document.getElementById('brows').appendChild(brandRow(b)); });
        Object.keys(ed.spec.colors || {}).forEach(function (c) {
          var cb = document.querySelector('.cauto[data-c="' + c + '"]');
          if (cb && ed.spec.colors[c]) { cb.checked = false; document.getElementById('c-' + c).value = ed.spec.colors[c]; cb.onchange(); }
        });
        document.getElementById('go').textContent = L('Save and rebuild');
      }
      var tagBox = document.createElement('div'); mk.parentNode.appendChild(tagBox);
      var jobTags = function () { // the tags of the languages this job would use
        var on = jml.checked ? [].map.call(jlrows.querySelectorAll('input,select'), function (i) { return i.value; }) : null;
        var list = [];
        cat.markets.forEach(function (m) { (m.tag_warn || []).forEach(function (w) {
          var used = on ? PAIRS.some(function (p) { return p[0] === w.lang + '|' + m.id && (on.indexOf(p[0]) > -1 || on.indexOf(p[1]) > -1); }) : m.id === mk.value && w.lang === m.default_locale;
          if (used) list.push(w);
        }); });
        tagBox.innerHTML = tagWarn(list);
      };
      form.addEventListener('change', function () { setTimeout(jobTags, 0); });
      mk.onchange = loadMarket;
      setTimeout(jobTags, 0);
      loadMarket();
      form.onsubmit = function (e) {
        e.preventDefault();
        var types = {}, err = document.getElementById('ferr');
        [].forEach.call(document.querySelectorAll('.ton:checked'), function (cb) {
          var t = cb.dataset.t, row = cb.closest('tr'), v = {};
          [].forEach.call(row.querySelectorAll('.opt:checked'), function (o) { (v[o.dataset.a] = v[o.dataset.a] || []).push(o.value); });
          types[t] = { count: +row.querySelector('.tcount').value || 0, variations: v };
        });
        var colors = {};
        [].forEach.call(document.querySelectorAll('.cauto'), function (cb) { if (!cb.checked) colors[cb.dataset.c] = document.getElementById('c-' + cb.dataset.c).value; });
        if (!totals()) { err.hidden = false; err.textContent = L('Tick at least one site type.'); return; }
        var brands = brandsValue();
        if (!brands.length) { err.hidden = false; err.textContent = L('Add at least one brand.'); document.querySelector('.bname').focus(); return; }
        if (!rankCheck()) { err.hidden = false; err.textContent = document.getElementById('jkmsg').textContent; return; }
        if (!SLOTS.check()) { err.hidden = false; err.textContent = SLOTS.message(); return; }
        var rv = reviewsValue();
        if (rv.min < 1 || rv.max > 60 || rv.min > rv.max) { err.hidden = false; err.textContent = L('Reviews per site: from 1 to 60, the first number not above the second.'); return; }
        if (reviewsSum() !== 100) { err.hidden = false; err.textContent = L('The shares of reviews by stars must add up to 100%.'); return; }
        var langs = langsValue();
        if (langs.on && langs.list.length < 2) { err.hidden = false; err.textContent = L('Add at least two languages, or turn multi-language sites off.'); return; }
        try { localStorage.setItem(bkey, JSON.stringify(brands)); } catch (e) {}
        document.getElementById('go').disabled = true;
        api(ed ? 'jobs/' + ed.id : 'jobs', { project_id: +pid, name: document.getElementById('jname').value, market: mk.value, types: types, colors: colors,
          brands: brands, copy: document.getElementById('jcopy').value, rows: document.getElementById('jrows').value, sample_brands: +document.getElementById('jsample').value || 0, disclosure: document.getElementById('jdisc').value, h1: document.getElementById('jh1').value, langs: langs, reviews: rv, shots: shotsValue(), rank: rankValue(), slots: SLOTS.value(), sports: SPORTS.value() }, ed ? 'PUT' : 'POST')
          .then(function (r) { location.hash = '#/j/' + r.id; })
          .catch(function (x) { err.hidden = false; err.textContent = L(x.message); document.getElementById('go').disabled = false; });
      };
    }).catch(fail);
  }

  /* ---------- job: gallery, differences, mobile checks */
  var PER_PAGE = 10, PAGE = {};
  var EDIT = true; // the job page always shows "Edit all" on each type and "Edit" on each site (hidden while building)
  var JOB_RUNNING = false; // the job page's job is building: the cards' «Rebuild» buttons wait
  var AGAIN = { text: false, tr: false }; // job page: «rewrite the sites that have AI text», «translate the translated sites again»
  var SITESDL = { open: false, off: {} }; // job page: the site download panel, and the sites left out
  var BRIEFS = { open: false, off: {} }; // job page: the AI briefs download panel, and the site types left out
  function saveScroll() { try { sessionStorage.setItem('scroll:' + location.hash, String(window.scrollY)); } catch (e) {} }
  var scrollTimer = null;
  window.addEventListener('scroll', function () { clearTimeout(scrollTimer); scrollTimer = setTimeout(saveScroll, 150); });
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  var restored = {};
  function restoreScroll() {
    if (restored[location.hash]) return;
    restored[location.hash] = true;
    var y = 0;
    try { y = +sessionStorage.getItem('scroll:' + location.hash) || 0; } catch (e) {}
    if (y) window.scrollTo(0, y);
  }

  /* the layout check (generator/layout.php): a chip, and the problems left in a list under it */
  var LAYOUT_KINDS = {out: 'Sticks out of its box', overflow: 'Text wider than its box', cut: 'Cut off', covered: 'Covered by another element', fixed: 'Fixed bar off the screen', hscroll: 'Scrolls sideways'};
  var LAYOUT_W = {p: 'phone', t: 'tablet', d: 'desktop'};
  function layoutChip(l) {
    if (!l) return '';
    var fixed = l.fixed && l.fixed.length ? '<span class="chip auto" title="' + esc(L('Rebuilt with another layout of: {0}', l.fixed.join(', '))) + '">' + L('auto-fixed: {0}', l.fixed.length) + '</span>' : '';
    if (l.error) return '<span class="chip" title="' + esc(L(l.error)) + '">' + L('Layout not checked') + '</span>';
    return (l.count ? '<span class="chip warn" title="' + esc(L('Checked on phone (375 px), tablet (768 px) and desktop (1280 px), one page of each layout.')) + '">' + (l.count > 1 ? L('Layout: {0} problems', l.count) : L('Layout: 1 problem')) + '</span>'
      : '<span class="chip ok" title="' + esc(L('Checked on phone (375 px), tablet (768 px) and desktop (1280 px), one page of each layout.')) + '">' + L('Layout OK') + '</span>') + fixed;
  }
  function layoutList(l) {
    if (!l || !l.count || !l.issues) return '';
    return '<details class="warn"><summary>' + (l.count > 1 ? L('Layout: {0} problems', l.count) : L('Layout: 1 problem')) + '</summary><ul>'
      + l.issues.map(function (i) {
        var where = (i.b ? '<b>' + esc(i.b) + '</b> · ' : '') + esc(i.el) + (i.t ? ' «' + esc(i.t.slice(0, 48)) + '»' : '');
        var at = i.w.map(function (w) { return L(LAYOUT_W[w] || w); }).join(', ') + ' · ' + esc(i.pages.slice(0, 2).join(', ')) + (i.pages.length > 2 ? ' ' + L('and {0} more', i.pages.length - 2) : '');
        return '<li>' + L(LAYOUT_KINDS[i.k] || i.k) + (i.px ? ' ' + L('by {0}', i.px + ' px') : '') + ': ' + where + ' <span class="muted">(' + at + ')</span></li>';
      }).join('') + (l.count > l.issues.length ? '<li>' + L('and {0} more', l.count - l.issues.length) + '</li>' : '')
      + '</ul><small class="muted">' + L('Not fixed automatically: another layout of the block did not help, or the problem is outside the blocks.') + '</small></details>';
  }
  function mobileChips(m) {
    if (!m) return '<span class="chip">' + L('Phone check pending') + '</span>';
    return '<span class="chip ' + (m.overflow ? 'bad' : 'ok') + '">' + (m.overflow ? L('Scrolls sideways on phones') : L('Fits phones')) + '</span>'
      + (m.cta == null ? '' : '<span class="chip ' + (m.cta > m.fold ? 'warn' : 'ok') + '">' + (m.cta > m.fold ? L('CTA below the fold ({0} px)', m.cta) : L('CTA on the first screen')) + '</span>');
  }
  /* a card = thumbnail (kept while the build is the same, so it does not reload) + body (redrawn when anything changes) */
  function drawCard(card, s) {
    var tkey = s.status + '|' + (s.v || '') + '|' + (s.thumb || ''), bkey = JSON.stringify([s.status, s.mobile, s.warnings.length, s.blocks, s.pages, s.preset, s.brand, s.edited, EDIT, s.seo, s.content, s.ai, JOB_RUNNING, s.checks && s.checks.layout]);
    if (card.dataset.t !== tkey) {
      card.dataset.t = tkey;
      var th = card.querySelector('.thumb') || card.appendChild(document.createElement('div'));
      th.className = 'thumb';
      th.innerHTML = s.status === 'built' && s.thumb
        ? '<img loading="lazy" decoding="async" alt="" src="' + esc(s.thumb) + '" data-live="' + esc(s.url + '?v=' + s.v) + '">'
        : s.status === 'built'
        ? '<iframe loading="lazy" tabindex="-1" aria-hidden="true" sandbox="allow-same-origin" src="' + s.url + '?v=' + esc(s.v) + '"></iframe>'
        : '<div class="st">' + (s.status === 'failed' ? L('Failed: {0}', esc(s.error)) : esc(L(s.status)) + '…') + '</div>';
      var im = th.querySelector('img');
      if (im) im.onerror = function () { th.innerHTML = '<iframe loading="lazy" tabindex="-1" aria-hidden="true" sandbox="allow-same-origin" src="' + im.dataset.live + '"></iframe>'; scaleThumb(card); };
      var fr = th.querySelector('iframe');
      if (fr) {
        fr.onload = function () {
          try {
            var st = fr.contentDocument.createElement('style');
            st.textContent = '[role=dialog][id^="age-"],#sx-devtoggle,#sx-skeltoggle,#sx-textedit{display:none!important}html{overflow:auto!important}';
            fr.contentDocument.head.appendChild(st);
          } catch (e) {}
        };
        scaleThumb(card);
      }
    }
    if (card.dataset.b === bkey) return;
    card.dataset.b = bkey;
    var body = card.querySelector('.body') || card.appendChild(document.createElement('div'));
    body.className = 'body';
    body.innerHTML = '<div class="row"><span class="name">' + esc(s.id) + '</span><span class="sp"></span>' + (s.brand ? '<span class="chip">' + esc(s.brand_name || s.brand) + '</span>' : '') + '</div>'
      + '<div class="chips">' + s.choice.map(function (c) { return '<span class="chip' + (c.auto ? ' auto' : '') + '" title="' + (c.auto ? L('picked by the generator') : L('from the job form')) + '">' + esc(optLabel(c.label)) + '</span>'; }).join('') + '<span class="chip auto">' + L('style: {0}', esc(s.preset)) + '</span>' + (s.edited ? '<span class="chip warn" title="' + L('This site has its own settings') + '">' + L('edited') + '</span>' : '') + (s.pages > 1 ? '<span class="chip auto">' + L('{0} pages', s.pages) + '</span>' : '') + '</div>'
      + (s.status === 'built' ? '<div class="chips">' + checkChips(s.checks) + mobileChips(s.mobile) + layoutChip(s.checks && s.checks.layout) + '</div>' + layoutList(s.checks && s.checks.layout) : '')
      + (s.blocks.length ? '<div>' + s.blocks.map(function (w) { return '<span class="wn" style="max-width:none">⚠ ' + L('Market rule overridden: {0}', esc(w)) + '</span>'; }).join('') + '</div>' : '')
      + (s.warnings.length ? '<details class="warn"><summary>' + (s.warnings.length > 1 ? L('{0} build notes', s.warnings.length) : L('1 build note')) + '</summary><ul>' + s.warnings.slice(0, 12).map(function (w) { return '<li>' + esc(w) + '</li>'; }).join('') + '</ul></details>' : '')
      + (s.status === 'built' ? seoCard(s) : '')
      + (s.status === 'built' ? '<div class="acts"><a class="btn primary" href="' + s.url + '" target="_blank" rel="noopener">' + L('Open site') + '</a>'
        + (JLANGS && s.langs ? s.langs.map(function (c) { return '<a class="btn" href="/generated/' + s.id + '/' + c + '/index.html" target="_blank" rel="noopener" title="' + esc(L('Open the {0} version', langName(c))) + '">' + esc(c.toUpperCase()) + '</a>'; }).join('') : '') + '<a class="btn" href="/generator/api/sites/' + s.id + '/download" download title="' + L('Download the site, ready to upload (.zip). Set its domain in «Download sites» at the top.') + '">' + L('Download') + ' ↓</a>' + (s.brief ? '<a class="btn" href="' + s.brief + '" download title="' + L('Download the AI brief for the whole site (.txt)') + '">' + L('AI brief') + ' ↓</a>' : '') + '<a class="btn" href="#/x/' + s.id + '" title="' + esc(L('Every text of the site: headings, intros, FAQ, buttons, brand texts, page titles')) + '">' + L('Texts in blocks') + '</a><a class="btn" href="#/t/' + s.id + '" title="' + esc(L('The main text of each page: HTML below all the sections')) + '">' + L('Main text') + '</a>' + (EDIT ? '<a class="btn" href="#/s/' + s.id + '">' + L('Edit blocks') + '</a>' : '') + (JOB_RUNNING ? '' : rebuildBtn(s)) + '</div>'
      : s.status === 'failed' && !JOB_RUNNING ? '<div class="acts">' + rebuildBtn(s) + '</div>' : '');
  }
  function rebuildBtn(s) { // one site again (api.php sites/<id>/rebuild); hidden while the job builds
    return '<button type="button" data-rebuild="' + esc(s.id) + '" title="' + esc(L('Build this site again: the same plan (seed, style, variations) with the current engine, brand data and settings.')) + '">' + L('Rebuild') + '</button>';
  }

  /* SEO review and AI text (generator/content.php): the SEO approves templates, then Vertex AI writes the approved sites' text */
  function seoState(s) { return s.seo && s.seo.status; }
  function seoPanel(j, d) {
    var built = d.sites.filter(function (s) { return s.status === 'built'; });
    var ok = built.filter(function (s) { return seoState(s) === 'approved'; }), changes = built.filter(function (s) { return seoState(s) === 'changes'; });
    var busy = built.filter(function (s) { return s.content && (s.content.state === 'queued' || s.content.state === 'writing'); });
    var done = built.filter(function (s) { return s.ai; }), errs = built.filter(function (s) { return s.content && s.content.state === 'error'; });
    var free = ok.filter(function (s) { return !(s.content && (s.content.state === 'queued' || s.content.state === 'writing')); });
    var again = free.filter(function (s) { return s.ai; }).length; // approved sites with AI text: written again only when ticked
    var todo = AGAIN.text ? free : free.filter(function (s) { return !s.ai; });
    var why = !ok.length ? L('Approve sites first: the AI writes the text of approved sites only.') : busy.length ? L('The AI is writing now.') : '';
    var langs = jobLangs(j), trBusy = built.filter(function (s) { return s.tr && (s.tr.state === 'queued' || s.tr.state === 'writing'); });
    var trFree = ok.filter(function (s) { return s.ai && !(s.content && (s.content.state === 'queued' || s.content.state === 'writing')) && !(s.tr && (s.tr.state === 'queued' || s.tr.state === 'writing')); });
    var trAgain = trFree.filter(function (s) { return s.langs && s.langs.length; }).length; // translated sites: translated anew only when ticked
    var trTodo = AGAIN.tr ? trFree : trFree.filter(function (s) { return !(s.langs && s.langs.length); });
    var trErr = built.filter(function (s) { return s.tr && s.tr.state === 'error'; });
    return '<section class="card seo" aria-labelledby="seoh"><div class="row"><h3 id="seoh" style="margin:0">' + L('SEO review and text') + '</h3><span class="sp"></span>'
      + (ok.length + changes.length < built.length ? '<button type="button" id="seoall">' + L('Approve all ({0})', built.length - ok.length - changes.length) + '</button>' : '')
      + (ok.length ? '<button type="button" id="seonone">' + L('Withdraw approvals') + '</button>' : '')
      + '<button type="button" class="primary" id="aiwrite"' + (todo.length && !busy.length ? '' : ' disabled') + (why ? ' title="' + esc(why) + '"' : '') + '>' + L('Write the text ({0})', todo.length) + '</button>'
      + (langs ? '<button type="button" class="primary" id="aitr"' + (trTodo.length && !busy.length && !trBusy.length ? '' : ' disabled') + ' title="' + esc(!done.length ? L('Write the text first: the AI translates the sites’ AI text.') : trBusy.length ? L('The AI is translating now.') : '') + '">' + L('Translate ({0})', trTodo.length) + '</button>' : '') + '</div>'
      + (again || langs && trAgain ? '<div class="row" style="justify-content:flex-end;gap:6px 18px;margin-top:6px;font-size:13px">'
        + (again ? '<label class="inl"><input type="checkbox" id="aiagain"' + (AGAIN.text ? ' checked' : '') + '> ' + L('Also rewrite the sites that have AI text ({0})', again) + '</label>' : '')
        + (langs && trAgain ? '<label class="inl"><input type="checkbox" id="tragain"' + (AGAIN.tr ? ' checked' : '') + '> ' + L('Also translate the translated sites again ({0})', trAgain) + '</label>' : '') + '</div>' : '')
      + (why && !busy.length ? '<p class="muted" style="margin:6px 0 0;font-size:13px">' + why + '</p>' : '')
      + '<p class="muted" style="margin:8px 0 0;font-size:14px">' + L('1. Look at each template and approve it, or mark it «Needs changes» with a note. 2. «Write the text»: Vertex AI rewrites the approved sites’ text from the project information and documents, then the sites are updated with it (the design stays).') + ' <a href="#/settings/vertex">' + L('Vertex AI connection') + '</a> · <a href="#/p/' + j.project_id + '">' + L('Project information') + '</a></p>'
      + factsNote(j)
      + '<div class="chips" style="margin-top:10px"><span class="chip ok">' + L('Approved: {0} of {1}', ok.length, built.length) + '</span>' + (changes.length ? '<span class="chip warn">' + L('Needs changes: {0}', changes.length) + '</span>' : '')
      + '<span class="chip">' + L('With AI text: {0}', done.length) + '</span>' + (errs.length ? '<span class="chip bad">' + L('Text failed: {0}', errs.length) + '</span>' : '') + '</div>'
      + (langs ? '<p class="muted" style="margin:8px 0 0;font-size:14px">' + L('3. «Translate»: the approved sites with AI text get their other languages ({0}), each under its market’s rules, and are updated with them. Run it again after new text: only new or changed text is translated.', langs.slice(1).map(function (x) { return langName(x.lang) + ' (' + x.market.toUpperCase() + ')'; }).join(', ')) + '</p>'
        + '<div class="chips" style="margin-top:6px"><span class="chip">' + L('Translated: {0}', built.filter(function (s) { return s.langs && s.langs.length; }).length) + '</span>' + (trErr.length ? '<span class="chip bad">' + L('Translation failed: {0}', trErr.length) + '</span>' : '') + '</div>' : '')
      + (trBusy.length ? '<div class="notice" role="status" style="margin-top:10px"><span class="spin" aria-hidden="true"></span><span><b>' + L('Translating: {0} sites left', trBusy.length) + '.</b> ' + L('Each site is updated with its languages when its translation is done; you can leave this page.') + '</span></div>' : '')
      + (busy.length ? '<div class="notice" role="status" style="margin-top:10px"><span class="spin" aria-hidden="true"></span><span><b>' + L('Writing the text: {0} sites left', busy.length) + '.</b> ' + L('About half a minute per page. Then each site is updated with its new text (pages written again, new preview; the design stays); you can leave this page.') + '</span></div>' : '')
      + '</section>';
  }
  function factLabel(f) { return L(f.label, f.param); }
  function factsNote(j) {
    var left = j.facts_left || {}, names = Object.keys(left);
    if (!names.length) return '<p style="margin:10px 0 0;font-size:14px"><span class="chip ok">' + L('Brand facts confirmed') + '</span> <a href="#/p/' + j.project_id + '/edit">' + L('Master review') + '</a></p>';
    return '<div class="note" style="margin-top:10px"><b>' + L('The sites still show example brand data.') + '</b> '
      + names.map(function (n) { return esc(n) + ': ' + left[n].slice(0, 6).map(function (f) { return esc(factLabel(f)); }).join(', ') + (left[n].length > 6 ? L(' and {0} more', left[n].length - 6) : ''); }).join('; ')
      + '. ' + L('Confirm the real facts before approving, so no made-up licence number or date goes live.') + ' <a class="btn" style="padding:4px 10px;font-size:13px" href="#/p/' + j.project_id + '/edit">' + L('Master review') + '</a></div>';
  }

  /* Brand facts: the real licence, start year, payout times, app details and tagline of the job's brands */
  function brandFacts(id) {
    Promise.all([api('jobs/' + id), api('jobs/' + id + '/brands')]).then(function (r) {
      var j = r[0].job, brands = r[1].brands;
      main.innerHTML = '<p><a href="#/j/' + id + '">← ' + esc(j.name) + '</a></p><h2>' + L('Master review') + '</h2>'
        + '<p class="muted" style="max-width:860px">' + L('A new brand starts with example data so the templates look real: licence number, start year, payout times, app details. Enter the real facts here; the sites are rebuilt with them. A field left empty keeps the example data (marked «example»); «Hide» removes the fact from the pages where they can do without it.') + '</p>'
        + (brands.length ? brands.map(function (b) {
          return '<form class="card mform bfacts" data-b="' + esc(b.id) + '"><div class="row"><h3 style="margin:0">' + esc(b.name) + '</h3><span class="sp"></span>'
            + '<button type="button" class="bf-fill">' + L('Fill from the project') + '</button></div>'
            + '<p class="muted bf-msg" style="margin:6px 0 12px;font-size:13px">' + L('«Fill from the project»: Vertex AI reads the project information and documents and fills in only what they state, with the quoted words. Check the values, then save.') + '</p>'
            + '<div class="bfgrid">' + b.fields.map(function (f) {
              var hidden = f.confirmed && f.value === '' && f.hide;
              return '<div class="field" data-k="' + f.key + '"><label class="lbl" for="bf-' + esc(b.id) + '-' + f.key + '">' + esc(factLabel(f)) + '</label>'
                + '<input type="text" id="bf-' + esc(b.id) + '-' + f.key + '" data-kind="' + f.kind + '" value="' + esc(f.value) + '" placeholder="' + esc(f.example) + '"' + (hidden ? ' disabled' : '') + '>'
                + '<span class="bfstate">' + (f.project ? '<span class="chip ok">' + L('from the project') + '</span>' : f.confirmed ? (hidden ? '<span class="chip">' + L('hidden') + '</span>' : '<span class="chip ok">' + L('confirmed') + '</span>') : f.example !== '' ? '<span class="chip warn">' + L('example') + '</span>' : '<span class="chip auto">' + L('not shown') + '</span>')
                + (f.example !== '' && !f.confirmed ? ' <button type="button" class="linkish bf-keep">' + L('keep the example') + '</button>' : '')
                + (f.hide ? ' <label class="inl"><input type="checkbox" class="bf-hide"' + (hidden ? ' checked' : '') + '> ' + L('Hide') + '</label>' : '') + '</span><small class="bfq muted"></small></div>';
            }).join('') + '</div>'
            + '<div class="row"><button class="primary" type="submit">' + L('Save and update the sites') + '</button><span class="bf-err err"></span></div></form>';
        }).join('') : '<p class="muted">' + L('This job has no brands of its own.') + '</p>');
      [].forEach.call(main.querySelectorAll('.bfacts'), function (form) {
        var bid = form.dataset.b, msg = form.querySelector('.bf-msg'), err = form.querySelector('.bf-err');
        [].forEach.call(form.querySelectorAll('.bf-hide'), function (c) {
          c.onchange = function () { var inp = c.closest('.field').querySelector('input[type=text]'); inp.disabled = c.checked; if (c.checked) inp.value = ''; };
        });
        [].forEach.call(form.querySelectorAll('.bf-keep'), function (k) {
          k.onclick = function () { var inp = k.closest('.field').querySelector('input[type=text]'); inp.value = inp.placeholder; inp.focus(); };
        });
        form.querySelector('.bf-fill').onclick = function () {
          var btn = this;
          btn.disabled = true;
          msg.className = 'muted bf-msg';
          msg.textContent = L('Reading the project…');
          api('jobs/' + id + '/brands/' + encodeURIComponent(bid) + '/fill', {}, 'POST').then(function (x) {
            btn.disabled = false;
            var keys = Object.keys(x.facts || {});
            keys.forEach(function (k) {
              var fld = form.querySelector('[data-k="' + k + '"]');
              if (!fld) return;
              var inp = fld.querySelector('input[type=text]');
              inp.value = x.facts[k].value;
              inp.disabled = false;
              fld.querySelector('.bfq').textContent = L('From the project: «{0}»', x.facts[k].quote);
              fld.classList.add('bffound');
            });
            msg.className = keys.length ? 'ok bf-msg' : 'muted bf-msg';
            msg.textContent = keys.length ? L('{0} facts found in the project. Check them and save.', keys.length) : L('The project information and documents do not state any of these facts. Add them there, or type them here.');
          }).catch(function (e) { btn.disabled = false; msg.className = 'err bf-msg'; msg.textContent = L(e.message || String(e)); });
        };
        form.onsubmit = function (e) {
          e.preventDefault();
          var facts = {};
          [].forEach.call(form.querySelectorAll('.field[data-k]'), function (fld) {
            var inp = fld.querySelector('input[type=text]'), hide = fld.querySelector('.bf-hide');
            if (hide && hide.checked) facts[fld.dataset.k] = '';
            else if (inp.value.trim() !== '') facts[fld.dataset.k] = inp.value.trim();
          });
          err.textContent = '';
          api('jobs/' + id + '/brands/' + encodeURIComponent(bid), { facts: facts }, 'PUT').then(function () { location.hash = '#/j/' + id; })
            .catch(function (x) { err.textContent = L(x.message || String(x)); });
        };
      });
    }).catch(fail);
  }

  // pages' SEO title, description, H1 and main text from a CSV file (generator/pagecsv.php)
  function csvPanel(j, d) {
    var h1Text = j.spec && j.spec.h1 === 'text';
    return '<section class="card" aria-labelledby="csvh"><div class="row"><h3 id="csvh" style="margin:0">' + L('Pages from a CSV file') + '</h3><span class="sp"></span>'
      + '<a class="btn" href="/generator/api/jobs/' + j.id + '/csv" download>' + L('Download template') + '</a> '
      + '<label class="btn" for="csvfile" style="cursor:pointer">' + L('Upload CSV') + '</label><input type="file" id="csvfile" accept=".csv,text/csv,text/plain" hidden></div>'
      + '<p class="muted" style="margin:8px 0 0;font-size:14px">' + L('One row per page. Columns: site name, domain, language, slug, SEO title, SEO description, H1, content (HTML). Site name (e.g. {0}), domain and slug («home» or «/» for the home page) are required; language only on multi-language jobs (empty: the main language). An empty cell leaves that value as it is. A header row is optional.', esc((d.sites[0] || {}).id || '')) + '</p>'
      + (h1Text ? '<p class="muted" style="margin:6px 0 0;font-size:14px">' + L('This job takes the page’s H1 from the main text: leave the H1 column empty and write the H1 in the content as <h1>.') + '</p>' : '')
      + '<p class="muted" style="margin:6px 0 0;font-size:14px">' + L('The template lists every page of the job’s sites with their site, domain and slug filled in (and what a CSV or the text editor set before): fill in what you want to change.') + '</p>'
      + '<p class="muted" style="margin:6px 0 0;font-size:14px">' + L('The file is checked whole first: if a row has a mistake, nothing is saved. The sites it changes are then rebuilt (design and other texts stay).') + '</p>'
      + '<div id="csvout" style="margin-top:8px"></div></section>';
  }
  function csvWire(id) {
    var f = document.getElementById('csvfile'), out = document.getElementById('csvout');
    if (!f) return;
    f.onchange = function () {
      var file = f.files[0];
      f.value = '';
      if (!file) return;
      out.innerHTML = '<p class="notice" role="status"><span class="spin" aria-hidden="true"></span><span>' + L('Checking {0}…', esc(file.name)) + '</span></p>';
      file.arrayBuffer().then(function (buf) {
        var text;
        try { text = new TextDecoder('utf-8', { fatal: true }).decode(buf); } catch (e) { text = new TextDecoder('windows-1251').decode(buf); } // Excel on Russian Windows
        return fetch('/generator/api/jobs/' + id + '/csv', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csv: text }) })
          .then(function (r) { return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error(L('Server error ({0}): {1}', r.status, t.replace(/<[^>]+>/g, ' ').trim().slice(0, 300))); } }); });
      }).then(function (r) {
        var msg = function (e) { return L.apply(null, [e[1]].concat(e[2] || [])); };
        if (r.errors) {
          out.innerHTML = '<div class="err" role="alert"><b>' + L('Nothing was saved: fix these rows and upload the file again.') + '</b><ul style="margin:6px 0 0;padding-left:20px">'
            + r.errors.slice(0, 50).map(function (e) { return '<li>' + (e[0] ? L('Line {0}', e[0]) + ': ' : '') + esc(msg(e)) + '</li>'; }).join('')
            + (r.errors.length > 50 ? '<li>' + L('…and {0} more.', r.errors.length - 50) + '</li>' : '') + '</ul></div>';
          return;
        }
        if (r.error) throw new Error(r.error);
        out.innerHTML = '<p class="ok" role="status">' + (r.sites.length ? L('Saved {0} rows for {1} sites. The sites are being rebuilt.', r.rows, r.sites.length) : L('The file has nothing new: no site changed.')) + '</p>'
          + (r.images && r.images.length ? '<div class="warn"><b>' + L('Some pictures could not be downloaded; they are left out:') + '</b><ul style="margin:6px 0 0;padding-left:20px">'
            + r.images.map(function (e) { return '<li>' + L('Line {0}', e[0]) + ': ' + esc(L(e[1])) + '</li>'; }).join('') + '</ul></div>' : '');
        if (r.sites.length) setTimeout(function () { job(id); }, 1500);
      }).catch(function (x) { out.innerHTML = '<p class="err" role="alert">' + esc(L(x.message || String(x))) + '</p>'; });
    };
  }

  function seoWire(id, d, jerr) {
    var all = document.getElementById('seoall'), none = document.getElementById('seonone'), w = document.getElementById('aiwrite'), tw = document.getElementById('aitr');
    var ag = document.getElementById('aiagain'), tg = document.getElementById('tragain');
    if (ag) ag.onchange = function () { AGAIN.text = ag.checked; job(id); };
    if (tg) tg.onchange = function () { AGAIN.tr = tg.checked; job(id); };
    if (tw) tw.onclick = function () { tw.disabled = true; tw.textContent = L('Starting…'); api('jobs/' + id + '/translate', { again: AGAIN.tr }, 'POST').then(function () { job(id); }).catch(function (x) { tw.disabled = false; jerr(x); }); };
    if (all) all.onclick = function () { all.disabled = true; api('jobs/' + id + '/seo', { status: 'approved' }, 'POST').then(function () { job(id); }).catch(jerr); };
    if (none) none.onclick = function () { if (confirm(L('Withdraw the SEO approval of every site in this job?'))) api('jobs/' + id + '/seo', { status: null }, 'POST').then(function () { job(id); }).catch(jerr); };
    if (w) w.onclick = function () {
      w.disabled = true; w.textContent = L('Starting…'); api('jobs/' + id + '/content', { again: AGAIN.text }, 'POST').then(function () { job(id); }).catch(function (x) { w.disabled = false; jerr(x); }); };
    var box = document.getElementById('sites');
    if (box.dataset.seo) return;
    box.dataset.seo = '1'; // one listener for every card's buttons
    box.addEventListener('click', function (e) {
      var rb = e.target.closest('[data-rebuild]');
      if (rb) {
        rb.disabled = true; rb.textContent = L('Starting…');
        api('sites/' + rb.dataset.rebuild + '/rebuild', null, 'POST').then(function () { job(location.hash.split('/')[2]); })
          .catch(function (x) { rb.disabled = false; rb.textContent = L('Rebuild'); alert(L(x.message || String(x))); });
        return;
      }
      var b = e.target.closest('[data-seo],[data-aiw],[data-aiun],[data-trw]');
      if (!b) return;
      var sid = b.dataset.seo || b.dataset.aiw || b.dataset.aiun || b.dataset.trw, jid = location.hash.split('/')[2], done = function () { job(jid); }, err = function (x) { alert(L(x.message || String(x))); };
      if (b.dataset.seo) {
        var v = b.dataset.v;
        if (v === 'changes') {
          var note = prompt(L('What should change in this template? (the note stays on the card)'), b.dataset.note || '');
          if (note === null) return;
          api('sites/' + sid + '/seo', { status: 'changes', note: note }, 'PUT').then(done).catch(err);
        } else api('sites/' + sid + '/seo', { status: v || null }, 'PUT').then(done).catch(err);
      } else if (b.dataset.trw) {
        b.disabled = true;
        api('jobs/' + jid + '/translate', { sites: [sid] }, 'POST').then(done).catch(function (x) { b.disabled = false; err(x); });
      } else if (b.dataset.aiw) {
        b.disabled = true;
        api('jobs/' + jid + '/content', { sites: [sid] }, 'POST').then(done).catch(function (x) { b.disabled = false; err(x); });
      } else if (confirm(L('Put the template’s text back on this site? The AI text is removed and the site is rebuilt.'))) {
        api('sites/' + sid + '/ai', null, 'DELETE').then(done).catch(err);
      }
    });
  }
  function seoCard(s) {
    var st = seoState(s), c = s.content || {}, note = s.seo && s.seo.note;
    var chips = (st === 'approved' ? '<span class="chip ok">' + L('Approved by SEO') + '</span>' : st === 'changes' ? '<span class="chip warn" title="' + esc(note || '') + '">' + L('Needs changes') + '</span>' : '<span class="chip auto">' + L('Not reviewed') + '</span>')
      + (c.state === 'queued' ? '<span class="chip auto">' + L('Text queued') + '</span>' : c.state === 'writing' ? '<span class="chip warn">' + L('AI is writing…') + '</span>'
        : c.state === 'error' ? '<span class="chip bad" title="' + esc(c.error || '') + '">' + L('Text failed') + '</span>' : s.ai ? '<span class="chip ok" title="' + esc(L('{0} texts rewritten, {1} below sections · {2}', c.fields || 0, c.after || 0, c.model || '') + (c.figures ? ' · ' + L('{0} left as the template: figures not in the brand data', c.figures) : '')) + '">' + L('AI text') + '</span>' : '');
    var busy = c.state === 'queued' || c.state === 'writing', tr = s.tr || {}, trBusy = tr.state === 'queued' || tr.state === 'writing';
    if (JLANGS) chips += tr.state === 'queued' ? '<span class="chip auto">' + L('Translation queued') + '</span>' : tr.state === 'writing' ? '<span class="chip warn">' + L('AI is translating…') + '</span>'
      : tr.state === 'error' ? '<span class="chip bad" title="' + esc(tr.error || '') + '">' + L('Translation failed') + '</span>'
      : s.langs && s.langs.length ? '<span class="chip ok" title="' + esc((tr.left ? L('{0} texts left in the main language: their figures came back changed', tr.left) + ' · ' : '') + (tr.model || '')) + '">' + L('Translated: {0}', s.langs.map(function (x) { return x.toUpperCase(); }).join(', ')) + '</span>' : '';
    return '<div class="seorow"><div class="chips">' + chips + '</div>'
      + (st === 'changes' && note ? '<p class="seonote">' + esc(note) + '</p>' : '')
      + (c.state === 'error' ? '<p class="seonote err">' + esc(c.error || '') + '</p>' : '')
      + (JLANGS && tr.state === 'error' ? '<p class="seonote err">' + esc(tr.error || '') + '</p>' : '')
      + '<div class="acts">' + (st !== 'approved' ? '<button type="button" data-seo="' + s.id + '" data-v="approved">' + L('Approve') + '</button>' : '<button type="button" data-seo="' + s.id + '" data-v="">' + L('Withdraw approval') + '</button>')
      + '<button type="button" data-seo="' + s.id + '" data-v="changes" data-note="' + esc(note || '') + '">' + L('Needs changes') + '</button>'
      + (st === 'approved' && !busy ? '<button type="button" data-aiw="' + s.id + '">' + (s.ai ? L('Write again') : L('Write the text')) + '</button>' : '')
      + (s.ai && !busy ? '<button type="button" data-aiun="' + s.id + '">' + L('Template text back') + '</button>' : '')
      + (JLANGS && st === 'approved' && s.ai && !busy && !trBusy ? '<button type="button" data-trw="' + s.id + '">' + L('Translate') + '</button>' : '') + '</div></div>';
  }

  function taskModels() { var o = {}; [].forEach.call(document.querySelectorAll('.v-tm'), function (i) { o[i.dataset.k] = i.value.trim(); }); return o; }
  function priceModels(v) { // the chosen model, the suggestions and every model with requests, once each
    var out = [];
    [v.model].concat(Object.keys(v.task_models || {}).map(function (k) { return v.task_models[k]; }), v.models, v.used_models, Object.keys(v.prices)).forEach(function (m) { if (m && out.indexOf(m) < 0) out.push(m); });
    return out;
  }

  /* Vertex AI connection: an API key (Vertex Express, Gemini) or a service account (any region, Gemini and Claude) */
  function vertexPage() {
    api('vertex').then(function (v) {
      main.innerHTML = settingsTabs('vertex') + '<h3>Vertex AI</h3><p class="muted" style="max-width:860px">' + L('The model that writes the sites’ text after the SEO review. Connect with an API key (Vertex Express: Gemini models, small quotas) or a service account key (your Google Cloud project’s quotas; also Claude models). Keys are stored on the server and never shown again.') + '</p>'
        + '<form id="vf" class="card mform" style="max-width:760px">'
        + '<div class="field"><span class="lbl">' + L('Connect with') + '</span><label class="inl"><input type="radio" name="vmode" value="key"' + (v.mode !== 'sa' ? ' checked' : '') + '> ' + L('API key (Vertex Express)') + '</label><label class="inl"><input type="radio" name="vmode" value="sa"' + (v.mode === 'sa' ? ' checked' : '') + '> ' + L('Service account (JSON key)') + '</label></div>'
        + '<div id="v-key"><div class="field"><label class="lbl" for="v-api">' + L('API key') + '</label><span class="muted" style="font-size:13px">' + (v.api_key_set ? L('Saved (ends in {0}). Leave empty to keep it.', esc(v.api_key_end)) : L('Google Cloud console → Vertex AI → API keys (Express mode).')) + '</span><input type="password" id="v-api" autocomplete="off" placeholder="' + (v.api_key_set ? '••••••••' + esc(v.api_key_end) : 'AQ.…') + '">'
        + (v.api_key_set ? '<label class="inl"><input type="checkbox" id="v-clearkey"> ' + L('Remove the saved key') + '</label>' : '') + '</div></div>'
        + '<div id="v-sa"><div class="field"><label class="lbl" for="v-json">' + L('Service account key (JSON)') + '</label><span class="muted" style="font-size:13px">' + (v.sa_set ? L('Saved: {0}. Leave empty to keep it.', esc(v.sa_email)) : L('IAM → Service accounts → Keys → Add key → JSON. The account needs the «Vertex AI User» role.')) + '</span>'
        + '<textarea id="v-json" rows="5" placeholder="{ &quot;type&quot;: &quot;service_account&quot;, … }"></textarea><label class="btn" style="justify-self:start" for="v-file">' + L('Choose the .json file') + '</label><input type="file" id="v-file" accept=".json,application/json" hidden>'
        + (v.sa_set ? '<label class="inl"><input type="checkbox" id="v-clearsa"> ' + L('Remove the saved key') + '</label>' : '') + '</div>'
        + '<div class="field"><label class="lbl" for="v-proj">' + L('Project ID') + '</label><span class="muted" style="font-size:13px">' + L('Taken from the key when empty.') + '</span><input type="text" id="v-proj" value="' + esc(v.project_id) + '"></div>'
        + '<div class="field"><label class="lbl" for="v-loc">' + L('Region') + '</label><span class="muted" style="font-size:13px">' + L('e.g. us-central1, europe-west4, or global.') + '</span><input type="text" id="v-loc" value="' + esc(v.location) + '"></div>'
        + '<div class="field"><label class="lbl" for="v-cloc">' + L('Region for Claude models') + '</label><span class="muted" style="font-size:13px">' + L('Only if Claude runs in another region (e.g. us-east5). Empty = the region above.') + '</span><input type="text" id="v-cloc" value="' + esc(v.claude_location) + '"></div></div>'
        + '<div class="field"><label class="lbl" for="v-model">' + L('Model') + '</label><span class="muted" style="font-size:13px">' + L('A Gemini model id, or a Claude model id (service account only). Pick one or type another.') + '</span><input type="text" id="v-model" list="v-models" value="' + esc(v.model) + '"><datalist id="v-models">' + priceModels(v).map(function (m) { return '<option value="' + esc(m) + '">'; }).join('') + '</datalist></div>'
        + '<fieldset class="field" style="border:0;padding:0;margin:0"><legend class="lbl">' + L('Model per task') + '</legend><span class="muted" style="font-size:13px">' + L('Leave empty to use the main model. Type any Gemini model id from your Google Cloud account (Claude: service account only); it is added to the list and to the price table.') + '</span>'
        + '<div style="display:grid;grid-template-columns:minmax(160px,auto) 1fr;gap:6px 12px;align-items:center;margin-top:6px">'
        + Object.keys(v.tasks).map(function (k) { return '<label for="v-tm-' + k + '">' + L(v.tasks[k]) + '</label><input type="text" id="v-tm-' + k + '" class="v-tm" data-k="' + k + '" list="v-models" value="' + esc(v.task_models[k] || '') + '" placeholder="' + esc(v.model) + '">'; }).join('')
        + '</div></fieldset>'
        + '<div class="row"><button class="primary" type="submit">' + L('Save') + '</button><button type="button" id="v-test"' + (v.ready ? '' : ' disabled') + '>' + L('Test the connection') + '</button><span id="v-msg" role="status"></span></div></form>'
        + '<form id="vl" class="card mform" style="max-width:760px;margin-top:18px"><h3 style="margin-top:0">' + L('Limits') + '</h3>'
        + '<p class="muted" style="margin-top:0;font-size:14px">' + L('How the text step sends requests to Vertex AI. Lower them if Google answers «too many requests» (an API key has small quotas); raise them for a service account with larger quotas.') + '</p>'
        + '<div class="vlgrid">' + [['rpm', 'Requests per minute'], ['concurrency', 'Max parallel requests'], ['batch', 'Batch size (sites)'], ['delay_ms', 'Delay between requests (ms)'],
          ['retries', 'Max retries'], ['backoff_ms', 'Base retry delay (ms)'], ['jitter_ms', 'Random retry spread (ms)']].map(function (f) {
          return '<label class="field"><span class="lbl">' + L(f[1]) + '</span><input type="number" min="0" step="1" id="vl-' + f[0] + '" value="' + v.limits[f[0]] + '" placeholder="' + v.limits_default[f[0]] + '"></label>';
        }).join('')
        + '<label class="inl" style="align-self:end;margin-bottom:12px"><input type="checkbox" id="vl-retry_after"' + (v.limits.retry_after ? ' checked' : '') + '> ' + L('Honour the Retry-After header') + '</label></div>'
        + '<h4 style="margin:14px 0 4px">' + L('Answer length') + '</h4><p class="muted" style="margin:0 0 8px;font-size:13px">' + L('The most tokens one answer may have, per task (1 024–65 536). Thinking models spend part of it on thinking. If an answer is «cut off at the limit», raise the one the error names; a higher limit costs only what is used.') + '</p>'
        + '<div class="vlgrid">' + VTOKENS.map(function (f) {
          return '<label class="field"><span class="lbl">' + L(f[1]) + '</span><input type="number" min="1024" max="65536" step="1024" id="vl-' + f[0] + '" value="' + v.limits[f[0]] + '" placeholder="' + v.limits_default[f[0]] + '"></label>';
        }).join('') + '</div>'
        + '<div class="row"><button class="primary" type="submit">' + L('Save') + '</button><span id="vl-msg" role="status"></span></div></form>'
        + '<form id="vp" class="card mform" style="max-width:760px;margin-top:18px"><h3 style="margin-top:0">' + L('Prices') + '</h3>'
        + '<p class="muted" style="margin-top:0;font-size:14px">' + L('USD per 1 million tokens, from the Vertex AI price list of your Google Cloud account. Cached input is the part of a request the model read from its cache (a repeated start, such as the AI assistant\u2019s instructions); left empty, it costs a tenth of the input price. A request\u2019s cost is worked out when it is made; requests made before a price was set get it when you save.') + '</p>'
        + usageLine(v.usage, true)
        + '<table class="utable"><thead><tr><th>' + L('Model') + '</th><th>' + L('Input, $ / 1M') + '</th><th>' + L('Cached input, $ / 1M') + '</th><th>' + L('Output, $ / 1M') + '</th></tr></thead><tbody>'
        + priceModels(v).map(function (m) {
          var p = v.prices[m] || {};
          return '<tr data-m="' + esc(m) + '"><td><code>' + esc(m) + '</code>' + (v.used_models.indexOf(m) < 0 ? '' : ' <span class="chip auto">' + L('used') + '</span>') + '</td>'
            + '<td><input type="number" step="any" min="0" class="p-in" value="' + (p.in != null ? p.in : '') + '" style="width:110px"></td>'
            + '<td><input type="number" step="any" min="0" class="p-c" value="' + (p.cached != null ? p.cached : '') + '" placeholder="' + (p.in != null ? +(p.in / 10).toFixed(4) : '') + '" style="width:110px"></td><td><input type="number" step="any" min="0" class="p-out" value="' + (p.out != null ? p.out : '') + '" style="width:110px"></td></tr>';
        }).join('') + '</tbody></table>'
        + '<div class="row" style="margin-top:10px"><button class="primary" type="submit">' + L('Save prices') + '</button><span id="vp-msg" role="status"></span></div></form>';
      var show = function () { var sa = document.querySelector('input[name="vmode"]:checked').value === 'sa'; document.getElementById('v-sa').hidden = !sa; document.getElementById('v-key').hidden = sa; };
      [].forEach.call(document.querySelectorAll('input[name="vmode"]'), function (r) { r.onchange = show; });
      show();
      var msg = document.getElementById('v-msg'), say = function (t, cls) { msg.className = cls || ''; msg.textContent = t; };
      document.getElementById('v-file').onchange = function () {
        var f = this.files[0];
        if (!f) return;
        var r = new FileReader();
        r.onload = function () { document.getElementById('v-json').value = String(r.result); };
        r.readAsText(f);
      };
      document.getElementById('vf').onsubmit = function (e) {
        e.preventDefault();
        var g = function (i) { var el = document.getElementById(i); return el ? el.value : ''; }, c = function (i) { var el = document.getElementById(i); return !!(el && el.checked); };
        api('vertex', { mode: document.querySelector('input[name="vmode"]:checked').value, api_key: g('v-api'), sa_json: g('v-json'), clear_key: c('v-clearkey'), clear_sa: c('v-clearsa'),
          project_id: g('v-proj'), location: g('v-loc'), claude_location: g('v-cloc'), model: g('v-model'), task_models: taskModels() }, 'PUT')
          .then(function () { vertexPage(); setTimeout(function () { var m = document.getElementById('v-msg'); if (m) { m.className = 'ok'; m.textContent = L('Saved.'); } }, 300); })
          .catch(function (x) { say(L(x.message || String(x)), 'err'); });
      };
      document.getElementById('vl').onsubmit = function (e) {
        e.preventDefault();
        var body = { retry_after: document.getElementById('vl-retry_after').checked };
        ['rpm', 'concurrency', 'batch', 'delay_ms', 'retries', 'backoff_ms', 'jitter_ms'].concat(VTOKENS.map(function (f) { return f[0]; })).forEach(function (k) { var x = document.getElementById('vl-' + k).value; body[k] = x === '' ? v.limits_default[k] : +x; });
        api('vertex/limits', body, 'PUT').then(function () { vertexPage(); setTimeout(function () { var m = document.getElementById('vl-msg'); if (m) { m.className = 'ok'; m.textContent = L('Saved.'); } }, 300); })
          .catch(function (x) { var m = document.getElementById('vl-msg'); m.className = 'err'; m.textContent = L(x.message || String(x)); });
      };
      document.getElementById('vp').onsubmit = function (e) {
        e.preventDefault();
        var prices = {};
        [].forEach.call(document.querySelectorAll('#vp tr[data-m]'), function (tr) {
          var i = tr.querySelector('.p-in').value, o = tr.querySelector('.p-out').value, c = tr.querySelector('.p-c').value;
          if (i !== '' || o !== '') prices[tr.dataset.m] = { in: i === '' ? null : +i, out: o === '' ? null : +o, cached: c === '' ? null : +c };
        });
        api('vertex/prices', { prices: prices }, 'PUT').then(function () { vertexPage(); setTimeout(function () { var m = document.getElementById('vp-msg'); if (m) { m.className = 'ok'; m.textContent = L('Saved.'); } }, 300); })
          .catch(function (x) { var m = document.getElementById('vp-msg'); m.className = 'err'; m.textContent = L(x.message || String(x)); });
      };
      document.getElementById('v-test').onclick = function () {
        say(L('Testing…'), 'muted');
        api('vertex/test', {}, 'POST').then(function (r) {
          if (r.ok) say(L('Connected: {0} answered in {1} ms.', r.model, r.ms), 'ok'); else say(r.error, 'err');
        }).catch(function (x) { say(L(x.message || String(x)), 'err'); });
      };
    }).catch(fail);
  }

  /* Vertex AI cost (generator/vertex.php ai_usage): USD with enough decimals for small amounts, and a summary line */
  function usd(n) { n = +n || 0; return '$' + (n === 0 ? '0' : n < 0.01 ? n.toFixed(4) : n < 1 ? n.toFixed(3) : n.toFixed(2)); }
  function num(n) { return (+n || 0).toLocaleString(); }
  var KIND = { language: 'languages', text: 'site text', facts: 'brand facts', colors: 'brand colours', test: 'connection test', assist: 'AI assistant' };
  function usageLine(u, withKinds) {
    if (!u || !u.calls) return '';
    var kinds = withKinds && u.by_kind.length > 1 ? ' (' + u.by_kind.map(function (k) { return L(KIND[k.k] || k.k) + ' ' + usd(k.cost); }).join(', ') + ')' : '';
    return '<p class="usage"><b>Vertex AI: ' + usd(u.cost) + '</b>' + kinds + ' · ' + L('{0} requests', num(u.calls)) + ' · ' + L('{0} tokens in, {1} out', num(u.input), num(u.output))
      + (u.unpriced ? ' · <span class="warnx">' + L('{0} requests without a price ({1}):', num(u.unpriced), esc(u.unpriced_models.join(', '))) + ' <a href="#/settings/vertex">' + L('set the price') + '</a></span>' : '') + '</p>';
  }

  function checkChips(c) {
    if (!c) return '';
    var one = function (v, name, min) {
      if (min === null || min === undefined) return '';
      if (v === 'pending') return '<span class="chip" title="' + L('Screenshots are compared once every site of the job is built') + '">' + L('{0}: checked after the build', name) + '</span>';
      if (!v) return '<span class="chip" title="' + L('No other site of this type to compare with') + '">' + L('{0}: nothing to compare', name) + '</span>';
      return '<span class="chip ' + (v.ok ? 'ok' : 'bad') + '" title="' + L('Most similar: {0} · threshold {1}%', esc(v.site), min) + '">' + name + ' ' + v.min + '%' + (v.ok ? '' : L(' · under {0}%', min)) + '</span>';
    };
    return one(c.code, L('Code'), c.thresholds.code) + one(c.visual, L('Visual'), c.thresholds.visual)
      + (c.attempts > 1 ? '<span class="chip auto" title="' + L('Re-planned and rebuilt to meet the thresholds') + '">' + L('rebuilt {0}×', c.attempts - 1) + '</span>' : '');
  }

  /* ---------- job: gallery, differences, mobile checks */
  /* The AI briefs download: one zip of the chosen site types' briefs (all by default), a folder per type when several */
  function briefPanel(j, d) {
    var counts = {};
    d.sites.forEach(function (s) { if (s.status === 'built') counts[s.type] = (counts[s.type] || 0) + 1; });
    var types = Object.keys(counts);
    return '<div id="bpanel" class="bpanel" role="group" aria-label="' + L('AI briefs') + '"><div class="bhead"><b>' + L('Download AI briefs') + '</b>'
      + '<button type="button" class="link" id="ball">' + L('All') + '</button><button type="button" class="link" id="bnone">' + L('None') + '</button></div>'
      + '<div class="btypes">' + types.map(function (t) {
        return '<label><input type="checkbox" data-btype="' + esc(t) + '"' + (BRIEFS.off[t] ? '' : ' checked') + '> ' + esc(L(d.types[t] || t)) + ' <span class="muted">· ' + counts[t] + '</span></label>';
      }).join('') + '</div>'
      + '<div class="bfoot"><a class="btn primary" id="bdl" download>' + L('Download .zip') + '</a><span class="muted" id="bsum"></span></div>'
      + '<p class="muted bnote">' + L('One .txt file per built site: the system prompt and the rebuild brief for all its pages. With several site types, each type gets its own folder.') + '</p></div>';
  }
  function briefWire(j, d) {
    var b = document.getElementById('briefs');
    if (b) b.onclick = function () { BRIEFS.open = !BRIEFS.open; job(j.id, true); };
    var p = document.getElementById('bpanel');
    if (!p) return;
    var boxes = [].slice.call(p.querySelectorAll('[data-btype]'));
    var sync = function () {
      var on = boxes.filter(function (x) { return x.checked; }).map(function (x) { return x.dataset.btype; });
      boxes.forEach(function (x) { BRIEFS.off[x.dataset.btype] = !x.checked; });
      var n = d.sites.filter(function (s) { return s.status === 'built' && on.indexOf(s.type) >= 0; }).length;
      var a = document.getElementById('bdl');
      if (on.length) { a.href = '/generator/api/jobs/' + j.id + '/briefs' + (on.length < boxes.length ? '?types=' + on.join(',') : ''); a.removeAttribute('aria-disabled'); }
      else { a.removeAttribute('href'); a.setAttribute('aria-disabled', 'true'); }
      document.getElementById('bsum').textContent = !on.length ? L('Choose at least one site type.') : on.length > 1 ? L('{0} sites in {1} folders', n, on.length) : L('{0} sites', n);
    };
    boxes.forEach(function (x) { x.onchange = sync; });
    document.getElementById('ball').onclick = function () { boxes.forEach(function (x) { x.checked = true; }); sync(); };
    document.getElementById('bnone').onclick = function () { boxes.forEach(function (x) { x.checked = false; }); sync(); };
    sync();
  }
  /* The sites download: the chosen built sites (all by default) as one zip, ready to upload; each site's domain is saved on it */
  function dlPanel(j, d) {
    var sites = d.sites.filter(function (s) { return s.status === 'built'; });
    var types = [];
    sites.forEach(function (s) { if (types.indexOf(s.type) < 0) types.push(s.type); });
    return '<div id="dpanel" class="bpanel" role="group" aria-label="' + L('Download sites') + '"><div class="bhead"><b>' + L('Download sites') + '</b>'
      + '<button type="button" class="link" id="dall">' + L('All') + '</button><button type="button" class="link" id="dnone">' + L('None') + '</button></div>'
      + '<div class="dsites">' + types.map(function (t) {
        return (types.length > 1 ? '<h4>' + esc(L(d.types[t] || t)) + '</h4>' : '') + sites.filter(function (s) { return s.type === t; }).map(function (s) {
          return '<div class="dsite"><label><input type="checkbox" data-dsite="' + esc(s.id) + '"' + (SITESDL.off[s.id] ? '' : ' checked') + '> <span>' + esc(s.id) + (s.brand ? ' <span class="muted">· ' + esc(s.brand_name || s.brand) + '</span>' : '') + '</span></label>'
            + '<input type="text" data-ddom="' + esc(s.id) + '" value="' + esc(s.domain || '') + '" placeholder="example.com" aria-label="' + esc(L('Domain of {0}', s.id)) + '" spellcheck="false" autocomplete="off"><p class="err" hidden></p></div>';
        }).join('');
      }).join('') + '</div>'
      + '<div class="bfoot"><a class="btn primary" id="ddl" download>' + L('Download .zip') + '</a><span class="muted" id="dsum"></span></div>'
      + '<p class="muted bnote">' + L('Every page, language version, image, logo and font of each site, ready to upload to a host. The domain goes into the canonical links and schema addresses; a site without one gets no canonical links. With several site types, each type gets its own folder.') + '</p></div>';
  }
  function dlWire(j, d) {
    var b = document.getElementById('sitesdl');
    if (b) b.onclick = function () { SITESDL.open = !SITESDL.open; job(j.id, true); };
    var p = document.getElementById('dpanel');
    if (!p) return;
    var boxes = [].slice.call(p.querySelectorAll('[data-dsite]')), saving = [];
    var a = document.getElementById('ddl');
    var sync = function () {
      var on = boxes.filter(function (x) { return x.checked; }).map(function (x) { return x.dataset.dsite; });
      boxes.forEach(function (x) { SITESDL.off[x.dataset.dsite] = !x.checked; });
      if (on.length) { a.href = '/generator/api/jobs/' + j.id + '/download' + (on.length < boxes.length ? '?sites=' + on.join(',') : ''); a.removeAttribute('aria-disabled'); }
      else { a.removeAttribute('href'); a.setAttribute('aria-disabled', 'true'); }
      document.getElementById('dsum').textContent = on.length ? L('{0} sites', on.length) : L('Choose at least one site.');
    };
    boxes.forEach(function (x) { x.onchange = sync; });
    [].slice.call(p.querySelectorAll('[data-ddom]')).forEach(function (inp) {
      inp.onchange = function () {
        var id = inp.dataset.ddom, er = inp.parentNode.querySelector('.err');
        var q = api('sites/' + id + '/domain', { domain: inp.value }, 'PUT').then(function (r) {
          inp.value = r.domain || ''; er.hidden = true;
          d.sites.forEach(function (s) { if (s.id === id) s.domain = r.domain || null; });
        }).catch(function (x) { er.textContent = L(x.message || String(x)); er.hidden = false; });
        saving.push(q);
      };
    });
    a.onclick = function (e) { // a domain typed just before the click is saved first
      if (!saving.length || !a.href) return;
      e.preventDefault();
      var go = a.href;
      Promise.all(saving).then(function () { saving = []; location.href = go; });
    };
    document.getElementById('dall').onclick = function () { boxes.forEach(function (x) { x.checked = true; }); sync(); };
    document.getElementById('dnone').onclick = function () { boxes.forEach(function (x) { x.checked = false; }); sync(); };
    sync();
  }
  var LAST = {};
  /* local: redraw from the data already loaded (switching pages), without asking the server again */
  function job(id, local) {
    (local && LAST[id] ? Promise.resolve(LAST[id]) : api('jobs/' + id)).then(function (d) {
      LAST[id] = d;
      if (location.hash !== '#/j/' + id) return;
      var j = d.job, built = d.sites.filter(function (s) { return s.status === 'built'; }).length, failed = d.sites.filter(function (s) { return s.status === 'failed'; }).length;
      var running = j.status === 'planned' || j.status === 'queued' || j.status === 'running' || j.status === 'checking';
      JOB_RUNNING = running;
      var refreshing = d.sites.filter(function (s) { return s.status === 'refresh' || s.status === 'refreshing'; }).length; // «Update the data» in progress
      var byType = {};
      d.sites.forEach(function (s) { (byType[s.type] = byType[s.type] || []).push(s); });
      if (!document.getElementById('jobhead')) {
        main.innerHTML = '<p><a href="#/p/' + j.project_id + '">← ' + esc(j.project_name) + '</a></p><div id="jobhead"></div><div id="sites"></div><h3>' + L('How different are the sites?') + '</h3><div id="diffnote"></div><div id="diff" class="muted">' + L('Shown when the sites are built.') + '</div>';
      }
      JLANGS = jobLangs(j);
      document.getElementById('jobhead').innerHTML = '<div class="row"><h2>' + esc(j.name) + '</h2>' + (JLANGS ? JLANGS.map(function (x, i) { return '<span class="chip' + (i ? ' auto' : '') + '" title="' + esc(langName(x.lang) + (i ? '' : ' · ' + L('main language'))) + '">' + esc(x.lang.toUpperCase() + ' · ' + x.market.toUpperCase()) + '</span>'; }).join('') : '<span class="chip">' + esc(j.market.toUpperCase()) + '</span>') + '<span class="sp"></span>'
        + (j.status === 'stopped' ? '<button id="retry" class="primary">' + L('Continue the build') + '</button>' : failed && !running ? '<button id="retry">' + L('Retry failed ({0})', failed) + '</button>' : '')
        + (running ? '' : '<a class="btn" href="#/j/' + j.id + '/edit">' + L('Edit job') + '</a><button id="restyle" title="' + L('New seed, style, palette and hero layout for every site; the variations stay') + '">' + L('New looks') + '</button><button id="refresh" title="' + L('Pages written again with the current brand data, licence and AI text, and new preview pictures; design and text stay, no difference checks. About 2 seconds per site.') + '">' + L('Update the data') + '</button><button id="rebuild" title="' + L('Same plans (seeds, styles, variations), current engine; sites under the difference thresholds are re-planned') + '">' + L('Rebuild all') + '</button>') + (built ? '<button id="sitesdl" aria-expanded="' + SITESDL.open + '" aria-controls="dpanel">' + L('Download sites') + ' ↓</button>' : '') + (built ? '<button id="briefs" aria-expanded="' + BRIEFS.open + '" aria-controls="bpanel">' + L('AI briefs') + ' ↓</button>' : '') + '<button class="danger" id="delj">' + L('Delete job') + '</button></div>'
        + tagWarn(d.tag_warn)
        + (built && SITESDL.open ? dlPanel(j, d) : '')
        + (built && BRIEFS.open ? briefPanel(j, d) : '')
        + '<div style="margin:6px 0 2px;font-size:14px"><label style="display:inline-flex;gap:8px;align-items:center"><input type="checkbox" id="jcmp"' + (+j.compare ? ' checked' : '') + '> ' + L('Count this job in comparisons') + '</label>'
        + '<div class="muted" style="font-size:13px;margin-top:2px">' + L('Untick for a draft or test job: other jobs are not compared with its sites or rebuilt to differ from them. Its own sites are still checked.') + '</div></div>'
        + '<p class="muted">' + (running ? '' : L('{0} of {1} sites built', built, d.sites.length) + (failed ? L(', {0} failed', failed) : '') + '. ') + L('Open a site to see every page, the phone view, the developer panel and the AI brief.') + '</p>'
        + '<div class="bar"><i style="width:' + Math.round(100 * (built + failed) / Math.max(1, d.sites.length)) + '%"></i></div>'
        + (j.status === 'stopped' ? '<p class="note">' + L('The build was stopped before it finished ({0} of {1} sites built). Continue the build to finish the rest.', built, d.sites.length) + '</p>' : '')
        + (j.status === 'queued' ? '<div class="notice" role="status"><span class="spin" aria-hidden="true"></span><span><b>' + L('Waiting for another job') + '.</b> ' + esc(L('Job "{0}" is building now. This job starts automatically when it is done; one job builds at a time, so the generator stays responsive.', j.busy ? j.busy.name : '…')) + '</span></div>'
        : running && refreshing && j.status !== 'queued' ? '<div class="notice" role="status"><span class="spin" aria-hidden="true"></span><span><b>' + L('Updating the data: {0} sites left', refreshing) + '.</b> '
          + L('Pages are written again and new preview pictures taken, a few sites at a time; each card comes back when its site is done. Design and text stay. You can leave this page.') + '</span></div>'
        : running ? '<div class="notice" role="status"><span class="spin" aria-hidden="true"></span><span><b>' + (j.status === 'checking' ? L('Checking the sites') : j.status === 'planned' ? L('Starting the build') : L('Rebuilding: {0} of {1} sites done', built, d.sites.length)) + '.</b> '
          + (j.status === 'checking' ? L('Screenshots are compared site by site and a site that looks too alike is rebuilt; then each site is checked on phone, tablet and desktop for broken layout, and fixed where another layout of the block helps. Cards can still change.') : L('Sites are built one by one; each card comes back when its site is ready.'))
          + ' ' + L('The comparison table updates when the job is done. You can leave this page; the build carries on.') + '</span></div>' : '')
        + usageLine(j.usage, true)
        + (!running && built ? seoPanel(j, d) : '')
        + (!running && built ? csvPanel(j, d) : '')
        + '<p class="err" id="jerr" hidden></p>';
      var dEl = document.getElementById('diff');
      dEl.classList.toggle('stale', running);
      document.getElementById('diffnote').innerHTML = running ? '<p class="notice"><span class="spin" aria-hidden="true"></span><span>' + (dEl.querySelector('table') ? L('These numbers are from the previous build. They update when the rebuild is done.') : L('The comparison appears when the build is done.')) + '</span></p>' : '';
      var sitesEl = document.getElementById('sites'), shown = [];
      [].forEach.call(sitesEl.querySelectorAll('section'), function (sec) { if (!byType[sec.id.slice(2)]) sec.remove(); });
      Object.keys(byType).forEach(function (t) {
        var sec = document.getElementById('t-' + t);
        if (!sec) {
          sec = document.createElement('section');
          sec.id = 't-' + t;
          sec.innerHTML = '<h3></h3><div class="grid"></div><div class="pager"></div>';
          sitesEl.appendChild(sec);
        }
        sec.querySelector('h3').innerHTML = esc(L(d.types[t])) + ' <span class="muted">· ' + byType[t].length + '</span>' + (running || !EDIT ? '' : ' <a class="btn" style="margin-left:8px;padding:4px 10px;font-size:13px" href="#/j/' + j.id + '/type/' + t + '">' + L('Edit all') + '</a>');
        var grid = sec.querySelector('.grid'), ids = {}, pages = Math.ceil(byType[t].length / PER_PAGE), key = id + ':' + t;
        var pg = Math.min(PAGE[key] || 0, pages - 1);
        var pager = sec.querySelector('.pager');
        pager.innerHTML = pages > 1 ? Array.apply(null, Array(pages)).map(function (_, i) {
          return '<button type="button" data-p="' + i + '"' + (i === pg ? ' aria-current="page"' : '') + '>' + (i + 1) + '</button>';
        }).join('') + '<span class="muted" style="font-size:13px">' + L('{0}–{1} of {2}', pg * PER_PAGE + 1, Math.min(byType[t].length, (pg + 1) * PER_PAGE), byType[t].length) + '</span>' : '';
        [].forEach.call(pager.querySelectorAll('button'), function (b) {
          b.onclick = function () { PAGE[key] = +b.dataset.p; job(id, true); sec.scrollIntoView({ block: 'start' }); };
        });
        byType[t].slice(pg * PER_PAGE, (pg + 1) * PER_PAGE).forEach(function (s) {
          shown.push(s);
          ids['s-' + s.id] = true;
          var card = document.getElementById('s-' + s.id);
          if (!card) { card = document.createElement('article'); card.className = 'site'; card.id = 's-' + s.id; grid.appendChild(card); }
          drawCard(card, s);
        });
        [].forEach.call(grid.querySelectorAll('.site'), function (c) { if (!ids[c.id]) c.remove(); });
      });
      var jerr = function (x) { var e = document.getElementById('jerr'); e.hidden = false; e.textContent = L(x.message || String(x)); };
      var del = document.getElementById('delj');
      del.onclick = function () { if (confirm(L('Delete this job and its sites?'))) api('jobs/' + id, null, 'DELETE').then(function () { location.hash = '#/p/' + j.project_id; }).catch(jerr); };
      var retry = document.getElementById('retry');
      if (retry) retry.onclick = function () { retry.disabled = true; retry.textContent = L('Starting…'); api('jobs/' + id + '/retry', null, 'POST').then(function () { job(id); }).catch(jerr); };
      dlWire(j, d);
      briefWire(j, d);
      seoWire(id, d, jerr);
      csvWire(id);
      var cmp = document.getElementById('jcmp');
      cmp.onchange = function () { cmp.disabled = true; api('jobs/' + id + '/compare', { compare: cmp.checked }, 'PUT').then(function () { cmp.disabled = false; diff(id, d); }).catch(function (x) { cmp.disabled = false; cmp.checked = !cmp.checked; jerr(x); }); };
      var rs = document.getElementById('restyle');
      if (rs) rs.onclick = function () { if (!confirm(L('Give every site of this job a new seed, style, palette and hero layout? The variations stay the same.'))) return; rs.disabled = true; rs.textContent = L('Starting…'); api('jobs/' + id + '/restyle', null, 'POST').then(function () { job(id); }).catch(function (x) { rs.disabled = false; rs.textContent = L('New looks'); jerr(x); }); };
      var rf = document.getElementById('refresh');
      if (rf) rf.onclick = function () { rf.disabled = true; rf.textContent = L('Starting…'); api('jobs/' + id + '/refresh', null, 'POST').then(function () { job(id); }).catch(function (x) { rf.disabled = false; rf.textContent = L('Update the data'); jerr(x); }); };
      var rb = document.getElementById('rebuild');
      if (rb) rb.onclick = function () { rb.disabled = true; rb.textContent = L('Starting…'); api('jobs/' + id + '/rebuild', null, 'POST').then(function () { job(id); }).catch(function (x) { rb.disabled = false; rb.textContent = L('Rebuild all'); jerr(x); }); };
      clearTimeout(poll);
      var writing = d.sites.some(function (s) { return s.content && (s.content.state === 'queued' || s.content.state === 'writing') || s.tr && (s.tr.state === 'queued' || s.tr.state === 'writing'); });
      if (running || writing) {
        restoreScroll();
        poll = setTimeout(function () { if (location.hash === '#/j/' + id) job(id); }, 4000);
      }
      if (!running) {
        if (!local) diff(id, d); // the differences do not change with the page shown
        mobileChecks(id, shown.filter(function (s) { return s.status === 'built' && !s.mobile; }));
      }
    }).catch(fail);
  }
  function scaleThumb(card) {
    var th = card.querySelector('.thumb'), fr = th && th.querySelector('iframe');
    if (fr) fr.style.transform = 'scale(' + (th.clientWidth / 1280) + ')';
  }
  window.addEventListener('resize', function () { [].forEach.call(document.querySelectorAll('.site'), scaleThumb); });

  /* differences: per site, its most similar site in the job, in the rest of the project and in every other job */
  function verdict(code) {
    return code >= 90 ? ['ok', L('Very different')] : code >= 75 ? ['ok', L('Different')] : code >= 50 ? ['warn', L('Somewhat alike')] : ['bad', L('Too alike')];
  }
  function diffCell(c, label, st) {
    if (!c) return '<td><small>' + L(label) + '</small></td>';
    var short = function (i) { return i.replace(/^j(\d+)-/, function (m, n) { return L('job {0} · ', n); }); };
    var vd = verdict(c.code.code), code = '<div><span class="pct">' + c.code.code + '%</span> ' + L('code') + ' <span class="chip ' + (c.code.code < st.code_min ? 'bad' : vd[0]) + '">' + (c.code.code < st.code_min ? L('Under {0}%', st.code_min) : vd[1]) + '</span><small>' + L('vs {0} · structure {1}% different', esc(short(c.code.site)), c.code.skeleton) + '</small></div>';
    var vis = c.visual ? '<div style="margin-top:6px"><span class="pct">' + c.visual.visual + '%</span> ' + L('visual') + ' <span class="chip ' + (c.visual.visual < st.visual_min ? 'bad' : 'ok') + '">' + (c.visual.visual < st.visual_min ? L('Under {0}%', st.visual_min) : L('Meets {0}%', st.visual_min)) + '</span><small>' + L('vs {0}', esc(short(c.visual.site))) + '</small></div>' : (st.visual ? '<small>' + L('No screenshots yet') + '</small>' : '');
    return '<td>' + code + vis + '</td>';
  }
  function overview(byType, x, st, d) {
    var tot = { n: 0, uc: 0, uv: 0, alike: 0 };
    var rows = Object.keys(byType).map(function (t) {
      var r = { n: byType[t].length, uc: 0, uv: 0, alike: 0, code: null, vis: null };
      byType[t].forEach(function (a) {
        var c = x.closest[a] || {}, code = null, vis = null;
        ['job', 'project', 'global'].forEach(function (k) {
          var v = c[k];
          if (!v) return;
          if (code === null || v.code.code < code) code = v.code.code;
          if (v.visual && (vis === null || v.visual.visual < vis)) vis = v.visual.visual;
        });
        if (code !== null && code < st.code_min) r.uc++;
        else if (code !== null && code < 75) r.alike++;
        if (st.visual && vis !== null && vis < st.visual_min) r.uv++;
        if (code !== null && (r.code === null || code < r.code)) r.code = code;
        if (vis !== null && (r.vis === null || vis < r.vis)) r.vis = vis;
      });
      ['n', 'uc', 'uv', 'alike'].forEach(function (k) { tot[k] += r[k]; });
      var num = function (v, cls) { return v ? '<span class="chip ' + cls + '">' + v + '</span>' : '<span class="muted">0</span>'; };
      return '<tr><th scope="row"><a href="#dt-' + t + '" data-jump="dt-' + t + '">' + esc(L(d.types[t])) + '</a></th><td>' + r.n + '</td><td>' + num(r.uc, 'bad') + '</td>'
        + (st.visual ? '<td>' + num(r.uv, 'bad') + '</td>' : '') + '<td>' + num(r.alike, 'warn') + '</td><td>' + (r.code === null ? '–' : r.code + '%') + '</td>' + (st.visual ? '<td>' + (r.vis === null ? '–' : r.vis + '%') + '</td>' : '') + '</tr>';
    });
    return '<h3 style="margin-top:14px">' + L('Overview') + '</h3><p class="muted" style="margin:0 0 6px">' + L('Per type, against the most similar site in this job or any other job.') + ' '
      + (tot.uc + tot.uv ? '<b>' + L('{0} under a threshold', tot.uc + tot.uv) + '</b>, ' : L('Nothing under a threshold, ')) + L('{0} somewhat alike (code {1}–74%), out of {2} sites. Click a type for its sites.', tot.alike, st.code_min, tot.n) + '</p>'
      + '<div class="matrix card dt ov" style="padding:0"><table><thead><tr><th>' + L('Type') + '</th><th>' + L('Sites') + '</th><th>' + L('Under code {0}%', st.code_min) + '</th>' + (st.visual ? '<th>' + L('Under visual {0}%', st.visual_min) + '</th>' : '')
      + '<th>' + L('Somewhat alike') + '</th><th>' + L('Lowest code') + '</th>' + (st.visual ? '<th>' + L('Lowest visual') + '</th>' : '') + '</tr></thead><tbody>' + rows.join('') + '</tbody></table></div>';
  }
  var openDetails = {};
  function diff(id, d) {
    api('jobs/' + id + '/diff').then(function (x) {
      if (x.pending) { // worked out in the background: ask again shortly, while this job's page is open
        document.getElementById('diff').innerHTML = '<p class="muted">' + L('Working out the differences… On a big network this takes up to a minute.') + '</p>';
        setTimeout(function () { if (location.hash === '#/j/' + id) diff(id, d); }, 4000);
        return;
      }
      var byType = {}, st = x.settings;
      d.sites.filter(function (s) { return s.status === 'built'; }).forEach(function (s) { (byType[s.type] = byType[s.type] || []).push(s.id); });
      var types = Object.keys(byType);
      document.getElementById('diff').innerHTML = '<p class="muted">' + L('Each site compared with the <b>most similar</b> site of the same type, in this job, in the project\u2019s other jobs and in every other job. <b>Code</b> = how much of the CSS and HTML differs (renamed classes, whitespace and order do not count). <b>Visual</b> = how much of the first screen looks different, desktop and phone. Higher is better; 100% = nothing in common.')
        + ' ' + L('Thresholds: code {0}%', st.code_min) + (st.visual ? L(', visual {0}%', st.visual_min) : L(' (visual check off)')) + ', ' + L('compared with {0}', L(({ all: 'every job', project: 'the project', job: 'this job' })[st.scope])) + ' · <a href="#/settings">' + L('change') + '</a>.</p>'
        + '<div class="legend"><span class="chip ok">' + L('code 90%+ very different') + '</span><span class="chip ok">' + L('75–89% different') + '</span><span class="chip warn">' + L('50–74% somewhat alike') + '</span><span class="chip bad">' + L('under the threshold') + '</span></div>'
        + overview(byType, x, st, d)
        + '<details class="more" id="dtables"' + (openDetails[id] ? ' open' : '') + '><summary>' + L('Site by site: {0} types, {1} sites', types.length, types.reduce(function (n, t) { return n + byType[t].length; }, 0)) + '</summary>'
        + types.map(function (t) {
          return '<h3 id="dt-' + t + '" style="margin-top:14px">' + esc(L(d.types[t])) + '</h3><div class="matrix card dt" style="padding:0"><table><thead><tr><th>' + L('Site') + '</th><th>' + L('Closest in this job') + '</th><th>' + L('Closest in other jobs of the project') + '</th><th>' + L('Closest in all other jobs') + '</th></tr></thead><tbody>'
            + byType[t].map(function (a) {
              var c = x.closest[a] || {};
              return '<tr><th scope="row">' + esc(a.replace(/^j\d+-/, '')) + '</th>' + diffCell(c.job, 'only site of this type', st) + diffCell(c.project, 'no other jobs in this project', st) + diffCell(c.global, 'no other jobs', st) + '</tr>';
            }).join('') + '</tbody></table></div>';
        }).join('') + '</details>';
      var dt = document.getElementById('dtables');
      dt.ontoggle = function () { openDetails[id] = dt.open; };
      [].forEach.call(document.querySelectorAll('[data-jump]'), function (a) {
        a.onclick = function (e) { e.preventDefault(); dt.open = true; openDetails[id] = true; var el = document.getElementById(a.dataset.jump); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); };
      });
      restoreScroll();
    }).catch(function () { restoreScroll(); });
  }

  /* phone check: 375 x 667, sideways scroll and where the hero CTA ends; run in this browser, stored with the site */
  function mobileChecks(id, list) {
    if (!list.length) return;
    var s = list.shift(), f = document.createElement('iframe');
    f.setAttribute('aria-hidden', 'true');
    f.tabIndex = -1;
    f.style.cssText = 'position:fixed;left:-10000px;top:0;width:375px;height:667px;border:0;visibility:hidden';
    f.onload = function () {
      setTimeout(function () {
        var r = { overflow: 0, cta: null };
        try {
          var doc = f.contentDocument, g = doc.querySelector('[role=dialog][id^="age-"]');
          if (g) g.hidden = true;
          doc.documentElement.style.overflow = '';
          r.overflow = doc.documentElement.scrollWidth > 376 ? doc.documentElement.scrollWidth : 0;
          var c = doc.querySelector('[data-cta="hero"]') || doc.querySelector('main [data-cta]');
          if (c) r.cta = Math.round(c.getBoundingClientRect().bottom + (f.contentWindow.scrollY || 0));
        } catch (e) {}
        f.remove();
        api('sites/' + s.id + '/mobile', r).then(function () {
          if (location.hash === '#/j/' + id) {
            if (!list.length) job(id); else mobileChecks(id, list);
          }
        });
      }, 400);
    };
    f.src = s.url;
    document.body.appendChild(f);
  }

  /* ---------- the AI assistant for a page's main text (generator/assist.php): edits (a piece of the HTML → its new HTML) or a whole new text, applied to the editor */
  function mainAssist(id, page, lang, ta, changed) {
    var K = 'sx-ai:' + id + ':main:' + page + ':' + (lang || ''), saved = [];
    try { saved = JSON.parse(localStorage.getItem(K) || '[]') || []; } catch (e) { saved = []; }
    var log = document.getElementById('ma-log'), q = document.getElementById('ma-q'), go = document.getElementById('ma-go'), clr = document.getElementById('ma-clr');
    var keep = function () { try { saved = saved.slice(-40); if (saved.length) localStorage.setItem(K, JSON.stringify(saved)); else localStorage.removeItem(K); } catch (e) {} };
    var plain = function (h) { var d = document.createElement('div'); d.innerHTML = h; return d.textContent.replace(/\s+/g, ' ').trim(); };
    var bubble = function (cls, text) { var d = document.createElement('div'); d.className = 'mamsg ' + cls; d.textContent = text; log.appendChild(d); return d; };
    var show = function (m) {
      if (m.role === 'user') { bubble('u', m.text); return; }
      var d = bubble('a', m.text || ((m.edits || []).length || m.html ? '' : L('No changes.'))), btns = [];
      var sug = function (oldT, newT, apply, isDone) {
        var s = document.createElement('div'); s.className = 'masug';
        s.innerHTML = (oldT ? '<div class="old">' + esc(oldT) + '</div>' : '') + '<div class="new">' + esc(newT) + '</div><button type="button">' + L('Apply') + '</button>';
        var b = s.querySelector('button'), done = function (t) { b.textContent = t || '✓ ' + L('Applied'); b.disabled = true; };
        b.onclick = function () { if (apply()) { done(); keep(); } else done(L('The text has changed: not applied')); };
        if (isDone()) done();
        btns.push(b); d.appendChild(s);
      };
      if (m.html) sug('', L('The whole text, new ({0} words)', plain(m.html).split(' ').filter(Boolean).length) + ': ' + plain(m.html).slice(0, 300) + '…',
        function () { ta.value = m.html; m.done = true; changed(); return true; }, function () { return m.done && ta.value === m.html; });
      (m.edits || []).forEach(function (e) {
        sug(plain(e.find) || e.find, plain(e.replace) || e.replace, function () {
          if (ta.value.split(e.find).length !== 2) return false;
          ta.value = ta.value.replace(e.find, function () { return e.replace; }); e.done = true; changed(); return true;
        }, function () { return e.done && ta.value.indexOf(e.replace) >= 0; });
      });
      if (btns.filter(function (b) { return !b.disabled; }).length > 1) {
        var all = document.createElement('button'); all.type = 'button'; all.className = 'primary'; all.textContent = L('Apply all');
        all.onclick = function () { btns.forEach(function (b) { if (!b.disabled) b.onclick(); }); all.disabled = true; };
        d.appendChild(all);
      }
      if (m.skipped && m.skipped.length) bubble('w', L('Not applied: {0}', m.skipped.map(function (x) { return '«' + x.path + '» (' + L(x.why) + ')'; }).join(', ')));
    };
    saved.forEach(show);
    clr.hidden = !saved.length;
    clr.onclick = function () { saved = []; keep(); log.innerHTML = ''; clr.hidden = true; };
    var grow = function () { q.style.height = 'auto'; q.style.height = Math.min(q.scrollHeight + 2, 300) + 'px'; };
    q.oninput = grow;
    var send = function () {
      var t = q.value.trim();
      if (!t || go.disabled) return;
      bubble('u', t); q.value = ''; grow(); go.disabled = true;
      var w = bubble('w', L('The AI is thinking…'));
      var hist = saved.map(function (m) { return { role: m.role, text: m.text }; });
      api('sites/' + id + '/assist', { message: t, history: hist, main: { page: page, html: ta.value } }).then(function (j) {
        w.remove();
        var m = { role: 'assistant', text: j.reply || '', edits: j.edits || [], html: j.html || null, skipped: j.skipped || [] };
        saved.push({ role: 'user', text: t }, m); keep(); clr.hidden = false; show(m);
      }).catch(function (x) { w.remove(); bubble('e', L(x.message || String(x))); }).then(function () { go.disabled = false; q.focus(); });
    };
    go.onclick = send;
    q.onkeydown = function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } };
  }

  /* ---------- main text: each page's HTML, shown last before the footer in the site's own layout (block main-text) */
  function textEditor(id, pageId, langId) {
    api('sites/' + id + '/text').then(function (d) {
      var lang = d.langs.indexOf(langId) >= 0 ? langId : (d.langs[0] || '');
      var texts = d.text[lang] || {};
      if (!d.pages.length) { main.innerHTML = '<p><a href="#/j/' + d.job.id + '">← ' + esc(d.job.name) + '</a></p><p class="err">' + L('The site is not built yet.') + '</p>'; return; }
      var page = d.pages.some(function (p) { return p.id === pageId; }) ? pageId : d.pages[0].id;
      var cur = d.pages.filter(function (p) { return p.id === page; })[0];
      var has = function (p) { return texts[p.id] ? ' ✓' : ''; };
      var go = function (l, p) { location.hash = '#/t/' + id + '/' + encodeURIComponent(p) + (l && l !== d.langs[0] ? '/' + encodeURIComponent(l) : ''); };
      var langSel = d.langs.length > 1 ? '<div class="field"><label class="lbl" for="t-lang">' + L('Language') + '</label><select id="t-lang">'
        + d.langs.map(function (l, i) { return '<option value="' + esc(l) + '"' + (l === lang ? ' selected' : '') + '>' + esc(langName(l)) + (i ? '' : ' (' + L('main') + ')') + '</option>'; }).join('') + '</select></div>' : '';
      var pageFile = (lang && lang !== d.langs[0] ? lang + '/' : '') + cur.file;
      main.innerHTML = '<p><a href="#/j/' + d.job.id + '">← ' + esc(d.job.name) + '</a></p><h2>' + L('Main text: {0}', esc(d.site)) + '</h2>'
        + '<p class="muted">' + L('Shown below all the sections of the page, before the footer, in this site’s own layout of the text (whole, «Read the full text», accordion, summary first or cards). Saving updates the site’s pages; the design stays.') + '</p>'
        + '<form id="tf" class="card" style="display:grid;gap:14px;margin-top:14px">'
        + '<div class="row" style="align-items:flex-end;gap:14px">' + langSel + '<div class="field"><label class="lbl" for="t-page">' + L('Page') + '</label><select id="t-page">'
        + d.pages.map(function (p) { return '<option value="' + esc(p.id) + '"' + (p.id === page ? ' selected' : '') + '>' + esc((p.title || p.file) + has(p)) + '</option>'; }).join('') + '</select></div>'
        + '<a class="btn" href="/generated/' + esc(d.site) + '/' + esc(pageFile) + '" target="_blank" rel="noopener">' + L('Open page') + '</a></div>'
        + '<div class="field"><label class="lbl" for="t-html">' + L('Text (HTML)') + '</label><textarea id="t-html" rows="18" spellcheck="false" style="width:100%;font:13px/1.5 ui-monospace,Consolas,monospace">' + esc(texts[page] || '') + '</textarea>'
        + '<span class="muted" style="font-size:13px">' + L('Kept: headings H2–H4 (H1 becomes H2 unless the job takes the page’s H1 from the main text; H5 becomes H3, H6 H4), paragraphs, lists, bold, italic, links (https://, or page:<id> for this site’s pages), tables, quotes, pictures with captions. Styles, classes, scripts and embeds are removed. Start sections with H2; a heading before the first paragraph is the text’s title.') + '</span></div>'
        + '<div class="row"><button class="primary" id="t-save">' + L('Save and update the site') + '</button><span class="muted" id="t-words"></span></div><p class="err" id="t-err" hidden></p></form>'
        + '<div class="card mtai" style="margin-top:14px"><div class="row" style="justify-content:space-between"><h3 style="margin:0">✦ ' + L('AI assistant for this text') + '</h3><button type="button" id="ma-clr" hidden>' + L('Clear chat') + '</button></div>'
        + '<p class="muted" style="font-size:13px;margin:6px 0">' + L('The AI knows the project and this page’s main text. «Apply» changes the text above; save with the button above. The chat is kept in this browser.') + '</p>'
        + '<div id="ma-log" style="display:grid;gap:8px;margin:8px 0"></div>'
        + '<textarea id="ma-q" rows="3" style="width:100%;resize:none;overflow-y:auto;max-height:300px;font:15px/1.45 system-ui,sans-serif" placeholder="' + esc(L('What should change? For example: «shorter intro», «add a section about withdrawals», «friendlier tone»')) + '"></textarea>'
        + '<div class="row" style="margin-top:8px;justify-content:flex-end"><button class="primary" type="button" id="ma-go">' + L('Ask') + '</button></div></div>';
      var ta = document.getElementById('t-html');
      mainAssist(id, page, lang, ta, function () { ta.oninput(); });
      var words = function () { var n = ta.value.replace(/<[^>]+>/g, ' ').trim().split(/\s+/).filter(Boolean).length; document.getElementById('t-words').textContent = n ? L('{0} words', n) + (n < 250 ? ' · ' + L('under 250 words: always shown whole') : '') : L('No text: the page has no main text.'); };
      ta.oninput = words; words();
      document.getElementById('t-page').onchange = function () { go(lang, this.value); };
      if (langSel) document.getElementById('t-lang').onchange = function () { go(this.value, page); };
      document.getElementById('tf').onsubmit = function (e) {
        e.preventDefault();
        var b = document.getElementById('t-save'), er = document.getElementById('t-err');
        b.disabled = true; er.hidden = true;
        api('sites/' + id + '/text', { page: page, lang: lang, html: ta.value }, 'PUT').then(function (r) {
          if (!r.images || !r.images.length) { location.hash = '#/j/' + d.job.id; return; }
          b.disabled = false; // saved; some pictures stay linked to their own server
          er.innerHTML = esc(L('Saved. These pictures could not be downloaded, so they still load from their own server:')) + '<br>' + r.images.map(esc).join('<br>'); er.hidden = false;
        })
          .catch(function (x) { b.disabled = false; er.textContent = L(x.message || String(x)); er.hidden = false; });
      };
    }).catch(fail);
  }

  /* ---------- every text of one site, edited by hand (generator/texts.php) */
  var TXT_KEYS = { title: 'Heading', subtitle: 'Subheading', eyebrow: 'Small heading', text: 'Text', intro: 'Intro', note: 'Note', q: 'Question', a: 'Answer',
    label: 'Label', cta: 'Button', button: 'Button', secondary: 'Second button', description: 'Description', summary: 'Summary', verdict: 'Verdict', pros: 'Pros',
    cons: 'Cons', site_name: 'Site name', scores: 'Score reasons', items: 'Item', rows: 'Row', tabs: 'Tab', tiles: 'Tile', name: 'Name', body: 'Text', caption: 'Caption', alt: 'Picture description' };
  function txtLabel(f) {
    if (/^@promo\./.test(f.key || '')) return L('Offer') + ' · ' + L(/\.title$/.test(f.key) ? 'title' : 'who can claim');
    if (/^@nav\./.test(f.key || '')) return L('Menu item') + ' · ' + (f.sections || []).join(', ');
    if (f.group === 'strings') return L('Label') + ' · ' + (f.sections || []).join(', ');
    var out = [];
    f.field.forEach(function (k) {
      if (/^\d+$/.test(String(k))) { if (out.length) out[out.length - 1] += ' ' + (+k + 1); else out.push('#' + (+k + 1)); }
      else out.push(TXT_KEYS[k] ? L(TXT_KEYS[k]) : String(k));
    });
    return out.join(' · ') || L('Text');
  }
  function textsEditor(id) {
    main.innerHTML = '<p class="muted">' + L('Loading…') + '</p>';
    api('sites/' + id + '/texts').then(function (d) {
      var F = d.fields, CH = {}; // CH: path → new text (null: back to the generator's)
      var groups = [];
      F.forEach(function (f, i) { f.i = i; var g = groups[groups.length - 1]; if (!g || g.id !== f.group) groups.push(g = { id: f.group, label: f.group_label, template: f.template, fields: [] }); g.fields.push(f); });
      var gTitle = function (g) {
        if (g.id === 'shared') return L('On every page (header, footer, buttons)');
        if (g.id === 'strings') return L('Site labels: menu, captions and buttons of the blocks');
        if (g.id.indexOf('brand:') === 0) return L('Brand text: {0}', esc(g.label));
        return g.template ? L('Template page «{0}»: one text for each of its pages ({item} is the brand or article)', esc(g.id.slice(5))) : L('Page: {0}', esc(g.label));
      };
      var field = function (f) {
        var rows = Math.min(12, Math.max(1, Math.ceil(f.text.length / 90) + (f.text.match(/\n/g) || []).length));
        return '<div class="field txf" data-i="' + f.i + '"><div class="row" style="gap:8px"><label class="lbl" for="tx' + f.i + '">' + esc(txtLabel(f)) + '</label>'
          + '<span class="chip warn txed"' + (f.edited ? '' : ' hidden') + '>' + L('edited') + '</span><span class="sp"></span>'
          + '<button type="button" class="txreset" style="padding:2px 8px;font-size:12px"' + (f.edited ? '' : ' hidden') + '>' + L('Reset') + '</button></div>'
          + '<textarea id="tx' + f.i + '" rows="' + rows + '" style="width:100%;font:14px/1.45 system-ui,sans-serif">' + esc(f.text) + '</textarea></div>';
      };
      main.innerHTML = '<p><a href="#/j/' + d.job.id + '">← ' + esc(d.job.name) + '</a></p><h2>' + L('Texts in blocks: {0}', esc(d.site)) + '</h2>'
        + '<p class="muted">' + L('Every text of the site as the generator, the template and the AI wrote it. Change what you want and save: your wording stays, also when the AI writes the text again; «Reset» gives a text back to the generator. Page titles and descriptions set by a CSV file win over the ones here.') + '</p>'
        + (d.langs.length > 1 ? '<p class="muted">' + L('These are the main language’s texts. After saving, press «Translate» on the site’s card: the language versions get the changed texts translated.') + '</p>' : '')
        + '<div class="row" style="gap:12px;margin:12px 0;position:sticky;top:0;z-index:2;background:var(--bg);padding:8px 0">'
        + '<input type="search" id="txq" placeholder="' + esc(L('Find a text…')) + '" style="flex:1;min-width:200px">'
        + '<label class="inl"><input type="checkbox" id="txonly"> ' + L('Only edited') + '</label>'
        + '<a class="btn" href="/generated/' + esc(d.site) + '/index.html" target="_blank" rel="noopener">' + L('Open site') + '</a>'
        + '<button class="primary" id="txsave" disabled>' + L('Save and update the site') + '</button></div>'
        + '<p id="txmsg" hidden></p>'
        + groups.map(function (g, gi) {
          var secs = [];
          g.fields.forEach(function (f) { var s = secs[secs.length - 1]; if (!s || s.id !== f.section) secs.push(s = { id: f.section, block: f.block, fields: [] }); s.fields.push(f); });
          var n = g.fields.filter(function (f) { return f.edited; }).length;
          return '<details class="card txg"' + (gi === 0 ? ' open' : '') + ' style="margin-top:10px"><summary style="cursor:pointer;font-weight:600">' + gTitle(g)
            + ' <span class="muted" style="font-weight:400">· ' + L('{0} texts', g.fields.length) + (n ? ', ' + L('{0} edited', n) : '') + '</span></summary>'
            + secs.map(function (sc) {
              return '<div class="txs" style="margin-top:12px">' + (sc.id ? '<h4 style="margin:0 0 6px">' + esc(sc.id === 'SEO' ? L('Page title and description (SEO)') : sc.id) + (sc.block && sc.block !== 'seo' && sc.block !== sc.id ? ' <span class="muted" style="font-weight:400">' + esc(sc.block) + '</span>' : '') + '</h4>' : '')
                + '<div style="display:grid;gap:10px">' + sc.fields.map(field).join('') + '</div></div>';
            }).join('') + '</details>';
        }).join('');
      var save = document.getElementById('txsave'), msg = document.getElementById('txmsg');
      var count = function () { var n = Object.keys(CH).length; save.disabled = !n; save.textContent = n ? L('Save {0} changes and update the site', n) : L('Save and update the site'); };
      var mark = function (box, f) {
        var v = CH.hasOwnProperty(f.path) ? CH[f.path] : f.text, edited = v !== null && v !== f.original && (CH.hasOwnProperty(f.path) || f.edited);
        box.querySelector('.txed').hidden = !edited;
        box.querySelector('.txreset').hidden = !edited;
      };
      [].forEach.call(document.querySelectorAll('.txf'), function (box) {
        var f = F[+box.dataset.i], ta = box.querySelector('textarea');
        ta.oninput = function () {
          var v = ta.value;
          if (v === f.text) delete CH[f.path]; else CH[f.path] = v.trim() === '' || v === f.original ? null : v;
          if (CH[f.path] === null && !f.edited) delete CH[f.path];
          mark(box, f); count();
        };
        box.querySelector('.txreset').onclick = function () { ta.value = f.original; ta.oninput(); };
      });
      var filter = function () {
        var q = document.getElementById('txq').value.trim().toLowerCase(), only = document.getElementById('txonly').checked;
        [].forEach.call(document.querySelectorAll('.txf'), function (box) {
          var f = F[+box.dataset.i], ta = box.querySelector('textarea');
          box.hidden = (q && ta.value.toLowerCase().indexOf(q) < 0 && txtLabel(f).toLowerCase().indexOf(q) < 0) || (only && box.querySelector('.txed').hidden);
        });
        [].forEach.call(document.querySelectorAll('.txs'), function (s) { s.hidden = !s.querySelector('.txf:not([hidden])'); });
        [].forEach.call(document.querySelectorAll('.txg'), function (g) { var any = g.querySelector('.txf:not([hidden])'); g.hidden = !any; if (q || only) g.open = !!any; });
      };
      document.getElementById('txq').oninput = filter;
      document.getElementById('txonly').onchange = filter;
      save.onclick = function () {
        save.disabled = true; msg.hidden = true; save.textContent = L('Saving…');
        api('sites/' + id + '/texts', { fields: CH }, 'PUT').then(function () {
          CH = {}; location.hash = '#/j/' + d.job.id;
        }).catch(function (x) { count(); msg.className = 'err'; msg.textContent = L(x.message || String(x)); msg.hidden = false; });
      };
      window.onbeforeunload = function () { return Object.keys(CH).length && location.hash.indexOf('#/x/') === 0 ? true : undefined; };
    }).catch(fail);
  }

  /* ---------- editor: a type in a job (bulk) or one site; what is left on Automatic stays with the generator */
  function editor(kind, id, type) {
    var url = kind === 'type' ? 'jobs/' + id + '/editor/' + type : 'sites/' + id + '/editor';
    api(url).then(function (d) {
      var S = d.schema, E = JSON.parse(JSON.stringify(d.edits || {})), page = S.pages[0].id, CUR = d.current || null;
      if (Array.isArray(E)) E = {};
      var back = '#/j/' + d.job.id;
      var opt = function (v, label, cur) { return '<option value="' + esc(v) + '"' + (String(cur) === String(v) ? ' selected' : '') + '>' + esc(label) + '</option>'; };
      var sel = function (idA, cur, opts) { return '<select id="' + idA + '">' + opts.map(function (o) { return opt(o[0], o[1], cur == null ? '' : cur); }).join('') + '</select>'; };
      function draw() {
        var col = E.colors || {}, st = E.style || {}, mn = E.menu || {};
        var p = S.pages.filter(function (x) { return x.id === page; })[0], pe = (E.pages || {})[page] || {};
        var order = pe.order || null, mids = p.sections.filter(function (s) { return s.zone === 'middle'; }).map(function (s) { return s.id; });
        var rows = p.sections.slice();
        if (order) rows.sort(function (a, b) { var ia = a.zone === 'middle' ? order.indexOf(a.id) : -1, ib = b.zone === 'middle' ? order.indexOf(b.id) : -1; return a.zone !== b.zone || ia < 0 || ib < 0 ? 0 : ia - ib; });
        var zones = { top: L('top'), middle: L('middle'), bottom: L('bottom') };
        main.innerHTML = '<p><a href="' + back + '">← ' + esc(d.job.name) + '</a></p>'
          + '<h2>' + (kind === 'type' ? L('Edit: {0}', esc(L(d.label))) : L('Edit site {0}', esc(d.site))) + '</h2>'
          + '<p class="muted">' + (kind === 'type' ? L('Applies to all {0} sites of this type in the job. What stays on Automatic is left to the generator, which keeps the sites different. Saving rebuilds these sites and checks their differences again.', d.sites)
            : L('Settings for this site only; they go on top of its type’s settings. What stays on Automatic follows the type and the generator.') + (Object.keys(d.type_edits || {}).length ? ' ' + L('The type has its own settings: <a href="{0}">edit the type</a>.', '#/j/' + d.job.id + '/type/' + d.type) : '')
              + ' <a href="' + d.url + '" target="_blank" rel="noopener">' + L('Open site') + '</a>') + '</p>'
          + '<div class="note">' + L('Fixed choices make sites more alike: change only what you need.') + ' ' + L('Removing pages and sections makes sites shorter and more alike: remove only what you need.') + '</div>'
          + '<form id="ef" class="card" style="display:grid;gap:18px;margin-top:14px">'
          + '<div><h3 style="margin:0 0 10px">' + L('Look') + '</h3><div class="row" style="align-items:flex-start;gap:18px">'
          + '<div class="field"><label class="lbl" for="e-preset">' + L('Style') + '</label>' + sel('e-preset', st.preset, [['', L('Automatic')]].concat(S.presets.map(function (x) { return [x, x]; }))) + '</div>'
          + '<div class="field"><label class="lbl" for="e-flip">' + L('Light / dark') + '</label>' + sel('e-flip', st.flip == null ? '' : (st.flip ? '1' : '0'), [['', L('Automatic')], ['0', L('As the style')], ['1', L('Swapped')]]) + '</div></div>'
          + '<div class="colors">' + [['primary', 'Primary', 'buttons, links, highlights', '#4F46E5'], ['secondary', 'Secondary', 'second highlight colour', '#14B8A6'], ['accent', 'Accent', 'hero background', '#111827']].map(function (c) {
            var v = col[c[0]];
            return '<div class="c"><label class="lbl" for="e-c-' + c[0] + '">' + L(c[1]) + '</label><span class="muted" style="font-size:12px">' + L(c[2]) + '</span><div class="row"><input type="color" id="e-c-' + c[0] + '" value="' + (v || c[3]) + '"' + (v ? '' : ' disabled') + '><label><input type="checkbox" class="e-cauto" data-c="' + c[0] + '"' + (v ? '' : ' checked') + '> ' + L('Automatic') + '</label></div></div>';
          }).join('') + '</div></div>'
          + '<div><h3 style="margin:0 0 10px">' + L('Navigation') + '</h3><div class="row" style="align-items:flex-start;gap:18px">'
          + '<div class="field"><label class="lbl" for="e-nav">' + L('On desktop') + '</label>' + sel('e-nav', E.nav, [['', L('Automatic')]].concat(S.navs.map(function (n) { return [n, L({ top: 'Top menu', left: 'Sidebar on the left', right: 'Sidebar on the right', hub: 'Hub (the home page links to every page)' }[n])]; }))) + '</div>'
          + '<div class="field"><label class="lbl" for="e-look">' + L('Sidebar look') + '</label>' + sel('e-look', E.look, [['', L('Automatic')]].concat(S.looks.map(function (n) { return [n, L({ panel: 'Panel', rail: 'Rail', cards: 'Cards' }[n])]; }))) + '</div>'
          + (['casinos', 'casinos-one', 'reviews', 'news'].indexOf((CAT && CAT.types[d.type] && CAT.types[d.type].base) || d.type) > -1 ? '<div class="field"><label class="lbl" for="e-disc">' + L('Affiliate disclosure') + '</label>' + sel('e-disc', E.disclosure, [['', L('Automatic')], ['top', L('Strip at the top')], ['footer', L('In the footer')], ['off', L('Off (no disclosure)')]]) + '</div>' : '')
          + '<div class="field"><label class="lbl" for="e-rows">' + L('Rows of cards') + '</label>' + sel('e-rows', E.rows, [['', L('Automatic')], ['swipe', L('Swipe')], ['stack', L('Stacked')]]) + '</div>'
          + '<div class="field"><label class="lbl" for="e-mside">' + L('Phone menu side') + '</label>' + sel('e-mside', mn.side, [['', L('Automatic')], ['left', L('Left')], ['right', L('Right')]]) + '</div>'
          + '<div class="field"><label class="lbl" for="e-mstyle">' + L('Phone menu opens as') + '</label>' + sel('e-mstyle', mn.style, [['', L('Automatic')]].concat(S.menu_styles.map(function (n) { return [n, L({ dropdown: 'Dropdown', drawer: 'Side drawer', sheet: 'Under the header', full: 'Full screen' }[n])]; }))) + '</div>'
          + (S.multi ? '' : '<div class="field"><label class="lbl" for="e-mskip">' + L('Phone menu') + '</label>' + sel('e-mskip', mn.skip == null ? '' : (mn.skip ? '1' : '0'), [['', L('Automatic')], ['0', L('Show')], ['1', L('None (the sidebar shows under the content)')]]) + '</div>')
          + '</div></div>'
          + (S.multi ? '<div><h3 style="margin:0 0 10px">' + L('Pages') + '</h3><div class="matrix" style="overflow-x:auto"><table><thead><tr><th>' + L('Page') + '</th>' + (CUR ? '<th>' + L('On this site') + '</th>' : '') + '<th>' + L('Shown') + '</th></tr></thead><tbody>'
            + S.pages.map(function (x) {
              var po = ((E.pages || {})[x.id] || {}).on, cv = po == null ? '' : po ? '1' : '0';
              var ctl = x.keep ? '<span class="muted">' + L('Always: ' + x.keep) + '</span>'
                : '<select class="e-pon" data-p="' + esc(x.id) + '">' + (x.rule === 'optional' ? opt('', L('Automatic'), cv) + opt('1', L('Add'), cv) : opt('', L('Keep'), cv) + (kind === 'site' ? opt('1', L('Keep (over the type)'), cv) : '')) + opt('0', L('Remove'), cv) + '</select>'
                  + (x.required_in.length ? ' <small class="muted">' + L('Required in {0}', esc(x.required_in.join(', ').toUpperCase())) + '</small>' : '');
              return '<tr><td><strong>' + esc(pageLabel(x.id)) + '</strong>' + (x.generated ? ' ×N' : '') + '</td>' + (CUR ? '<td>' + (CUR[x.id] ? L('Yes') : '<span class="muted">' + L('No') + '</span>') + '</td>' : '') + '<td>' + ctl + '</td></tr>';
            }).join('') + '</tbody></table></div></div>' : '')
          + '<div><h3 style="margin:0 0 10px">' + L('Sections') + '</h3>'
          + '<p class="muted" style="margin:0 0 8px;font-size:13px">' + L('“Add” turns on a section the generator left off. Sections outside this type’s design cannot be added: the generator has no copy for them.') + '</p>'
          + (S.pages.length > 1 ? '<div class="pager" style="margin:0 0 10px">' + S.pages.map(function (x) { return '<button type="button" data-page="' + esc(x.id) + '"' + (x.id === page ? ' aria-current="page"' : '') + '>' + esc(pageLabel(x.id)) + (x.generated ? ' ×N' : '') + (((E.pages || {})[x.id] || {}).on === false ? ' ✕' : '') + '</button>'; }).join('') + '</div>' : '')
          + (pe.on === false ? '<p class="note" style="margin:0 0 8px">' + L('This page is removed: its sections are not built.') + '</p>' : '')
          + (p.generated ? '<p class="muted" style="margin:0 0 8px">' + L('One page per item (brand or article): the settings apply to each of them.') + '</p>' : '')
          + (mids.length > 1 ? '<label style="display:inline-flex;gap:8px;align-items:center;margin-bottom:8px"><input type="checkbox" id="e-order"' + (order ? ' checked' : '') + '> ' + L('Set the order of the middle sections') + '</label>' : '')
          + (p.order_rules.length ? '<p class="muted" style="margin:0 0 8px;font-size:13px">' + L('Order rules: {0}', p.order_rules.map(function (r) { var lb = function (i) { return (p.sections.filter(function (s) { return s.id === i; })[0] || {}).label || i; }; return r.rule === 'before' ? L('“{0}” before “{1}”', lb(r.a), lb(r.b)) : L('“{0}” not first', lb(r.a)); }).join(', ')) + '</p>' : '')
          + '<div class="matrix" style="overflow-x:auto"><table><thead><tr><th>' + (order ? L('Order') : '') + '</th><th>' + L('Section') + '</th><th>' + L('Where') + '</th><th>' + L('Shown') + '</th>' + (CUR ? '<th>' + L('On this site') + '</th>' : '') + '<th>' + L('Layout') + '</th></tr></thead><tbody>'
          + rows.map(function (s) {
            var on = (pe.sections || {})[s.id], v = (pe.variants || {})[s.id], mi = order && s.zone === 'middle' ? order.indexOf(s.id) : -1;
            return '<tr><td style="white-space:nowrap">' + (mi > -1 ? '<button type="button" class="e-up" data-s="' + s.id + '" aria-label="' + L('Move up') + '"' + (mi === 0 ? ' disabled' : '') + '>↑</button> <button type="button" class="e-down" data-s="' + s.id + '" aria-label="' + L('Move down') + '"' + (mi === order.length - 1 ? ' disabled' : '') + '>↓</button>' : '') + '</td>'
              + '<td><strong>' + esc(L(s.label)) + '</strong><small class="muted" style="display:block">' + esc(s.id) + (s.content ? '' : ' · ' + L('no demo copy: the block shows its defaults')) + '</small></td>'
              + '<td>' + esc(zones[s.zone] || s.zone) + '</td>'
              + '<td>' + (function () {
                var cv = on == null ? '' : on ? '1' : '0';
                if (s.rule === 'optional') return '<select class="e-on" data-s="' + s.id + '">' + opt('', L('Automatic'), cv) + opt('1', L('Add'), cv) + opt('0', L('Remove'), cv) + '</select>';
                if (s.removable) return '<select class="e-on" data-s="' + s.id + '">' + opt('', L(s.rule === 'apk' ? 'With an APK download' : 'Keep'), cv) + (kind === 'site' ? opt('1', L('Keep (over the type)'), cv) : '') + opt('0', L('Remove'), cv) + '</select>';
                return '<span class="muted">' + L(s.keep ? 'Always: ' + s.keep : s.rule === 'apk' ? 'With an APK download' : 'Always') + '</span>';
              })() + '</td>'
              + (CUR ? '<td>' + (!CUR[page] ? '<span class="muted">' + L('Removed') + '</span>' : CUR[page][s.id] != null ? L('Yes') + (CUR[page][s.id] ? ' <small class="muted">· ' + esc(CUR[page][s.id]) + '</small>' : '') : '<span class="muted">' + L('No') + '</span>') + '</td>' : '')
              + '<td>' + (s.locked || s.variants.length < 2 ? '<span class="muted">' + (s.variants[0] ? esc(s.variants[0]) : '–') + '</span>' : '<select class="e-v" data-s="' + s.id + '">' + opt('', L('Automatic'), v || '') + s.variants.map(function (x) { return opt(x, x, v || ''); }).join('') + '</select>') + '</td></tr>';
          }).join('') + '</tbody></table></div></div>'
          + '<p class="err" id="eerr" hidden></p>'
          + '<div class="row"><button class="primary" id="esave">' + (kind === 'type' ? L('Save and rebuild {0} sites', d.sites) : L('Save and rebuild this site')) + '</button><button type="button" id="ereset">' + L('Reset everything to Automatic') + '</button><a class="btn" href="' + back + '">' + L('Cancel') + '</a></div></form>';
        var pe2 = function () { E.pages = E.pages || {}; E.pages[page] = E.pages[page] || {}; return E.pages[page]; };
        var val = function (i) { var x = document.getElementById(i); return x ? x.value : ''; };
        var read = function () {
          E.style = {}; if (val('e-preset')) E.style.preset = val('e-preset'); if (val('e-flip') !== '') E.style.flip = val('e-flip') === '1';
          E.colors = {}; [].forEach.call(document.querySelectorAll('.e-cauto'), function (cb) { if (!cb.checked) E.colors[cb.dataset.c] = document.getElementById('e-c-' + cb.dataset.c).value; });
          E.nav = val('e-nav') || undefined; E.look = val('e-look') || undefined; E.rows = val('e-rows') || undefined; E.disclosure = val('e-disc') || undefined;
          E.menu = {}; if (val('e-mside')) E.menu.side = val('e-mside'); if (val('e-mstyle')) E.menu.style = val('e-mstyle'); if (val('e-mskip') !== '') E.menu.skip = val('e-mskip') === '1';
          [].forEach.call(document.querySelectorAll('.e-pon'), function (x) { E.pages = E.pages || {}; var q = E.pages[x.dataset.p] = E.pages[x.dataset.p] || {}; if (x.value === '') delete q.on; else q.on = x.value === '1'; });
          [].forEach.call(document.querySelectorAll('.e-on'), function (x) { var q = pe2(); q.sections = q.sections || {}; if (x.value === '') delete q.sections[x.dataset.s]; else q.sections[x.dataset.s] = x.value === '1'; });
          [].forEach.call(document.querySelectorAll('.e-v'), function (x) { var q = pe2(); q.variants = q.variants || {}; if (x.value === '') delete q.variants[x.dataset.s]; else q.variants[x.dataset.s] = x.value; });
        };
        [].forEach.call(document.querySelectorAll('.e-cauto'), function (cb) { cb.onchange = function () { document.getElementById('e-c-' + cb.dataset.c).disabled = cb.checked; }; });
        [].forEach.call(document.querySelectorAll('[data-page]'), function (b) { b.onclick = function () { read(); page = b.dataset.page; draw(); }; });
        var oc = document.getElementById('e-order');
        if (oc) oc.onchange = function () { read(); var q = pe2(); if (oc.checked) q.order = mids.slice(); else delete q.order; draw(); };
        var move = function (sid, dlt) { read(); var o = pe2().order, i = o.indexOf(sid), j = i + dlt; if (j < 0 || j >= o.length) return; o[i] = o[j]; o[j] = sid; draw(); };
        [].forEach.call(document.querySelectorAll('.e-up'), function (b) { b.onclick = function () { move(b.dataset.s, -1); }; });
        [].forEach.call(document.querySelectorAll('.e-down'), function (b) { b.onclick = function () { move(b.dataset.s, 1); }; });
        var err = document.getElementById('eerr'), save = function (edits) {
          var btn = document.getElementById('esave');
          btn.disabled = true;
          api(url, edits, 'PUT').then(function () { location.hash = back; }).catch(function (x) { err.hidden = false; err.textContent = L(x.message); btn.disabled = false; });
        };
        document.getElementById('ef').onsubmit = function (e) { e.preventDefault(); read(); save(E); };
        document.getElementById('ereset').onclick = function () { if (confirm(L('Reset every setting here to Automatic and rebuild?'))) save({}); };
      }
      draw();
    }).catch(fail);
  }

  function pageLabel(id) {
    var en = { home: 'Home', signup: 'Sign-up', payments: 'Payments', app: 'App', betting: 'Betting', casino: 'Casino', bonus: 'Bonus', responsible: 'Responsible gambling',
      review: 'Review (per brand)', compare: 'Comparison', fast: 'Fast payouts', live: 'Live casino', method: 'How we rate', ios: 'iPhone', android: 'Android', features: 'Features',
      updates: 'What\u2019s new', help: 'Help', news: 'News', guides: 'Guides', partners: 'Partner content', about: 'About', article: 'Article (per article)', reviews: 'Reviews',
      payouts: 'Payout reviews', support: 'Support reviews', write: 'Write a review', policy: 'How we moderate' }[id];
    return en ? L(en) : id;
  }

  window.GEN = { tagWarn: tagWarn, tagMsg: tagMsg, api: api, esc: esc, L: L, fail: fail, main: main, RU: RU, pageName: pageLabel, lang: function () { return LANG; } };
<?php readfile(__DIR__ . '/markets.js'); ?>
<?php readfile(__DIR__ . '/languages.js'); ?>
<?php readfile(__DIR__ . '/slots.js'); ?>
<?php readfile(__DIR__ . '/sports.js'); ?>
<?php readfile(__DIR__ . '/types.js'); ?>
<?php readfile(__DIR__ . '/docs.js'); ?>

  function route() {
    clearTimeout(poll);
    var h = location.hash.replace(/^#\/?/, '').split('/');
    if (h[0] === 'vertex' || (h[0] === 'settings' && h[1] === 'vertex')) return vertexPage();
    if (h[0] === 'settings' && h[1] === 'prompts') return promptsPage();
    if (h[0] === 'settings') return settings();
    if (h[0] === 'markets') return GEN.markets(h);
    if (h[0] === 'languages') return GEN.languages(h);
    if (h[0] === 'slots') return GEN.slots(h);
    if (h[0] === 'sports') return GEN.sports(h);
    if (h[0] === 'types') return GEN.types(h);
    if (h[0] === 'docs') return GEN.docs(h);
    if (h[0] === 'p' && h[2] === 'new') return jobForm(h[1]);
    if (h[0] === 'p') return project(h[1], h[2] === 'edit');
    if (h[0] === 'j' && h[2] === 'edit') return jobForm(null, h[1]);
    if (h[0] === 'j' && h[2] === 'brands') { // brand facts moved to the project: open its form
      return api('jobs/' + h[1]).then(function (d) { location.hash = '#/p/' + d.job.project_id + '/edit'; }).catch(fail);
    }
    if (h[0] === 'j' && h[2] === 'type' && h[3]) return editor('type', h[1], h[3]);
    if (h[0] === 's' && h[1]) return editor('site', h[1]);
    if (h[0] === 't' && h[1]) return textEditor(h[1], h[2], h[3]);
    if (h[0] === 'x' && h[1]) return textsEditor(h[1]);
    if (h[0] === 'j') return job(h[1]);
    projects();
  }
  window.addEventListener('hashchange', function () { if (UI_STALE) { location.reload(); return; } main.innerHTML = ''; chrome(); route(); }); // an updated generator: the new page
  chrome();
  route();
})();
</script>
</body>
</html>
