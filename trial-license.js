/* Single-app trial/licensing controls. */
(function () {
  'use strict';
  /* Production build uses the licensed app's established activation keys. */
  var LICENSE_KEY='osag_final_test_trial_license_activated_v1';
  var AGREEMENT_KEY='osag_final_test_eua_accepted_v1';
  var PRIVACY_KEY='osag_final_test_online_privacy_warning_accepted_v1';
  var VALIDATION_URL='./api/validate.php';
  var lockedIds=[
    'savePlain','savePlainAs','saveEncrypted','saveEncryptedAs','loadFileBtn','loadFile',
    'autoSaveDiagramBtn','lsAutoSaveBtn','exportPNG','exportJPEG','exportPDF','exportDOC',
    'exportNotesPDF','exportNotesDoc','lsSavePlain','lsSavePlainAs','lsSaveEncrypted',
    'lsSaveEncryptedAs','lsLoadBtn','lsLoadFile','lsWordBtn','lsPDFBtn',
    'timelineWordBtn','timelinePDFBtn'
  ];
  function licensed(){
    try{return localStorage.getItem(LICENSE_KEY)==='true';}catch(e){}
    return false;
  }
  function locked(el){
    if(!el||!el.closest)return false;
    for(var i=0;i<lockedIds.length;i++)if(el.closest('#'+lockedIds[i]))return true;
    if(el.closest('#vrLoadBtn, #vrLoadInput'))return true;
    var b=el.closest('button');
    if(b&&b.getAttribute('data-osag-license-export')==='1')return true;
    var t=b&&(b.getAttribute('title')||'');
    return t==='Download audio file'||t==='Export encrypted secure player (no app required)';
  }
  function notice(){alert('This feature is available in the licensed version. Activate your license to save, load, print, and export your work.');}
  function applyLocks(root){
    var scope=document;
    var on=licensed();
    document.body.classList.toggle('osag-trial-mode',!on);
    lockedIds.forEach(function(id){
      var el=scope.querySelector('#'+id);if(!el)return;
      el.disabled=!on;el.setAttribute('aria-disabled',on?'false':'true');
      if(!on)el.setAttribute('title','Available after license activation');
    });
    scope.querySelectorAll('#vrLoadBtn,#vrLoadInput,button[data-osag-license-export="1"],button[title="Download audio file"],button[title="Export encrypted secure player (no app required)"]').forEach(function(el){
      if(el.tagName==='BUTTON'&&(el.title==='Download audio file'||el.title==='Export encrypted secure player (no app required)'))el.setAttribute('data-osag-license-export','1');
      el.disabled=!on;el.setAttribute('aria-disabled',on?'false':'true');
      if(!on)el.setAttribute('title','Available after license activation');
    });
    var badge=document.getElementById('osagLicenseBadge');
    if(badge){badge.textContent=on?'Licensed':'Trial Mode';badge.classList.toggle('licensed',on);}
    var btn=document.getElementById('osagLicenseButton');
    if(btn)btn.textContent=on?'License: Active':'Activate License';
    var buyBtn=document.getElementById('osagBuyLicenseButton');
    if(buyBtn)buyBtn.style.display=on?'none':'inline-flex';
  }
  function addStyles(){
    var s=document.createElement('style');s.id='osagLicenseStyles';
    s.textContent=
      '#osagLicenseControls{position:static;z-index:1;display:flex;flex:0 0 100%;width:100%;box-sizing:border-box;flex-wrap:wrap;gap:7px;align-items:center;margin:7px 0 8px;font:12px Arial,sans-serif}'+
      '#osagLicenseBadge{padding:7px 10px;border-radius:8px;background:#fff7ed;color:#9a3412;border:1px solid #fdba74;font-weight:700;box-shadow:0 2px 8px #0002}'+
      '#osagLicenseBadge.licensed{background:#ecfdf5;color:#166534;border-color:#86efac}'+
      '#osagLicenseButton{border:0;border-radius:8px;padding:8px 12px;background:#0b5fff;color:#fff;font-weight:700;cursor:pointer}'+
      '#osagLicenseOverlay{position:fixed;inset:0;z-index:1000001;background:#0f172a99;display:none;align-items:center;justify-content:center;padding:18px;font:14px Arial,sans-serif}'+
      '#osagLicenseOverlay.open{display:flex}'+
      '#osagLicenseDialog{background:#fff;color:#172033;width:min(460px,100%);padding:24px;border-radius:12px;box-shadow:0 18px 55px #0005}'+
      '#osagLicenseDialog h2{font-size:20px;margin:0 0 10px}#osagLicenseDialog p{line-height:1.5;margin:8px 0;color:#475569}'+
      '#osagLicenseSerial{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:7px;font-size:16px;letter-spacing:1px;margin:8px 0}'+
      '#osagLicenseActions{display:flex;gap:8px;margin-top:14px}#osagLicenseActions button{flex:1;padding:10px;border:0;border-radius:7px;cursor:pointer;font-weight:700}'+
      '#osagLicenseSubmit{background:#0b5fff;color:#fff}#osagLicenseCancel{background:#e2e8f0;color:#172033}'+
      '#osagLicenseMessage{min-height:20px;font-size:13px;margin-top:10px;color:#475569}#osagLicenseMessage.error{color:#b91c1c}#osagLicenseMessage.success{color:#15803d}'+
      '#osagPrivacyOverlay{position:fixed;inset:0;z-index:1000002;background:#0f172acc;display:flex;align-items:center;justify-content:center;padding:18px;font:14px Arial,sans-serif}'+
      '#osagPrivacyDialog{background:#fff;color:#172033;width:min(560px,100%);padding:26px;border-radius:12px;box-shadow:0 18px 55px #0005}'+
      '#osagPrivacyDialog h2{font-size:20px;margin:0 0 12px}#osagPrivacyDialog p{line-height:1.6;color:#334155;margin:10px 0}'+
      '#osagPrivacyContinue{margin-top:12px;padding:10px 16px;border:0;border-radius:7px;background:#0b5fff;color:#fff;font-weight:700;cursor:pointer}'+
      'body.osag-trial-mode button:disabled{opacity:.48;cursor:not-allowed}'+
      '@media print{body.osag-trial-mode *{visibility:hidden!important}body.osag-trial-mode:after{content:"Printing and PDF export are available after license activation.";visibility:visible!important;position:fixed;top:40%;left:8%;right:8%;text-align:center;font:18px Arial,sans-serif;color:#111}}';
    document.head.appendChild(s);
  }
  function closeModal(){var o=document.getElementById('osagLicenseOverlay');if(o)o.classList.remove('open');}
  async function activate(){
    var input=document.getElementById('osagLicenseSerial'),submit=document.getElementById('osagLicenseSubmit'),msg=document.getElementById('osagLicenseMessage');
    var serial=input.value.trim();
    if(serial.length<19){msg.className='error';msg.textContent='Please enter the complete 16-character serial number.';return;}
    submit.disabled=true;submit.textContent='Verifying...';msg.className='';msg.textContent='Connecting to the license server...';
    try{
      var res=await fetch(VALIDATION_URL,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({serial:serial})});
      var data=await res.json();
      if(!res.ok||!data||!data.success)throw new Error(data&&data.message?data.message:'The serial number could not be verified.');
      localStorage.setItem(LICENSE_KEY,'true');
      localStorage.setItem(AGREEMENT_KEY,'true');
      localStorage.setItem('osag_final_test_license_version_v1',String(data.version||''));
      localStorage.setItem('osag_final_test_license_activated_at_v1',new Date().toISOString());
      msg.className='success';msg.textContent='License activated. Licensed features are now available.';
      applyLocks();setTimeout(closeModal,900);
    }catch(e){msg.className='error';msg.textContent=e&&e.message?e.message:'Activation failed. Please try again while online.';}
    finally{submit.disabled=false;submit.textContent='Activate';}
  }
  function positionControls(){
    var controls=document.getElementById('osagLicenseControls');
    if(!controls)return;
    var lifeStory=document.getElementById('lifestoryView');
    var isLifeStory=!!(lifeStory&&lifeStory.classList.contains('ls-visible'));
    if(isLifeStory){
      var header=document.getElementById('lsSidebarHeader');
      var buttons=document.getElementById('lsSidebarButtons');
      if(header&&buttons&&controls.parentNode!==header){
        if(buttons.nextSibling)header.insertBefore(controls,buttons.nextSibling);
        else header.appendChild(controls);
      }
    }else{
      var sidebar=document.querySelector('body > .sidebar');
      var toolbar=sidebar&&sidebar.querySelector(':scope > .toolbar');
      if(sidebar&&toolbar&&controls.parentNode!==sidebar){
        if(toolbar.nextSibling)sidebar.insertBefore(controls,toolbar.nextSibling);
        else sidebar.appendChild(controls);
      }
    }
  }
  function buildUI(){
    if(document.getElementById('osagLicenseControls'))return;
    var controls=document.createElement('div');controls.id='osagLicenseControls';
    controls.innerHTML='<span id="osagLicenseBadge" role="status">Trial Mode</span><button type="button" id="osagLicenseButton">Activate License</button>';
    document.body.appendChild(controls);
    positionControls();
    var overlay=document.createElement('div');overlay.id='osagLicenseOverlay';
    overlay.innerHTML='<section id="osagLicenseDialog" role="dialog" aria-modal="true" aria-labelledby="osagLicenseTitle"><h2 id="osagLicenseTitle">Activate Your License</h2><p>Enter the serial number received with your purchase. Activation unlocks file saving, loading, printing, and exporting in this same app.</p><input id="osagLicenseSerial" type="text" maxlength="19" autocomplete="off" spellcheck="false" placeholder="OSAG-XXXXXXXXXXXXXX or XXXX-XXXX-XXXX-XXXX" aria-label="License serial number"><p>Activation requires an internet connection. After activation, the app remembers the license and can continue to be used offline.</p><p>By activating, you confirm that you have read and agree to the <a href="./eua.html" target="_blank" rel="noopener">End User Agreement</a>.</p><div id="osagLicenseActions"><button type="button" id="osagLicenseCancel">Cancel</button><button type="button" id="osagLicenseSubmit">Activate</button></div><div id="osagLicenseMessage" role="status" aria-live="polite"></div></section>';
    document.body.appendChild(overlay);
    var buyBtn=document.getElementById('osagBuyLicenseButton');
    if(buyBtn)buyBtn.addEventListener('click',function(){window.location.href='https://selfhelpprojects.com/blog/buy-genogram-app/';});
    document.getElementById('osagLicenseButton').addEventListener('click',function(){
      if(licensed()){alert('This app is already activated in this browser.');return;}
      overlay.classList.add('open');document.getElementById('osagLicenseSerial').focus();
    });
    document.getElementById('osagLicenseCancel').addEventListener('click',closeModal);
    overlay.addEventListener('click',function(e){if(e.target===overlay)closeModal();});
    document.getElementById('osagLicenseSubmit').addEventListener('click',activate);
    document.getElementById('osagLicenseSerial').addEventListener('input',function(){
      var raw=this.value.replace(/[^A-Za-z0-9]/g,'').toUpperCase(),parts=[];
      if(raw.slice(0,4)==='OSAG'){
        raw=raw.slice(0,18);
        this.value='OSAG-'+raw.slice(4);
      }else{
        raw=raw.slice(0,16);
        for(var i=0;i<raw.length;i+=4)parts.push(raw.slice(i,i+4));
        this.value=parts.join('-');
      }
    });
    applyLocks();
  }
  function guards(){
    document.addEventListener('click',function(e){if(!licensed()&&locked(e.target)){e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();notice();}},true);
    document.addEventListener('change',function(e){if(!licensed()&&locked(e.target)){e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();if('value'in e.target)e.target.value='';notice();}},true);
    document.addEventListener('keydown',function(e){if(!licensed()&&(e.ctrlKey||e.metaKey)&&String(e.key).toLowerCase()==='p'){e.preventDefault();e.stopPropagation();notice();}},true);
    window.addEventListener('beforeprint',function(){if(!licensed())notice();});
    // Guard the timer callback itself, including timers restored from prior Auto-Save settings.
    if(typeof window.executeAutoSave==='function'){
      var original=window.executeAutoSave;
      window.executeAutoSave=function(){if(!licensed())return Promise.resolve(false);return original.apply(this,arguments);};
    }
    if(typeof window.writeToFile==='function'){
      var originalWrite=window.writeToFile;
      window.writeToFile=function(){if(!licensed()){notice();return Promise.resolve(false);}return originalWrite.apply(this,arguments);};
    }
  }
  function showOnlinePrivacyWarning(){
    if(!navigator.onLine)return;
    try{if(localStorage.getItem(PRIVACY_KEY)==='true')return;}catch(e){}
    if(document.getElementById('osagPrivacyOverlay'))return;
    var overlay=document.createElement('div');overlay.id='osagPrivacyOverlay';
    overlay.innerHTML='<section id="osagPrivacyDialog" role="dialog" aria-modal="true" aria-labelledby="osagPrivacyTitle"><h2 id="osagPrivacyTitle">Online Use Privacy Warning</h2><p><strong>Information entered while this app is connected to the internet is not private.</strong> Do not enter confidential or sensitive information while using the online version.</p><p>For confidential use, install the PWA and use it offline. The app is designed to continue working offline after installation and initial setup.</p><button type="button" id="osagPrivacyContinue">I understand — continue</button></section>';
    document.body.appendChild(overlay);
    document.getElementById('osagPrivacyContinue').addEventListener('click',function(){
      try{localStorage.setItem(PRIVACY_KEY,'true');}catch(e){}
      overlay.remove();
    });
  }
  function init(){
    addStyles();buildUI();positionControls();guards();applyLocks();showOnlinePrivacyWarning();
    var lifeStoryView=document.getElementById('lifestoryView');
    if(lifeStoryView){
      var viewObserver=new MutationObserver(positionControls);
      viewObserver.observe(lifeStoryView,{attributes:true,attributeFilter:['class']});
    }
    window.addEventListener('online',showOnlinePrivacyWarning);
    var observer=new MutationObserver(function(ms){ms.forEach(function(m){m.addedNodes.forEach(function(n){if(n&&n.nodeType===1)applyLocks(n);});});});
    observer.observe(document.body,{childList:true,subtree:true});
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
  window.osagLicense={isLicensed:licensed,refresh:applyLocks};
})();