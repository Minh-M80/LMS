=== LearnPress Stats Dashboard ===

Plugin này thêm 2 tính năng:

1. Dashboard Widget trong trang quản trị WordPress.
2. Shortcode [lp_total_stats] để hiển thị thống kê ra frontend.

Thông số được lấy:
- Tổng số khóa học (post type: lp_course)
- Tổng số học viên đã đăng ký (distinct user_id trong bảng learnpress_user_items)
- Số lượt hoàn thàng khóa học (status = completed)

Hướng dẫn sử dụng:
1. Copy thư mục lp-stats-addon vào wp-content/plugins/
2. Kích hoạt plugin trong WordPress Admin
3. Cài LearnPress và tạo dữ liệu mẫu
4. Mở Dashboard để xem widget
5. Chèn shortcode [lp_total_stats] vào trang bất kì để hiển thị frontend
