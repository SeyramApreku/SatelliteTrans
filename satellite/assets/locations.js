/* AI assistance ~10% · Student work ~90% (excludes third-party data). AI assisted with Leaflet coordinate formatting and validation; Ghana town centroids from GeoNames (CC BY 4.0), https://www.geonames.org/.
   Coordinates only position the optional map. No browser location or live vehicle tracking. */
(() => {
    'use strict';
    const form = document.getElementById('quote-form');
    if(!form) return;
    const select = rule=>form.querySelector(rule);
    const controls = form.elements;
    const route = select('.directions'), km = select('#as-the-crow-flies');
    const panel = select('.map-tools'), area = select('#area'), status = select('#pin-action');
    const sides = ['pickup','destination'];
    const label = key=>key==='pickup'?'pickup':'delivery';
    const markers = {};
    let map, line, selected='pickup', lastTrigger;
    const places=Object.fromEntries([...area.querySelectorAll('option[data-point]')].map(o=>[o.value,o.dataset.point.split(',').map(Number)]));
    const longest = Object.keys(places).sort((a,b)=>b.length-a.length);
    const normal=value=>' '+value.toLowerCase().replace(/[^a-z0-9]+/g,' ').trim()+' ';
    function townOf(side) {
        const text=normal(controls[side].value);
        let first=Infinity,best='';
        for(const name of longest) {
            const at=text.indexOf(normal(name));
            if(at!==-1 && at<first) { first=at;best=name; }
        }
        return best;
    }
    const geo = side=>controls[side+'_pin'];
    const point = side=>{
        const raw=geo(side).value.trim();
        const m=raw.match(/^(-?\d{1,2}(?:\.\d{1,7})?)\s*,\s*(-?\d{1,3}(?:\.\d{1,7})?)$/);
        if(!m || Math.abs(+m[1])>90 || Math.abs(+m[2])>180) return null;
        return [+Number(m[1]).toFixed(6),+Number(m[2]).toFixed(6)];
    };
    function distance(a,b) {
        const r=Math.PI/180;
        const h=Math.sin((b[0]-a[0])*r/2)**2+
            Math.cos(a[0]*r)*Math.cos(b[0]*r)*Math.sin((b[1]-a[1])*r/2)**2;
        return 12742*Math.asin(Math.min(1,Math.sqrt(h)));
    }
    function refresh() {
        const a=point('pickup'),b=point('destination');
        const same=a&&b&&String(a)===String(b);
        sides.forEach((key,i)=>{
            const field=geo(key),p=point(key);
            const details=field.closest('details');
            const issue=field.value.trim()&&!p ? 'Enter latitude, longitude, such as 5.6698, -0.01657.' :
                (i && same ? 'Move this pin away from the pickup point.' : '');
            field.setCustomValidity(issue);
            if (issue) details.open=true;
            details.querySelector('summary span').textContent=p?'Pin saved · '+p.join(', '):'Add coordinates';
            details.querySelector('summary small').hidden=!!p;
            select('[data-stop="'+key+'"] span').textContent=p?'Move pin':'Pin on map';
            if (!map) return;
            if(markers[key]&&!p){markers[key].remove();delete markers[key];}
            if(!p) return;
            if(!markers[key]){
                markers[key]=L.marker(p,{draggable:true,title:i?'Delivery':'Pickup',
                    icon:L.divIcon({className:'st-pin st-'+key,html:i?'B':'A',iconSize:[34,34],iconAnchor:[17,36]})
                }).addTo(map);
                markers[key].on('dragend',()=>savePin(key,markers[key].getLatLng()));
            } else markers[key].setLatLng(p);
        });
        if(line){line.remove();line=null;}
        km.textContent='';
        const source=select('#town-source');
        source.hidden=panel.hidden;
        if(a&&b&&!same){
            const length=distance(a,b);
            km.textContent=(length<.1?'Under 0.1':length.toFixed(1))+' km in a straight line between pins. Road distance varies.';
            if(map) line=L.polyline([a,b],{color:'#07573e',dashArray:'6 8',weight:3,interactive:false}).addTo(map);
        } else if(!same) {
            const from=townOf('pickup'),to=townOf('destination');
            if(from && to && from!==to) {
                const gap=Math.round(distance(places[from],places[to]));
                km.textContent='About '+gap+' km in a straight line between '+from+' and '+to+' town centres. Road distance varies.';
                source.hidden=false;
            }
        }
        select('.fit-pins').disabled=!(a&&b&&!same);
        const start=a?.join(',') || controls.pickup.value.trim();
        const end=b?.join(',') || controls.destination.value.trim();
        const params=new URLSearchParams({api:'1',origin:start,destination:end,travelmode:'driving'});
        route.href='https://www.google.com/maps/dir/?'+params;
        route.hidden=!!same || start.length<3 || end.length<3 || start===end || route.href.length>2048;
    }
    function savePin(side,pos) {
        geo(side).value=pos.lat.toFixed(6)+', '+pos.lng.toFixed(6);
        geo(side).closest('details').open=false;
        refresh();
        status.textContent='Updated '+label(side)+' pin. Check the address above before continuing.';
    }
    function centre(side) {
        selected=side;
        select('#pin-target').textContent=label(side);
        panel.querySelectorAll('[data-mode]').forEach(btn=>btn.setAttribute('aria-pressed',String(btn.dataset.mode===side)));
        const town=townOf(side);
        area.value=town||'';
        const p=point(side);
        if(p) map.setView(p,16,{animate:false});
        else if(town) map.setView(places[town],13,{animate:false});
        else if(!map.getZoom()) map.setView(places.Accra,11);
        status.textContent=p?'Drag the pin or tap to move it.':'A town centre is only a starting point. Choose the entrance yourself.';
    }
    function openMap(button) {
        panel.hidden=false;
        lastTrigger=button;
        if(!map){
            const useMotion=!matchMedia('(prefers-reduced-motion: reduce)').matches;
            map=L.map('location-map',{scrollWheelZoom:false,zoomAnimation:useMotion,fadeAnimation:useMotion,worldCopyJump:true});
            map.attributionControl.setPrefix(false);
            const tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
                minZoom:3,maxZoom:19,attribution:'&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a>'
            });
            tiles.on('tileerror',()=>select('.tile-error').hidden=false);
            tiles.on('tileload',()=>select('.tile-error').hidden=true);
            tiles.addTo(map);
            map.on('click',e=>savePin(selected,e.latlng.wrap()));
        }
        map.invalidateSize();
        centre(button.dataset.stop);
        refresh();
        panel.scrollIntoView({block:'nearest'});
        select('[data-mode="'+selected+'"]').focus({preventScroll:true});
    }
    select('.close-map').addEventListener('click',()=>{panel.hidden=true;refresh();lastTrigger?.focus();});
    select('.place-centre').addEventListener('click',()=>savePin(selected,map.getCenter().wrap()));
    select('.fit-pins').addEventListener('click',()=>map.fitBounds(sides.map(point),{padding:[43,43],maxZoom:17}));
    area.addEventListener('change',()=>{if(area.value) map.setView(places[area.value],13,{animate:false});});
    panel.querySelectorAll('[data-mode]').forEach(btn=>btn.addEventListener('click',()=>centre(btn.dataset.mode)));
    form.querySelectorAll('.show-map').forEach(btn=>{
        if (!window.L) return;
        btn.hidden=false;
        btn.addEventListener('click',()=>openMap(btn));
    });
    form.querySelectorAll('.clear-pin').forEach(btn=>{
        btn.hidden=false;
        btn.addEventListener('click',()=>{
            const input=geo(btn.dataset.side);
            input.value='';
            input.closest('details').open=false;
            refresh();
        });
    });
    form.querySelectorAll('.reuse-stop').forEach(input=>{
        input.hidden=false;
        input.addEventListener('change',()=>{
            if(!input.value)return;
            const side=input.dataset.side;
            controls[side].value=input.value;
            geo(side).value=input.selectedOptions[0].dataset.pin;
            controls[side].setCustomValidity('');
            input.value='';
            refresh();
        });
    });
    sides.forEach(side=>{
        controls[side].addEventListener('input',()=>{
            controls.destination.setCustomValidity('');
            refresh();
        });
        geo(side).addEventListener('input',refresh);
    });
    form.addEventListener('checkroute',refresh);
    form.addEventListener('stepchange',()=>{if(map&&!panel.hidden) map.invalidateSize();});
    refresh();
})();

(() => {
    'use strict';
    if (!window.L) return;
    document.querySelectorAll('.saved-map[data-pickup][data-destination]').forEach(el => {
        const p1 = el.dataset.pickup.split(',').map(Number);
        const p2 = el.dataset.destination.split(',').map(Number);
        if (p1.length !== 2 || p2.length !== 2 || p1.some(Number.isNaN) || p2.some(Number.isNaN)) return;
        el.hidden = false;
        const map = L.map(el, {scrollWheelZoom: false, dragging: true});
        map.attributionControl.setPrefix(false);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            minZoom: 3, maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
        }).addTo(map);
        L.marker(p1, {icon: L.divIcon({className: 'st-pin st-pickup', html: 'A', iconSize: [30, 30], iconAnchor: [15, 32]})}).addTo(map);
        L.marker(p2, {icon: L.divIcon({className: 'st-pin st-destination', html: 'B', iconSize: [30, 30], iconAnchor: [15, 32]})}).addTo(map);
        L.polyline([p1, p2], {color: '#07573e', dashArray: '6 8', weight: 3, interactive: false}).addTo(map);
        map.fitBounds([p1, p2], {padding: [36, 36], maxZoom: 15});
    });
})();
