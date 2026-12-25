# API giỏ hàng UC07

Base path `/api/v1`. Gửi `Accept: application/json` và `Content-Type: application/json` cho body JSON. URL không nhận `user_id` hoặc tham số truy vấn. Các biến thể và dòng giỏ dùng ID thập phân dương. FE nên gửi và lưu ID dưới dạng chuỗi.

SPA dùng phiên Sanctum, Axios `withCredentials` và `withXSRFToken`. Mở `/sanctum/csrf-cookie` trước thao tác ghi sau khi tích hợp đăng nhập. Postman dùng `Authorization: Bearer {{access_token}}` với token Sanctum có quyền `cart`. Cả hai cách xác thực đều yêu cầu tài khoản khách hàng đang hoạt động.

## Endpoint, dữ liệu và mã trả về

| UC | Request ví dụ | Body và kiểm tra | Thành công | Lỗi riêng |
| --- | --- | --- | --- | --- |
| 07.01 | `GET /cart` | Không có body | `200` giỏ hiện tại, gồm thông tin SKU và tổng hợp. `ma_gio_hang` là `null` nếu chưa từng tạo giỏ. | — |
| 07.02 | `POST /cart/items` | `{"ma_bien_the":"101","so_luong":2}`. ID SKU và số lượng là bắt buộc. | `201` với dòng mới hoặc `200` khi cộng vào dòng cũ. Trả giỏ sau cập nhật. | `404 BIEN_THE_KHONG_TIM_THAY`, `409` nếu thiếu tồn hoặc dừng bán, `422` nếu body sai. |
| 07.03 | `PATCH /cart/items/51` | `{"so_luong":3}`. `{id}` là mã dòng giỏ. Số lượng tuyệt đối là bắt buộc. | `200` giỏ với `so_luong: 3`, thành tiền và tổng đã tính lại. | `404 DONG_GIO_KHONG_TIM_THAY`, `409` nếu thiếu tồn hoặc dừng bán, `422` nếu body sai. |
| 07.04 | `DELETE /cart/items/51` | `{id}` là mã dòng giỏ. Không có body. | `200` giỏ sau xóa. Nếu xóa dòng cuối, xem mẫu giỏ rỗng. | `404 DONG_GIO_KHONG_TIM_THAY` kể cả khi dòng thuộc giỏ khác. |
| 07.05 | `PATCH /cart/items/51/selection` | `{"da_chon":true}` hoặc `{"da_chon":false}`. Để xác nhận giá vừa xem, gửi `{"da_chon":true,"gia_da_xem":6500000}`. | `200` giỏ với trạng thái và tổng đã chọn mới. | `404 DONG_GIO_KHONG_TIM_THAY`, `409` nếu chọn dòng không đủ điều kiện, `422` nếu body sai. |
| 07.06 | `PATCH /cart/selection` | `{"da_chon":true}` để chọn các dòng đủ điều kiện hoặc `{"da_chon":false}` để bỏ chọn toàn bộ. | `200` giỏ và `van_de` ở cấp gốc. Các dòng không đủ điều kiện được bỏ chọn khi chọn tất cả. | `422` nếu body sai. |
| 07.07 | `DELETE /cart/items` | Không có body. | `200` giỏ rỗng. Có thể gọi lại với cùng kết quả. | — |
| 07.08 | `GET /cart/summary` | Không có body. | `200` với riêng dữ liệu tổng hợp trong `data`. | — |
| 07.09 | `POST /cart/validate` | Không có body. Backend dùng lựa chọn đã lưu. | `200` giỏ, `co_the_thanh_toan: true` và `van_de` ở cấp gốc. `van_de` có thể chứa lỗi của dòng chưa chọn. | `400 CHUA_CHON_SAN_PHAM` nếu thiếu lựa chọn. `409 GIO_HANG_KHONG_HOP_LE` nếu có dòng được chọn bị lỗi. |

`so_luong` phải là số nguyên JSON từ 1 đến 2 147 483 647 và không vượt tồn SKU. `da_chon` là boolean JSON. `gia_da_xem` là số nguyên JSON từ 0 đến 99 999 999 999 999 nếu gửi khi chọn dòng. Trường này là giá khách xác nhận đã xem. Backend chỉ lưu và tính tiền theo giá lấy từ MySQL. `ma_gio_hang`, `ma_nguoi_dung`, `gia_ban`, `thanh_tien` và các tổng do frontend gửi đều bị bỏ qua.

