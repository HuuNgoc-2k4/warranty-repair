<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

class ActorContext
{
    public const HEADER = 'X-User';

    protected const VALID_PATTERN = '/^[A-Za-z0-9@._+-]{1,120}$/';

    /**
     * Lấy người thao tác (X-User do gateway gửi, là email đăng nhập) vào Context để Service ghi vào sổ kho/log
     * và các lời gọi sang dịch vụ khác chuyển tiếp tiếp. Dịch vụ con không xác thực người dùng, chỉ ghi nhận để truy vết.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $actor = (string) $request->header(self::HEADER);
        if (preg_match(self::VALID_PATTERN, $actor)) {
            Context::add('actor', $actor);
        }

        return $next($request);
    }
}
