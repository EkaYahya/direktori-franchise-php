(function(){
'use strict';window.dataLayer=window.dataLayer||[];
document.querySelectorAll('[data-lead-form]').forEach(function(form){var started=false;form.addEventListener('focusin',function(){if(!started){started=true;dataLayer.push({event:'form_start',page_path:location.pathname});}});});
document.addEventListener('click',function(e){var a=e.target.closest('a[data-whatsapp],a[href^="https://wa.me/"]');if(!a)return;dataLayer.push({event:'whatsapp_click',brand:a.dataset.brand||'',page_path:location.pathname,lead_source:a.dataset.source||window.sfAttributionSource||'direct'});});
})();