Tất cả route có thể trả `401 CHUA_DANG_NHAP`, `403 KHONG_CO_QUYEN` hoặc `500 LOI_HE_THONG`. Với phiên SPA, lỗi CSRF trả `419 CSRF_KHONG_HOP_LE`. Lỗi có `message`, `code`, `errors` và `request_id`. `errors` chứa lỗi theo trường khi trả 422 hoặc mã lỗi theo dòng khi xác thực giỏ trả 409. Phản hồi lỗi có thể kèm `data` với tồn hoặc kết quả đánh giá hiện tại.

## Ví dụ thành công

`GET /cart` và các thao tác thay đổi trả cùng cấu trúc `data`. Ví dụ sau là phản hồi `201` cho `POST /cart/items` với SKU `101` và số lượng 2. `GET /cart` ngay sau đó trả cùng JSON với HTTP `200`. `POST` lặp với số lượng 1 hoặc `PATCH /cart/items/51` với `{"so_luong":3}` đều trả `200`, `so_luong: 3`, `thanh_tien: 19200000` và `tong_tien: 19200000` với cùng mã dòng.

```json
{
  "data": {
    "ma_gio_hang": "7",
    "dong": [{
      "ma_chi_tiet_gio_hang": "51",
      "ma_san_pham": "11",
      "ma_bien_the": "101",
      "ten_san_pham": "Đi Học 01",
      "duong_dan_anh": "/images/di-hoc-01.webp",
      "ma_sku": "DH01-DEN-M-275",
      "mau_sac": "Đen",
      "kich_thuoc_khung": "M",
      "kich_thuoc_banh": "27.5",
      "gia_ban": 6400000,
      "gia_luc_xac_nhan": 6400000,
      "so_luong": 2,
      "thanh_tien": 12800000,
      "so_luong_ton": 3,
      "con_hang": true,
      "du_ton_kho": true,
      "trang_thai_ban_san_pham": true,
      "trang_thai_ban_bien_the": true,
      "da_chon": false
    }],
    "tong_hop": {"so_dong":1,"tong_so_luong":2,"tong_tien":12800000,"so_dong_da_chon":0,"so_luong_da_chon":0,"tong_tien_da_chon":0}
  }
}
```

Với dòng số lượng 2 ở trên, `PATCH /cart/items/51/selection` nhận `{"da_chon":true}` và trả giỏ với `da_chon: true` và `tong_tien_da_chon: 12800000`. `PATCH /cart/selection` với cùng body trả giỏ đó và `"van_de": []` ở cấp gốc. Khi chọn tất cả gặp dòng không đủ điều kiện, phần tử `van_de` của dòng đó có `da_chon: false`. `POST /cart/validate` sau khi chọn trả giỏ đó và hai trường cấp gốc `"co_the_thanh_toan": true` và `"van_de": []`.

`GET /cart/summary` sau khi chọn dòng 51 trả `200` như sau.

```json
{"data":{"so_dong":1,"tong_so_luong":2,"tong_tien":12800000,"so_dong_da_chon":1,"so_luong_da_chon":2,"tong_tien_da_chon":12800000}}
```

`DELETE /cart/items/51` khi giỏ chỉ có dòng 51 và `DELETE /cart/items` đều trả `200` như sau.

```json
{"data":{"ma_gio_hang":"7","dong":[],"tong_hop":{"so_dong":0,"tong_so_luong":0,"tong_tien":0,"so_dong_da_chon":0,"so_luong_da_chon":0,"tong_tien_da_chon":0}}}
```

Nếu không có ảnh phù hợp, `duong_dan_anh` là `null`. `con_hang` cho biết tồn lớn hơn 0 và `du_ton_kho` cho biết tồn đủ cho số lượng trên dòng. Hai cờ bán cho biết trạng thái riêng của sản phẩm và biến thể. `gia_luc_xac_nhan` có thể là `null` trên dòng cũ. `thanh_tien`, `tong_tien` và `tong_tien_da_chon` là số nguyên VND an toàn cho JavaScript hoặc chuỗi thập phân khi vượt `9007199254740991`.

## Ví dụ lỗi

Thêm hoặc sửa số lượng vượt tồn trả `409` với tồn hiện tại và danh sách mã lỗi.

```json
{"message":"Số lượng vượt quá tồn kho hiện tại.","code":"VUOT_TON_KHO","errors":{"ma_loi":["VUOT_TON_KHO"]},"request_id":"a8d598d5-0880-4256-9c7c-cbfcbc555d01","data":{"so_luong_ton":2}}
```

`PATCH /cart/items/51` với `{"so_luong":0}` trả `422` theo trường.

