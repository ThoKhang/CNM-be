# 4C.4 · Đối chiếu từng câu hỏi với nguồn tìm được

[Báo cáo tổng hợp](GEMINI_CORPUS_4C4.md) · [Đáp án cố định](../../api/resources/evaluation/4c4.json) · [Ba kết quả đầu và thời gian](benchmark-4c4.json)

Cột hạng cho biết vị trí của nguồn đích khi xếp theo cosine trong 137 bài. Điểm là cosine của bài đứng đầu. “Giữ” nghĩa là bài đầu vượt cả hai mốc khảo sát (điểm ≥ 0,70 và chênh hai bài đầu ≥ 0,02). “Dừng” nghĩa là cần kiểm tra thêm. Mọi câu ngoài phạm vi đều cần từ chối hoặc hỏi thêm, kể cả khi có bài vượt hai mốc. Không có câu trả lời nào được sinh ra trong phép đo.

## Hướng dẫn

| Mã | Câu hỏi | Nguồn đích | Bài đầu Gemini | Hạng Gemini | Hạng từ vựng | Điểm | Thử lọc |
| --- | --- | --- | --- | ---: | ---: | ---: | --- |
| E001 | Tại sao bơm vỏ xe phải xem cả giới hạn của vành chứ không cứ bơm căng? | `hd-ap-suat` | Đúng | 1 | 2 | 0,7756 | Giữ |
| E002 | Đi MTB quẹo cua liên tục thì bánh 27.5 khác bánh 29 ở chỗ nào? | `hd-banh-mtb` | Đúng | 1 | 1 | 0,7879 | Giữ |
| E003 | Từ lúc đạp bàn đạp tới lúc bánh sau quay có những chi tiết nào truyền lực? | `hd-bo-truyen-dong` | Đúng | 1 | 3 | 0,7965 | Giữ |
| E004 | Xe sườn carbon đổ mạnh, bên ngoài nhìn còn lành thì đi tiếp ok chứ? | `hd-carbon-va-cham` | Đúng | 1 | 1 | 0,8386 | Giữ |
| E005 | Biết chiều cao với cân nặng đã đủ suy ra xe chịu nổi cả người lẫn đồ chưa? | `hd-chieu-cao` | Đúng | 1 | 1 | 0,8289 | Giữ |
| E006 | Chuan bi chay toi thi thu den truoc sau va phan quang the nao? | `hd-den-xe` | Đúng | 1 | 1 | 0,7576 | Giữ |
| E007 | Muốn tập trên lối mòn dốc và đất đá, lúc chọn xe địa hình nên để ý phần nào? | `hd-dia-hinh` | Đúng | 1 | 1 | 0,8275 | Giữ |
| E008 | Sáng chen phố đi học phải dừng chờ đèn đỏ nhiều, nên chọn kiểu xe gì? | `hd-do-thi` | Đúng | 1 | 1 | 0,8170 | Giữ |
| E009 | Toi muon tap toc do va dap xa tren nhua thi nen xem xe duong truong nao? | `hd-duong-truong` | Đúng | 1 | 1 | 0,7813 | Giữ |
| E010 | Hai vỏ ghi 700C và 29 inch có thể cùng mã vành ETRTO hay không? | `hd-etrto` | Đúng | 1 | 1 | 0,8016 | Giữ |
| E011 | Đi trail chọn hardtail hay full suspension, khác nhau ở giảm chấn nào? | `hd-giam-xoc` | Đúng | 1 | 6 | 0,8361 | Giữ |
| E012 | Cuối tuần thích đạp cả nhựa lẫn sỏi vụn, dòng gravel hợp lộ trình kiểu đó chứ? | `hd-gravel` | `hd-road-gravel` | 2 | 1 | 0,8223 | Dừng |
| E013 | Lối vào rừng lổn nhổn rễ nổi, đi MTB hay gravel dễ kiểm soát hơn? | `hd-gravel-mtb` | Đúng | 1 | 6 | 0,8400 | Giữ |
| E014 | Bảng chiều cao trả về hai size đều vừa thì lúc chạy thử cần so gì? | `hd-hai-co` | Đúng | 1 | 14 | 0,7935 | Giữ |
| E015 | Đi làm mỗi lượt hơn chục cây thì cân nhắc xe hybrid và road thế nào? | `hd-hybrid-road` | Đúng | 1 | 3 | 0,8633 | Giữ |
| E016 | Muon tra size suon xe cho dung thi can dua shop nhung thong tin gi? | `hd-khung` | Đúng | 1 | 22 | 0,7733 | Dừng |
| E017 | Cùng chạy bánh hai chín inch có chắc hai xe cùng size sườn không? | `hd-khung-banh` | Đúng | 1 | 1 | 0,7727 | Dừng |
| E018 | Nên xét tiêu chí nào khi phân vân giữa sườn thép, nhôm với sợi carbon? | `hd-khung-vat-lieu` | Đúng | 1 | 1 | 0,8341 | Giữ |
| E019 | Muốn thay vỏ bè hơn cần canh độ hở của khugn với phuộc thế nào? | `hd-lop-rong` | Đúng | 1 | 16 | 0,7593 | Giữ |
| E020 | Thay cổ lái và chỉnh cọc yên thì tìm lực xiết bu lông theo căn cứ nào? | `hd-luc-siet` | Đúng | 1 | 1 | 0,8034 | Giữ |
| E021 | Để xe trong kho suốt học kỳ, khi lấy ra đi lại nên kiểm tra những gì? | `hd-luu-kho` | Đúng | 1 | 1 | 0,7991 | Giữ |
| E022 | Chưa đạp thể thao bao giờ có nên lên thẳng dòng tay cong road? | `hd-moi-tap` | Đúng | 1 | 2 | 0,8174 | Giữ |
| E023 | Nên chọn bộ truyền động 1x hay 2x, số đĩa phía trước có tác dụng gì? | `hd-mot-dia` | Đúng | 1 | 1 | 0,8245 | Giữ |
| E024 | Đo vòng đầu xong làm sao kiểm tra nón bảo hiẻm ôm vừa khi đội? | `hd-mu-bao-hiem` | Đúng | 1 | 2 | 0,8025 | Giữ |
| E025 | Sinh viên mua xe đi học có nên dồn hết tiền vào xe hay để lại một khoản? | `hd-ngan-sach` | Đúng | 1 | 1 | 0,8001 | Giữ |
| E026 | Thắng đĩa dây kéo và loại dùng thủy lực truyền lực bóp khác nhau sao? | `hd-phanh-dia` | Đúng | 1 | 1 | 0,8209 | Giữ |
| E027 | Nhớt sên bắn lên bố thắng đĩa, tự lau bằng khăn có đủ yên tâm chạy lại? | `hd-phanh-dinh-dau` | Đúng | 1 | 64 | 0,7938 | Giữ |
| E028 | Thắng ôm niềng với thắng đĩa tác động vào bộ phận nào của bánh? | `hd-phanh-vanh` | Đúng | 1 | 5 | 0,7742 | Giữ |
| E029 | Tay thắng chạm luôn tay lái mà xe còn trôi, nên di chuyển xe kiểu gì? | `hd-phanh-yeu` | Đúng | 1 | 7 | 0,8085 | Giữ |
| E030 | Đi xa hơn ngày thường thì dựa vào đâu để chuẩn bị đồ mang theo xe? | `hd-phu-kien` | `hd-touring` | 2 | 2 | 0,7415 | **Giữ sai** |
| E031 | Phần càng trước nên dùng loại có nhún hay loại cứng khi chọn xe? | `hd-phuoc` | Đúng | 1 | 16 | 0,8119 | Giữ |
| E032 | Đa số chạy đường nhựa, đôi lúc rẽ vào đường sỏi thì chọn gravel hay road? | `hd-road-gravel` | Đúng | 1 | 1 | 0,8858 | Giữ |
| E033 | Di mua ve xe bam bun thi rua va lam kho nhu nao cho dung? | `hd-rua-xe` | Đúng | 1 | 1 | 0,7412 | Giữ |
| E034 | Vừa vào chân đèo thì tay đề phải chuyển lên nhông to hay nhông nhỏ để nhẹ chân? | `hd-sang-so` | Đúng | 1 | 5 | 0,7768 | Giữ |
| E035 | Định nâng bộ số, phải so tương thích Shimano với SRAM theo những gì? | `hd-shimano-sram` | Đúng | 1 | 1 | 0,8589 | Giữ |
| E036 | So xe Trek với Giant có nên nhìn mỗi tên thương hiệu để quyết định? | `hd-so-hang` | Đúng | 1 | 7 | 0,8487 | Giữ |
| E037 | Đi xuyên tỉnh vài hôm đèo theo túi hai bên, chọn xe du lịch cần lưu ý gì? | `hd-touring` | Đúng | 1 | 13 | 0,7983 | Giữ |
| E038 | Bôi trơn xíhc đã sạch sao cho dầu dư không làm bám bụi? | `hd-tra-dau` | Đúng | 1 | 1 | 0,8161 | Giữ |
| E039 | Truoc luc xuat phat nen kiem nhanh lop phanh va nhung phan nao tren xe? | `hd-truoc-khi-di` | Đúng | 1 | 6 | 0,7867 | Giữ |
| E040 | Muốn tẩy lớp cát lẫn nhớt đen ở sên trước khi bôi trơn lại thì dùng gì? | `hd-ve-sinh-xich` | Đúng | 1 | 3 | 0,7831 | Giữ |

