// a. Tạo database và hai loại vertex, ba loại quan hệ.
const db = require('@arangodb').db;
const graph = require('@arangodb/general-graph');
if (!db._databases().includes('vexe_network')) db._createDatabase('vexe_network');
db._useDatabase('vexe_network');
for (const name of ['places','routes','network_meta']) if (!db._collection(name)) db._create(name);
for (const name of ['connections','departs','arrives']) if (!db._collection(name)) db._createEdgeCollection(name);
if (!graph._exists('route_network')) graph._create('route_network', [
    graph._relation('connections',['places'],['places']),
    graph._relation('departs',['places'],['routes']),
    graph._relation('arrives',['routes'],['places'])
]);
// b. Nạp dữ liệu đúng ID từ MySQL bằng php artisan network:sync.
print('Đã tạo schema vexe_network.');