```json
{"message":"Dữ liệu gửi lên không hợp lệ.","code":"DU_LIEU_KHONG_HOP_LE","errors":{"so_luong":["The so luong field must be between 1 and 2147483647."]},"request_id":"a8d598d5-0880-4256-9c7c-cbfcbc555d02"}
```

`DELETE /cart/items/51`, `PATCH /cart/items/51` hoặc `PATCH /cart/items/51/selection` với mã dòng ngoài giỏ trả cùng lỗi `404`.

```json
{"message":"Không tìm thấy dòng giỏ hàng.","code":"DONG_GIO_KHONG_TIM_THAY","errors":{},"request_id":"a8d598d5-0880-4256-9c7c-cbfcbc555d03"}
```

Phần tử `van_de` dưới đây xuất hiện ở cấp gốc khi chọn tất cả, trong `data.van_de` khi chọn một dòng bị xung đột hoặc khi xác thực trả `400` hay `409`. Trong lỗi xác thực, `data.gio_hang` chứa giỏ theo cấu trúc `data` của `GET /cart`, `data.co_the_thanh_toan` bằng `false` và `errors` ánh xạ ID các dòng đã chọn bị lỗi về mảng mã lỗi.

```json
{"ma_chi_tiet_gio_hang":"51","ma_bien_the":"101","da_chon":true,"ma_loi":["VUOT_TON_KHO","GIA_DA_DOI"],"gia_luc_xac_nhan":6400000,"gia_ban":6500000,"so_luong_ton":1}
```

Các mã còn lại theo dòng gồm `HET_HANG`, `SAN_PHAM_NGUNG_BAN`, `BIEN_THE_NGUNG_BAN` và `GIA_CHUA_XAC_NHAN`. FE tiếp tục Checkout khi `POST /cart/validate` trả `200` và `co_the_thanh_toan` bằng `true`.

## Chạy backend và Postman

Để chạy backend phát triển cùng frontend, mở PowerShell tại `CNM-be` với Docker Desktop đang chạy. Lệnh khởi động tự áp dụng migration mới.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose exec api php artisan route:list --path=api/v1/cart
```

Để chạy Postman trên **MySQL test riêng**, mở API test tại cổng 8081 từ `CNM-be`. Compose test nạp SQL vào bộ nhớ tạm và chỉ mở cổng API trên máy cục bộ theo lệnh sau.

```powershell
docker compose -f compose.cart-test.yaml run --build --rm -p 127.0.0.1:8081:8081 api php artisan serve --host=0.0.0.0 --port=8081
```

Trong PowerShell thứ hai tại `CNM-be`, mở Tinker với cùng cơ sở dữ liệu test.

```powershell
docker compose -f compose.cart-test.yaml run --rm api php artisan tinker
```

Dán các câu lệnh PHP sau trong Tinker để tạo tài khoản và SKU mẫu. Hai giá trị cuối là `variant_id` và `access_token` của Postman.

```php
$suffix = strtolower(Str::random(10));
$customer = App\Models\User::factory()->create();
$brand = DB::table('thuong_hieu')->insertGetId(['ten_thuong_hieu' => 'Velo '.$suffix, 'duong_dan_tinh' => 'velo-'.$suffix]);
$category = DB::table('danh_muc')->insertGetId(['ten_danh_muc' => 'Xe đạp', 'duong_dan_tinh' => 'xe-dap-'.$suffix]);
$product = DB::table('san_pham')->insertGetId(['ma_thuong_hieu' => $brand, 'ma_danh_muc' => $category, 'ten_san_pham' => 'Đi Học 01', 'duong_dan_tinh' => 'di-hoc-'.$suffix, 'gia_co_ban' => 6400000]);
$variant = DB::table('bien_the_san_pham')->insertGetId(['ma_san_pham' => $product, 'ma_sku' => 'CART-'.$suffix, 'mau_sac' => 'Đen', 'kich_thuoc_khung' => 'M', 'kich_thuoc_banh' => '27.5', 'gia_ban' => 6400000, 'so_luong_ton' => 5]);
echo $variant, PHP_EOL, $customer->createToken('postman-cart', ['cart'], now()->addHour())->plainTextToken, PHP_EOL;
```

Import [Postman Collection v2.1](CART.postman_collection.json), đặt `base_url` thành `http://localhost:8081` và điền hai biến vừa nhận. Chạy từ trên xuống để request thêm dòng tự điền `cart_item_id`. Chạy `docker compose -f compose.cart-test.yaml down` sau khi dừng API test. [Kết quả kiểm thử](CART_TEST_REPORT.md)
