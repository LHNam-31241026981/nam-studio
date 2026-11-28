# NAM View Recommender

Plugin WooCommerce cho mục 3.3 của báo cáo. Tác giả phần được phân công là Trần Hữu Tuấn Bằng.

## Cài đặt

1. Trên bản sao thử nghiệm của website, bật WooCommerce và chuẩn bị vài sản phẩm công khai, còn hàng, có danh mục hoặc thẻ.
2. Trong WordPress, vào **Plugin → Cài mới → Tải plugin lên**, chọn ZIP và kích hoạt **NAM View Recommender**. Có thể chép thư mục `nam-view-recommender` vào `wp-content/plugins` rồi kích hoạt.
3. Mở trang chi tiết sản phẩm bằng cửa sổ riêng tư để xem kết quả dự phòng. Đợi trang tải xong, mở một sản phẩm khác, rồi quay lại để quan sát thứ tự dựa trên lịch sử. Tab Network hiển thị yêu cầu POST `admin-ajax.php` với `action=nvr_view`. Yêu cầu trả về `ids`, `mode` và HTML của khối gợi ý.
4. Plugin chèn khối qua hook `woocommerce_after_single_product_summary` ở ưu tiên 25. Với theme thiếu hook, JavaScript thử đặt khối ở cuối vùng nội dung chính. Khối sản phẩm liên quan có sẵn của WooCommerce có thể xuất hiện riêng. Tích hợp bố cục với theme tùy chỉnh hoặc đo lượt hiển thị và nhấp thuộc mục 3.4.

## Cấu hình và dữ liệu

- Mặc định 4 mục, tối thiểu 1 và tối đa 12. Đổi bằng filter WordPress `nvr_recommendation_limit`.
- Cookie phiên gia hạn 30 phút sau yêu cầu hợp lệ. Cùng phiên và sản phẩm, lượt cách lượt đã ghi dưới 30 giây bị bỏ qua. Lịch sử tính điểm lấy trong 30 ngày gần nhất theo UTC. Ngưỡng cá nhân hóa là một sản phẩm đã xem hợp lệ ngoài trang hiện tại.
- Bảng `{prefix}nvr_product_views` được tạo lúc kích hoạt trên mỗi website được cài đặt. Kiểm tra dữ liệu trên bản thử nghiệm bằng truy vấn đọc `SELECT id, product_id, user_id, session_id, viewed_at FROM wp_nvr_product_views ORDER BY id DESC LIMIT 20`. Đổi `wp_` nếu website sử dụng tiền tố khác.
- Cửa sổ truy vấn 30 ngày chỉ giới hạn dữ liệu tính điểm. Bản 1.0 chưa có tác vụ dọn bản ghi cũ. WordPress có thể giữ dữ liệu khi vô hiệu hóa plugin.
- `nvr_recommend($source_id, $user_id, $session_id, $now, $limit)` là điểm gọi nội bộ. `items` chứa ID theo thứ tự, `mode` có thể là `personalized`, `mixed`, `fallback` hoặc `empty`, và `scores` chứa các thành phần điểm dùng cho đối chiếu.

## Tích hợp của Phong cho mục 3.4

- Bản 1.1 dùng kết quả xếp hạng của Bằng để hiển thị thẻ có ảnh, tên, giá và liên kết sản phẩm. Khối WooCommerce dự phòng được ẩn khi bộ thẻ riêng hiển thị thành công.
- `nvr_view` trả thêm `interaction_token`. Khi ít nhất 50% diện tích thẻ đi vào vùng nhìn, trình duyệt gửi sự kiện `impression`. Khi người dùng mở liên kết sản phẩm gợi ý, trình duyệt gửi `click` và cho phép điều hướng bình thường.
- `nvr_interaction` xác thực mã lần hiển thị và phiên, kiểm tra ID/vị trí của thẻ, lưu dữ liệu UTC vào `{prefix}nvr_recommendation_events`. Mỗi loại sự kiện được ghi tối đa một lần trên từng thẻ trong một lần trả danh sách.
- Bản demo công khai chạy WordPress Playground theo phiên trình duyệt. Lượt xem và tương tác demo không được tổng hợp giữa người dùng.
