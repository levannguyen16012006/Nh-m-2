# GymFlow — Hệ thống quản lý phòng gym

Ứng dụng web quản lý hội viên, gói tập và báo cáo hoạt động phòng gym, xây dựng theo hướng gọn nhẹ, dễ sử dụng và đồng bộ trực tiếp với tài liệu yêu cầu, thiết kế màn hình cùng bộ kiểm thử của nhóm.

## Chức năng chính
- Đăng nhập và phân quyền truy cập (`login`, `dashboard`)
- Quản lý hồ sơ hội viên (`member`: thêm, sửa, tìm kiếm, trạng thái thẻ)
- Quản lý gói tập và thời hạn (`package`: bảng giá, đăng ký, gia hạn)
- Thống kê và báo cáo tổng quan (`report`)
- Bộ kịch bản kiểm thử hộp đen đồng bộ với luồng nghiệp vụ

## Công nghệ
- PHP, HTML, CSS, MySQL / SQL Server
- Môi trường chạy cục bộ: XAMPP (Apache, MySQL/MariaDB), phpMyAdmin
- Quản lý mã nguồn: Git / GitHub

## Cách chạy trên XAMPP
1. Tải mã nguồn về máy (bấm Code > Download ZIP và giải nén) hoặc clone repository.
2. Đặt thư mục dự án vào `C:\xampp\htdocs\gymflow` (đảm bảo mở thẳng thư mục thấy file `index.php`).
3. Mở XAMPP Control Panel, bấm Start cho Apache và MySQL
4. Truy cập `http://localhost/phpmyadmin`, tạo database theo tên trong file cấu hình kết nối, sau đó Import file `.sql` đi kèm.
5. Mở trình duyệt và truy cập `http://localhost/tên thư mục /` để vào giao diện web.

## Thành viên & Phân công
- Lê Văn Nguyên (CNTT 47E — Đại học Quy Nhơn)
- Các thành viên nhóm dự án GymFlow
- Nguyễn Xuân Hào
- Phùng Thị Thu Trinh
- Nguyễn Lê Yến Trúc
