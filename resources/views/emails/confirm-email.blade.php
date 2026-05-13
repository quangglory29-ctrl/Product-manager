<p>Xin chào {{ $user->first_name }},</p>
<p>Cảm ơn bạn đã đăng ký tài khoản. Vui lòng nhấn vào nút bên dưới để xác nhận email:</p>
<p>
    <a href="{{ $verificationUrl }}" style="background: #4F46E5; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
        Xác nhận Email
    </a>
</p>
<p>Nếu nút trên không hoạt động, bạn có thể copy link sau vào trình duyệt:</p>
<p>{{ $verificationUrl }}</p>
<p>Đường dẫn này sẽ hết hạn trong 24 giờ.</p>