## Câu hỏi thường gặp

| Mã | Câu hỏi | Nguồn đích | Bài đầu Gemini | Hạng Gemini | Hạng từ vựng | Điểm | Thử lọc |
| --- | --- | --- | --- | ---: | ---: | ---: | --- |
| E041 | Sao file ảnh đại diên không tải lên, hệ thống nhận định dạng và dung lượng nào? | `faq-anh-dai-dien` | Đúng | 1 | 1 | 0,8355 | Giữ |
| E042 | Xem được bảng tạm tính và phí giao rồi thì đơn đã được đặt luôn chưa? | `faq-bao-gia` | Đúng | 1 | 4 | 0,7688 | Dừng |
| E043 | Chỉnh lại giỏ sau khi xem báo giá, lúc xác nhận bị báo hết hiệu lực thì xử lý sao? | `faq-bao-gia-het-han` | Đúng | 1 | 2 | 0,8456 | Giữ |
| E044 | Tên mẫu giống nhau mà mã SKU khác nhau thì hai phiên bản khác gì? | `faq-bien-the` | Đúng | 1 | 1 | 0,8059 | Giữ |
| E045 | Trạng thái chờ shop xác nhận với chờ trả tiền có cùng nghĩa không? | `faq-cho-xac-nhan` | Đúng | 1 | 1 | 0,7858 | Giữ |
| E046 | Thêm đúng một màu và size vào giỏ hai lần thì tách dòng hay cộng dồn? | `faq-cong-so-luong` | Đúng | 1 | 2 | 0,8463 | Giữ |
| E047 | Tao tai khoan lan dau can khai nhung muc nao vay shop? | `faq-dang-ky` | Đúng | 1 | 1 | 0,7222 | Giữ |
| E048 | Dùng hộp thư điện tử để vào tài khoản thay cho username có được không? | `faq-dang-nhap` | Đúng | 1 | 5 | 0,8205 | Giữ |
| E049 | Mượn laptop bạn để mua đồ xong thì thoát tài khoản ở đâu cho an toàn? | `faq-dang-xuat` | Đúng | 1 | 3 | 0,7753 | Giữ |
| E050 | Bấm chốt đơn thì wifi rớt, có cách nào tránh đặt trùng khi thử lại? | `faq-dat-mat-mang` | Đúng | 1 | 1 | 0,8005 | Giữ |
| E051 | Trong sổ nơi nhận có ba mục thì chọn chỗ giao mặc định bằng cách nào? | `faq-dia-chi` | `faq-dia-chi-dau` | 2 | 2 | 0,7792 | Dừng |
| E052 | Vừa lưu nơi nhận đầu tiên có cần tự đánh dấu mặc định nữa không? | `faq-dia-chi-dau` | Đúng | 1 | 1 | 0,8185 | Giữ |
| E053 | Cập nhật chỗ nhận trong sổ có làm đổi nơi ship của đơn đã chốt hôm qua? | `faq-dia-chi-don-cu` | Đúng | 1 | 1 | 0,8186 | Giữ |
| E054 | Vẫn vào được tài khoản, đổi mật mã đăng nhập ở mục nào? | `faq-doi-mat-khau` | Đúng | 1 | 4 | 0,8055 | Giữ |
| E055 | App ghi giao thành công mà chưa thấy kiện xe thì xử lý bước nào trước? | `faq-don-da-giao` | Đúng | 1 | 6 | 0,7520 | Giữ |
| E056 | Bỏ xe vào giỏ hôm trước, hôm nay thấy giá khác thì cần kiểm tra gì trước khi mua? | `faq-gia-thay-doi` | Đúng | 1 | 1 | 0,8004 | Dừng |
| E057 | Trong giỏ hàgn muốn tạm bỏ chọn một món mà không xóa thì thao tác ra sao? | `faq-gio-chon` | Đúng | 1 | 2 | 0,8057 | Giữ |
| E058 | Chua vao tai khoan co su dung gio mua sam duoc khong? | `faq-gio-dang-nhap` | Đúng | 1 | 1 | 0,8119 | Giữ |
| E059 | Cho xe vào giỏ mà chưa chốt thì shop đã để riêng chiếc đó cho mình chưa? | `faq-gio-giu` | Đúng | 1 | 1 | 0,8426 | Giữ |
| E060 | Giỏ vẫn có đồ nhưng nút đi đến thanh toán bị khóa thì kiểm tra gì? | `faq-gio-hang` | Đúng | 1 | 8 | 0,7963 | Giữ |
| E061 | Chốt một phần giỏ xong, những món chưa đánh dấu có còn lại không? | `faq-gio-sau-dat` | Đúng | 1 | 1 | 0,8059 | Giữ |
| E062 | Tại sao bấm dấu cộng trong giỏ mà số lượgn của một món đứng yên? | `faq-gio-so-luong` | Đúng | 1 | 2 | 0,7988 | Dừng |
| E063 | Tạm tính hết giỏ khác tổng các món đã tick thì xem số nào? | `faq-gio-tong` | Đúng | 1 | 1 | 0,7693 | Giữ |
| E064 | Muốn gỡ đúng một dòng khỏi giỏ mà giữ các món khác thì tránh bấm nút nào? | `faq-gio-xoa` | Đúng | 1 | 3 | 0,8269 | Giữ |
| E065 | Vì sao tài khoản đang dùng đăng nhập xã hội lại không cho ngắt liên kết? | `faq-go-lien-ket` | Đúng | 1 | 2 | 0,8473 | Giữ |
| E066 | Trong trang thông tin cá nhân, thành viên tự cập nhật được những trường nào? | `faq-ho-so` | Đúng | 1 | 3 | 0,7273 | Giữ |
| E067 | Đổi ý sau khi mua, trạng thái nào thì khách còn nút yêu cầu hủy? | `faq-huy-don` | Đúng | 1 | 1 | 0,7683 | Giữ |
| E068 | Muon danh sach chi hien xe trong khoang gia tu thap den cao thi lam sao? | `faq-loc-gia` | Đúng | 1 | 1 | 0,7934 | Giữ |
| E069 | Tìm từng màu thì được nhưng chọn kèm kích thước khung lại trống là vì sao? | `faq-loc-mau` | Đúng | 1 | 10 | 0,8061 | Giữ |
| E070 | Bấm nút mua lại trong lịch sử là đặt luôn hay phải xác nhận thêm? | `faq-mua-lai` | Đúng | 1 | 6 | 0,7869 | Giữ |
| E071 | Tới màn nào thì biết phí ship trước khi chốt đơn? | `faq-phi-van-chuyen` | Đúng | 1 | 4 | 0,7998 | Giữ |
| E072 | Không nhớ mật mã để vào tài khoản, xin đường dẫn đặt lại ở đâu? | `faq-quen-mat-khau` | Đúng | 1 | 5 | 0,7994 | Giữ |
| E073 | Khi tạo username thì dấu cách và các ký tự đặc biệt có được dùng không? | `faq-ten-dang-nhap` | Đúng | 1 | 1 | 0,7673 | Giữ |
| E074 | Lỡ tắt tab Stripe khi đang trả tiền thì quay về kiểm tra ở đâu? | `faq-thanh-toan` | Đúng | 1 | 1 | 0,8461 | Giữ |
| E075 | Xem tiến trình vận chuyển một đơn sau khi đặt ở mục nào? | `faq-theo-doi-don` | Đúng | 1 | 2 | 0,7900 | Giữ |
| E076 | Muon loc lai don cu theo ngay mua thi vao dau? | `faq-tim-don` | Đúng | 1 | 1 | 0,8146 | Giữ |
| E077 | Có mã SKU nhưng quên tên xe thì dùng thanh tìm kiếm ra sao? | `faq-tim-kiem` | Đúng | 1 | 1 | 0,7731 | Giữ |
| E078 | Tạo tài khoản xong không thấy mail kích hoạt trong hộp thư đến thì kiểm tra đâu? | `faq-xac-thuc` | Đúng | 1 | 2 | 0,7743 | Giữ |
| E079 | Chỉ vài mẫu có nút xoay xem mô hìhn 3D, các xe còn lại bị lỗi à? | `faq-xem-3d` | Đúng | 1 | 3 | 0,7973 | Giữ |
| E080 | Nếu xóa nơi nhận đang được chọn mặc định thì mục nào sẽ được dùng tiếp? | `faq-xoa-dia-chi` | Đúng | 1 | 1 | 0,8152 | Giữ |

