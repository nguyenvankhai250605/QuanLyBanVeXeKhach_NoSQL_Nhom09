(() => {
    const svg = document.getElementById('network-svg');
    const source = document.getElementById('network-data');
    if (!svg || !source) return;
    const graph = JSON.parse(source.textContent);
    const ns = 'http://www.w3.org/2000/svg';
    function element(name, attributes, text) {
        const node = document.createElementNS(ns, name);
        Object.entries(attributes).forEach(([key, value]) => node.setAttribute(key, value));
        if (text !== undefined) node.textContent = text;
        return node;
    }
    const defs = element('defs', {});
    const marker = element('marker', {id:'network-arrow', viewBox:'0 0 10 10', refX:9, refY:5, markerWidth:6, markerHeight:6, orient:'auto-start-reverse'});
    marker.append(element('path', {d:'M 0 0 L 10 5 L 0 10 z', fill:'#64748b'}));
    defs.append(marker); svg.append(defs);
    const points = new Map();
    graph.places.forEach((place, index) => {
        const angle = index * 2 * Math.PI / Math.max(1, graph.places.length) - Math.PI / 2;
        points.set(place._id, {x:480 + Math.cos(angle)*340, y:300 + Math.sin(angle)*220});
    });
    graph.connections.forEach(edge => {
        const a = points.get(edge._from), b = points.get(edge._to);
        if (!a || !b) return;
        const dx=b.x-a.x, dy=b.y-a.y, length=Math.hypot(dx,dy);
        if (!length) return;
        const line=element('line',{x1:a.x+dx*18/length,y1:a.y+dy*18/length,x2:b.x-dx*22/length,y2:b.y-dy*22/length,stroke:'#94a3b8','stroke-width':1.5,'marker-end':'url(#network-arrow)'});
        line.append(element('title',{},`Tuyến #${edge.routeId}`)); svg.append(line);
    });
    graph.places.forEach(place => {
        const p=points.get(place._id), group=element('g',{});
        group.append(element('circle',{cx:p.x,cy:p.y,r:16,fill:'#4361ee',stroke:'#fff','stroke-width':2}));
        group.append(element('text',{x:p.x,y:p.y+34,'text-anchor':'middle','font-size':13,fill:'#475569'},place.name));
        group.append(element('title',{},place.name)); svg.append(group);
    });
})();
