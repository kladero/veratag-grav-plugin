(() => {
  'use strict';
  const tag = window.__GRAV_PAGE_TAG;
  if (typeof tag !== 'string' || tag === '') throw new Error('Native plugin page registration is unavailable.');
  if (customElements.get(tag)) return;
  const pages = new Set(['general','disclosures','synchronization','settings']);
  const routes = new Map([
    ['settings',['GET','POST']],['visitor-disclosure-language-settings',['GET','PUT']],
    ['host-setup',['POST']],['verification-file',['GET','POST','DELETE']],
    ['pull-synchronization/status',['GET']],['pull-synchronization/run',['POST']],
    ['raw-disclosures',['GET']],['content-overview',['GET']],['content-overview/page-urls',['GET']],
    ['render-script-sync/status',['GET']],['render-script-sync/pull',['POST']],
    ['push-api',['GET','PUT','DELETE']],['push-api/enabled',['PATCH']],['push-api/recent',['GET']],
    ['unregister-from-channel',['POST']],
  ]);
  class VeratagPage extends HTMLElement {
    #frame;
    #generation = 0;
    #routeChange = (event) => this.#show(event.detail.path);
    // The frame fills the visible height and scrolls inside. It must not grow with its content: the shared UI is
    // at least one viewport tall, so a content-sized frame would grow again after every resize.
    #fit = () => {
      if (!this.#frame) return;
      const top = this.#frame.getBoundingClientRect().top;
      this.#frame.style.height = Math.max(480, window.innerHeight - top - 24) + 'px';
    };
    connectedCallback() {
      this.addEventListener('route-change',this.#routeChange);
      window.addEventListener('resize',this.#fit);
      this.#show(this.getAttribute('path') || 'general');
    }
    disconnectedCallback() {
      this.#generation++;
      this.removeEventListener('route-change',this.#routeChange);
      window.removeEventListener('resize',this.#fit);
      this.#frame?.remove();
    }
    async #show(path) {
      const generation=++this.#generation;
      this.#frame?.remove();
      this.textContent='Loading vera[tag]…';
      const page=path===''?'general':path;
      if(!pages.has(page)){this.textContent='Unknown vera[tag] administration page.';return;}
      try {
        const api=window.__GRAV_API;
        if(!api||typeof api.get!=='function'||typeof window.__GRAV_NAVIGATE!=='function'||typeof window.__GRAV_ADMIN_BASE!=='string') throw new Error('The required native administration API client is unavailable.');
        const context=await api.get('/veratag/host-context');
        if(generation!==this.#generation)return;
        if(!context||typeof context.displayName!=='string'||typeof context.assetsBaseUrl!=='string')throw new Error('Invalid authenticated administration context.');
        const language=window.__GRAV_I18N?.locale;
        if(typeof language!=='string'||language.trim()==='')throw new Error('The native administration language is unavailable.');
        const assets=new URL(context.assetsBaseUrl);
        if(assets.origin!==location.origin||!assets.pathname.endsWith('/assets/')||assets.search||assets.hash)throw new Error('Administration assets must be same-origin.');
        const settings=new URL(window.__GRAV_ADMIN_BASE+'/plugin/veratag/settings',location.origin);
        const request=async(relative,method,body)=>{
          if(typeof relative!=='string'||typeof method!=='string'||relative.includes('#'))throw new Error('Invalid administration request.');
          const separator=relative.indexOf('?');const path=separator===-1?relative:relative.slice(0,separator);
          if(!routes.get(path)?.includes(method)||(separator!==-1&&!['content-overview','push-api/recent'].includes(path)))throw new Error('Administration request not permitted.');
          if(method==='GET') {
            if(body!==undefined)throw new Error('GET does not accept a request body.');
            // Admin2 owns authentication, environment selection and renewal.
            const params=Object.create(null);
            const indices=new Map();
            if(separator!==-1)for(const [key,value] of new URLSearchParams(relative.slice(separator+1))){
              if(key.endsWith('[]')){
                const base=key.slice(0,-2);const index=indices.get(base)??0;
                params[`${base}[${index}]`]=value;indices.set(base,index+1);
              }else{
                if(Object.hasOwn(params,key))throw new Error('Duplicate scalar query parameter.');
                params[key]=value;
              }
            }
            return api.get('/veratag/'+path,params);
          }
          if(method==='POST')return api.post('/veratag/'+path,body);
          if(method==='PUT')return api.put('/veratag/'+path,body);
          if(method==='PATCH')return api.patch('/veratag/'+path,body);
          if(method==='DELETE')return api.delete('/veratag/'+path,body);
          throw new Error('Unsupported request method.');
        };
        const frame=document.createElement('iframe');this.#frame=frame;
        frame.title='vera[tag] administration';frame.style.width='100%';frame.style.border='0';frame.style.display='block';
        frame.setAttribute('sandbox','allow-same-origin allow-scripts allow-popups allow-popups-to-escape-sandbox');
        frame.srcdoc='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; script-src \'self\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data: https:; font-src \'self\'; connect-src \'none\'; base-uri \'none\'; form-action \'none\'"><title>vera[tag] Grav | Kladero</title></head><body><div id="veratag-admin-root"></div></body></html>';
        frame.addEventListener('load',()=>{
          if(generation!==this.#generation)return;
          try {
            const doc=frame.contentDocument;const child=frame.contentWindow;
            if(!doc||!child)throw new Error('Cannot initialize isolated administration canvas.');
            doc.documentElement.lang=language;
            const icon=(name)=>new URL('icons/l/'+name+'.svg',assets).href;
            child.veratagAdminConfig=Object.freeze({cmsDisplayName:'Grav',integrationKind:'plugin',userLanguage:language,assetsBaseUrl:assets.href,currentPage:page,
              restApiBaseUrl:window.__GRAV_API_SERVER_URL+window.__GRAV_API_PREFIX+'/veratag/',request,channelDashboardUrl:'',settingsPageUrl:settings.href,
              iconsBaseUrl:new URL('icons/',assets).href,statusIcons:{success:icon('circle-check-big'),failure:icon('circle-x')},
              formIcons:{selectChevron:icon('chevron-right'),server:icon('server'),userRound:icon('user-round')},currentUserDisplayName:context.displayName,
              wordmarkUrl:new URL('logos/veratag/vera-tag-wordmark.svg',assets).href});
            doc.addEventListener('click',event=>{
              const anchor=event.target?.closest?.('a');
              if(anchor?.href===settings.href){event.preventDefault();window.__GRAV_NAVIGATE(settings.pathname);}
            });
            const root=doc.getElementById('veratag-admin-root');if(!root)throw new Error('Administration mount is unavailable.');
            const stylesheet=doc.createElement('link');stylesheet.rel='stylesheet';stylesheet.href=new URL('admin/veratag-admin-ui.css',assets).href;doc.head.append(stylesheet);
            const script=doc.createElement('script');script.type='module';script.src=new URL('admin/veratag-admin-ui.js',assets).href;
            script.addEventListener('error',()=>{root.textContent='The compiled vera[tag] administration bundle is missing or could not load.';});
            doc.head.append(script);
            this.#fit();
          } catch(error) {this.textContent=error instanceof Error?error.message:'Cannot initialize vera[tag].';}
        });
        this.replaceChildren(frame);
        this.#fit();
      } catch(error) {if(generation===this.#generation)this.textContent=error instanceof Error?error.message:'Cannot load vera[tag].';}
    }
  }
  customElements.define(tag,VeratagPage);
})();