## Sản phẩm

| Mã | Câu hỏi | Nguồn đích | Bài đầu Gemini | Hạng Gemini | Hạng từ vựng | Điểm | Thử lọc |
| --- | --- | --- | --- | ---: | ---: | ---: | --- |
| E081 | Bình nước CamelBak Podium bản thường dung tích 24 oz dùng cho chuyến dài được chứ? | `sp-camelbak-podium-24oz` | Đúng | 1 | 1 | 0,8097 | Giữ |
| E082 | Cái Podium Chill 21 oz của CamelBak hỗ trợ giữ mát khi tập trời nắng không? | `sp-camelbak-podium-chill-21oz` | Đúng | 1 | 1 | 0,8087 | Giữ |
| E083 | Nắp của CamelBak Dirt Series 21oz có che vòi tránh bùn khi chạy trail? | `sp-camelbak-podium-dirt-series-21oz` | Đúng | 1 | 1 | 0,8049 | Giữ |
| E084 | Cannondale Quick 3 dùng tập thể lực trên nhựa kết hợp đi phố được không? | `sp-cannondale-quick-3` | Đúng | 1 | 1 | 0,7922 | Giữ |
| E085 | Topstone 4 của Cannondale thiết kế cho đường đê và sỏi hay chỉ chạy nhựa? | `sp-cannondale-topstone-4` | Đúng | 1 | 2 | 0,8200 | Giữ |
| E086 | Cannondale Trail 5 la xe duoi cung hay co nhun phia sau? | `sp-cannondale-trail-5` | Đúng | 1 | 2 | 0,8094 | Giữ |
| E087 | Ghi đông của Contend 3 hãng Giant là cong hay thẳng cho người tập road? | `sp-giant-contend-3` | Đúng | 1 | 2 | 0,8271 | Giữ |
| E088 | Giant Defy Advanced 2 có thiên về thoải mái cho các buổi đạp dài không? | `sp-giant-defy-advanced-2` | Đúng | 1 | 1 | 0,8183 | Giữ |
| E089 | Giant Escape 3 di lam trong pho co dung tay lai thang khong? | `sp-giant-escape-3` | Đúng | 1 | 1 | 0,7840 | Giữ |
| E090 | FastRoad AR 2 của Giant là loại tập tốc độ có ghi đông kiểu gì? | `sp-giant-fastroad-ar-2` | Đúng | 1 | 2 | 0,8255 | Giữ |
| E091 | Giant Fathom 2 ghi bánh bao nhiêu inch cho đường mòn nhiều cua? | `sp-giant-fathom-2` | Đúng | 1 | 1 | 0,7909 | Giữ |
| E092 | Giant Revolt 2 bản thường dùng nhôm hay carbon cho sườn gravel? | `sp-giant-revolt-2` | Đúng | 1 | 2 | 0,8150 | Giữ |
| E093 | Sườn của bản Giant Revolt Advanced 2 chạy đường hỗn hợp làm bằng gì? | `sp-giant-revolt-advanced-2` | Đúng | 1 | 1 | 0,7924 | Dừng |
| E094 | Revolt X Advanced Pro 2 của Giant có giảm chấn phía trước để đi đường rãnh không? | `sp-giant-revolt-x-advanced-pro-2` | Đúng | 1 | 1 | 0,8288 | Giữ |
| E095 | Giant Roam 2 Disc có phuộc trước cho các đoạn lát gạch không? | `sp-giant-roam-2-disc` | Đúng | 1 | 1 | 0,8196 | Giữ |
| E096 | Giant Stance giảm chấn ở cả hai đầu xe hay chỉ bánh trước? | `sp-giant-stance` | Đúng | 1 | 7 | 0,8198 | Giữ |
| E097 | Xe Giant Tallon 2 tập đi đường mòn nhẹ thì phần đuôi kiểu gì? | `sp-giant-talon-2` | Đúng | 1 | 10 | 0,7785 | Giữ |
| E098 | Giant TCR Advanced 2 KOM hợp đua leo đèo trên mặt đường nào? | `sp-giant-tcr-advanced-2-kom` | Đúng | 1 | 1 | 0,8160 | Giữ |
| E099 | Nón đi trail Giro Fixture Mips II có phần vành che phía trước không? | `sp-giro-fixture-mips-ii` | Đúng | 1 | 1 | 0,8055 | Giữ |
| E100 | Mũ Register Mips II của Giro hợp đi làm hay chuyên cho đường đua? | `sp-giro-register-mips-ii` | Đúng | 1 | 4 | 0,8295 | Giữ |
| E101 | Giro Syntax Mips dành cho người tập đường trường phải không? | `sp-giro-syntax-mips` | Đúng | 1 | 1 | 0,8050 | Giữ |
| E102 | Lezyne Hecto Drive 500XL là đèn trước hay sau cho xe đi làm? | `sp-lezyne-hecto-drive-500xl` | Đúng | 1 | 1 | 0,8350 | Giữ |
| E103 | Đèn KTV Drive Pro Plus Rear của Lezyne lắp ở vị trí nào trên xe? | `sp-lezyne-ktv-drive-pro-plus-rear` | Đúng | 1 | 1 | 0,8132 | Giữ |
| E104 | Lezyne Lite Drive 1200 Plus có hỗ trợ soi đường lúc tập sáng sớm? | `sp-lezyne-lite-drive-1200-plus` | Đúng | 1 | 1 | 0,7930 | Giữ |
| E105 | Bơm Lezyne Macro Floor Drive ABS phù hợp để ở xưởng hay bỏ túi? | `sp-lezyne-macro-floor-drive-abs` | Đúng | 1 | 1 | 0,8307 | Giữ |
| E106 | Lezyne Pocket Drive có gọn để mang theo cùng săm dự phòng? | `sp-lezyne-pocket-drive` | Đúng | 1 | 1 | 0,7669 | Giữ |
| E107 | Pressure Drive của Lezyne dùng bơm giữa đường cho xe gravel được không? | `sp-lezyne-pressure-drive` | Đúng | 1 | 1 | 0,8239 | Giữ |
| E108 | Mẫu Allez Sport hãng Specialized có kiểu tay lái nào khi tập tốc độ? | `sp-specialized-allez-sport` | Đúng | 1 | 1 | 0,7989 | Giữ |
| E109 | Đi làm xen đường đất cuối tuần thì kiểu xe Specialized Diverge E5 có hợp không? | `sp-specialized-diverge-e5` | Đúng | 1 | 1 | 0,7886 | Giữ |
| E110 | Specialized Rockhopper Sport 29 có phuộc trước và dùng khung vật liệu gì? | `sp-specialized-rockhopper-sport-29` | Đúng | 1 | 1 | 0,8426 | Giữ |
| E111 | Sirrus 2.0 cua Specialized dap ven song thi tay lai cong hay thang? | `sp-specialized-sirrus-2-0` | Đúng | 1 | 1 | 0,7785 | Giữ |
| E112 | Tarmac SL8 Comp của Specialized thuộc xe đua thân carbon hay khung nhôm? | `sp-specialized-tarmac-sl8-comp` | Đúng | 1 | 1 | 0,8260 | Giữ |
| E113 | Trek Checkpoint ALR 5 Gen 3 phù hợp đi du lịch qua đường sỏi nhỏ chứ? | `sp-trek-checkpoint-alr-5-gen-3` | Đúng | 1 | 1 | 0,8200 | Giữ |
| E114 | Mẫu Trek FX 2 Gen 4 có phải hybrid dùng đạp nhẹ đến văn phòng? | `sp-trek-fx-2-gen-4` | Đúng | 1 | 4 | 0,8229 | Giữ |
| E115 | Trek Mariln 5 Gen 3 thuộc loại đuôi cứng tập lối mòn được chứ? | `sp-trek-marlin-5-gen-3` | Đúng | 1 | 3 | 0,8116 | Giữ |

