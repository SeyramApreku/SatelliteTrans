/* AI assistance ~10% · Student work ~90%. Keep both sides of a negotiation current while preserving unfinished forms. */
(() => {
    'use strict';
    const chat = document.getElementById('conversation');
    if (!chat || !window.fetch) return;
    const messages = chat.querySelector('.thread-log');
    const read = chat.querySelector('.read-receipt');
    const send = chat.querySelector('.send-note');
    const info = chat.querySelector('.chat-state');
    const jump = document.querySelector('.to-thread span');
    const headers = {'X-Requested-With':'fetch'};
    const url = new URL(chat.querySelector('.refresh-chat').href);
    url.hash = '';
    let busy = false, again = false, reading = false, stopped = false;
    const last = () => messages.lastElementChild?.dataset.message || '0';
    const bottom = () => messages.scrollHeight-messages.scrollTop-messages.clientHeight<26;
    const seen = 'IntersectionObserver' in window ? new IntersectionObserver(entries=>{
        if (entries.some(e=>e.target===messages.lastElementChild && e.isIntersecting)) acknowledge();
    }) : null;
    function observe() {
        seen?.disconnect();
        if (!read.hidden && messages.lastElementChild) seen?.observe(messages.lastElementChild);
    }
    function pause() {
        stopped=true;
        info.textContent='Please log in again to continue. Copy any unfinished text before reloading.';
    }
    function post(form, action) {
        const data=new FormData(form);
        data.set('action',action);
        return fetch(url,{method:'POST',body:data,headers,redirect:'manual'});
    }
    async function acknowledge() {
        if (read.hidden || reading || document.hidden || !bottom()) return;
        const through = last();
        reading=true;
        try {
            const result=await post(read,'read');
            if(result.status===204 && last()===through) {
                read.hidden=true;
                jump.textContent='Conversation';
            }
        } catch { /* The manual button remains available. */ }
        finally { reading=false; if(last()!==through) observe(); }
    }
    function changed() {
        // Never replace an offer in the middle of a decision. Ask the user to look at the new terms.
        document.querySelector('.change-alert').hidden=false;
        chat.querySelector('.change-link').hidden=false;
        document.querySelectorAll('#offer button[name=action]').forEach(b=>b.disabled=true);
    }
    async function refresh(force=false) {
        if (stopped || (document.hidden && !force)) return;
        if (busy) { again=true; return; }
        busy=true;
        try {
            const updates=new URL(url);
            updates.searchParams.set('after',last());
            const result=await fetch(updates,{headers,cache:'no-store',redirect:'manual'});
            if ([401,403,404].includes(result.status)) return pause();
            if (result.status===204) {
                if(force || info.dataset.retry) info.textContent='You’re up to date.';
                delete info.dataset.retry;
                return;
            }
            if(!result.ok) throw new Error();
            const data=await result.json();
            // The endpoint renders the same escaped list items as the initial PHP page.
            const fragment=document.createElement('template');
            fragment.innerHTML=data.items;
            const event=fragment.content.querySelector('.event');
            const incoming=fragment.content.querySelector('.incoming');
            const follow=force || bottom();
            messages.append(fragment.content);
            if (event) changed();
            if (follow) messages.scrollTop=messages.scrollHeight;
            if (incoming) {
                read.hidden=false;
                jump.textContent='New messages';
            }
            read.elements.through.value=last();
            observe();
            delete info.dataset.retry;
            info.textContent=follow?'': 'New activity below.';
        } catch {
            info.dataset.retry='1';
            info.textContent='Couldn’t check for replies. We’ll try again shortly.';
        } finally {
            busy=false;
            if (again) { again=false; refresh(true); }
        }
    }
    send.addEventListener('submit',async event=>{
        event.preventDefault();
        const input=send.elements.message;
        const button=send.querySelector('button');
        if(button.disabled) return;
        if(!input.value.trim()){info.textContent='Write a message first.';input.focus();return;}
        const sent=input.value;
        button.disabled=true;
        info.textContent='Sending…';
        try {
            const result=await post(send,'message');
            if ([0,401,403].includes(result.status)) return pause();
            if(result.status!==204) throw new Error();
            if(input.value===sent) input.value='';
            info.textContent='Sent.';
            await refresh(true);
        } catch {
            info.textContent='Couldn’t confirm delivery. Refresh the discussion before resending.';
        } finally { button.disabled=false; }
    });
    read.addEventListener('submit',event=>{
        if(!bottom()) return;
        event.preventDefault();
        acknowledge();
    });
    chat.querySelector('.refresh-chat').addEventListener('click',event=>{
        if (stopped || event.metaKey || event.ctrlKey) return;
        event.preventDefault();refresh(true);
    });
    messages.scrollTop=messages.scrollHeight;
    messages.addEventListener('scroll',()=>{if(bottom() && !read.hidden) observe();},{passive:true});
    observe();
    document.addEventListener('visibilitychange',()=>{if(!document.hidden){observe();refresh();}});
    window.setInterval(()=>refresh(),12000);
})();
