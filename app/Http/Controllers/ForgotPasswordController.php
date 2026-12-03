<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Models\User;

class ForgotPasswordController extends Controller
{
    // Bước 1: hiển thị form nhập email để xin đặt lại mật khẩu.
    public function showEmailForm()
    {
        return view('auth.forgot-password-email');
    }

    // Bước 2: tạo và gửi mã xác thực 6 số về email người dùng.
    public function sendCode(Request $request)
    {
        // Kiểm tra email hợp lệ và tồn tại
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        return $this->deliverCode($request->email, false);
    }

    public function resendCode()
    {
        $email = session('pending_reset_email');

        if (!$email) {
            return redirect()->route('forgot-password.email-form');
        }

        return $this->deliverCode($email, true);
    }

    private function deliverCode(string $email, bool $isResend)
    {
        $key = 'password-reset-send:' . hash('sha256', Str::lower($email));
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return back()->withErrors([
                'email' => 'Vui lòng đợi ' . RateLimiter::availableIn($key) . ' giây trước khi gửi lại mã.',
            ])->withInput(['email' => $email]);
        }

        // Tạo mã xác thực ngẫu nhiên 6 số
        $code = random_int(100000, 999999);

        // Lưu mã xác thực vào bảng password_resets
        DB::table('password_resets')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );

        // Gửi email mã xác thực cho người dùng
        Mail::raw('Mã xác thực của bạn là: ' . $code, function ($message) use ($email) {
            $message->to($email)
                ->subject('Mã xác thực đặt lại mật khẩu');
        });

        RateLimiter::hit($key, 60);
        session()->forget('reset_email');
        session()->put('pending_reset_email', $email);

        $response = redirect()->route('forgot-password.verify-form');

        return $isResend ? $response->with('code_resent', 'Đã gửi lại mã. Vui lòng kiểm tra email và dùng mã mới nhất.') : $response;
    }

    // Hiển thị form nhập mã xác thực
    public function showVerifyForm(Request $request)
    {
        if (!session()->has('pending_reset_email')) {
            return redirect()->route('forgot-password.email-form');
        }

        return view('auth.forgot-password-verify');
    }

    // Xác thực mã xác nhận
    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $email = session('pending_reset_email');
        if (!$email) {
            return redirect()->route('forgot-password.email-form');
        }

        $reset = DB::table('password_resets')->where('email', $email)->first();

        // Kiểm tra mã xác thực có đúng không
        if (!$reset || !Hash::check($request->code, $reset->token)) {
            return back()->withErrors(['code' => 'Mã xác thực không đúng!']);
        }

        // Lưu email vào session để chuyển sang bước đặt lại mật khẩu
        session()->forget('pending_reset_email');
        session(['reset_email' => $email]);
        return redirect()->route('forgot-password.reset-form');
    }

    // Hiển thị form nhập mật khẩu mới sau khi mã xác thực đã đúng.
    public function showResetForm(Request $request)
    {
        $email = session('reset_email');

        // Nếu không còn session reset thì bắt người dùng làm lại luồng quên mật khẩu từ đầu.
        if (!$email) {
            return redirect()->route('forgot-password.email-form')
                ->withErrors(['email' => 'Phiên đặt lại mật khẩu đã hết hạn. Vui lòng thực hiện lại.']);
        }

        return view('auth.forgot-password-reset', compact('email'));
    }

    // Bước cuối: đổi mật khẩu mới sau khi đã xác minh mã hợp lệ.
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'password' => ['required', 'min:6', 'confirmed', function ($attribute, $value, $fail) {
                if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,}$/', $value)) {
                    $fail('Mật khẩu phải có ít nhất 6 ký tự, bao gồm chữ hoa, chữ thường và số.');
                }
            }],
        ], [
            'password.required' => 'Bạn chưa nhập mật khẩu mới!',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp!',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự, bao gồm chữ hoa, chữ thường và số.',
            'email.exists' => 'Email không tồn tại trong hệ thống!',
        ]);

        // Email trong request phải khớp email đang được xác nhận ở session reset.
        $sessionEmail = session('reset_email');

        if (!$sessionEmail || $sessionEmail !== $request->email) {
            return redirect()->route('forgot-password.email-form')
                ->withErrors(['email' => 'Phiên đặt lại mật khẩu không hợp lệ. Vui lòng thực hiện lại.']);
        }

        // Lấy tài khoản cần cập nhật mật khẩu.
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Không tìm thấy tài khoản để đặt lại mật khẩu.']);
        }

        // Hash mật khẩu mới trước khi lưu.
        $user->password = Hash::make($request->password);
        $user->save();

        // Dọn dữ liệu reset để mã cũ không dùng lại được.
        DB::table('password_resets')->where('email', $request->email)->delete();
        session()->forget('reset_email');

        return redirect('/login')->with('register_success', 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập.');
    }
}
