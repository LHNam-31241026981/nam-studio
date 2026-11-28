# NAM Studio

NAM Studio là bản mẫu học phần thương mại điện tử. Cửa hàng WordPress và WooCommerce có danh mục 12 sản phẩm mẫu, gợi ý dựa trên lịch sử xem và theo dõi lượt hiển thị, lượt nhấp vào sản phẩm gợi ý.

[Mở website thử nghiệm](https://nam-studio-demo.kh-ng-gian-l-1502.chatgpt.site/) · [Minh chứng tích hợp](https://nam-studio-demo.kh-ng-gian-l-1502.chatgpt.site/minh-chung-3-3-3-4.html) · [Kết quả kiểm thử](qa/README.md)

## Thành phần dự án

| Thành phần | Đường dẫn |
|---|---|
| Giao diện, dữ liệu sản phẩm và mã nạp dữ liệu | [storefront-source](storefront-source/) |
| Ghi lịch sử, xếp hạng, gợi ý dự phòng, tích hợp và ghi nhận tương tác | [NAM View Recommender](phong-source/nam-view-recommender/) |
| Bản dựng website và các gói dùng bởi WordPress Playground | [dist](dist/) |
| Minh chứng chức năng và số liệu phản hồi | [qa](qa/) |

## Chạy bản thử nghiệm

Mở website thử nghiệm ở liên kết trên, hoặc chạy `python -m http.server 8080 --directory dist` từ thư mục dự án và truy cập [localhost:8080](http://localhost:8080). Lần khởi động đầu cần kết nối Internet để tải WordPress Playground. Website là bản thử học phần với dữ liệu mẫu.

Plugin tích hợp là [NAM View Recommender 1.1.0](dist/assets/nam-view-recommender.1.1.0.zip). WordPress Playground dùng SQLite. Kiểu dữ liệu khai báo khi tạo bảng từ PHP và kiểu SQLite lưu thực tế được phân biệt trong tài liệu kỹ thuật. Phép thử riêng với danh mục Giày Urban thuộc phiên bản 1.0.0.

## Lịch sử

Năm mốc đầu nhập lại các đường dẫn dự án công khai từ bản dựng Sites. Mỗi commit ghi mã bản nguồn để đối chiếu.

| Ngày của bản nguồn | Mã bản nguồn | Nội dung |
|---|---|---|
| 2026-11-24 | `d7b98b9` | Add NAM Studio Playground storefront |
| 2026-11-24 | `2735ffa` | Expand the WordPress Playground setup |
| 2026-11-24 | `37553d7` | Update the Vietnamese storefront and catalog |
| 2026-11-26 | `6fe01d5` | Integrate the recommendation and event tracking plugin |
| 2026-11-26 | `6f5508c` | Add storefront screenshots and integration evidence |
