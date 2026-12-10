// Chạy sau nosql:demo. Tự lấy ID từ dữ liệu mẫu hiện có.
const store = db.getSiblingDB('vexe_nosql');
const sample = store.reviews.findOne();
if (sample) {
  printjson(store.reviews.find({lichChayId:sample.lichChayId,rating:{$gte:4}}).sort({createdAt:-1}).limit(10).toArray());
  printjson(store.reviews.aggregate([
    {$group:{_id:'$tuyenId',soDanhGia:{$sum:1},diemTrungBinh:{$avg:'$rating'}}},
    {$sort:{soDanhGia:-1,diemTrungBinh:-1}}
  ]).toArray());
}
printjson(store.news_comments.find({}).sort({createdAt:-1}).limit(10).toArray());
// Ví dụ CRUD trên dữ liệu riêng cho truy vấn, không giả định ID người dùng thật.
// Dùng vexe_lab để không chèn bản ghi tham chiếu giả vào CSDL ứng dụng.
const lab = db.getSiblingDB('vexe_lab');
const result = lab.news_comments.insertOne({userId:1,newsId:1,displayName:'Demo truy vấn',content:'Nội dung thử',createdAt:new Date(),updatedAt:new Date()});
lab.news_comments.updateOne({_id:result.insertedId},{$set:{content:'Nội dung đã sửa',updatedAt:new Date()}});
printjson(lab.news_comments.findOne({_id:result.insertedId}));
lab.news_comments.deleteOne({_id:result.insertedId});
