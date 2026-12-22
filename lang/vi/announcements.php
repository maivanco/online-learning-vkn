<?php

declare(strict_types=1);

return [
    // Admin Navigation & Headers
    'page_title' => 'Thông báo',
    'create_page_title' => 'Tạo thông báo mới',
    'edit_page_title' => 'Chỉnh sửa thông báo',
    'hero_badge' => 'Bản tin cộng đồng',
    'hero_title' => 'Quản lý Thông báo',
    'hero_description' => 'Đăng tải các thông tin quan trọng, lịch học và thông báo lên bảng điều khiển học viên đồng thời gửi thông báo đến học viên đang hoạt động.',
    'create_btn' => 'Tạo thông báo',
    'back_to_list' => 'Quay lại danh sách',

    // Stats
    'stat_total' => 'Tổng số thông báo',
    'stat_published' => 'Đã xuất bản',
    'stat_draft' => 'Bản nháp',
    'stat_pinned' => 'Đã ghim',

    // Filters
    'filter_search_placeholder' => 'Tìm kiếm theo tiêu đề hoặc nội dung...',
    'filter_status_all' => 'Tất cả trạng thái',
    'filter_status_published' => 'Đã xuất bản',
    'filter_status_draft' => 'Bản nháp',
    'filter_audience_all' => 'Tất cả đối tượng',
    'filter_audience_global' => 'Tất cả học viên (Toàn hệ thống)',
    'filter_reset' => 'Đặt lại',

    // Badges & Labels
    'status_published' => 'Đã xuất bản',
    'status_draft' => 'Bản nháp',
    'badge_pinned' => 'Ghim',
    'badge_global' => 'Tất cả học viên',
    'badge_notified' => 'Đã gửi thông báo',
    'badge_not_notified' => 'Chưa gửi thông báo',
    'col_title' => 'Thông báo',
    'col_audience' => 'Đối tượng nhận',
    'col_status' => 'Trạng thái',
    'col_author' => 'Người đăng',
    'col_date' => 'Ngày đăng',
    'col_actions' => 'Thao tác',
    'empty_title' => 'Chưa có thông báo nào',
    'empty_description' => 'Hãy tạo thông báo mới để gửi thông tin đến học viên và khách truy cập.',
    'showing_range' => 'Hiển thị :from–:to trong tổng số :total thông báo',

    // Actions
    'action_preview' => 'Xem trước',
    'action_publish' => 'Xuất bản',
    'action_edit' => 'Sửa',
    'action_delete' => 'Xóa',
    'action_save_draft' => 'Lưu nháp',
    'action_publish_now' => 'Xuất bản thông báo',
    'action_save_changes' => 'Lưu thay đổi',
    'action_unpublish_draft' => 'Chuyển về bản nháp',
    'action_cancel' => 'Hủy',
    'action_close' => 'Đóng',
    'action_read_more' => 'Xem chi tiết',

    // Form Fields
    'form_create_subtitle' => 'Soạn nội dung thông báo và chọn lưu bản nháp hoặc xuất bản để gửi thông báo đến học viên.',
    'form_edit_subtitle' => 'Cập nhật nội dung thông báo. Hệ thống chỉ gửi thông báo nền một lần duy nhất khi thông báo được xuất bản lần đầu.',
    'field_title' => 'Tiêu đề',
    'field_title_placeholder' => 'Nhập tiêu đề thông báo rõ ràng, ngắn gọn...',
    'field_content' => 'Nội dung',
    'field_content_placeholder' => 'Soạn nội dung chi tiết thông báo...',
    'field_audience' => 'Đối tượng nhận',
    'field_audience_global' => 'Tất cả học viên đang hoạt động (Toàn hệ thống)',
    'field_audience_help' => 'Thông báo đã xuất bản sẽ hiển thị trên bảng điều khiển học viên và gửi thông báo đến tất cả học viên đang hoạt động phù hợp.',
    'field_audience_class_help' => 'Chỉ những học viên đang hoạt động thuộc lớp học đã chọn (đang học hoặc đã hoàn thành) mới nhận được thông báo.',
    'field_pinned' => 'Ghim lên đầu',
    'field_pinned_help' => 'Thông báo được ghim sẽ luôn hiển thị nổi bật ở đầu bảng điều khiển học viên và danh sách quản trị.',
    'already_notified_notice' => 'Thông báo nền cho bài viết này đã được đưa vào hàng đợi lúc :date. Việc cập nhật sẽ không gửi trùng lặp.',
    'first_publish_notice' => 'Khi xuất bản, hệ thống sẽ đưa tác vụ nền vào hàng đợi để gửi thông báo đến các học viên đang hoạt động phù hợp.',

    // Delete Modal
    'delete_modal_title' => 'Xóa thông báo',
    'delete_modal_message' => 'Bạn có chắc chắn muốn xóa thông báo ":title"? Thao tác này không thể hoàn tác.',
    'delete_confirm_btn' => 'Xóa vĩnh viễn',

    // Detail Modal
    'detail_author' => 'Người đăng',
    'detail_date' => 'Ngày đăng',
    'detail_audience' => 'Đối tượng',
    'detail_unknown_author' => 'Quản trị viên',

    // Student Dashboard Section
    'dashboard_badge' => 'Cập nhật mới nhất',
    'dashboard_title' => 'Thông báo & Tin tức',
    'dashboard_subtitle' => 'Cập nhật nhanh lịch học, các khóa mới và thông báo quan trọng dành cho bạn.',
    'dashboard_empty' => 'Hiện chưa có thông báo nào dành cho bạn.',

    // Student Notification Bell
    'bell_aria_label' => 'Thông báo',
    'bell_title' => 'Thông báo',
    'bell_unread_count' => ':count chưa đọc',
    'bell_mark_all_read' => 'Đánh dấu đã đọc tất cả',
    'bell_mark_read' => 'Đã đọc',
    'bell_empty' => 'Bạn chưa có thông báo nào.',
    'bell_empty_desc' => 'Các thông báo mới từ giảng viên và quản trị viên sẽ xuất hiện tại đây.',
    'bell_just_now' => 'Vừa xong',

    // Flash & Validation Messages
    'created_as_draft' => 'Đã lưu thông báo dưới dạng bản nháp.',
    'created_and_published' => 'Đã xuất bản thông báo và đưa tác vụ gửi thông báo đến học viên vào hàng đợi.',
    'updated_success' => 'Cập nhật thông báo thành công.',
    'published_success' => 'Đã xuất bản thông báo và đưa tác vụ gửi thông báo đến học viên vào hàng đợi.',
    'deleted_success' => 'Đã xóa thông báo thành công.',
    'validation_content_required' => 'Nội dung thông báo không được để trống.',
];
