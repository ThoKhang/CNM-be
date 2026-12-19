# Quy ước Git · Nhóm 7ae

[Mục lục](README.md) · [Phân công và mẫu commit của từng người](04-phan-cong.md) · [Bảng kiểm yêu cầu](07-bang-kiem-yeu-cau.md)

## 1. Tên nhánh và commit

| Repo | Tên nhánh | Thông điệp commit |
| --- | --- | --- |
| CNM · Frontend | `featurefe/tennguoilam-chucnang` | `featurefe/tennguoilam-chucnang: nội dung đã làm` |
| CNM-be · Backend | `featurebe/tennguoilam-chucnang` | `featurebe/tennguoilam-chucnang: nội dung đã làm` |

**Ví dụ đặt tên cho chức năng đăng nhập**

```text
featurefe/thokhang-dangnhap
featurefe/thokhang-dangnhap: Thêm giao diện đăng nhập

featurebe/thokhang-dangnhap
featurebe/thokhang-dangnhap: Kiểm tra tên đăng nhập và mật khẩu
```

- Tên người và tên chức năng viết liền, chữ thường, không dấu. Dùng một dấu gạch nối phân cách hai phần.
- Mỗi commit dùng đúng tên nhánh hiện tại, thêm dấu hai chấm, một khoảng trắng rồi viết ngắn gọn việc đã làm bằng tiếng Việt có dấu. Khi sửa lỗi trên cùng nhánh, chỉ cần thay phần nội dung.
- Tiêu đề pull request (PR) theo mẫu commit và tóm tắt kết quả cả nhánh. Mã yêu cầu ghi ở mô tả PR và phiếu cá nhân để đối chiếu với bảng kiểm.
- Khi làm cùng chức năng ở hai repo, giữ cùng tên người và chức năng, đổi tiền tố theo repo. Ví dụ trên minh họa cú pháp. Dùng phân công thực tế ở bảng dưới.

## 2. Tên thống nhất của bảy thành viên

| Thành viên | Tên dùng trên nhánh | Frontend · CNM | Backend · CNM-be |
| --- | --- | --- | --- |
| Phạm Minh Huy | `minhhuy` | `featurefe/minhhuy-dangnhap` | `featurebe/minhhuy-dangnhap` |
| Nguyễn Huỳnh | `nguyenhuynh` | `featurefe/nguyenhuynh-timkiem` | `featurebe/nguyenhuynh-timkiem` |
| Trương Đức Huy | `duchuy` | `featurefe/duchuy-sanpham` | `featurebe/duchuy-sanpham` |
| Trần Công Huy | `conghuy` | `featurefe/conghuy-dathang` | `featurebe/conghuy-dathang` |
| Trương Ngọc Châu | `ngocchau` | `featurefe/ngocchau-diachi` | `featurebe/ngocchau-diachi` |
| Lê Duy Quốc | `duyquoc` | `featurefe/duyquoc-thanhtoan` | `featurebe/duyquoc-thanhtoan` |
| Trần Văn Thọ Khang | `thokhang` | `featurefe/thokhang-chatbot` | `featurebe/thokhang-chatbot` |

Mỗi dòng minh họa một chức năng. Khi làm chức năng khác, thay phần sau dấu gạch nối. Ví dụ Lê Duy Quốc chuyển từ thanh toán sang hoàn tiền ở backend sẽ dùng `featurebe/duyquoc-hoantien`.

## 3. Cách dùng Git trực tiếp

Ví dụ Khang làm chatbot ở **CNM-be**. Từ `main` đã đồng bộ, tạo nhánh một lần.

```powershell
git switch -c featurebe/thokhang-chatbot
```

Sau khi sửa, chọn các tệp cần commit trong IDE hoặc dùng `git add`. Kiểm tra nội dung trước khi commit và push.

```powershell
git diff --cached
git commit -m "featurebe/thokhang-chatbot: Kiểm tra lại giá và tồn trước khi gợi ý xe"
git push -u origin HEAD
```

Lần sau trên cùng nhánh, ghi nội dung mới rồi dùng `git push`. Trong GitHub Desktop, nhập cả dòng thông điệp vào ô Summary. Khi tạo PR, thêm liên kết PR bên kia nếu có và cập nhật phiếu cá nhân trong `docs/bao-cao/`.

## 4. Cách tự điền tên nhánh và tiền tố commit

Tùy chọn dùng Node.js tại gốc từng repo. Công cụ tự chọn `featurefe` hoặc `featurebe`. Dòng sau chỉ in mẫu để xem trước.

```powershell
node tools/nhom-git.mjs mau thokhang chatbot "Kiểm tra lại giá và tồn trước khi gợi ý xe"
```

Nếu dùng công cụ để tạo nhánh từ `main`, chạy lệnh này một lần cho chức năng mới.

```powershell
node tools/nhom-git.mjs nhanh thokhang chatbot
```

Sau khi đã chọn tệp và kiểm tra `git diff --cached`, lệnh `ghi` lấy tên nhánh hiện tại và tạo commit. Chỉ nhập phần nội dung đã làm.

```powershell
node tools/nhom-git.mjs ghi "Kiểm tra lại giá và tồn trước khi gợi ý xe"
```

Tự push khi sẵn sàng. Lệnh `node tools/nhom-git.mjs binh-luan` in tiêu đề commit gần nhất để sao chép vào PR. Công cụ không tự chọn tệp, push hoặc đăng bình luận.
