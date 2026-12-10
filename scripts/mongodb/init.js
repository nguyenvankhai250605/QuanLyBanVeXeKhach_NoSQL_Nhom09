// mongosh mongodb://127.0.0.1:27017 scripts/mongodb/init.js
const store = db.getSiblingDB('vexe_nosql');
store.reviews.createIndex({userId:1,lichChayId:1},{unique:true});
store.reviews.createIndex({lichChayId:1,createdAt:-1});
store.reviews.createIndex({tuyenId:1,createdAt:-1});
store.news_comments.createIndex({newsId:1,createdAt:-1});
store.news_comments.createIndex({userId:1,createdAt:-1});
print('Đã tạo các index MongoDB. Chạy php artisan nosql:demo để nạp dữ liệu gắn đúng ID MySQL.');
