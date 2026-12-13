/* AI assistance ~10% · Student work ~90%. The student requested immediate feedback, Ghanaian dates and a quote dialogue. */
(() => {
    'use strict';
    function help(field) {
        const area = document.createElement('small');
        area.id = 'error-' + field.name;
        area.className = 'field-feedback';
        area.setAttribute('aria-live','polite');
        field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'),area.id].filter(Boolean).join(' '));
        (field.closest('.date-control,.password-line') || field).after(area);
        return area;
    }

    function watch(field, reason, whileTyping=false) {
        const area = help(field);
        let visited = false;
        function update(force=false) {
            visited ||= force;
            const issue = reason();
            field.setCustomValidity(issue);
            const visible = visited || (whileTyping && field.value !== '');
            const text = visible ? issue : '';
            if (text !== area.textContent) area.textContent = text;
            if (text) field.setAttribute('aria-invalid','true');
            else field.removeAttribute('aria-invalid');
        }
        field.addEventListener('input',()=>update());
        field.addEventListener('change',()=>update());
        field.addEventListener('blur',()=>update(true));
        field.addEventListener('invalid',()=>update(true));
        return update;
    }

    const auth = document.querySelector('.profile-fields');
    const register = auth?.dataset.page==='register';
    const rules = [
        ['10+ characters',v=>Array.from(v).length>=10],
        ['Uppercase',v=>/[A-Z]/.test(v)], ['Lowercase',v=>/[a-z]/.test(v)],
        ['Number',v=>/[0-9]/.test(v)], ['Symbol',v=>/[^a-zA-Z0-9\s]/.test(v)]
    ];
    function passwordIssue(value) {
        if (!value) return 'Enter your password.';
        if (new TextEncoder().encode(value).length>72) return 'Shorten this password to 72 bytes or fewer.';
        const missing = rules.filter(rule=>!rule[1](value));
        return missing.length ? 'Still needed — ' + missing.map(r=>r[0].toLowerCase()).join(', ') + '.' : '';
    }

    if (auth) {
        const {password,confirmation,email,name} = auth.elements;
        if (name) watch(name,()=> name.value.trim().length<2 ? 'Enter your name using at least two characters.' : '');
        if (email && !email.readOnly) {
            watch(email,()=>{
                const value=email.value.trim();
                if (!value) return 'Enter your email address.';
                const local=value.split('@')[0];
                if (email.validity.typeMismatch || !/^[^@\s]+@[^@\s.]+(?:\.[^@\s.]+)+$/.test(value)
                    || local.startsWith('.') || local.endsWith('.') || local.includes('..') || local.length>64)
                    return 'Use an email like name@example.com.';
                return '';
            });
        }
        [password,confirmation].filter(Boolean).forEach(field=>{
            const row=document.createElement('span');
            row.className='password-line';
            const toggle=document.createElement('button');
            toggle.type='button';
            toggle.textContent='Show';
            toggle.setAttribute('aria-label',field===password?'Show password':'Show password confirmation');
            toggle.setAttribute('aria-pressed','false');
            field.before(row);
            row.append(field,toggle);
            toggle.addEventListener('click',()=>{
                const show=field.type==='password';
                field.type=show?'text':'password';
                toggle.textContent=show?'Hide':'Show';
                toggle.setAttribute('aria-label',(show?'Hide':'Show')+(field===password?' password':' password confirmation'));
                toggle.setAttribute('aria-pressed', String(show));
            });
        });
        if (password && register) {
            const list = document.getElementById('rule');
            list.replaceChildren();
            list.className='criteria';
            const items = rules.map(([label])=>{
                const item=document.createElement('span');
                item.textContent=label;
                list.append(item);
                return item;
            });
            const sync = watch(confirmation,()=>{
                if (!confirmation.value) return 'Confirm your password.';
                return password.value!==confirmation.value ? 'The two passwords don’t match.' : '';
            },true);
            watch(password,()=>{
                rules.forEach(([,test],i)=>items[i].classList.toggle('met',test(password.value)));
                sync();
                return passwordIssue(password.value);
            },true);
        } else if (password) {
            // No account lookup on blur. Only the server verifies the credentials at login.
            watch(password,()=> password.value ? '' : 'Enter your password.');
            const tip=helpForLogin(password);
            function helpForLogin(field) {
                const tip = document.createElement('small');
                tip.className='login-hint';
                field.closest('.password-line').after(tip);
                return tip;
            }
            const remind=()=>tip.textContent=password.value && passwordIssue(password.value)
                ? 'Passwords normally have at least 10 characters, both letter cases, a number and a symbol.' : '';
            password.addEventListener('blur',remind);
            password.addEventListener('input',()=>{ if(tip.textContent) remind(); });
        }
    }

    document.querySelectorAll('input[type="tel"]').forEach(field=>{
        watch(field,()=>/^\+?[0-9]{9,15}$/.test(field.value.replace(/[ ()-]/g,''))?
            '' : 'Use 9 to 15 digits, for example 024 000 0000.');
    });

    // Keep the visible value DD/MM/YYYY regardless of browser language. Use UTC dates
    // to compare calendar days with the min/max dates sent by the Ghana-based server.
    const pad=n=>String(n).padStart(2,'0');
    const display=d=>pad(d.getUTCDate())+'/'+pad(d.getUTCMonth()+1)+'/'+d.getUTCFullYear();
    const day=(y,m,d)=>new Date(Date.UTC(y,m,d));
    function parse(value) {
        if (!/^\d{2}\/\d{2}\/\d{4}$/.test(value)) return null;
        const [d,m,y] = value.split('/').map(Number);
        const result=day(y,m-1,d);
        return display(result)===value ? result : null;
    }
    function calendar(field) {
        const wrap=field.closest('.date-entry');
        const toggle=wrap.querySelector('.pick-day');
        const panel=wrap.querySelector('.month-panel');
        const min=new Date(field.dataset.first+'T00:00:00Z');
        const max=new Date(field.dataset.last+'T00:00:00Z');
        const heading=new Intl.DateTimeFormat('en-GB',{month:'long',year:'numeric',timeZone:'UTC'});
        field.addEventListener('input',event=>{
            if (event.inputType?.startsWith('delete') || field.selectionStart!==field.value.length) return;
            const digits=field.value.replace(/\D/g,'').slice(0,8);
            field.value=[digits.slice(0,2),digits.slice(2,4),digits.slice(4)].filter(Boolean).join('/');
        });
        watch(field,()=>{
            const date=parse(field.value);
            if (!date) return 'Enter a real date as DD/MM/YYYY.';
            if (date<min) return 'Choose '+display(min)+' or a later date.';
            if (date>max) return 'Choose '+display(max)+' or earlier, by the pickup date.';
            return '';
        });
        function close() { panel.hidden=true; toggle.setAttribute('aria-expanded','false'); }
        function button(label,onClick) {
            const b=document.createElement('button');
            b.type='button'; b.textContent=label; b.addEventListener('click',onClick);
            return b;
        }
        function render(date) {
            const y=date.getUTCFullYear(),m=date.getUTCMonth();
            const head=document.createElement('div');
            head.className='cal-top';
            const caption=document.createElement('strong');
            caption.textContent=heading.format(date);
            caption.setAttribute('aria-live','polite');
            const grid=document.createElement('div');
            grid.className='cal-grid';
            const move=shift=>{
                const destination = day(y,m+shift,1);
                render(destination);
                const selected = panel.querySelector(shift===-1?'.cal-prev':'.cal-next');
                (selected.disabled?panel.querySelector('.cal-grid button:enabled'):selected)?.focus();
            };
            const prev=button('‹',()=>move(-1)), next=button('›',()=>move(1));
            prev.setAttribute('aria-label','Previous month'); next.setAttribute('aria-label','Next month');
            prev.className='cal-prev';next.className='cal-next';
            prev.disabled=day(y,m,0)<min;next.disabled=day(y,m+1,1)>max;
            head.append(prev,caption,next);
            for(const letter of ['Mo','Tu','We','Th','Fr','Sa','Su']) {
                const cell=document.createElement('small'); cell.textContent=letter;grid.append(cell);
            }
            for(let i=0;i<(day(y,m,1).getUTCDay()+6)%7;i++) grid.append(document.createElement('span'));
            for(let i=1;i<=day(y,m+1,0).getUTCDate();i++) {
                const d=day(y,m,i);
                const b=button(i,()=>{
                    field.value=display(d);
                    field.dispatchEvent(new Event('change',{bubbles:true}));
                    close(); field.focus();
                });
                b.disabled=d<min || d>max;
                b.setAttribute('aria-label',display(d));
                if (display(d)===field.value) b.setAttribute('aria-pressed','true');
                if (d.getTime()===min.getTime()) b.setAttribute('aria-current','date');
                grid.append(b);
            }
            panel.replaceChildren(head,grid);
        }
        toggle.hidden=false;
        toggle.addEventListener('click',()=>{
            if (!panel.hidden) return close();
            const val=parse(field.value);
            render(val && val>=min && val<=max?val:min);
            panel.hidden=false;
            toggle.setAttribute('aria-expanded','true');
            (panel.querySelector('[aria-pressed=true]')||panel.querySelector('.cal-grid button:enabled'))?.focus();
        });
        wrap.addEventListener('keydown',e=>{
            if(e.key==='Escape'&&!panel.hidden){close();toggle.focus();}
        });
        document.addEventListener('click',e=>{if(!wrap.contains(e.target))close();},true);
        document.addEventListener('focusin',e=>{if(!wrap.contains(e.target))close();});
    }
    document.querySelectorAll('.gh-date').forEach(calendar);

    const usePrice=document.querySelector('.use-price');
    if(usePrice) {
        usePrice.hidden=false;
        usePrice.addEventListener('click',()=>{
            const input=document.querySelector('[name=price]');
            input.value=usePrice.dataset.price;
            input.focus();
        });
    }
    const counter=document.querySelector('.counter form');
    if(counter) {
        const {details,proposal}=counter.elements;
        const check=()=>details.setCustomValidity(!proposal.value&&!details.value.trim()?'Add a price or describe the change you need.':'');
        details.addEventListener('input',check); proposal.addEventListener('input',check);check();
    }
})();
