<?php

namespace App\Services\Invitation;

use App\Data\InvitationViewData;
use App\Models\Invitation;
use App\Models\Template;

class TemplateRenderer
{
    public function __construct(
        private readonly InvitationDataService $dataService,
        private readonly TemplateSnapshotService $snapshotService,
    ) {}

    public function renderSample(Template $template, ?string $guestName = null, ?string $csrfToken = null): string
    {
        $data = $this->dataService->forSample($template, $guestName, $csrfToken);

        return $this->resolve($data)->render($template->contents(), $data);
    }

    public function renderInvitation(
        Invitation $invitation,
        ?string $guestName = null,
        bool $preview = false,
        ?string $csrfToken = null,
        ?string $publicStatus = null,
        ?array $activationPrompt = null,
        bool $adminEdit = false,
    ): string {
        $data = $this->dataService->forInvitation(
            $invitation,
            $guestName,
            $preview,
            $csrfToken,
            $publicStatus,
            $activationPrompt,
            $adminEdit,
        );

        $html = $this->resolve($data)->render($this->snapshotService->htmlFor($invitation), $data);

        if ($adminEdit && $data->invitationId) {
            $html = $this->injectAdminFocalEditor($html, $data);
        }

        return $html;
    }

    private function injectAdminFocalEditor(string $html, InvitationViewData $data): string
    {
        // The public page may be served from a different host than APP_URL
        // (for example the Vercel deployment while APP_URL is the custom
        // domain). A relative endpoint keeps the PATCH same-origin so the
        // session cookie and CSRF token are actually sent.
        $endpoint = route('invitations.photo-positions.update', $data->invitationId, false);
        $csrf = (string) ($data->csrfToken ?? csrf_token());
        // An empty PHP array encodes as [], and JSON.stringify() drops every
        // string key from a JavaScript array, so the saved payload would be
        // empty. Force an object at every level.
        $positions = json_encode(
            (object) $data->photoPositions,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT,
        ) ?: '{}';
        $endpointJs = $this->jsString($endpoint);
        $csrfJs = $this->jsString($csrf);
        $script = <<<HTML
<style>
.ud-focal-admin-bar{position:fixed;z-index:99999;left:12px;bottom:12px;background:#1f2937;color:#fff;padding:10px 12px;border-radius:10px;font:600 12px/1.3 system-ui,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.25);max-width:min(92vw,360px)}
.ud-focal-admin-bar button{margin-top:8px;background:#f59e0b;color:#111;border:0;border-radius:8px;padding:7px 10px;font:700 12px system-ui;cursor:pointer}
.ud-focal-admin-bar small{display:block;font-weight:500;opacity:.85;margin-top:4px}
[data-focal-group]{outline:2px dashed rgba(245,158,11,.0);outline-offset:2px;cursor:grab;transition:outline-color .15s}
[data-focal-group].ud-focal-hover{outline-color:rgba(245,158,11,.9)}
[data-focal-group].ud-focal-drag{cursor:grabbing;outline-color:#f59e0b;user-select:none}
</style>
<div class="ud-focal-admin-bar" id="ud-focal-admin-bar">Mode Admin: Atur Posisi Foto<small>Klik & geser pada foto untuk mengatur fokus. Lepas untuk simpan.</small><button type="button" id="ud-focal-admin-done">Selesai</button></div>
<script>
(function(){
  var endpoint=$endpointJs;
  var csrf=$csrfJs;
  var positions=$positions;
  var pending=null,timer=null,dirty=false;
  var INTERACTIVE='a,button,input,select,textarea,label,[role="button"]';
  function clamp(v){return Math.max(0,Math.min(100,Math.round(v*100)/100));}
  function isDefault(p){return Math.abs(p.x-50)<0.01 && Math.abs(p.y-50)<0.01;}
  function setPos(group,key,p){
    if(!positions[group]||typeof positions[group]!=='object') positions[group]={};
    var isSingle=['cover','groom','bride','share'].indexOf(group)>=0;
    if(isSingle){ if(isDefault(p)) delete positions[group]; else positions[group]={x:p.x,y:p.y}; }
    else { var k=String(key); if(isDefault(p)){ delete positions[group][k]; if(Object.keys(positions[group]).length===0) delete positions[group]; } else positions[group][k]={x:p.x,y:p.y}; }
  }
  function status(msg){ var b=document.getElementById('ud-focal-admin-bar'); var s=b?b.querySelector('small'):null; if(s) s.textContent=msg; }
  function save(){
    fetch(endpoint,{method:'PATCH',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',body:JSON.stringify({photo_positions:positions})})
      .then(function(r){ status(r.ok?'Posisi foto tersimpan.':'Gagal menyimpan posisi foto.'); })
      .catch(function(){ status('Gagal menyimpan posisi foto.'); });
  }
  function scheduleSave(){ clearTimeout(timer); timer=setTimeout(save,400); }
  function localPoint(el,clientX,clientY){
    var r=el.getBoundingClientRect(); if(!r.width||!r.height) return null;
    return {x:clamp(((clientX-r.left)/r.width)*100), y:clamp(((clientY-r.top)/r.height)*100)};
  }
  function apply(el,p){
    var tag=el.tagName.toLowerCase(); var value=p.x+'% '+p.y+'%';
    if(tag==='img'){ el.style.objectFit='cover'; el.style.objectPosition=value; }
    else { el.style.backgroundSize='cover'; el.style.setProperty('background-position',value,'important'); }
    // Elementor paints a slideshow background on a child slide element, so the
    // wrapper's own background-position is invisible while dragging. The
    // server-side override is !important, so the live value must match it.
    var slides=el.querySelectorAll('.elementor-background-slideshow__slide__image');
    for(var i=0;i<slides.length;i++){ slides[i].style.setProperty('background-position',value,'important'); }
  }
  var drag=null;
  document.querySelectorAll('[data-focal-group]').forEach(function(el){
    el.addEventListener('mouseenter',function(){el.classList.add('ud-focal-hover');});
    el.addEventListener('mouseleave',function(){el.classList.remove('ud-focal-hover'); if(!drag||drag.el!==el)el.classList.remove('ud-focal-drag');});
    function start(e){
      // Never hijack a tap on a link or button inside the section. On Android a
      // preventDefault() in touchstart cancels the following click, which made
      // the "Open Invitation" button unresponsive in admin mode.
      if(e.target&&e.target.closest&&e.target.closest(INTERACTIVE)) return;
      var t=e.touches?e.touches[0]:e; var p=localPoint(el,t.clientX,t.clientY); if(!p) return;
      drag={el:el,group:el.getAttribute('data-focal-group'),key:el.getAttribute('data-focal-key')};
      el.classList.add('ud-focal-drag'); move(e);
    }
    function move(e){ if(!drag||drag.el!==el) return; var t=e.touches?e.touches[0]:e; var p=localPoint(el,t.clientX,t.clientY); if(!p) return; apply(el,p); setPos(drag.group,drag.key===''?null:drag.key,p); scheduleSave(); }
    el.addEventListener('mousedown',start);
    el.addEventListener('touchstart',start,{passive:false});
    window.addEventListener('mousemove',move);
    window.addEventListener('touchmove',function(e){ if(drag&&drag.el===el){ e.preventDefault(); move(e); } },{passive:false});
  });
  window.addEventListener('mouseup',function(){ if(drag){ drag.el.classList.remove('ud-focal-drag'); drag=null; clearTimeout(timer); save(); } });
  window.addEventListener('touchend',function(){ if(drag){ drag.el.classList.remove('ud-focal-drag'); drag=null; clearTimeout(timer); save(); } });
  var done=document.getElementById('ud-focal-admin-done');
  if(done){ done.addEventListener('click',function(){ clearTimeout(timer); save(); var b=document.getElementById('ud-focal-admin-bar'); if(b) b.remove(); }); }
})();
</script>
HTML;
        $pos = strripos($html, '</body>');

        return $pos !== false ? substr($html, 0, $pos).$script.substr($html, $pos) : $html.$script;
    }

    private function jsString(string $value): string
    {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function resolve(InvitationViewData $data): AbstractTemplateRenderer
    {
        return match ($data->key) {
            'tema1' => new Tema1Renderer,
            'tema2' => new Tema2Renderer,
            'tema3' => new Tema3Renderer,
            'tema4' => new Tema4Renderer,
            'tema5' => new Tema5Renderer,
            'tema6' => new Tema6Renderer,
            'tema7' => new Tema7Renderer,
            'tema8' => new Tema8Renderer,
            'tema9' => new Tema9Renderer,
            'tema10' => new Tema10Renderer,
            default => throw new \InvalidArgumentException("Unsupported template renderer [{$data->key}]."),
        };
    }

    public function keyFor(Template $template): string
    {
        $key = $template->config['renderer'] ?? $template->slug;

        return Template::hasRenderer($key) ? (string) $key : 'tema1';
    }
}
