(() => {
    const init = () => {
        const form = document.getElementById('lca-filter');
        if (!form) return;
        const root = form.closest('.lca');
        function theme() {
            const rgb = getComputedStyle(root).color.match(/\d+/g);
            const dark = rgb && (+rgb[0] + +rgb[1] + +rgb[2]) > 415;
            root.classList.toggle('lca-dark', Boolean(dark));
        }
        theme();
        const observer = new MutationObserver(theme);
        for (let el = root.parentElement; el; el = el.parentElement) {
            observer.observe(el,{attributes:true,attributeFilter:['class','style','data-theme','data-bs-theme']});
        }
        const submit = () => form.requestSubmit();
        document.addEventListener('change', event => {
            if (event.target.form === form && event.target.matches('select,input[name=q]')) submit();
        });
        const fmt = new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn',{
            timeZone:'Asia/Tehran',year:'numeric',month:'numeric',day:'numeric'
        });
        const parts = time => Object.fromEntries(fmt.formatToParts(time).map(x=>[x.type,Number(x.value)]));
        const today = parts(Date.now());
        const fa = n => n.toLocaleString('fa-IR',{useGrouping:false});
        const dayms = 86400000;
        for (const field of form.querySelectorAll('.lca-date')) {
            const [day,month,year] = field.querySelectorAll('select');
            const months = Array.from(month.options, o=>o.text);
            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'lca-trigger';
            trigger.setAttribute('aria-haspopup','dialog');
            trigger.textContent = '▦  ' + (+year.value ?
                [+day.value && fa(+day.value),months[+month.value],fa(+year.value)].filter(Boolean).join(' ') : 'انتخاب تاریخ');
            field.querySelector('div').hidden = true;
            trigger.setAttribute('aria-label', field.querySelector('legend').textContent+' · '+trigger.textContent);
            field.append(trigger);
            const popup = document.createElement('dialog');
            popup.className = 'lca-calendar';
            popup.setAttribute('aria-label',field.querySelector('legend').textContent);
            popup.innerHTML = '<header><button type="button" aria-label="ماه قبل">‹</button><select aria-label="ماه"></select><select aria-label="سال"></select><button type="button" aria-label="ماه بعد">›</button></header><div class="lca-grid"></div><footer><button type="button">امروز</button><button type="button">کل ماه</button><button type="button">پاک کردن</button><button type="button">بستن</button></footer>';
            root.append(popup);
            const [prev,next,now,whole,clear,close] = popup.querySelectorAll('button');
            const [m,y] = popup.querySelectorAll('select');
            for (const [input,source] of [[m,month],[y,year]]) {
                for (const option of [...source.options].slice(1)) input.add(option.cloneNode(true));
            }
            const grid = popup.querySelector('.lca-grid');
            function choose(d,mo=+m.value,yr=+y.value) {
                day.value=d; month.value=mo; year.value=yr;
                popup.close();
                submit();
            }
            function render() {
                const yr=+y.value, mo=+m.value;
                let t=Date.UTC(yr+621,2,21,8)+(mo-1)*31*dayms;
                // Locate the first of this Persian month using Tehran's calendar.
                for(let i=0;i<12;i++) {
                    const p=parts(t);
                    if(p.year===yr && p.month===mo) { t-=(p.day-1)*dayms; break; }
                    t+=p.year<yr || (p.year===yr && p.month<mo) ? dayms : -dayms;
                }
                grid.replaceChildren();
                for(const label of ['ش','ی','د','س','چ','پ','ج']) {
                    const el=document.createElement('span'); el.textContent=label; grid.append(el);
                }
                for(let d=1;d<=31;d++) {
                    if(parts(t+(d-1)*dayms).month!==mo) break;
                    const b=document.createElement('button');
                    b.type='button'; b.textContent=fa(d);
                    b.setAttribute('aria-label',fa(d)+' '+months[mo]+' '+fa(yr));
                    if(d===1) b.style.gridColumnStart=(new Date(t).getUTCDay()+1)%7+1;
                    if(d===today.day && mo===today.month && yr===today.year) b.setAttribute('aria-current','date');
                    b.setAttribute('aria-pressed',String(d===+day.value && mo===+month.value && yr===+year.value));
                    b.onclick=()=>choose(d);
                    grid.append(b);
                }
                prev.disabled=mo===1 && y.selectedIndex===y.options.length-1;
                next.disabled=mo===12 && y.selectedIndex===0;
            }
            function shift(delta) {
                const v=+m.value-1+delta;
                y.value=+y.value+Math.floor(v/12);
                m.value=(v+12)%12+1;
                render();
            }
            prev.onclick=()=>shift(-1); next.onclick=()=>shift(1);
            m.onchange=y.onchange=render;
            now.onclick=()=>choose(today.day,today.month,today.year);
            whole.onclick=()=>choose(0);
            clear.onclick=()=>choose(0,0,0);
            close.onclick=()=>popup.close();
            trigger.onclick=()=>{
                m.value=+month.value||today.month;
                y.value=+year.value||today.year;
                render();
                popup.showModal();
            };
        }
    };
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',init);
    else init();
})();
