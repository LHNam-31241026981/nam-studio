# Kiểm thử NAM Studio

Ngày chạy 26/11/2026. Môi trường QA cục bộ dùng WordPress Playground, WordPress 7.1.5, WooCommerce 11.3.1, PHP 8.4.27, SQLite 3.51.0 và plugin 1.1.0.

| Ca | Điều kiện và thao tác | Kết quả quan sát |
|---|---|---|
| TC-01 | Trong một phiên, mở NAM001, NAM006, NAM012 rồi mở lại NAM001 | NAM006 và NAM012 đứng đầu danh sách cá nhân hóa gồm bốn sản phẩm |
| TC-02 | Phiên khách mới mở thẳng NAM001 | Dự phòng trả NAM002, NAM003, NAM004 và NAM006 |
| TC-03 | Yêu cầu thiếu hoặc sai trường bắt buộc trong bản thử nghiệm | Cả ba phản hồi HTTP 403, không phát sinh bản ghi lịch sử |
| TC-04 | Hai yêu cầu xem NAM001 nối tiếp trong cùng phiên | Tạo một bản ghi |
| TC-05 | Kiểm tra hàm ghi với đồng hồ cố định tại 0, 29 và 30 giây | Ghi lần lượt 1, 0 và 1 dòng |
| TC-06 | Đặt K = 12, thêm ứng viên thử hợp lệ và bốn ứng viên không đủ điều kiện | Có 12 ID phân biệt, gồm 11 sản phẩm mẫu và một ứng viên thử hợp lệ. NAM001 và bốn ứng viên sai điều kiện bị loại |

Sáu ca chức năng đều đạt trong lần chạy này. [Dữ liệu ca chức năng](functional-evidence.json)

- [Hình 4.1](figure-4-1.png) trích kết quả TC-03 đến TC-05.
- [Hình 4.2](figure-4-2.png) đối chiếu web công khai trước và sau khi xem NAM006. Luồng này minh họa một biến thể rút gọn của TC-01.
- [Hình 4.3](figure-4-3-verified.png) trích kết quả bộ lọc TC-06.

## Thời gian phản hồi

Phép đo dùng một tiến trình QA và 12 sản phẩm. Bảng lịch sử có 36 bản ghi trước khi chuẩn bị phiên cá nhân hóa, trong đó 23 bản ghi thuộc 30 ngày gần nhất. Sau khi đo, bảng có 64 bản ghi. Thời gian đo bắt đầu khi gửi yêu cầu AJAX cho NAM001 và kết thúc khi phân tích xong JSON. Hai chế độ có cùng cách đo. Mỗi chế độ có hai lượt làm nóng và 20 lượt tính kết quả.

| Chế độ | Trung vị | P95 |
|---|---:|---:|
| Dự phòng | 3.569,5 ms | 6.535,0 ms |
| Cá nhân hóa | 3.600,6 ms | 4.639,3 ms |

P95 là mẫu thứ 19 sau khi sắp xếp 20 mẫu của mỗi chế độ. Kết quả mô tả bản chạy QA cục bộ. Kịch bản chưa xác lập ngưỡng để xếp loại tốc độ. [40 số đo và phương pháp đo](latency-results.json)