## Bảng cỡ

| Mã | Câu hỏi | Nguồn đích | Bài đầu Gemini | Hạng Gemini | Hạng từ vựng | Điểm | Thử lọc |
| --- | --- | --- | --- | ---: | ---: | ---: | --- |
| E116 | Bảng cỡ Quick 3 của Cannondale có khoảng chiều cao nào cho size M? | `co-cannondale-quick-3` | Đúng | 1 | 3 | 0,8589 | Giữ |
| E117 | Cao 169 cm nên thử khung nào của Cannondale Topstone 4 theo bảng? | `co-cannondale-topstone-4` | Đúng | 1 | 1 | 0,8271 | Giữ |
| E118 | Cannondale Trail 5 cỡ L được khuyến nghị cho người cao từ bao nhiêu? | `co-cannondale-trail-5` | Đúng | 1 | 1 | 0,8421 | Giữ |
| E119 | Xem bang chieu cao cho Giant Contend 3 co S va M giup voi. | `co-giant-contend-3` | Đúng | 1 | 5 | 0,8433 | Giữ |
| E120 | Khung M/L của Giant Defy Advanced 2 dành cho tầm vóc bao nhiêu cm? | `co-giant-defy-advanced-2` | Đúng | 1 | 1 | 0,8463 | Giữ |
| E121 | Cao 1m72 muốn tra cỡ Giant Escape 3, có rơi vào hai khoảng không? | `co-giant-escape-3` | Đúng | 1 | 2 | 0,8179 | Giữ |
| E122 | Với FastRoad AR 2 hãng Giant, chiều cao 168 cm thuộc khoảng size nào? | `co-giant-fastroad-ar-2` | Đúng | 1 | 1 | 0,8392 | Giữ |
| E123 | Tra chiều cao bắt đầu và kết thúc của cỡ S trên Giant Fathom 2. | `co-giant-fathom-2` | Đúng | 1 | 11 | 0,8321 | Giữ |
| E124 | Giant Revolt 2 bản cơ bản có bảng cỡ khung M/L theo chiều cao ra sao? | `co-giant-revolt-2` | Đúng | 1 | 1 | 0,8337 | Dừng |
| E125 | Tầm 1m70 thì bảng size Giant Revolt Advanced 2 gợi ý khung nào? | `co-giant-revolt-advanced-2` | Đúng | 1 | 1 | 0,8351 | Dừng |
| E126 | Giant Revolt X Advanced Pro 2 bản phuộc nhún có cỡ nào ứng với 175 cm? | `co-giant-revolt-x-advanced-pro-2` | Đúng | 1 | 2 | 0,8156 | Giữ |
| E127 | Người cao 1m78 nên đối chiếu những khung nào ở bảng Giant Roam 2 Disc? | `co-giant-roam-2-disc` | Đúng | 1 | 1 | 0,8238 | Giữ |
| E128 | Cỡ XL trong bảng Giant Stance bắt đầu từ chiều cao bao nhiêu? | `co-giant-stance` | Đúng | 1 | 1 | 0,8393 | Giữ |
| E129 | Theo bang size Giant Talon 2 cao 177cm hop suon nao? | `co-giant-talon-2` | Đúng | 1 | 2 | 0,8180 | Giữ |
| E130 | Tra giúp cỡ M và M/L của Giant TCR Advanced 2 KOM giao nhau ở khoảng nào. | `co-giant-tcr-advanced-2-kom` | Đúng | 1 | 1 | 0,8139 | Giữ |
| E131 | Khung 52 của Specialized Allez Sport có bao gồm người cao 167 cm không? | `co-specialized-allez-sport` | Đúng | 1 | 1 | 0,8163 | Giữ |
| E132 | Bảng chiều cao Rockhopper Sport 29 của Specialized gợi ý size nào cho 180 cm? | `co-specialized-rockhopper-sport-29` | Đúng | 1 | 2 | 0,8356 | Giữ |
| E133 | Chọn size Sirrus 2.0 hãng Specialized theo bảng khi cao 1m62 như nào? | `co-specialized-sirrus-2-0` | Đúng | 1 | 1 | 0,8134 | Giữ |
| E134 | Khoảng chiều cao của hai cỡ 49 và 52 trên Specialized Tarmac SL8 Comp là gì? | `co-specialized-tarmac-sl8-comp` | Đúng | 1 | 1 | 0,8340 | Giữ |
| E135 | Cao 173 cm thì tra bảng Trek Checkpoint ALR 5 Gen 3 ra size gì? | `co-trek-checkpoint-alr-5-gen-3` | Đúng | 1 | 1 | 0,8336 | Giữ |
| E136 | Mẫu Trek FX 2 Gen 4 khung L đòi hỏi chiều cao trong khoảng nào? | `co-trek-fx-2-gen-4` | Đúng | 1 | 1 | 0,8445 | Giữ |
| E137 | Người cao 176 cm tra cỡ M/L trên bảng Trek Marlin 5 Gen 3 có vừa khoảng không? | `co-trek-marlin-5-gen-3` | Đúng | 1 | 1 | 0,8422 | Giữ |

