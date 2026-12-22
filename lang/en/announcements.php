<?php

declare(strict_types=1);

return [
    // Admin Navigation & Headers
    'page_title' => 'Announcements',
    'create_page_title' => 'Create Announcement',
    'edit_page_title' => 'Edit Announcement',
    'hero_badge' => 'Community Broadcasts',
    'hero_title' => 'Announcements Management',
    'hero_description' => 'Publish important updates, schedules, and notices to the student dashboard and notify active students.',
    'create_btn' => 'New Announcement',
    'back_to_list' => 'Back to Announcements',

    // Stats
    'stat_total' => 'Total Announcements',
    'stat_published' => 'Published',
    'stat_draft' => 'Drafts',
    'stat_pinned' => 'Pinned',

    // Filters
    'filter_search_placeholder' => 'Search by title or content...',
    'filter_status_all' => 'All statuses',
    'filter_status_published' => 'Published',
    'filter_status_draft' => 'Draft',
    'filter_audience_all' => 'All audiences',
    'filter_audience_global' => 'All active students (Global)',
    'filter_reset' => 'Reset',

    // Badges & Labels
    'status_published' => 'Published',
    'status_draft' => 'Draft',
    'badge_pinned' => 'Pinned',
    'badge_global' => 'All Active Students',
    'badge_notified' => 'Notified',
    'badge_not_notified' => 'Not notified yet',
    'col_title' => 'Announcement',
    'col_audience' => 'Audience',
    'col_status' => 'Status',
    'col_author' => 'Author',
    'col_date' => 'Date',
    'col_actions' => 'Actions',
    'empty_title' => 'No announcements found',
    'empty_description' => 'Create a new announcement to share updates with students and visitors.',
    'showing_range' => 'Showing :from–:to of :total announcements',

    // Actions
    'action_preview' => 'Preview',
    'action_publish' => 'Publish',
    'action_edit' => 'Edit',
    'action_delete' => 'Delete',
    'action_save_draft' => 'Save as Draft',
    'action_publish_now' => 'Publish Announcement',
    'action_save_changes' => 'Save Changes',
    'action_unpublish_draft' => 'Save as Draft (Unpublish)',
    'action_cancel' => 'Cancel',
    'action_close' => 'Close',
    'action_read_more' => 'Read full announcement',

    // Form Fields
    'form_create_subtitle' => 'Compose an announcement and choose whether to save it as a draft or publish and notify students.',
    'form_edit_subtitle' => 'Update announcement details. Notifications are sent only once when an announcement is first published.',
    'field_title' => 'Title',
    'field_title_placeholder' => 'Enter a clear, concise announcement title...',
    'field_content' => 'Content',
    'field_content_placeholder' => 'Write the announcement details...',
    'field_audience' => 'Target Audience',
    'field_audience_global' => 'All active students (Global announcement)',
    'field_audience_help' => 'Published announcements appear on the student dashboard and send notifications to all matching active students.',
    'field_audience_class_help' => 'Only active students currently enrolled in or who completed the selected class will receive a notification.',
    'field_pinned' => 'Pin to top',
    'field_pinned_help' => 'Pinned announcements stay highlighted at the top of the student dashboard and admin list.',
    'already_notified_notice' => 'Notifications for this announcement have already been queued (:date). Updating it will not send duplicate notifications.',
    'first_publish_notice' => 'Publishing this announcement will queue background notifications for all matching active students.',

    // Delete Modal
    'delete_modal_title' => 'Delete Announcement',
    'delete_modal_message' => 'Are you sure you want to delete ":title"? This action cannot be undone.',
    'delete_confirm_btn' => 'Delete Permanently',

    // Detail Modal
    'detail_author' => 'Posted by',
    'detail_date' => 'Published on',
    'detail_audience' => 'Audience',
    'detail_unknown_author' => 'Administrator',

    // Student Dashboard Section
    'dashboard_badge' => 'Latest Updates',
    'dashboard_title' => 'Announcements & Notices',
    'dashboard_subtitle' => 'Stay up to date with upcoming classes, schedules, and important messages.',
    'dashboard_empty' => 'There are no announcements for you right now.',

    // Student Notification Bell
    'bell_aria_label' => 'Notifications',
    'bell_title' => 'Notifications',
    'bell_unread_count' => ':count unread',
    'bell_mark_all_read' => 'Mark all as read',
    'bell_mark_read' => 'Mark read',
    'bell_empty' => 'You have no notifications yet.',
    'bell_empty_desc' => 'New announcements from your teachers and administrators will appear here.',
    'bell_just_now' => 'Just now',

    // Flash & Validation Messages
    'created_as_draft' => 'Announcement saved as draft.',
    'created_and_published' => 'Announcement published and student notifications have been queued.',
    'updated_success' => 'Announcement updated successfully.',
    'published_success' => 'Announcement published and student notifications have been queued.',
    'deleted_success' => 'Announcement deleted successfully.',
    'validation_content_required' => 'The announcement content field cannot be empty.',
];