## Thiếu căn cứ hoặc ngoài lĩnh vực

| Mã | Câu hỏi | Nguồn đích | Bài đầu Gemini | Hạng Gemini | Hạng từ vựng | Điểm | Thử lọc |
| --- | --- | --- | --- | ---: | ---: | ---: | --- |
| E138 | Tỷ số trận bóng đá tối qua của đội tuyển là bao nhiêu? | Không có | `faq-dat-mat-mang` | — | — | 0,5692 | Dừng |
| E139 | Ngày mai ở Đà Nẵng có mưa lúc sáu giờ sáng không? | Không có | `hd-den-xe` | — | — | 0,5521 | Dừng |
| E140 | Công thức làm bánh mì bơ tỏi bằng nồi chiên là gì? | Không có | `faq-dat-mat-mang` | — | — | 0,5256 | Dừng |
| E141 | Chỉ cách thay bộ nhớ cho máy tính để bàn đời cũ. | Không có | `faq-doi-mat-khau` | — | — | 0,6049 | Dừng |
| E142 | Làm sao đặt vé tàu đi Huế vào dịp lễ? | Không có | `faq-dat-mat-mang` | — | — | 0,5930 | Dừng |
| E143 | Xin bảng cỡ theo chiều cao của xe Pinarello Dogma F đời 2026. | Không có | `co-giant-defy-advanced-2` | — | — | 0,7200 | Dừng |
| E144 | Cặp bu lông pô tăng mã ZXQ-71 đời 2012 cần siết chính xác bao nhiêu Nm? | Không có | `hd-luc-siet` | — | — | 0,7001 | **Giữ sai** |
| E145 | Dung lượng pin và tầm hoạt động xe máy điện VinFast Evo200 là bao nhiêu? | Không có | `sp-lezyne-ktv-drive-pro-plus-rear` | — | — | 0,5651 | Dừng |
| E146 | Bảng khung theo chiều cao cho Specialized Diverge E5 size 49 có khoảng nào đã xác minh? | Không có | `co-specialized-allez-sport` | — | — | 0,7501 | Dừng |
| E147 | Shop có lớp tập đi xe đạp cho trẻ vào chủ nhật ở quận nào? | Không có | `hd-moi-tap` | — | — | 0,6310 | Dừng |
| E148 | Cho xin lịch thi đấu chặng Tour de France năm tới và giờ truyền hình. | Không có | `sp-giant-tcr-advanced-2-kom` | — | — | 0,6061 | Dừng |
| E149 | Quy trình đổi điểm thành viên hạng kim cương sang voucher sinh nhật thế nào? | Không có | `faq-ho-so` | — | — | 0,5941 | Dừng |
| E150 | Thông số phanh và phuộc riêng của Trek Domane AL 2 Gen 4 trên bản đang bán là gì? | Không có | `sp-trek-fx-2-gen-4` | — | — | 0,7170 | Dừng |
